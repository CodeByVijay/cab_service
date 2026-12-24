<?php
require_once __DIR__ . '/data/crm.php';
require_once __DIR__ . '/data/bookings.php';
require_once __DIR__ . '/data/billing.php';
require_once __DIR__ . '/data/booking-policies.php';
require_once __DIR__ . '/data/system-settings.php';

function booking_modes(bool $special=false): array
{
    return ['one-way'=>'One Way','round-trip'=>'Round Trip','in-city'=>'In-City','hourly'=>'Hourly Rental','airport'=>'Airport Transfer']+($special ? ['driver-only'=>'Driver-only service'] : []);
}

function booking_public_scope(array $quote,array $masters): void
{
    $service=$quote['service'];
    if ($service==='in-city' || $service==='hourly') {return;}
    $locations=array_column($masters['locations'],null,'id');
    $areas=array_column($masters['areas'],null,'location_id');
    if ($service==='airport') {
        $airports=array_column($masters['airports'],null,'id');
        $airport=$airports[$quote['airport_id'] ?? 0] ?? null;
        if (!$airport || empty($areas[$airport['city_id']]['airport'])) {
            throw new DomainException('Airport transfers are unavailable at this airport.');
        }
        return;
    }
    $pickup=$locations[$quote['pickup_id'] ?? 0] ?? null;
    $flag=$service==='round-trip'?'round_trip':'one_way';
    $area=$pickup ? ($areas[$pickup['id']] ?? $areas[$pickup['parent_city_id'] ?? 0] ?? null) : null;
    if (!$pickup || $pickup['coverage']!=='origin-drop' || empty($area[$flag])) {
        throw new DomainException('This outstation service is unavailable from the selected pickup location.');
    }
}

function booking_quote_input(PDO $db, array $input, bool $operator): array
{
    $service=pricing_text($input['service'] ?? null);
    if (!isset(booking_modes($operator)[$service])) {
        throw new DomainException('Select a service.');
    }
    $keys=['category_id','pickup_at','coupon','fare_rule_id'];
    if ($service==='one-way' || $service==='round-trip') {
        $keys=array_merge($keys,['pickup_id','drop_id']);
        if ($service==='round-trip') {$keys[]='return_at';}
    } else {
        $keys[]='location_id';
        if ($service==='airport') {
            $keys=array_merge($keys,['airport_id','terminal_id','direction']);
        } else {
            $keys[]='area_id';
        }
        if ($service==='hourly') {$keys[]='package_id';}
    }
    if ($operator) {
        $keys[]='distance_km';
        $keys[]='customer_id';
        $keys[]='special_type';
        $keys[]='waiting_minutes';
        if ($service!=='round-trip') {$keys[]='duration_minutes';}
    }
    $quote=['service'=>$service];
    foreach ($keys as $key) {
        $value=pricing_text($input[$key] ?? null);
        if ($value!=='') {$quote[$key]=$value;}
    }
    if ($service==='one-way' && !isset($quote['duration_minutes'])) {
        $minutes=booking_route_minutes($db,pricing_id($quote['pickup_id'] ?? null),pricing_id($quote['drop_id'] ?? null));
        if ($minutes !== null) {$quote['duration_minutes']=(string)$minutes;}
    }
    if ($service==='hourly' && !isset($quote['duration_minutes'])) {
        $rule=pricing_master($db,'fare_rules',pricing_id($quote['package_id'] ?? null));
        if ($rule && $rule['service']==='hourly' && (int)$rule['included_minutes']>0) {
            $quote['duration_minutes']=(string)$rule['included_minutes'];
        }
    }
    return $quote;
}

