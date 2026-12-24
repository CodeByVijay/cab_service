<?php

require_once __DIR__.'/company.php';

function booking_policy_special_services(): array
{
    require_once __DIR__.'/../special-trips.php';
    $services=[];
    foreach (special_trip_types() as $code=>$label) {
        $services['special:'.$code]=$label.' (special service)';
    }
    return $services;
}

function booking_policy_values(array $input,string $kind): array
{
    $modes = $kind==='advance' ? ['none','fixed','percentage','distance','full','waiver','later']
        : ['none','fixed','percentage','time'];
    $mode = billing_text($input['mode'] ?? null,12,true);
    if (!in_array($mode,$modes,true)) {
        throw new DomainException('Select a valid policy calculation.');
    }
    $rule = ['label'=>billing_text($input['label'] ?? null,100,true),'mode'=>$mode,
        'active'=>isset($input['active']), 'service'=>billing_text($input['service'] ?? null,30),
        'package'=>billing_text($input['package'] ?? null,60),
        'category'=>pricing_id($input['category'] ?? null),'customer'=>pricing_id($input['customer'] ?? null),
        'from'=>billing_text($input['from'] ?? null,10),'to'=>billing_text($input['to'] ?? null,10)];
    if ($rule['service']!=='' && !isset(booking_modes(true)[$rule['service']]) &&
        !isset(booking_policy_special_services()[$rule['service']])) {
        throw new DomainException('Select a valid booking service.');
    }
    if ($mode==='waiver') {
        if (!$rule['customer']) {throw new DomainException('A standing waiver requires a specific customer.');}
        $rule['waiver_reason']=billing_text($input['waiver_reason'] ?? null,350,true);
    }
    foreach (['from','to'] as $key) {
        $date = $rule[$key];
        if ($date!=='' && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$date,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]))) {
            throw new DomainException('Enter valid effective dates.');
        }
    }
    if ($rule['from'] && $rule['to'] && $rule['from']>$rule['to']) {
        throw new DomainException('The end date must follow the start date.');
    }
    $rule['value'] = in_array($mode,['fixed','percentage'],true) ? billing_minor($input['value'] ?? null) : 0;
    if ($mode==='percentage' && $rule['value']>10000) {
        throw new DomainException('Enter a percentage from 0 to 100.');
    }
    if ($kind==='advance') {
        $bounded = in_array($mode,['fixed','percentage','distance'],true);
        $rule['min'] = $bounded ? billing_minor(pricing_text($input['min'] ?? null) ?: '0') : 0;
        $maximum = $bounded ? pricing_text($input['max'] ?? null) : '';
        $rule['max'] = $maximum==='' ? null : billing_minor($maximum);
        $rule['hours'] = filter_var(pricing_text($input['hours'] ?? null) ?: '0',FILTER_VALIDATE_INT,[
            'options'=>['min_range'=>0,'max_range'=>8760]
        ]);
        if ($rule['hours']===false || $rule['max']!==null && $rule['max']<$rule['min']) {
            throw new DomainException('Check the advance limits and payment window.');
        }
    } else {
        foreach (['no_show','ongoing'] as $key) {
            $rule[$key] = billing_minor(pricing_text($input[$key] ?? null) ?: '0');
        }
    }
    if (in_array($mode,['distance','time'],true)) {
        $upper = -1;
        $rule['slabs'] = [];
        foreach (preg_split('/\R/u',billing_text($input['slabs'] ?? null,3000,true)) as $line) {
            if (!preg_match('/\A\s*(\*|\d{1,7}(?:\.\d{1,2})?)\s*:\s*(\d{1,10}(?:\.\d{1,2})?)(%)?\s*\z/',trim($line),$parts)
                || $upper===null || ($mode==='distance' && isset($parts[3]))) {
                throw new DomainException('Use one increasing upper limit and amount per line. Finish with an open upper limit (*).');
            }
            $limit = null;
            if ($parts[1]!=='*') {
                if ($mode==='time' && strpos($parts[1],'.')!==false) {
                    throw new DomainException('Cancellation slab minutes must be whole numbers.');
                }
                $limit = $mode==='distance' ? billing_minor($parts[1]) : (int)$parts[1];
                if ($limit<=$upper) {
                    throw new DomainException('Slab limits must increase with no duplicates.');
                }
            }
            $upper = $limit;
            $value = billing_minor($parts[2]);
            if (isset($parts[3]) && $value>10000) {
                throw new DomainException('Cancellation percentages cannot exceed 100.');
            }
            $rule['slabs'][] = ['upper'=>$limit,'value'=>$value,'percent'=>isset($parts[3])];
        }
        if ($upper!==null) {
            throw new DomainException('Finish the slabs with an open upper limit (*).');
        }
    }
    return $rule;
}

