<?php

require_once __DIR__.'/../auth.php';
require_once __DIR__.'/billing.php';
require_once __DIR__.'/corporate.php';
require_once __DIR__.'/../special-trips.php';

function quotation_row(PDO $db,int $id,bool $lock=false): ?array
{
    $query = $db->prepare('SELECT * FROM quotations WHERE id=?'.($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function quotation_list(PDO $db,string $search,string $status,int $page,int $size): array
{
    $source = " FROM (SELECT q.id,q.reference,q.standard_fare,q.offered_fare,q.currency,q.valid_until,q.updated_at,c.name,
        CASE WHEN q.status='issued' AND q.valid_until<=UTC_TIMESTAMP() THEN 'expired' ELSE q.status END display_status
        FROM quotations q JOIN customers c ON c.id=q.customer_id) offers";
    $conditions = [];
    $params = [];
    if ($search!=='') {
        $conditions[] = '(reference LIKE ? OR name LIKE ?)';
        array_push($params,'%'.$search.'%','%'.$search.'%');
    }
    if (in_array($status,['draft','issued','accepted','rejected','expired','withdrawn','superseded','converted'],true)) {
        $conditions[] = 'display_status=?';
        $params[] = $status;
    }
    if ($conditions) {$source .= ' WHERE '.implode(' AND ',$conditions);}
    $query = $db->prepare('SELECT COUNT(*)'.$source);
    $query->execute($params);
    $count = (int)$query->fetchColumn();
    $page = min(max(1,(int)ceil($count/$size)),max(1,$page));
    $offset = ($page-1)*$size;
    $query = $db->prepare('SELECT *'.$source." ORDER BY updated_at DESC,id DESC LIMIT $size OFFSET $offset");
    $query->execute($params);
    return ['rows'=>$query->fetchAll(),'count'=>$count,'page'=>$page];
}

function quotation_input(PDO $db,array $input,string $currency,int $actor): array
{
    $customerId = pricing_id($input['customer_id'] ?? null);
    $sourceBookingId = pricing_id($input['source_booking_id'] ?? null);
    $enquiryId = pricing_id($input['enquiry_id'] ?? null);
    if (!$customerId || ($sourceBookingId && $enquiryId)) {
        throw new DomainException('Select a customer and at most one linked enquiry or booking.');
    }
    $customer = booking_customer_active($db,$customerId);
    $sourceSnapshotId = null;
    if ($sourceBookingId) {
        if (!cab_admin_can($db,$actor,'bookings.all-bookings.view')) {throw new DomainException('Booking access is required.');}
        $booking = booking_detail($db,$sourceBookingId);
        if (!$booking || (int)$booking['customer_id']!==$customerId || !in_array($booking['status'],['new','confirmed'],true)) {
            throw new DomainException('Select an open booking belonging to this customer.');
        }
        $sourceSnapshotId = (int)booking_snapshot_latest($db,$sourceBookingId)['id'];
    } elseif ($enquiryId) {
        if (!cab_admin_can($db,$actor,'crm.enquiries-leads.view')) {throw new DomainException('Enquiry access is required.');}
        $lead = booking_enquiry($db,$enquiryId);
        if (!$lead || (int)$lead['customer_id']!==$customerId || in_array($lead['status'],['converted','lost'],true)) {
            throw new DomainException('Select an open enquiry belonging to this customer.');
        }
    }
    $quote = booking_quote_input($db,$input,true);
    $special=special_trip_plan($db,$input,$quote);
    $overrides=[];
    foreach ($input as $key=>$value) {
        if (strpos($key,'expense_')===0 && substr($key,-7)!=='_amount' && $value!=='') {
            $overrides[substr($key,8)]=$value;
        }
    }
    if ($overrides) {
        if (!cab_admin_can($db,$actor,'bookings.quotations.expense-override')) {
            throw new DomainException('Expense override permission is required.');
        }
        require_once __DIR__.'/expense-rules.php';
        $types=array_column(expense_types($db),null,'code');
        foreach ($overrides as $code=>$treatment) {
            $type=$types[$code] ?? null;
            if (!$type || !$type['active'] || !in_array($treatment,json_decode($type['treatments'],true,512,JSON_THROW_ON_ERROR),true)) {
                throw new DomainException('Select a supported expense responsibility.');
            }
            $amount=$treatment==='fixed' ? pricing_decimal($input['expense_'.$code.'_amount'] ?? null) : null;
            if ($amount===0) {throw new DomainException('Enter a positive fixed expense amount.');}
            $quote['expense_overrides'][$code]=['code'=>$code,'name'=>$type['name'],'treatment'=>$treatment,
                'amount'=>$amount===null ? null : pricing_money($amount)];
        }
    }

    $trip = pricing_context($db,$quote,cab_business_timezone());
    if ($trip['start']->getTimestamp()<=time()) {
        throw new DomainException('Select a future pickup time.');
    }
    $category = $trip['service']==='driver-only' ? null : pricing_active_master($db,'vehicle_categories',$trip['category_id']);
    $contact = booking_contact([
        'name'=>pricing_text($input['passenger_name'] ?? null) ?: $customer['name'],
        'mobile'=>pricing_text($input['passenger_mobile'] ?? null) ?: $customer['mobile'],
        'email'=>pricing_text($input['passenger_email'] ?? null) ?: $customer['email'],
        'pickup_address'=>$input['pickup_address'] ?? '', 'drop_address'=>$input['drop_address'] ?? '',
        'passengers'=>$category ? ($input['passengers'] ?? '') : '1', 'luggage'=>$input['luggage'] ?? '',
        'flight'=>$input['flight'] ?? '', 'requirements'=>$input['requirements'] ?? '', 'terms'=>'1',
    ],$quote);
    if (!$category) {$contact['passengers']=0;$contact['luggage']=0;}
    if ($category && ($contact['passengers']>(int)$category['seats'] || $contact['luggage']>(int)$category['luggage'])) {
        throw new DomainException('Select a vehicle category with enough capacity for the trip.');
    }
    $validUntil = crm_utc(billing_text($input['valid_until'] ?? null,25,true));
    if ($validUntil<=gmdate('Y-m-d H:i:s') ||
        $validUntil>$trip['start']->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')) {
        throw new DomainException('Set validity after the current time and no later than pickup.');
    }
    $estimate = $category && !(($special['type'] ?? '')==='open-return' && !$trip['end'])
        ? pricing_calculate($db,$quote,$currency) : ['available'=>false];
    $hasStandard=!empty($estimate['available']);
    $offeredInput=pricing_text($input['offered_fare'] ?? null);
    if (!$hasStandard && (!$special || $offeredInput==='' || pricing_decimal($offeredInput)===0)) {
        throw new DomainException($estimate['reason'] ?? 'Enter an authorized per-trip fare for this special service.');
    }
    $standard=$hasStandard ? billing_minor($estimate['payable']) : 0;
    $offered=$offeredInput==='' ? $standard : pricing_decimal($offeredInput);
    if (!$hasStandard) {
        $estimate=['rule'=>['id'=>null,'name'=>'Agreed special trip','service'=>$trip['service'],'method'=>'fixed'],
            'pickup_date'=>$trip['date'],'currency'=>$currency,'base_fare'=>pricing_money($offered),'subtotal'=>pricing_money($offered),
            'payable'=>pricing_money($offered),'discount'=>null,'charges'=>[],'separate_charges'=>[],'warnings'=>[],
            'included_minutes'=>$trip['minutes'] ?? 0,'included_hours'=>pricing_money(pricing_round(100,$trip['minutes'] ?? 0,60)),'included_km'=>'0.00','billable_km'=>null,'distance_km'=>null,
            'agreed_rates'=>['method'=>'fixed']];
        foreach ($quote['expense_overrides'] ?? [] as $code=>$expense) {
            if ($expense['treatment']==='fixed') {
                $fixed=pricing_decimal($expense['amount']);
                if ($fixed>pricing_decimal($estimate['base_fare'])) {throw new DomainException('The agreed total must cover its fixed expenses.');}
                $estimate['base_fare']=pricing_money(pricing_decimal($estimate['base_fare'])-$fixed);
                $estimate['charges'][]=['code'=>$code,'name'=>$expense['name'],'treatment'=>'estimate','calculation'=>'fixed','amount'=>$expense['amount']];
            }
        }
        $estimate['expense_responsibility']=$quote['expense_overrides'] ?? [];
    }
    if ($special && (count($special['dates'])*$special['vehicle_count']>1) && (!empty($estimate['discount']) || !empty($quote['coupon']))) {
        throw new DomainException('Use a negotiated per-trip amount without coupons for a grouped or recurring offer.');
    }
    $advanceInput = pricing_text($input['advance'] ?? null);
    $advance = $advanceInput==='' ? null : billing_minor($advanceInput);
    $feeInput = pricing_text($input['cancellation_fee'] ?? null);
    $fee = $feeInput==='' ? null : billing_minor($feeInput);
    $reason = billing_text($input['internal_reason'] ?? null,400,$offered!==$standard);
    if ($offered!==$standard && !cab_admin_can($db,$actor,'bookings.quotations.negotiate')
        || $offered<$standard && !cab_admin_can($db,$actor,'bookings.quotations.discount')) {
        throw new DomainException('Negotiated pricing or discount permission is required.');
    }
    if ($advance!==null && ($advance>$offered || !cab_admin_can($db,$actor,'bookings.quotations.advance'))) {
        throw new DomainException('The advance must be authorized and within the offered fare.');
    }
    if ($fee!==null && ($fee>$offered || !cab_admin_can($db,$actor,'bookings.all-bookings.waive-cancellation'))) {
        throw new DomainException('Booking-specific cancellation terms require waiver permission and a charge within the offered fare.');
    }
    $policyEstimate = $estimate;
    $policyEstimate['payable'] = pricing_money($offered);
    $policyEstimate['quotation']['special'] = $special;
    $financialTerms = booking_policy_preview($db,$quote,$policyEstimate,$customerId,$advance,$fee);
    foreach ($special['dates'] ?? [] as $date) {
        $policyEstimate['pickup_date'] = $date;
        if ($financialTerms!==booking_policy_preview($db,$quote,$policyEstimate,$customerId,$advance,$fee)) {
            throw new DomainException('The grouped trip dates cross different payment policies. Issue separate offers for those dates.');
        }
    }
    $terms = billing_text($input['terms_text'] ?? null,3000,true);
    $stops = preg_split('/\R/u',billing_text($input['stops'] ?? null,1200),-1,PREG_SPLIT_NO_EMPTY);
    if (count($stops)>12) {throw new DomainException('Enter up to twelve itinerary stops.');}
    $corporateBilling=null;
    if ($customer['customer_type']==='corporate') {
        $values=corporate_booking_values($db,$customer,[]);$corporateBilling=json_decode($values['corporate_snapshot'],true);
        if (!empty($booking['corporate_snapshot'])) {$corporateBilling=json_decode($booking['corporate_snapshot'],true);}
    }
    $labels = [
        'pickup'=>$contact['pickup_address'],'drop'=>$contact['drop_address'],
        'vehicle'=>$category['name'] ?? 'Driver only','service'=>booking_modes(true)[$trip['service']],
    ];
    return [
        'customer_id'=>$customerId,'enquiry_id'=>$enquiryId,'source_booking_id'=>$sourceBookingId,
        'fare_rule_id'=>$estimate['rule']['id'],'currency'=>$estimate['currency'],
        'standard_fare'=>pricing_money($standard),'offered_fare'=>pricing_money($offered),'advance'=>pricing_money($financialTerms['advance']['required']),
        'valid_until'=>$validUntil,'internal_reason'=>$reason ?: null,
        'details'=>json_encode(['quote'=>$quote,'estimate'=>$estimate,'contact'=>$contact,'labels'=>$labels,
            'terms'=>$terms,'financial_terms'=>$financialTerms,'advance_input'=>$advanceInput,'cancellation_fee'=>$feeInput,
            'corporate_billing'=>$corporateBilling,'stops'=>array_map('trim',$stops),'source_snapshot_id'=>$sourceSnapshotId,'special'=>$special,'has_standard'=>$hasStandard],JSON_THROW_ON_ERROR),
    ];
}

function quotation_save(PDO $db,?int $id,int $revision,array $input,string $currency,int $actor): int
{
    $db->beginTransaction();
    try {
        $current = $id ? quotation_row($db,$id,true) : null;
        if ($id && (!$current || $current['status']!=='draft' || (int)$current['revision']!==$revision)) {
            throw new DomainException('This draft has changed. Reload it before saving.');
        }
        $data = quotation_input($db,$input,$currency,$actor);
        if ($id) {
            $columns = implode('=?,',array_keys($data)).'=?';
            $query = $db->prepare("UPDATE quotations SET $columns,updated_by=?,revision=revision+1 WHERE id=?");
            $query->execute(array_merge(array_values($data),[$actor,$id]));
        } else {
            $data += ['reference'=>'QU-'.strtoupper(bin2hex(random_bytes(12))),'created_by'=>$actor,'updated_by'=>$actor];
            $columns = implode(',',array_keys($data));
            $values = implode(',',array_fill(0,count($data),'?'));
            $query = $db->prepare("INSERT INTO quotations($columns) VALUES($values)");
            $query->execute(array_values($data));
            $id = (int)$db->lastInsertId();
        }
        cab_record_activity($db,$actor,'bookings.quotations.draft.'.$id,'success');
        $db->commit();
        return $id;
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function quotation_revise(PDO $db,int $id,int $revision,int $actor): int
{
    $db->beginTransaction();
    try {
        $row = quotation_row($db,$id,true);
        if (!$row || !in_array($row['status'],['issued','withdrawn','rejected'],true) || (int)$row['revision']!==$revision) {
            throw new DomainException('This quotation cannot be revised in its current state.');
        }
        $query = $db->prepare('SELECT id FROM quotations WHERE previous_id=?');
        $query->execute([$id]);
        if ($existing = $query->fetchColumn()) {
            $db->commit();
            return (int)$existing;
        }
        $reference = 'QU-'.strtoupper(bin2hex(random_bytes(12)));
        $query = $db->prepare("INSERT INTO quotations(reference,customer_id,enquiry_id,source_booking_id,previous_id,
            fare_rule_id,currency,standard_fare,offered_fare,advance,valid_until,details,internal_reason,created_by,updated_by)
            SELECT ?,customer_id,enquiry_id,source_booking_id,id,fare_rule_id,currency,standard_fare,offered_fare,advance,
            valid_until,details,internal_reason,?,? FROM quotations WHERE id=?");
        $query->execute([$reference,$actor,$actor,$id]);
        $newId = (int)$db->lastInsertId();
        $db->prepare("UPDATE quotations SET status='superseded',updated_by=?,revision=revision+1 WHERE id=?")
            ->execute([$actor,$id]);
        cab_record_activity($db,$actor,'bookings.quotations.revise.'.$id,'success');
        $db->commit();
        return $newId;
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function quotation_withdraw(PDO $db,int $id,int $revision,int $actor): void
{
    $db->beginTransaction();
    try {
        $query = $db->prepare("UPDATE quotations SET status='withdrawn',updated_by=?,revision=revision+1
            WHERE id=? AND revision=? AND status IN ('draft','issued')");
        $query->execute([$actor,$id,$revision]);
        if (!$query->rowCount()) {throw new DomainException('This quotation cannot be withdrawn in its current state.');}
        cab_record_activity($db,$actor,'bookings.quotations.withdraw.'.$id,'success');
        $db->commit();
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function quotation_issue(PDO $db,int $id,int $revision,int $actor): array
{
    $token=bin2hex(random_bytes(32));
    $code=(string)random_int(10000000,99999999);
    $hash=cab_hash_password($code);
    $db->beginTransaction();
    try {
        $row=quotation_row($db,$id,true);
        if (!$row || $row['status']!=='draft' || (int)$row['revision']!==$revision || $row['valid_until']<=gmdate('Y-m-d H:i:s')) {
            throw new DomainException('Save a current draft with a future validity before issuing it.');
        }
        if ($row['source_booking_id'] && !cab_admin_can($db,$actor,'bookings.quotations.modify-booking')) {
            throw new DomainException('Booking revision permission is required to issue this offer.');
        }
        $query=$db->prepare("UPDATE quotations SET status='issued',token_hash=?,verification_hash=?,issued_at=UTC_TIMESTAMP(),
            issued_by=?,updated_by=?,revision=revision+1 WHERE id=?");
        $query->execute([hash('sha256',$token,true),$hash,$actor,$actor,$id]);
        cab_record_activity($db,$actor,'bookings.quotations.issue.'.$id,'success');
        $db->commit();
        require_once __DIR__ . '/../notification-delivery.php';
        $qEvent = !empty($row['previous_id']) ? 'quotation.revised' : 'quotation.issued';
        $qBookingId = !empty($row['source_booking_id']) ? (int) $row['source_booking_id'] : 0;
        $qCtx = $qBookingId > 0 ? notif_booking_context($db, $qBookingId) : [];
        $qBase = notif_app_base_url(notif_load_site());
        $qCtx['reference_type'] = 'quotation';
        $qCtx['reference_id'] = $id;
        $qCtx['document'] = ['type' => 'quotation', 'id' => $id, 'booking_id' => $qBookingId];
        $qCtx['variables'] = array_merge($qCtx['variables'] ?? [], [
            'quotation_number' => (string) ($row['reference'] ?? ''),
            'agreed_fare'      => (string) ($row['currency'] ?? 'INR') . ' ' . number_format((float) ($row['offered_fare'] ?? 0), 2),
            'required_advance' => (string) ($row['currency'] ?? 'INR') . ' ' . number_format((float) ($row['advance'] ?? 0), 2),
            'quotation_url'    => $qBase !== '' ? ($qBase . '/quotation.php?token=' . urlencode($token)) : '',
        ]);
        if (empty($qCtx['recipients']['customer']) && !empty($row['customer_id'])) {
            $cRow = $db->prepare('SELECT id, name, email, mobile FROM customers WHERE id = ? LIMIT 1');
            $cRow->execute([(int) $row['customer_id']]);
            if ($cust = $cRow->fetch()) {
                $qCtx['recipients']['customer'] = [['id' => (int) $cust['id'], 'name' => (string) $cust['name'], 'email' => (string) ($cust['email'] ?? ''), 'mobile' => (string) ($cust['mobile'] ?? ''), 'language' => 'en']];
                $qCtx['variables']['customer_name'] = (string) $cust['name'];
            }
        }
        notif_queue_event_safe($db, $qEvent, $qCtx);
        return ['token'=>$token,'code'=>$code];
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function quotation_guest_verify(PDO $db,string $token,string $code): ?int
{
    if (!preg_match('/\A[a-f0-9]{64}\z/',$token) || !preg_match('/\A[0-9]{8}\z/',$code)) {return null;}
    $query=$db->prepare("SELECT id,verification_hash FROM quotations WHERE token_hash=? AND status='issued' AND valid_until>UTC_TIMESTAMP()");
    $query->execute([hash('sha256',$token,true)]);
    $row=$query->fetch();
    return $row && password_verify($code,$row['verification_hash']) ? (int)$row['id'] : null;
}

function quotation_accepted_estimate(array $row,array $details): array
{
    $estimate=$details['estimate'];
    $standard=($details['has_standard'] ?? true) ? billing_minor($row['standard_fare']) : billing_minor($row['offered_fare']);
    $offered=billing_minor($row['offered_fare']);
    if ($offered<$standard) {
        $discount=$estimate['discount'] ?? [];
        $discount['amount']=pricing_money(billing_minor($discount['amount'] ?? '0')+$standard-$offered);
        $discount['name']='Agreed quotation discount';
        $estimate['discount']=$discount;
    } elseif ($offered>$standard) {
        $difference=pricing_money($offered-$standard);
        $estimate['charges'][]=['code'=>'negotiated-supplement','name'=>'Agreed quotation supplement',
            'treatment'=>'estimate','calculation'=>'fixed','amount'=>$difference];
        $estimate['subtotal']=pricing_money(billing_minor($estimate['subtotal'])+$offered-$standard);
    }
    if (!empty($details['corporate_billing'])) {$estimate['corporate_billing']=$details['corporate_billing'];}
    $estimate['payable']=$row['offered_fare'];
    $estimate['financial_terms']=$details['financial_terms'] ?? [
        'advance'=>['required'=>billing_minor($row['advance']),'window_hours'=>0,'policy'=>null],
        'cancellation'=>null,
    ];
    $estimate['quotation']=['id'=>(int)$row['id'],'reference'=>$row['reference'],'standard_fare'=>$row['standard_fare'],
        'advance'=>$row['advance'],'terms'=>$details['terms'],'stops'=>$details['stops'],'special'=>$details['special'] ?? []];
    return $estimate;
}

function quotation_respond(PDO $db,int $id,string $decision,string $method,?int $actor,string $evidence='',?int $expectedRevision=null): array
{
    $db->beginTransaction();
    try {
        $row=quotation_row($db,$id,true);
        if ($row && $row['status']==='converted' && $decision==='accept') {
            $booking=booking_detail($db,(int)$row['booking_id']);
            $db->commit();
            $response=['id'=>(int)$booking['id'],'reference'=>$booking['reference']];
            if (!empty($booking['group_code'])) {
                $bookings=booking_group_rows($db,$booking['group_code']);
                $response['booking_ids']=array_column($bookings,'id');
                $response['group_references']=array_column($bookings,'reference');
            }
            return $response;
        }
        if ($row && $expectedRevision!==null && (int)$row['revision']!==$expectedRevision) {
            throw new DomainException('The quotation has changed. Reload it before recording acceptance.');
        }
        $offlineDraft = $row && $row['status']==='draft' && $method!=='online' && $actor!==null;
        if (!$row || ($row['status']!=='issued' && !$offlineDraft) || $row['valid_until']<=gmdate('Y-m-d H:i:s')) {
            throw new DomainException('This quotation is no longer available for a response.');
        }
        if (!in_array($decision,['accept','reject'],true) || !in_array($method,['online','in-person','phone','whatsapp'],true)
            || ($method==='online')!==($actor===null)) {
            throw new DomainException('Select a valid acceptance method.');
        }
        $issuer=$offlineDraft ? $actor : (int)$row['issued_by'];
        if ($method!=='online') {
            if (!cab_admin_can($db,(int)$actor,'bookings.quotations.offline')
                || $offlineDraft && !cab_admin_can($db,$actor,'bookings.quotations.issue')
                || $row['source_booking_id'] && !cab_admin_can($db,$actor,'bookings.quotations.modify-booking')) {
                throw new DomainException('Authorized offline acceptance permission is required.');
            }
            $evidence=billing_text($evidence,400,true);
        }
        $details=json_decode($row['details'],true,512,JSON_THROW_ON_ERROR);
        $record=['method'=>$method,'decision'=>$decision,'actor_id'=>$actor,'customer_id'=>(int)$row['customer_id'],
            'revision'=>(int)$row['revision'],'evidence'=>$evidence,'terms'=>$details['terms'],'accepted_at'=>gmdate('Y-m-d H:i:s')];
        $result=[];
        if ($decision==='accept') {
            $estimate=quotation_accepted_estimate($row,$details);
            if ($row['source_booking_id']) {
                if (count($details['special']['dates'] ?? ['']) * ($details['special']['vehicle_count'] ?? 1)>1) {
                    throw new DomainException('Use a separate group quotation instead of expanding an existing booking.');
                }
                $booking=booking_detail($db,(int)$row['source_booking_id'],true);
                if (!$booking || (int)$booking['customer_id']!==(int)$row['customer_id']
                    || (int)($details['source_snapshot_id'] ?? 0)!==(int)booking_snapshot_latest($db,(int)$booking['id'])['id']) {
                    throw new DomainException('The source booking changed. Ask for an updated quotation.');
                }
                $result=booking_accept_revision($db,$booking,$details['quote'],$details['contact'],$estimate,$issuer);
            } else {
                $special=$details['special'] ?? [];
                $dates=$special['dates'] ?? [$estimate['pickup_date']];
                $vehicleCount=$special['vehicle_count'] ?? 1;
                if (!empty($special['type'])) {
                    $settings=company_settings($db,'special-trips',true);
                    if (!in_array($special['type'],$settings['enabled'] ?? [],true)) {
                        throw new DomainException('This special service is currently disabled.');
                    }
                }
                if (count($dates)*$vehicleCount>1) {$estimate['quotation']['group_code']=bin2hex(random_bytes(12));}
                $booked=[];
                $original=$details['quote'];
                $start=cab_business_datetime($original['pickup_at'],cab_business_timezone());
                $return=!empty($original['return_at']) ? cab_business_datetime($original['return_at'],cab_business_timezone()) : null;
                foreach ($dates as $date) {
                    $tripQuote=$original;
                    $tripQuote['pickup_at']=$date.'T'.$start->format('H:i');
                    if ($return) {
                        $offset=$start->setTime(0,0)->diff($return->setTime(0,0))->days;
                        $tripQuote['return_at']=(new DateTimeImmutable($date,cab_business_timezone()))->modify('+'.$offset.' days')->format('Y-m-d').'T'.$return->format('H:i');
                    }
                    $tripEstimate=$estimate;
                    $tripEstimate['pickup_date']=$date;
                    for ($i=0;$i<$vehicleCount;$i++) {
                        $booked[]=booking_create($db,$tripQuote,$details['contact'],bin2hex(random_bytes(24)),
                            booking_fare_fingerprint($tripEstimate),$row['currency'],$actor,
                            !$booked && $row['enquiry_id'] ? (int)$row['enquiry_id'] : null,(int)$row['customer_id'],$tripEstimate);
                    }
                }
                $result=$booked[0];
                $result['group_references']=array_column($booked,'reference');
                $result['booking_ids']=array_column($booked,'id');
                $record['booking_references']=$result['group_references'];
            }
            $record['amount']=$row['offered_fare'];
            $record['currency']=$row['currency'];
        }
        $db->prepare('UPDATE quotations SET status=?,booking_id=?,responded_at=UTC_TIMESTAMP(),acceptance=?,revision=revision+1 WHERE id=?')
            ->execute([$decision==='accept' ? 'converted' : 'rejected',$result['id'] ?? null,json_encode($record,JSON_THROW_ON_ERROR),$id]);
        cab_record_activity($db,$actor,'bookings.quotations.'.$decision.'.'.$id,'success');
        $db->commit();
        require_once __DIR__ . '/../notification-delivery.php';
        $qBookingId = (int) ($result['id'] ?? ($row['source_booking_id'] ?: 0));
        $qCtx = $qBookingId > 0 ? notif_booking_context($db, $qBookingId) : [];
        $qCtx['reference_type'] = 'quotation';
        $qCtx['reference_id'] = $id;
        $qCtx['variables'] = array_merge($qCtx['variables'] ?? [], [
            'quotation_number' => (string) ($row['reference'] ?? ''),
            'agreed_fare' => (string) ($row['currency'] ?? 'INR') . ' ' . (string) ($row['offered_fare'] ?? ''),
        ]);
        if ($decision === 'accept') {
            notif_queue_event_safe($db, 'quotation.accepted', $qCtx);
            if (!empty($row['source_booking_id'])) {
                notif_queue_event_safe($db, 'booking.revised', notif_booking_context($db, (int) $row['source_booking_id'], [
                    'dedupe_suffix' => 'quotation-revision:' . $id,
                    'variables' => ['revision_reason' => 'Customer accepted revised quotation ' . (string) ($row['reference'] ?? '')],
                ]));
            }
        } else {
            notif_queue_event_safe($db, 'quotation.rejected', $qCtx);
        }
        return $result;
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}