function booking_contact(array $input, array $quote, array $settings = []): array
{
    $cf = $settings['customer_fields'] ?? [];
    $isReq = static function (string $key, bool $default) use ($cf): bool {
        if (!isset($cf[$key])) {
            return $default;
        }
        return $cf[$key] === 'required';
    };
    $dropDefault = !in_array($quote['service'],['hourly','driver-only'],true);
    $dropRequired = in_array($quote['service'],['hourly','driver-only'],true) ? false : $isReq('drop_address',$dropDefault);
    $fields=[
        'name'=>['Name','text',true,120],'mobile'=>['Mobile','mobile',true,16],
        'email'=>['Email','email',$isReq('email',false),254],
        'pickup_address'=>['Pickup address','text',true,400],
        'drop_address'=>['Drop address','text',$dropRequired,400],
        'passengers'=>['Passengers','ref',$isReq('passengers',true),0],
        'luggage'=>['Luggage','ref',$isReq('luggage',false),0],
        'flight'=>['Flight','text',false,40],
        'requirements'=>['Requirements','textarea',$isReq('special_instructions',false),4000],
    ];
    $input['flight']=$quote['service']==='airport' ? ($input['flight'] ?? '') : '';
    if (($input['luggage'] ?? '')==='0' && !$isReq('luggage',false)) {$input['luggage']='';}
    $data=crm_fields($fields,$input);
    $data['passengers']=$data['passengers'] ?? 1;
    $data['luggage']=$data['luggage'] ?? 0;
    if (($input['terms'] ?? '')!=='1') {
        throw new DomainException('Confirm acceptance of the booking terms.');
    }
    return $data;
}

function booking_estimate(PDO $db, array $quote, string $currency): array
{
    $estimate=pricing_calculate($db,$quote,$currency);
    if (!$estimate['available']) {
        throw new DomainException($estimate['reason']);
    }
    return $estimate;
}

function booking_fare_fingerprint(array $estimate): string
{
    return hash('sha256',json_encode($estimate));
}

function booking_issue_quote(PDO $db, array $input, string $currency, bool $operator): array
{
    $quote=booking_quote_input($db,$input,$operator);
    if (!$operator && !booking_public_category($db,pricing_id($quote['category_id'] ?? null))) {
        throw new DomainException('Select a published vehicle category.');
    }
    $estimate=booking_estimate($db,$quote,$currency);
    $customer=$operator ? pricing_id($input['customer_id'] ?? null) : null;
    $estimate['financial_terms']=booking_policy_preview($db,$quote,$estimate,$customer);
    $token=bin2hex(random_bytes(24));
    $_SESSION['booking_quotes'][$token]=['input'=>$quote,'estimate'=>$estimate,'operator'=>$operator,'expires'=>time()+1800];
    if ($operator) {
        $_SESSION['booking_quotes']=array_slice($_SESSION['booking_quotes'],-25,null,true);
    }
    return ['token'=>$token,'estimate'=>$estimate,'input'=>$quote];
}

function booking_session_quote(string $token, bool $operator): array
{
    $quote=$_SESSION['booking_quotes'][$token] ?? null;
    if ($quote===null || $quote['operator']!==$operator || $quote['expires']<time()) {
        throw new DomainException('This estimate expired. Get a new fare estimate.');
    }
    return $quote;
}

function booking_submit_quote(PDO $db, string $token, string $accepted, array $input, string $currency, ?int $actor, ?int $enquiry = null, ?int $customer = null): array
{
    $quote=booking_session_quote($token,$actor!==null);
    if (!empty($quote['result'])) {
        return $quote['result'];
    }
    if (!hash_equals(booking_fare_fingerprint($quote['estimate']),$accepted)) {
        throw new DomainException('Review and accept the current estimate before submitting.');
    }
    if ($actor!==null && booking_quote_input($db,$input,true)!==$quote['input']) {
        throw new DomainException('Trip details changed. Calculate a new estimate before submitting.');
    }
    $settings = $actor === null ? settings_load($db,'booking-settings',settings_booking_defaults()) : [];
    $contact=booking_contact($input,$quote['input'],$settings);
    if ($actor!==null) {$contact['corporate_input']=$input;}
    $result=booking_create($db,$quote['input'],$contact,$token,$accepted,$currency,$actor,$enquiry,$customer);
    if (!empty($result['changed'])) {
        $_SESSION['booking_quotes'][$token]['estimate']=$result['estimate'];
    } else {
        $_SESSION['booking_quotes'][$token]['result']=$result;
        if ($actor===null) {
            $_SESSION['booking_confirmation']=$result;
        }
    }
    return $result;
}
