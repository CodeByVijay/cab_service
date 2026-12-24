<?php

function trip_active(PDO $db,int $booking): ?array
{
    $q=$db->prepare('SELECT t.*,v.name AS vehicle,d.name AS driver FROM trip_assignments t
        LEFT JOIN vehicles v ON v.id=t.vehicle_id JOIN drivers d ON d.id=t.driver_id WHERE t.booking_id=? AND t.active_slot=1');
    $q->execute([$booking]);
    return $q->fetch() ?: null;
}

function trip_close(PDO $db,int $id,int $actor,string $status,string $reason): void
{
    $db->prepare('UPDATE trip_assignments SET active_slot=NULL,status=?,closed_by=?,closed_at=UTC_TIMESTAMP(),closing_reason=? WHERE id=?')
        ->execute([$status,$actor,$reason,$id]);
}

function trip_ready(PDO $db,array $booking,?int $vehicle,int $driver,string $start,string $end,bool $starting=false): void
{
    $driverOnly=$booking['service']==='driver-only';
    $v=null;
    if ($vehicle) {
        $q=$db->prepare('SELECT category_id,status,availability,seats,luggage,vendor_id FROM vehicles WHERE id=? FOR UPDATE');
        $q->execute([$vehicle]); $v=$q->fetch();
    }
    $q=$db->prepare('SELECT status,availability,licence_expiry FROM drivers WHERE id=? FOR UPDATE');
    $q->execute([$driver]); $d=$q->fetch();
    if (!$d || $d['status']!=='active' || $d['availability']!=='available' || ($driverOnly && $vehicle)
        || (!$driverOnly && (!$v || (int)$v['category_id']!==(int)$booking['category_id']
            || (int)$v['seats']<(int)$booking['passengers'] || (int)$v['luggage']<(int)$booking['luggage']
            || $v['status']!=='active' || $v['availability']!=='available'))) {
        throw new DomainException('Select available resources that meet the agreed service and capacity.');
    }
    if ($vehicle && !empty($v['vendor_id'])) {
        require_once __DIR__.'/vendors.php';
        $vendor=vendor_row($db,(int)$v['vendor_id'],true);
        if (!$vendor || $vendor['status']!=='active') {throw new DomainException('The attached vehicle vendor is inactive.');}
    }
    $first=crm_local($start,'Y-m-d');
    $last=crm_local($end,'Y-m-d');
    $docs=[['driver_documents','driver_id',$driver,'licence']];
    if ($vehicle) {
        $docs[]=['vehicle_documents','vehicle_id',$vehicle,'rc'];
        $docs[]=['vehicle_documents','vehicle_id',$vehicle,'insurance'];
        if (!empty(cab_database_config()['booking_require_permit'])) {$docs[]=['vehicle_documents','vehicle_id',$vehicle,'permit'];}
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

function trip_actual_values(array $input,array $actual,array $snapshot,bool $manualAllowed,array $expenses=[]): array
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
    $carried=pricing_decimal($actual['carried_km'] ?? '0');
    $segment=empty($actual['vehicle_changes']) ? $actual['odometer_start'] : $actual['segment_odometer'];
    if ($segment!==null) {
        if ($odometer===null || $odometer<pricing_decimal($segment)) {
            throw new DomainException('Ending odometer must be at least the starting odometer for the current vehicle.');
        }
        $km=$carried+$odometer-pricing_decimal($segment);
        if ($distanceRaw!=='' && pricing_decimal($distanceRaw)!==$km) {
            throw new DomainException('Actual kilometres must agree with the odometer readings and previous segments.');
        }
    } else {
        if ($distanceRaw==='') {throw new DomainException('Enter actual travelled kilometres.');}
        $km=pricing_decimal($distanceRaw);
        if ($km<$carried) {throw new DomainException('Include all kilometres from previous vehicles.');}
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
    $actualBillableKm=$km+pricing_decimal($estimate['operating_km'] ?? '0');
    $extraDays=null;
    $nights=null;
    if (!empty($estimate['day_basis']) && array_key_exists('expense_responsibility',$estimate)) {
        $from=new DateTimeImmutable($actual['started_at'].' UTC');
        $to=new DateTimeImmutable($ended.' UTC');
        $zone=cab_business_timezone();
        $nights=$from->setTimezone($zone)->setTime(0,0)->diff($to->setTimezone($zone)->setTime(0,0))->days;
        $extraDays=$estimate['day_basis']==='calendar' ? $nights+1 : intdiv($seconds+86399,86400);
        if ($extraDays>(int)$estimate['trip_days']) {
            $actualBillableKm=max($actualBillableKm,$extraDays*pricing_decimal($rates['min_daily_km'] ?? '0'));
        }
    }
    $usage=[
        'extra-km'=>['extra_km_rate','per-km',max(0,$actualBillableKm-$included),100],
        'extra-hours'=>['extra_hour_rate','per-hour',max(0,$minutes-(int)$estimate['included_minutes']),60],
        'waiting'=>['waiting_hour_rate','per-hour',max(0,$waiting-(int)($rates['free_wait_minutes'] ?? 0)),60],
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
            $lines[$code]=pricing_round(pricing_decimal($rates['km_rate']),max(0,$actualBillableKm-max($planned,$included)),100);
        }
    }
    foreach (['toll'=>$toll,'parking'=>$parking] as $code=>$actualCost) {
        if (!isset($estimate['expense_responsibility'][$code])
            && ($separate[$code]['treatment'] ?? '')==='after-trip' && ($separate[$code]['calculation'] ?? '')==='actual') {
            $lines[$code]=$actualCost;
        }
    }
    if ($extraDays!==null) {
        foreach (['driver-allowance'=>['daily_allowance',$extraDays,'driver-allowance'],'overnight'=>['overnight_rate',$nights,'night-halt']] as $code=>[$rate,$count,$expenseCode]) {
            if (!isset($estimate['expense_responsibility'][$expenseCode]) && !empty($rates[$rate])) {
                $cost=pricing_round(pricing_decimal($rates[$rate]),$count,1);
                $extra=max(0,$cost-pricing_decimal($applied[$code]['amount'] ?? '0'));
                if ($extra) {$lines[$code]=$extra;}
            }
        }
    }
    foreach ($expenses as $expense) {
        if ($expense['payer']!=='operator') {continue;}
        if ($expense['status']==='pending') {throw new DomainException('Approve or reject each operator expense before completion.');}
        if ($expense['status']==='approved' && empty($expense['reversed_at'])) {
            $code=$expense['expense_code'];
            if (!empty($expense['funding']) && ($estimate['expense_responsibility'][$code]['treatment'] ?? '')!=='actual') {
                continue;
            }
            $lines[$code]=($lines[$code] ?? 0)+billing_minor($expense['approved_amount'] ?? $expense['amount']);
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

function trip_check_confirmation_resources(PDO $db,array $booking,array $resources): void
{
    $end=$resources['end'];
    if (!$resources['driver'] || $end<=$booking['starts_at'] || $booking['starts_at']<=gmdate('Y-m-d H:i:s')
        || ($booking['quoted_end_at']!==null && $end<$booking['quoted_end_at'])) {
        throw new DomainException('Choose available resources and a valid trip end for late confirmation.');
    }
    trip_ready($db,$booking,$resources['vehicle'],$resources['driver'],$booking['starts_at'],$end);
}

function trip_manage(PDO $db,int $id,string $action,array $input,int $actor,bool $manualAllowed): void
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        require_once __DIR__.'/corporate.php';
        corporate_lock_booking($db,$id);
        $booking=booking_detail($db,$id,true);
        if (!$booking) {throw new DomainException('Booking not found.');}
        $status=$booking['status'];
        $assignment=trip_active($db,$id);
        $next=$status;
        $reason=pricing_text($input['reason'] ?? null);
        if (mb_strlen($reason,'UTF-8')>400) {throw new DomainException('Reason is too long.');}
        if (in_array($action,['waive-advance','review-late'],true) && $status==='new') {
            $availability=null;
            if ($action==='review-late') {
                $advance=booking_advance_state($db,$booking);
                if (!$advance['required'] || !$advance['expired']) {
                    throw new DomainException('This booking has no expired advance to review.');
                }
                $availability=['vehicle'=>pricing_id($input['vehicle_id'] ?? null),'driver'=>pricing_id($input['driver_id'] ?? null),
                    'end'=>crm_utc(pricing_text($input['ends_at'] ?? null))];
                trip_check_confirmation_resources($db,$booking,$availability);
            }
            booking_advance_override($db,$booking,$action==='waive-advance' ? 'waive' : 'late',$reason,$actor,$availability);
        } elseif ($action==='decline-cancellation') {
            booking_decline_cancellation($db,$booking,$reason,$actor);
        } elseif ($action==='confirm' && $status==='new') {
            corporate_confirm($db,$booking,$input,$actor);
            booking_advance_confirm($db,$booking);
            if ($booking['service']==='round-trip' && empty($booking['return_at'])) {
                throw new DomainException('Obtain acceptance of the return schedule before confirming an open-return trip.');
            }
            if (!empty($booking['group_code'])) {
                throw new DomainException('Confirm the entire linked booking group.');
            }
            if ($booking['starts_at']<=gmdate('Y-m-d H:i:s')) {
                throw new DomainException('Use an accepted revision for a pickup time that has passed.');
            }
            $next='confirmed';
        } elseif (in_array($action,['cancel','customer-cancel','no-show'],true) && in_array($status,['new','confirmed','ongoing'],true)) {
            if ($reason==='') {throw new DomainException('Provide a cancellation reason.');}
            if ($action==='no-show' && ($status==='ongoing' || $booking['starts_at']>gmdate('Y-m-d H:i:s'))) {
                throw new DomainException('Record a no-show after pickup was due on an unstarted trip.');
            }
            if ($action!=='cancel') {$reason=($action==='no-show' ? 'Customer no-show: ' : 'Customer cancellation: ').$reason;}
            $reason=mb_substr($reason,0,400,'UTF-8');
            booking_cancellation_record($db,$booking,$action,$reason,($input['waive_cancellation'] ?? '')==='1',$actor);
            $next='cancelled';
            if ($assignment) {trip_close($db,(int)$assignment['id'],$actor,'cancelled',$reason);}
            if ($status!=='ongoing') {booking_redeem($db,$id,null,'');}
        } elseif (in_array($action,['assign','reassign'],true) && $status==='confirmed'
            && ($action==='assign' ? !$assignment : (bool)$assignment)) {
            $vehicle=pricing_id($input['vehicle_id'] ?? null);
            $driver=pricing_id($input['driver_id'] ?? null);
            $start=crm_utc(pricing_text($input['starts_at'] ?? null));
            $end=crm_utc(pricing_text($input['ends_at'] ?? null));
            if (($booking['service']!=='driver-only' && !$vehicle) || !$driver || $end<=$start || $start!==$booking['starts_at'] || strtotime($end.' UTC')<=time()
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
            require_once __DIR__.'/vendor-commercials.php';
            vendor_assignment_snapshot($db,(int)$db->lastInsertId(),$actor,$input);
        } elseif (in_array($action,['replace','extend','delay'],true) && $assignment
            && in_array($status,['confirmed','ongoing'],true)) {
            if ($reason==='') {throw new DomainException('Provide a reason for this dispatch change.');}
            $vehicle=$action==='replace' ? pricing_id($input['vehicle_id'] ?? null) : ($assignment['vehicle_id'] ? (int)$assignment['vehicle_id'] : null);
            $driver=$action==='replace' ? pricing_id($input['driver_id'] ?? null) : (int)$assignment['driver_id'];
            $start=$action==='delay' ? crm_utc(pricing_text($input['starts_at'] ?? null)) : $assignment['starts_at'];
            $end=crm_utc(pricing_text($input['ends_at'] ?? null));
            if (($booking['service']!=='driver-only' && !$vehicle) || !$driver || $end<=$start || $end<=gmdate('Y-m-d H:i:s')
                || $action==='extend' && $end<=$assignment['ends_at']
                || $action==='delay' && ($status!=='confirmed' || $start<$assignment['starts_at'])
) {
                throw new DomainException('Check the dispatch times and selected resources.');
            }
            $selection=$booking;
            if ($action==='replace' && $vehicle && ($input['free_upgrade'] ?? '')==='1') {
                if (!cab_admin_can($db,$actor,'bookings.ongoing-trips.upgrade')) {throw new DomainException('Free upgrade permission is required.');}
                $query=$db->prepare('SELECT category_id FROM vehicles WHERE id=?');
                $query->execute([$vehicle]);
                $selection['category_id']=$query->fetchColumn();
                $reason=mb_substr('Free upgrade: '.$reason,0,400,'UTF-8');
            }
            trip_ready($db,$selection,$vehicle,$driver,$start,$end,$status==='ongoing');
            if ($action==='replace' && $status==='ongoing' && $vehicle && (int)$assignment['vehicle_id']!==$vehicle) {
                $segment=pricing_decimal($input['replacement_km'] ?? null);
                $odometer=pricing_text($input['replacement_odometer'] ?? null);
                $db->prepare('UPDATE trip_actuals SET carried_km=carried_km+?,segment_odometer=?,vehicle_changes=vehicle_changes+1 WHERE booking_id=?')
                    ->execute([pricing_money($segment),$odometer==='' ? null : pricing_money(pricing_decimal($odometer)),$id]);
                $reason=mb_substr('Vehicle handover · '.pricing_money($segment).' km · '.$reason,0,400,'UTF-8');
            }
            trip_close($db,(int)$assignment['id'],$actor,$action==='extend' ? 'extended' : 'reassigned',$reason);
            $db->prepare("INSERT INTO trip_assignments(booking_id,vehicle_id,driver_id,assigned_by,starts_at,ends_at,status,active_slot,remarks)
                VALUES(?,?,?,?,?,?,?,1,?)")->execute([$id,$vehicle,$driver,$actor,$start,$end,$status==='ongoing' ? 'ongoing' : 'reserved',$reason]);
            require_once __DIR__.'/vendor-commercials.php';
            vendor_assignment_snapshot($db,(int)$db->lastInsertId(),$actor,$input);
            if ($action==='delay') {
                booking_history_add($db,$id,$actor,$status,$status,'Dispatch delay: '.mb_substr($reason,0,380,'UTF-8'));
            }
        } elseif ($action==='release' && $status==='confirmed' && $assignment) {
            if ($reason==='') {throw new DomainException('Provide a release reason.');}
            trip_close($db,(int)$assignment['id'],$actor,'released',$reason);
        } elseif ($action==='start' && $status==='confirmed' && $assignment) {
            $start=crm_utc(pricing_text($input['started_at'] ?? null));
            if (strtotime($start.' UTC')>time() || $start>=$assignment['ends_at'] || $start<$assignment['starts_at']) {
                throw new DomainException('Use an actual start within the assignment window and no later than now.');
            }
            trip_ready($db,$booking,$assignment['vehicle_id'] ? (int)$assignment['vehicle_id'] : null,(int)$assignment['driver_id'],$assignment['starts_at'],$assignment['ends_at'],true);
            $odo=pricing_text($input['odometer_start'] ?? null);
            $db->prepare('INSERT INTO trip_actuals(booking_id,assignment_id,started_at,odometer_start,started_by) VALUES(?,?,?,?,?)')
                ->execute([$id,$assignment['id'],$start,$odo===''?null:pricing_money(pricing_decimal($odo)),$actor]);
            $db->prepare("UPDATE trip_assignments SET status='ongoing' WHERE id=?")->execute([$assignment['id']]);
            $next='ongoing';
        } elseif ($action==='complete' && $status==='ongoing' && $assignment) {
            $q=$db->prepare('SELECT * FROM trip_actuals WHERE booking_id=? FOR UPDATE');
            $q->execute([$id]); $actual=$q->fetch();
            if (!$actual) {throw new DomainException('Trip start record is missing.');}
            $snapshot=booking_snapshot_latest($db,$id);
            $estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
            $expenses=[];
            if (!empty($estimate['expense_responsibility'])) {
                require_once __DIR__.'/trip-expenses.php';
                $expenses=trip_expense_rows($db,$id);
            }
            if ($booking['service']==='driver-only' && pricing_text($input['actual_km'] ?? null)==='') {$input['actual_km']='0';}
            $data=trip_actual_values($input,$actual,$snapshot,$manualAllowed,$expenses);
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
            if ($pickup!==$booking['pickup_address'] || ($drop ?: null)!==$booking['drop_address']) {
                throw new DomainException('Use a revised quotation to obtain customer acceptance of changed addresses.');
            }
            $db->prepare('UPDATE bookings SET internal_remarks=? WHERE id=?')->execute([$notes ?: null,$id]);
        } else {
            throw new DomainException('This operation is not allowed in the current booking state.');
        }
        if ($next!==$status) {
            $db->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$next,$id]);
            booking_history_add($db,$id,$actor,$status,$next,$reason ?: null);
        }
        cab_record_activity($db,$actor,'bookings.'.$action,'success');
        $db->commit();
        require_once __DIR__ . '/../notification-delivery.php';
        $tripEventMap = [
            'confirm'  => 'booking.confirmed',
            'assign'   => 'driver.assigned',
            'reassign' => 'driver.assigned',
            'start'    => 'trip.started',
            'complete' => 'trip.completed',
            'cancel'   => 'booking.cancelled',
        ];
        if (isset($tripEventMap[$action])) {
            $tOverrides = ['dedupe_suffix' => $action . ':' . $next];
            if ($action === 'cancel' && $reason !== '') {
                $tOverrides['variables'] = ['cancellation_reason' => $reason];
            }
            if ($action === 'confirm') {
                $tOverrides['document'] = ['type' => 'confirmation', 'id' => $id, 'booking_id' => $id];
            }
            notif_queue_event_safe($db, $tripEventMap[$action], notif_booking_context($db, $id, $tOverrides));
        }
        if ($action==='complete' && $next==='completed') {
            require_once __DIR__.'/invoices.php';
            invoice_auto_issue($db,$id,$actor);
        }
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function booking_reprice(PDO $db,int $id,int $actor,string $accepted,string $reason,string $currency,?string $reschedule=null,?string $return=null): array
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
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
        $estimate['financial_terms']=booking_policy_preview($db,$quote,$estimate,(int)$record['customer_id']);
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
        require_once __DIR__ . '/../notification-delivery.php';
        $revOverrides = [
            'dedupe_suffix' => 'reprice:' . ($reschedule !== null ? $reschedule : 'fare') . ':' . substr(hash('sha256', $reason . '|' . ($estimate['payable'] ?? '')), 0, 12),
            'variables' => [
                'revision_reason' => $reason,
                'agreed_fare' => $currency . ' ' . (string) ($estimate['payable'] ?? ''),
            ],
        ];
        notif_queue_event_safe($db, 'booking.revised', notif_booking_context($db, $id, $revOverrides));
        return [];
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function trip_assignment_history(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT t.*,v.registration,d.name AS driver FROM trip_assignments t
                     LEFT JOIN vehicles v ON v.id=t.vehicle_id JOIN drivers d ON d.id=t.driver_id WHERE t.booking_id=? ORDER BY t.id DESC');
    $q->execute([$id]);
    return $q->fetchAll();
}

function trip_operational_options(PDO $db,array $booking,bool $upgrades=false): array
{
    $q=$db->prepare("SELECT id,category_id,CONCAT(name,' · ',registration) AS label FROM vehicles
                     WHERE (category_id=? OR ?=1) AND seats>=? AND luggage>=? AND status='active' AND availability='available' ORDER BY name");
    $q->execute([$booking['category_id'],$upgrades && $booking['service']!=='driver-only' ? 1 : 0,$booking['passengers'],$booking['luggage']]);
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

function trip_group_confirm(PDO $db,string $group,int $actor,array $input=[]): int
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        require_once __DIR__.'/corporate.php';
        $query=$db->prepare('SELECT id FROM bookings WHERE group_code=? ORDER BY customer_id,id');$query->execute([$group]);
        foreach ($query->fetchAll() as $item) {corporate_lock_booking($db,(int)$item['id']);}
        $query=$db->prepare('SELECT * FROM bookings WHERE group_code=? ORDER BY id FOR UPDATE');
        $query->execute([$group]);
        $rows=$query->fetchAll();
        if (count($rows)<2) {throw new DomainException('The booking group was not found.');}
        foreach ($rows as $row) {
            if ($row['status']!=='new' || $row['starts_at']<=gmdate('Y-m-d H:i:s') ||
                $row['service']==='round-trip' && !$row['return_at']) {
                throw new DomainException('The linked bookings no longer share a confirmable outcome. Review the group before confirming.');
            }
            corporate_confirm($db,$row,$input,$actor);
            booking_advance_confirm($db,$row);
            $db->prepare("UPDATE bookings SET status='confirmed' WHERE id=?")->execute([$row['id']]);
        }
        $query=$db->prepare("UPDATE bookings SET status='confirmed' WHERE id=? AND status='new'");
        foreach ($rows as $row) {
            $query->execute([$row['id']]);
            booking_history_add($db,(int)$row['id'],$actor,'new','confirmed','All linked trips confirmed together.');
        }
        cab_record_activity($db,$actor,'bookings.group.confirm.'.$group,'success');
        $db->commit();
        return count($rows);
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}
