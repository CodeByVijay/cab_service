<?php

function trip_active(PDO $db,int $booking): ?array
{
    $q=$db->prepare('SELECT t.*,v.name AS vehicle,d.name AS driver FROM trip_assignments t
        JOIN vehicles v ON v.id=t.vehicle_id JOIN drivers d ON d.id=t.driver_id WHERE t.booking_id=? AND t.active_slot=1');
    $q->execute([$booking]);
    return $q->fetch() ?: null;
}

function trip_close(PDO $db,int $id,int $actor,string $status,string $reason): void
{
    $db->prepare('UPDATE trip_assignments SET active_slot=NULL,status=?,closed_by=?,closed_at=UTC_TIMESTAMP(),closing_reason=? WHERE id=?')
        ->execute([$status,$actor,$reason,$id]);
}

function trip_ready(PDO $db,array $booking,int $vehicle,int $driver,string $start,string $end,bool $starting=false): void
{
    $q=$db->prepare('SELECT category_id,status,availability,seats,luggage FROM vehicles WHERE id=? FOR UPDATE');
    $q->execute([$vehicle]); $v=$q->fetch();
    $q=$db->prepare('SELECT status,availability,licence_expiry FROM drivers WHERE id=? FOR UPDATE');
    $q->execute([$driver]); $d=$q->fetch();
    if (!$v || !$d || (int)$v['category_id']!==(int)$booking['category_id']
        || (int)$v['seats']<(int)$booking['passengers'] || (int)$v['luggage']<(int)$booking['luggage']
        || $v['status']!=='active' || $d['status']!=='active'
        || $v['availability']!=='available' || $d['availability']!=='available') {
        throw new DomainException('Select an active, manually available driver and vehicle that meets the category and capacity requirements.');
    }
    $first=crm_local($start,'Y-m-d');
    $last=crm_local($end,'Y-m-d');
    $docs=[['vehicle_documents','vehicle_id',$vehicle,'rc'],['vehicle_documents','vehicle_id',$vehicle,'insurance'],['driver_documents','driver_id',$driver,'licence']];
    if (!empty(cab_database_config()['booking_require_permit'])) {
        $docs[]=['vehicle_documents','vehicle_id',$vehicle,'permit'];
    }
    foreach ($docs as [$table,$owner,$id,$type]) {
        $q=$db->prepare("SELECT id FROM $table WHERE $owner=? AND document_type=?
            AND (issued_on IS NULL OR issued_on<=?) AND expires_on>=? LIMIT 1 FOR UPDATE");
        $q->execute([$id,$type,$first,$last]);
        if (!$q->fetchColumn()) {
            throw new DomainException('The '.$type.' document must be valid through the scheduled end.');
        }
    }
    if ($d['licence_expiry']!==null && $d['licence_expiry']<$last) {
        throw new DomainException('The driver licence expires before the scheduled end.');
    }
    $q=$db->prepare("SELECT id FROM trip_assignments WHERE active_slot=1 AND booking_id<>?
      AND (vehicle_id=? OR driver_id=?)
      AND ((starts_at<? AND ends_at>?) OR (status='ongoing' AND (ends_at<=UTC_TIMESTAMP() OR ?=1)))
      LIMIT 1 FOR UPDATE");
    $q->execute([$booking['id'],$vehicle,$driver,$end,$start,$starting ? 1 : 0]);
    if ($q->fetchColumn()) {throw new DomainException('The vehicle or driver has a conflicting trip.');}
}

function trip_actual_values(array $input,array $actual,array $snapshot,bool $manualAllowed): array
{
    $ended=crm_utc(pricing_text($input['ended_at'] ?? null));
    $seconds=strtotime($ended.' UTC')-strtotime($actual['started_at'].' UTC');
    if ($seconds<=0 || strtotime($ended.' UTC')>time()) {
        throw new DomainException('Enter an actual end after the start and no later than now.');
    }
    $minutes=intdiv($seconds+59,60);
    $odometerRaw=pricing_text($input['odometer_end'] ?? null);
    $odometer=$odometerRaw==='' ? null : pricing_decimal($odometerRaw);
    $distanceRaw=pricing_text($input['actual_km'] ?? null);
    if ($actual['odometer_start']!==null) {
        if ($odometer===null || $odometer<pricing_decimal($actual['odometer_start'])) {
            throw new DomainException('Ending odometer must be at least the starting odometer.');
        }
        $km=$odometer-pricing_decimal($actual['odometer_start']);
        if ($distanceRaw!=='' && pricing_decimal($distanceRaw)!==$km) {
            throw new DomainException('Actual kilometres must agree with the odometer readings.');
        }
    } else {
        if ($distanceRaw==='') {throw new DomainException('Enter actual travelled kilometres.');}
        $km=pricing_decimal($distanceRaw);
    }
    $waitingInput=pricing_text($input['waiting_minutes'] ?? null);
    $waiting=filter_var($waitingInput==='' ? '0' : $waitingInput,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>525600]]);
    if ($waiting===false || $waiting>$minutes || $km>10000000) {throw new DomainException('Check the actual distance and waiting time.');}
    $toll=pricing_decimal(pricing_text($input['toll'] ?? null) ?: '0');
    $parking=pricing_decimal(pricing_text($input['parking'] ?? null) ?: '0');
    $manual=pricing_decimal(pricing_text($input['manual_charge'] ?? null) ?: '0');
    $reason=pricing_text($input['manual_reason'] ?? null);
    $remarks=pricing_text($input['remarks'] ?? null);
    if ($manual && (!$manualAllowed || $reason==='' || mb_strlen($reason,'UTF-8')>400)) {
        throw new DomainException('A manual adjustment requires permission and a reason.');
    }
    if (mb_strlen($remarks,'UTF-8')>400) {throw new DomainException('Remarks must be at most 400 characters.');}

    $estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
    $rates=json_decode($snapshot['agreed_rates'],true,512,JSON_THROW_ON_ERROR);
    $amount=pricing_decimal($snapshot['payable']);
    $lines=[];
    $included=pricing_decimal($estimate['included_km']);
    $planned=pricing_decimal($estimate['billable_km'] ?? $estimate['distance_km'] ?? '0');
    $applied=array_column($estimate['charges'],null,'code');
    $separate=array_column($estimate['separate_charges'],null,'code');
    $usage=[
        'extra-km'=>['extra_km_rate','per-km',max(0,$km-$included),100],
        'extra-hours'=>['extra_hour_rate','per-hour',max(0,$minutes-(int)$estimate['included_minutes']),60],
        'waiting'=>['waiting_hour_rate','per-hour',$waiting,60],
    ];
    foreach ($usage as $code=>[$ruleRate,$kind,$units,$divisor]) {
        $charge=$applied[$code] ?? $separate[$code] ?? [];
        $rate=$rates[$ruleRate] ?? null;
        if ($rate===null && ($charge['calculation'] ?? '')===$kind
            && in_array($charge['treatment'],['estimate','after-trip'],true)) {
            $rate=$charge['rate'];
        }
        if ($rate!==null) {
            $cost=pricing_round(pricing_decimal($rate),$units,$divisor);
            $lines[$code]=max(0,$cost-pricing_decimal($applied[$code]['amount'] ?? '0'));
        } elseif ($code==='extra-km' && $rates['method']==='distance' && !empty($rates['km_rate']) && $estimate['billable_km']!==null) {
            $lines[$code]=pricing_round(pricing_decimal($rates['km_rate']),max(0,$km-max($planned,$included)),100);
        }
    }
    foreach (['toll'=>$toll,'parking'=>$parking] as $code=>$actualCost) {
        if (($separate[$code]['treatment'] ?? '')==='after-trip' && ($separate[$code]['calculation'] ?? '')==='actual') {
            $lines[$code]=$actualCost;
        }
    }
    if ($manual) {$lines['manual']=$manual;}
    $amount+=array_sum($lines);
    return [
        'ended_at'=>$ended,'odometer_end'=>$odometer===null?null:pricing_money($odometer),
        'actual_km'=>pricing_money($km),'minutes_total'=>$minutes,'waiting_minutes'=>$waiting,
        'toll'=>pricing_money($toll),'parking'=>pricing_money($parking),'manual_charge'=>pricing_money($manual),'manual_reason'=>$reason ?: null,
        'final_payable'=>pricing_money($amount),'final_breakdown'=>json_encode(array_map('pricing_money',$lines),JSON_THROW_ON_ERROR),'remarks'=>$remarks ?: null
    ];
}

function trip_manage(PDO $db,int $id,string $action,array $input,int $actor,bool $manualAllowed): void
{
    $db->beginTransaction();
    try {
        $booking=booking_detail($db,$id,true);
        if (!$booking) {throw new DomainException('Booking not found.');}
        $status=$booking['status'];
        $assignment=trip_active($db,$id);
        $next=$status;
        $reason=pricing_text($input['reason'] ?? null);
        if (mb_strlen($reason,'UTF-8')>400) {throw new DomainException('Reason is too long.');}
        if ($action==='confirm' && $status==='new') {
            $next='confirmed';
        } elseif ($action==='cancel' && in_array($status,['new','confirmed','ongoing'],true)) {
            if ($reason==='') {throw new DomainException('Provide a cancellation reason.');}
            $next='cancelled';
            if ($assignment) {trip_close($db,(int)$assignment['id'],$actor,'cancelled',$reason);}
            if ($status!=='ongoing') {booking_redeem($db,$id,null,'');}
        } elseif (in_array($action,['assign','reassign'],true) && $status==='confirmed'
            && ($action==='assign' ? !$assignment : (bool)$assignment)) {
            $vehicle=pricing_id($input['vehicle_id'] ?? null);
            $driver=pricing_id($input['driver_id'] ?? null);
            $start=crm_utc(pricing_text($input['starts_at'] ?? null));
            $end=crm_utc(pricing_text($input['ends_at'] ?? null));
            if (!$vehicle || !$driver || $end<=$start || $start!==$booking['starts_at'] || strtotime($end.' UTC')<=time()
                || ($booking['quoted_end_at']!==null && $end<$booking['quoted_end_at'])) {
                throw new DomainException('Use the booked pickup time and an explicit end time at or after the known trip end.');
            }
            trip_ready($db,$booking,$vehicle,$driver,$start,$end);
            if ($assignment) {
                if ($reason==='') {throw new DomainException('Provide a reassignment reason.');}
                trip_close($db,(int)$assignment['id'],$actor,'reassigned',$reason);
            }
            $db->prepare("INSERT INTO trip_assignments(booking_id,vehicle_id,driver_id,assigned_by,starts_at,ends_at,status,active_slot,remarks)
                         VALUES(?,?,?,?,?,?,'reserved',1,?)")->execute([$id,$vehicle,$driver,$actor,$start,$end,$reason ?: null]);
        } elseif ($action==='release' && $status==='confirmed' && $assignment) {
            if ($reason==='') {throw new DomainException('Provide a release reason.');}
            trip_close($db,(int)$assignment['id'],$actor,'released',$reason);
        } elseif ($action==='start' && $status==='confirmed' && $assignment) {
            $start=crm_utc(pricing_text($input['started_at'] ?? null));
            if (strtotime($start.' UTC')>time() || $start>=$assignment['ends_at'] || $start<$assignment['starts_at']) {
                throw new DomainException('Use an actual start within the assignment window and no later than now.');
            }
            trip_ready($db,$booking,(int)$assignment['vehicle_id'],(int)$assignment['driver_id'],$assignment['starts_at'],$assignment['ends_at'],true);
            $odo=pricing_text($input['odometer_start'] ?? null);
            $db->prepare('INSERT INTO trip_actuals(booking_id,assignment_id,started_at,odometer_start,started_by) VALUES(?,?,?,?,?)')
                ->execute([$id,$assignment['id'],$start,$odo===''?null:pricing_money(pricing_decimal($odo)),$actor]);
            $db->prepare("UPDATE trip_assignments SET status='ongoing' WHERE id=?")->execute([$assignment['id']]);
            $next='ongoing';
        } elseif ($action==='complete' && $status==='ongoing' && $assignment) {
            $q=$db->prepare('SELECT * FROM trip_actuals WHERE booking_id=? FOR UPDATE');
            $q->execute([$id]); $actual=$q->fetch();
            if (!$actual) {throw new DomainException('Trip start record is missing.');}
            $data=trip_actual_values($input,$actual,booking_snapshot_latest($db,$id),$manualAllowed);
            $set=implode(' = ?, ',array_keys($data)).' = ?';
            $db->prepare("UPDATE trip_actuals SET $set, completed_by=? WHERE booking_id=?")->execute(array_merge(array_values($data),[$actor,$id]));
            trip_close($db,(int)$assignment['id'],$actor,'completed',$data['remarks'] ?? '');
            $next='completed';
            if ($data['manual_charge']!=='0.00') {cab_record_activity($db,$actor,'bookings.ongoing-trips.adjust-actuals','success');}
        } elseif ($action==='edit' && in_array($status,['new','confirmed'],true)) {
            $notes=pricing_text($input['internal_remarks'] ?? null);
            $pickup=pricing_text($input['pickup_address'] ?? null);
            $drop=pricing_text($input['drop_address'] ?? null);
            if ($pickup==='' || ($booking['service']!=='hourly' && $drop==='') || mb_strlen($pickup,'UTF-8')>400 || mb_strlen($drop,'UTF-8')>400 || mb_strlen($notes,'UTF-8')>4000) {
                throw new DomainException('Provide valid address and remarks fields.');
            }
            $db->prepare('UPDATE bookings SET internal_remarks=?,pickup_address=?,drop_address=? WHERE id=?')->execute([$notes ?: null,$pickup,$drop ?: null,$id]);
        } else {
            throw new DomainException('This operation is not allowed in the current booking state.');
        }
        if ($next!==$status) {
            $db->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$next,$id]);
            booking_history_add($db,$id,$actor,$status,$next,$reason ?: null);
        }
        cab_record_activity($db,$actor,'bookings.'.$action,'success');
        $db->commit();
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function booking_reprice(PDO $db,int $id,int $actor,string $accepted,string $reason,string $currency,?string $reschedule=null,?string $return=null): array
{
    $db->beginTransaction();
    try {
        $record=booking_detail($db,$id,true);
        if (!$record || !in_array($record['status'],['new','confirmed'],true) || trip_active($db,$id)) {
            throw new DomainException('Release any assignment before repricing or rescheduling an unstarted booking.');
        }
        if ($reason==='' || mb_strlen($reason,'UTF-8')>400) {throw new DomainException('Provide a reason of up to 400 characters.');}
        $snapshot=booking_snapshot_latest($db,$id);
        $quote=json_decode($snapshot['quote_input'],true,512,JSON_THROW_ON_ERROR);
        if ($reschedule!==null) {
            $quote['pickup_at']=$reschedule;
            if ($record['service']==='round-trip') {
                if ($return===null || $return==='') {throw new DomainException('Enter a revised round-trip return time.');}
                $quote['return_at']=$return;
            }
        }
        $trip=pricing_context($db,$quote,cab_business_timezone());
        if ($trip['start']->getTimestamp()<=time()) {throw new DomainException('Select a future pickup time.');}
        $estimate=booking_estimate($db,$quote,$currency);
        $fingerprint=booking_fare_fingerprint($estimate);
        if ($accepted==='' || !hash_equals($fingerprint,$accepted)) {
            $db->rollBack();
            return ['previous'=>$snapshot['payable'],'estimate'=>$estimate,'accepted'=>$fingerprint];
        }
        booking_redeem($db,$id,$estimate['discount']['id'] ?? null,$estimate['pickup_date']);
        booking_snapshot($db,$id,$quote,$estimate,$actor,'reprice',$reason);
        if ($reschedule!==null) {
            $end=$trip['minutes']===null ? null : gmdate('Y-m-d H:i:s',$trip['start']->getTimestamp()+60*$trip['minutes']);
            $returnUtc=$trip['end'] ? $trip['end']->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s') : null;
            $db->prepare('UPDATE bookings SET starts_at=?,return_at=?,quoted_end_at=? WHERE id=?')->execute([crm_utc($reschedule),$returnUtc,$returnUtc ?? $end,$id]);
            $scheduleReason='Rescheduled from '.crm_local($record['starts_at']).' to '.crm_local(crm_utc($reschedule)).' · '.$reason;
            booking_history_add($db,$id,$actor,$record['status'],$record['status'],mb_substr($scheduleReason,0,400,'UTF-8'));
        }
        cab_record_activity($db,$actor,'bookings.all-bookings.reprice','success');
        $db->commit();
        return [];
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function trip_assignment_history(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT t.*,v.registration,d.name AS driver FROM trip_assignments t
                     JOIN vehicles v ON v.id=t.vehicle_id JOIN drivers d ON d.id=t.driver_id WHERE t.booking_id=? ORDER BY t.id DESC');
    $q->execute([$id]);
    return $q->fetchAll();
}

function trip_operational_options(PDO $db,array $booking): array
{
    $q=$db->prepare("SELECT id,CONCAT(name,' · ',registration) AS label FROM vehicles
                     WHERE category_id=? AND seats>=? AND luggage>=? AND status='active' AND availability='available' ORDER BY name");
    $q->execute([$booking['category_id'],$booking['passengers'],$booking['luggage']]);
    return [
        'vehicles'=>$q->fetchAll(),
        'drivers'=>$db->query("SELECT id,name AS label FROM drivers WHERE status='active' AND availability='available' ORDER BY name")->fetchAll(),
    ];
}

function trip_actual_record(PDO $db,int $id): ?array
{
    $q=$db->prepare('SELECT * FROM trip_actuals WHERE booking_id=?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}
