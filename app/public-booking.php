<?php
require_once __DIR__ . '/public-request.php';
require_once __DIR__ . '/data/masters.php';
require_once __DIR__ . '/data/system-settings.php';
require_once __DIR__ . '/bookings.php';

function booking_location_label(array $location): string
{
    return $location['name'] . ($location['region'] ? ' · '.$location['region'] : '');
}

function booking_public_location(array $masters, string $selection): ?int
{
    $matches=[];
    foreach ($masters['locations'] as $row) {
        if ((string)$row['id']===$selection || strcasecmp(booking_location_label($row),$selection)===0) {
            return (int)$row['id'];
        }
        if (strcasecmp($row['name'],$selection)===0) {$matches[]=(int)$row['id'];}
    }
    return count($matches)===1 ? $matches[0] : null;
}

function booking_public_search(array $params,array $masters,array $enabled,?array $bookingSettings=null): array
{
    $modes=['one_way'=>'one-way','round_trip'=>'round-trip','local_cab'=>'in-city','hourly_rental'=>'hourly','airport'=>'airport'];
    $key=pricing_text($params['service'] ?? null);
    $service=$modes[$key] ?? null;
    if (!$service || !in_array($key,$enabled,true)) {throw new DomainException('Choose an enabled booking service.');}
    $date=pricing_text($params['pickup_date'] ?? null);
    $time=pricing_text($params['pickup_time'] ?? null);
    $input=['service'=>$service,'pickup_at'=>$date.'T'.$time,'coupon'=>pricing_text($params['coupon'] ?? null)];
    $zone=cab_business_timezone();
    $start=cab_business_datetime($input['pickup_at'],$zone);
    if ($bookingSettings !== null) {
        settings_validate_booking_time($start,$bookingSettings,$zone);
    } elseif ($start->getTimestamp()<=time()) {
        throw new DomainException('Choose a future pickup time.');
    }
    if ($service==='one-way' || $service==='round-trip') {
        $fromId = pricing_text($params['from_id'] ?? null);
        $toId = pricing_text($params['to_id'] ?? null);
        $input['pickup_id']=(string) booking_public_location($masters,$fromId !== '' ? $fromId : pricing_text($params['from'] ?? null));
        $input['drop_id']=(string) booking_public_location($masters,$toId !== '' ? $toId : pricing_text($params['to'] ?? null));
        if ($input['pickup_id']==='' || $input['drop_id']==='') {throw new DomainException('Select pickup and destination from the location list.');}
        if ($service==='round-trip') {
            $input['return_at']=pricing_text($params['return_date'] ?? null).'T'.pricing_text($params['return_time'] ?? null);
        }
    } else {
        $cityId = pricing_text($params['city_id'] ?? null);
        $location=booking_public_location($masters,$cityId !== '' ? $cityId : pricing_text($params['city'] ?? null));
        if (!$location) {throw new DomainException('Select an active service location.');}
        $input['location_id']=(string)$location;
        if ($service==='airport') {
            $input['airport_id']=pricing_text($params['airport'] ?? null);
            $input['terminal_id']=pricing_text($params['terminal'] ?? null);
            $input['direction']=pricing_text($params['airport_mode'] ?? null);
        } else {
            $areas=array_column($masters['areas'],null,'location_id');
            $flag=$service==='hourly'?'hourly_rental':'local_cab';
            if (empty($areas[$location][$flag])) {throw new DomainException('This service is unavailable at the selected location.');}
            $input['area_id']=(string)$areas[$location]['id'];
            if ($service==='hourly') {$input['package_id']=pricing_text($params['package'] ?? null);}
        }
    }
    booking_public_scope($input,$masters);
    return $input;
}

function booking_public_hint(array $params,string $service): array
{
    if ($service==='in-city') {
        return ['pickup_address'=>pricing_text($params['pickup_location'] ?? null),'drop_address'=>pricing_text($params['drop_location'] ?? null)];
    }
    if ($service==='hourly') {return ['pickup_address'=>pricing_text($params['rental_pickup'] ?? null)];}
    if ($service==='airport') {
        $side=($params['airport_mode'] ?? '')==='pickup'?'drop_address':'pickup_address';
        return [$side=>pricing_text($params['airport_address'] ?? null)];
    }
    return [];
}

function booking_guest_grant(int $id, string $mode = 'full', ?string $directTokenHashHex = null): void
{
    $mode = $mode === 'basic' ? 'basic' : 'full';
    $grants = $_SESSION['booking_access'] ?? [];
    $modes = $_SESSION['booking_access_mode'] ?? [];
    $hashes = $_SESSION['booking_direct_hash'] ?? [];
    unset($grants[$id], $modes[$id], $hashes[$id]);
    $grants[$id] = time()+1800;
    $modes[$id] = $mode;
    if ($directTokenHashHex !== null && $directTokenHashHex !== '') {
        $hashes[$id] = $directTokenHashHex;
    }
    $_SESSION['booking_access'] = array_slice($grants,-120,null,true);
    $_SESSION['booking_access_mode'] = array_slice($modes,-120,null,true);
    $_SESSION['booking_direct_hash'] = array_slice($hashes,-120,null,true);
    $_SESSION['booking_active'] = $id;
}

function booking_guest_access_mode(?int $id = null): ?string
{
    $id = $id ?? ($_SESSION['booking_active'] ?? 0);
    if ($id && ($_SESSION['booking_access'][$id] ?? 0) > time()) {
        return $_SESSION['booking_access_mode'][$id] ?? 'full';
    }
    return null;
}

function booking_guest_current(PDO $db, ?int $id = null, bool $requireFull = false): ?array
{
    $id = $id ?? ($_SESSION['booking_active'] ?? 0);
    if ($id && ($_SESSION['booking_access'][$id] ?? 0) > time()) {
        if ($requireFull && ($_SESSION['booking_access_mode'][$id] ?? 'full') !== 'full') {
            return null;
        }
        // Respect revocation & expiry for sessions granted via a direct tracking link.
        $sessionHashHex = $_SESSION['booking_direct_hash'][$id] ?? null;
        if (is_string($sessionHashHex) && $sessionHashHex !== '') {
            if (!booking_direct_link_active_hash($db, (int)$id, $sessionHashHex)) {
                unset($_SESSION['booking_access'][$id], $_SESSION['booking_access_mode'][$id], $_SESSION['booking_direct_hash'][$id]);
                return null;
            }
        }
        return booking_detail($db,$id);
    }
    return null;
}