function booking_policy_save(PDO $db,string $kind,string $key,array $rule,int $actor): void
{
    $db->beginTransaction();
    try {
        if ($rule['category'] && !pricing_master($db,'vehicle_categories',$rule['category'])) {
            throw new DomainException('Select an existing vehicle category.');
        }
        if ($rule['customer']) {booking_customer_active($db,$rule['customer']);}
        if ($rule['mode']==='waiver') {
            $rule['authorized_by']=$actor;
            $rule['authorized_at']=gmdate('Y-m-d H:i:s');
        }
        $settings = company_settings($db,'booking-finance',true);
        $rules = $settings[$kind] ?? [];
        if ($key!=='' && !isset($rules[$key])) {
            throw new DomainException('The selected policy no longer exists.');
        }
        $scope = array_flip(['service','package','category','customer']);
        foreach ($rules as $id=>$other) {
            if ($id!==$key && $rule['active'] && $other['active'] &&
                array_intersect_key($other,$scope)==array_intersect_key($rule,$scope) &&
                (!$rule['to'] || !$other['from'] || $rule['to']>=$other['from']) &&
                (!$other['to'] || !$rule['from'] || $other['to']>=$rule['from'])) {
                throw new DomainException('An active policy already covers this scope and effective period.');
            }
        }
        $rules[$key ?: bin2hex(random_bytes(8))] = $rule;
        $settings[$kind] = $rules;
        $db->prepare("UPDATE company_settings SET details=? WHERE code='booking-finance'")
            ->execute([json_encode($settings,JSON_THROW_ON_ERROR)]);
        cab_record_activity($db,$actor,'settings.booking-policies.'.$kind.'.save','success');
        $db->commit();
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function booking_policy_match(array $rules,array $scope,string $date): ?array
{
    $selected = null;
    $priority = -1;
    foreach ($rules as $key=>$rule) {
        if (!$rule['active'] || ($rule['from'] && $date<$rule['from']) || ($rule['to'] && $date>$rule['to'])) {
            continue;
        }
        $rank = 0;
        foreach (['category'=>1,'service'=>2,'package'=>8,'customer'=>32] as $field=>$weight) {
            if (!$rule[$field]) {continue;}
            if ($field==='service' && $rule[$field]===($scope['special'] ?? null)) {
                $rank += 4;
            } elseif ($field==='package' && $rule[$field]===($scope['fare_package'] ?? null)) {
                $rank += 16;
            } elseif ($rule[$field]===($scope[$field] ?? null)) {
                $rank += $weight;
            } else {
                continue 2;
            }
        }
        if ($rank>$priority) {
            $selected = ['key'=>$key]+$rule;
            $priority = $rank;
        }
    }
    return $selected;
}

function booking_policy_preview(PDO $db,array $quote,array $estimate,?int $customer=null,?int $negotiatedAdvance=null,?int $negotiatedFee=null): array
{
    $settings = company_settings($db,'booking-finance');
    $scope = ['service'=>$quote['service'],'category'=>pricing_id($quote['category_id'] ?? null),
        'package'=>$estimate['package_code'] ?? '', 'fare_package'=>isset($estimate['rule']['id']) ? 'fare:'.$estimate['rule']['id'] : null,
        'customer'=>$customer,'special'=>'special:'.($estimate['quotation']['special']['type'] ?? '')];
    $date = $estimate['pickup_date'];
    $advance = booking_policy_match($settings['advance'] ?? [],$scope,$date);
    $fare = billing_minor($estimate['payable']);
    $amount = 0;
    if ($negotiatedAdvance!==null) {
        $amount = $negotiatedAdvance;
        $advance = ['label'=>'Negotiated advance','mode'=>'fixed','value'=>$amount,'hours'=>$advance['hours'] ?? 0];
    } elseif ($advance) {
        $mode = $advance['mode'];
        if ($mode==='fixed') {
            $amount = $advance['value'];
        } elseif ($mode==='percentage') {
            $amount = pricing_round($fare,$advance['value'],10000);
        } elseif ($mode==='full') {
            $amount = $fare;
        } elseif ($mode==='distance') {
            if (!isset($estimate['distance_km'])) {
                throw new DomainException('The configured advance needs an agreed trip distance. Ask for a quotation.');
            }
            $distance = billing_minor($estimate['distance_km']);
            foreach ($advance['slabs'] as $slab) {
                if ($slab['upper']===null || $distance<=$slab['upper']) {
                    $amount = $slab['value'];
                    break;
                }
            }
        }
        if (in_array($mode,['fixed','percentage','distance'],true)) {
            $amount = min($advance['max'] ?? $fare,max($advance['min'],$amount));
        }
    }
    $cancellation = booking_policy_match($settings['cancellation'] ?? [],$scope,$date);
    if ($negotiatedFee!==null) {
        $cancellation = ['label'=>'Negotiated cancellation charge','mode'=>'fixed','value'=>$negotiatedFee,
            'no_show'=>$cancellation['no_show'] ?? 0,'ongoing'=>$cancellation['ongoing'] ?? 0];
    }
    return [
        'advance'=>['required'=>min($fare,$amount),'policy'=>$advance,'window_hours'=>$advance['hours'] ?? 0],
        'cancellation'=>$cancellation,
        'tax'=>company_settings($db,'tax'),
    ];
}

function booking_policy_terms(?array $rule,string $currency): string
{
    if (!$rule) {return 'No scheduled cancellation charge.';}
    $amount = static function (int $value) use ($currency): string {return $currency.' '.pricing_money($value);};
    $terms = [];
    if ($rule['mode']==='time') {
        foreach ($rule['slabs'] as $slab) {
            $limit = $slab['upper']===null ? 'Earlier cancellation' : 'Up to '.$slab['upper'].' minutes before pickup';
            $terms[] = $limit.' · '.($slab['percent'] ? pricing_money($slab['value']).'%' : $amount($slab['value']));
        }
    } else {
        $terms[] = $rule['mode']==='percentage' ? pricing_money($rule['value']).'% of agreed fare' : $amount($rule['value']);
    }
    return $rule['label'].' · '.implode(' / ',$terms).' · No-show '.$amount($rule['no_show']).
        ' · After trip start '.$amount($rule['ongoing']).' · Operator cancellation has no charge.';
}

function booking_advance_state(PDO $db,array $booking,?array $summary=null,?array $snapshot=null): array
{
    $snapshot = $snapshot ?? booking_snapshot_latest($db,(int)$booking['id']);
    $estimate = json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
    $advance = $estimate['financial_terms']['advance'] ?? ['required'=>0,'deadline'=>null,'policy'=>null];
    if (!empty($booking['corporate_snapshot'])) {
        $advance=['required'=>$booking['payment_arrangement']==='immediate'?billing_minor($snapshot['payable']):billing_minor($booking['corporate_advance']),
            'deadline'=>null,'policy'=>null];
    }
    $summary = $summary ?? billing_summary($db,$booking,$snapshot);
    $override = json_decode($booking['advance_override'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    if (($override['snapshot'] ?? 0)!==(int)$snapshot['id']) {
        $override = null;
    }
    $required = (int)$advance['required'];
    $verified = min($required,max(0,$summary['net']));
    $expired = !empty($advance['deadline']) && $advance['deadline']<gmdate('Y-m-d H:i:s');
    $remaining = !empty($override['waived']) ? 0 : $required-$verified;
    $status = 'Not Required';
    if (!empty($override['waived']) || ($advance['policy']['mode'] ?? '')==='waiver') {
        $status = 'Waived by Authorized Staff';
    } elseif ($required) {
        $query = $db->prepare("SELECT EXISTS (SELECT 1 FROM payment_proofs WHERE booking_id=? AND status='pending')
            OR EXISTS (SELECT 1 FROM payments WHERE booking_id=? AND status='pending')");
        $query->execute([$booking['id'],$booking['id']]);
        if (!$remaining) {
            $status = 'Advance Satisfied';
        } elseif ($expired) {
            $status = 'Deadline Expired';
        } elseif ($query->fetchColumn()) {
            $status = 'Verification Pending';
        } else {
            $status = $verified ? 'Partially Received' : 'Advance Pending';
        }
    }
    return $advance+['verified'=>$verified,'remaining'=>$remaining,'expired'=>$expired,'override'=>$override,'status'=>$status];
}

function booking_advance_override(PDO $db,array $booking,string $kind,string $reason,int $actor,?array $availability=null): void
{
    if ($booking['status']!=='new' || !cab_admin_can($db,$actor,'bookings.all-bookings.waive-advance')) {
        throw new DomainException('Advance override permission is required for a new booking.');
    }
    $snapshot = booking_snapshot_latest($db,(int)$booking['id']);
    $previous=json_decode($booking['advance_override'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    $sameSnapshot=($previous['snapshot'] ?? 0)===(int)$snapshot['id'];
    $data = ['snapshot'=>(int)$snapshot['id'],'kind'=>$kind,'reason'=>billing_text($reason,350,true),
        'waived'=>$kind==='waive' || ($sameSnapshot && !empty($previous['waived'])),
        'availability'=>$availability ?? ($sameSnapshot ? ($previous['availability'] ?? null) : null),
        'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s')];
    $db->prepare('UPDATE bookings SET advance_override=? WHERE id=?')->execute([json_encode($data,JSON_THROW_ON_ERROR),$booking['id']]);
    booking_history_add($db,(int)$booking['id'],$actor,'new','new',
        ($kind==='waive' ? 'Advance waived. ' : 'Late advance reviewed. ').$data['reason']);
}

function booking_advance_confirm(PDO $db,array $booking): void
{
    $request=json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    if (($request['status'] ?? '')==='pending') {
        throw new DomainException('Review the requested cancellation before confirming.');
    }
    $state = booking_advance_state($db,$booking);
    if ($state['remaining']) {
        throw new DomainException('Verify the remaining advance or record an authorized waiver before confirmation.');
    }
    if ($state['required'] && $state['expired']) {
        $query = $db->prepare("SELECT COALESCE(SUM(amount*100),0) FROM payments
            WHERE booking_id=? AND status='successful' AND reversed_at IS NULL AND verified_at<=?");
        $query->execute([$booking['id'],$state['deadline']]);
        if ((int)$query->fetchColumn()<$state['required']) {
            $override=$state['override'];
            if (!empty($override['waived']) && $override['at']<=$state['deadline']) {
                return;
            }
            if (empty($override['availability'])) {
                throw new DomainException('Review the late payment and operational availability before confirming.');
            }
            trip_check_confirmation_resources($db,$booking,$override['availability']);
        }
    }
}

function booking_cancellation_fee(?array $policy,int $fare,string $startsAt,string $bookingState,string $action,int $time): int
{
    $minutes = intdiv(max(0,strtotime($startsAt.' UTC')-$time)+59,60);
    $fee = 0;
    if ($policy && $action!=='cancel') {
        if ($bookingState==='ongoing') {
            $fee = $policy['ongoing'];
        } elseif ($action==='no-show') {
            $fee = $policy['no_show'];
        } elseif ($policy['mode']==='fixed') {
            $fee = $policy['value'];
        } elseif ($policy['mode']==='percentage') {
            $fee = pricing_round($fare,$policy['value'],10000);
        } elseif ($policy['mode']==='time') {
            foreach ($policy['slabs'] as $slab) {
                if ($slab['upper']===null || $minutes<=$slab['upper']) {
                    $fee = $slab['percent'] ? pricing_round($fare,$slab['value'],10000) : $slab['value'];
                    break;
                }
            }
        }
    }
    return min($fare,$fee);
}

function booking_cancellation_record(PDO $db,array $booking,string $action,string $reason,bool $waive,int $actor): void
{
    $snapshot = booking_snapshot_latest($db,(int)$booking['id']);
    $estimate = json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
    $policy = $estimate['financial_terms']['cancellation'] ?? null;
    $request = json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    $pending = $request && ($request['status'] ?? '')==='pending';
    $fee = $action==='customer-cancel' && $pending && isset($request['fee']) ? (int)$request['fee'] :
        booking_cancellation_fee($policy,billing_minor($snapshot['payable']),$booking['starts_at'],$booking['status'],$action,time());
    if ($waive && !cab_admin_can($db,$actor,'bookings.all-bookings.waive-cancellation')) {
        throw new DomainException('Cancellation waiver permission is required.');
    }
    $data = ['fee'=>$waive ? 0 : $fee,'original_fee'=>$fee,
        'waived'=>$waive,'action'=>$action,'reason'=>$reason,'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s')];
    if ($request && ($request['status'] ?? 'pending')==='pending') {
        $request['status']=$action==='customer-cancel' ? 'accepted' : 'closed';
        $request['review']=['actor'=>$actor,'at'=>$data['at'],'reason'=>$reason];
    }
    $db->prepare('UPDATE bookings SET cancellation_finance=?,cancellation_request=? WHERE id=?')
        ->execute([json_encode($data,JSON_THROW_ON_ERROR),$request ? json_encode($request,JSON_THROW_ON_ERROR) : null,$booking['id']]);
}

function booking_request_cancellation(PDO $db,int $id,array $input): int
{
    return billing_transaction($db,$id,static function(array $booking) use ($db,$id,$input): int {
        $previous=json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
        if (($previous['status'] ?? '')==='pending') {return $id;}
        if (!in_array($booking['status'],['new','confirmed','ongoing'],true)) {
            throw new DomainException('This booking can no longer be cancelled.');
        }
        $snapshot=booking_snapshot_latest($db,$id);
        $estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
        $now=time();
        $request = ['status'=>'pending','reason'=>billing_text($input['reason'] ?? null,400,true),'at'=>gmdate('Y-m-d H:i:s',$now),
            'fee'=>booking_cancellation_fee($estimate['financial_terms']['cancellation'] ?? null,billing_minor($snapshot['payable']),
                $booking['starts_at'],$booking['status'],'customer-cancel',$now)];
        booking_history_add($db,$id,null,$booking['status'],$booking['status'],'Cancellation requested: '.mb_substr($request['reason'],0,365));
        $db->prepare('UPDATE bookings SET cancellation_request=? WHERE id=?')
            ->execute([json_encode($request,JSON_THROW_ON_ERROR),$id]);
        cab_record_activity($db,null,'bookings.cancellation.request.'.$id,'success');
        return $id;
    });
}

function booking_decline_cancellation(PDO $db,array $booking,string $reason,int $actor): void
{
    $request=json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    if (($request['status'] ?? '')!=='pending' || !in_array($booking['status'],['new','confirmed','ongoing'],true)
        || !cab_admin_can($db,$actor,'bookings.all-bookings.cancel')) {
        throw new DomainException('No cancellation request is available for review.');
    }
    $request['status']='declined';
    $request['review']=['actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s'),'reason'=>billing_text($reason,350,true)];
    $db->prepare('UPDATE bookings SET cancellation_request=? WHERE id=?')
        ->execute([json_encode($request,JSON_THROW_ON_ERROR),$booking['id']]);
    booking_history_add($db,(int)$booking['id'],$actor,$booking['status'],$booking['status'],'Cancellation request declined: '.$request['review']['reason']);
}

function booking_policy_packages(PDO $db): array
{
    $rows=$db->query("SELECT id,name,package_code,service FROM fare_rules WHERE status='active' ORDER BY service,name")->fetchAll();
    $packages=[''=>'All packages'];
    foreach ($rows as $row) {
        $code=$row['package_code'];
        if ($code!==null && $code!=='') {$packages[$code]=$code.' (package code)';}
        $packages['fare:'.$row['id']]=booking_modes(true)[$row['service']].' · '.$row['name'];
    }
    return $packages;
}
