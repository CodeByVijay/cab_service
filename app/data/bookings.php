<?php

function booking_route_minutes(PDO $db, ?int $from, ?int $to): ?int
{
    if (!$from || !$to) {return null;}
    $q=$db->prepare("SELECT duration_minutes FROM routes WHERE from_location_id=? AND to_location_id=? AND status='active'");
    $q->execute([$from,$to]);
    $value=$q->fetchColumn();
    return $value===false?null:(int)$value;
}

function booking_public_category(PDO $db, ?int $id): bool
{
    $q=$db->prepare("SELECT 1 FROM vehicle_categories WHERE id=? AND status='active' AND visible=1");
    $q->execute([$id]);
    return (bool)$q->fetchColumn();
}

function booking_options(PDO $db, bool $public = true): array
{
    $categories=$db->query("SELECT id,name,seats,luggage FROM vehicle_categories WHERE status='active'".($public?' AND visible=1':'').' ORDER BY sort_order,name')->fetchAll();
    $locations=$db->query("SELECT l.id,l.name,l.parent_city_id,l.kind,l.coverage,COALESCE(p.name,l.region) region
        FROM locations l LEFT JOIN locations p ON p.id=l.parent_city_id WHERE l.status='active'
        AND (l.parent_city_id IS NULL OR p.status='active') ORDER BY l.sort_order,l.name,l.id")->fetchAll();
    $airports=$db->query("SELECT a.id,a.name,a.code,a.city_id FROM airports a JOIN locations l ON l.id=a.city_id
        WHERE a.status='active' AND l.status='active' ORDER BY a.name")->fetchAll();
    $terminals=$db->query("SELECT t.id,t.name,t.airport_id,t.transfers FROM airport_terminals t JOIN airports a ON a.id=t.airport_id
        JOIN locations l ON l.id=a.city_id WHERE t.status='active' AND a.status='active' AND l.status='active' ORDER BY t.name")->fetchAll();
    $areas=$db->query("SELECT a.*,l.name FROM service_areas a JOIN locations l ON l.id=a.location_id
        LEFT JOIN locations p ON p.id=l.parent_city_id WHERE a.status='active' AND l.status='active'
        AND (l.parent_city_id IS NULL OR p.status='active') ORDER BY l.name")->fetchAll();
    $packages=$db->query("SELECT f.id,f.name,f.category_id,f.location_id,f.area_id,f.included_minutes,f.included_km,f.starts_on,f.ends_on
        FROM fare_rules f JOIN vehicle_categories c ON c.id=f.category_id LEFT JOIN service_areas a ON a.id=f.area_id
        JOIN locations l ON l.id=COALESCE(f.location_id,a.location_id) LEFT JOIN locations p ON p.id=l.parent_city_id
        WHERE f.service='hourly' AND f.status='active' AND c.status='active' AND l.status='active' AND (l.parent_city_id IS NULL OR p.status='active')"
        .($public?' AND c.visible=1':'')." AND (f.area_id IS NULL OR (a.status='active' AND a.hourly_rental=1)) ORDER BY f.name,f.id")->fetchAll();
    return compact('categories','locations','airports','terminals','areas','packages');
}

function booking_customer_active(PDO $db, int $id): array
{
    $q=$db->prepare("SELECT * FROM customers WHERE id=? AND status='active' FOR UPDATE");
    $q->execute([$id]);
    $row=$q->fetch();
    if (!$row) {throw new DomainException('Select an active customer.');}
    return $row;
}

function booking_history_add(PDO $db,int $id,?int $actor,?string $before,string $status,?string $reason=null): void
{
    $db->prepare('INSERT INTO booking_status_history(booking_id,actor_id,previous_status,status,reason) VALUES(?,?,?,?,?)')
        ->execute([$id,$actor,$before,$status,$reason]);
}

function booking_snapshot(PDO $db,int $id,array $quote,array $estimate,?int $actor,string $kind,?string $reason=null): void
{
    if (!empty($estimate['financial_terms']['advance']['required'])) {
        $hours=$estimate['financial_terms']['advance']['window_hours'];
        $pickup=cab_business_datetime($quote['pickup_at'],cab_business_timezone())->getTimestamp();
        $estimate['financial_terms']['advance']['deadline']=gmdate('Y-m-d H:i:s',
            $hours ? min($pickup,time()+3600*$hours) : $pickup);
    }
    $fareId=isset($estimate['rule']['id']) ? (int)$estimate['rule']['id'] : null;
    $rate=$estimate['agreed_rates'] ?? (pricing_master($db,'fare_rules',$fareId) ?? []);
    $rate=array_intersect_key($rate,array_flip(['extra_km_rate','extra_hour_rate','waiting_hour_rate','km_rate','included_km','included_minutes','method','free_wait_minutes','distance_basis','empty_return_km','daily_allowance','overnight_rate','min_km','min_daily_km']));
    $db->prepare('INSERT INTO booking_fare_snapshots(booking_id,fare_rule_id,discount_id,approved_by,kind,reason,currency,payable,breakdown,quote_input,agreed_rates)
                  VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([
        $id,$fareId,$estimate['discount']['id'] ?? null,$actor,$kind,$reason,$estimate['currency'],$estimate['payable'],
        json_encode($estimate,JSON_THROW_ON_ERROR),json_encode($quote,JSON_THROW_ON_ERROR),json_encode($rate,JSON_THROW_ON_ERROR)
    ]);
}

function booking_redeem(PDO $db,int $booking,?int $discount,string $pickupDate): void
{
    $current=$db->prepare('SELECT discount_id FROM coupon_redemptions WHERE booking_id=? AND active_slot=1 FOR UPDATE');
    $current->execute([$booking]);
    $old=$current->fetchColumn();
    if ($old!==false && (int)$old===$discount) {return;}
    $ids=array_unique(array_filter([$old===false?null:(int)$old,$discount]));
    sort($ids,SORT_NUMERIC);
    $discountRow=null;
    foreach ($ids as $id) {
        $lock=$db->prepare('SELECT * FROM pricing_discounts WHERE id=? FOR UPDATE');
        $lock->execute([$id]);
        $row=$lock->fetch();
        if ($id===$discount) {$discountRow=$row;}
    }
    if ($discount!==null) {
        if (!$discountRow || $discountRow['status']!=='active' || $discountRow['starts_on']>$pickupDate
            || ($discountRow['ends_on']!==null && $discountRow['ends_on']<$pickupDate)) {
            throw new DomainException('The offer is no longer active for this booking.');
        }
        if ($discountRow['usage_limit']!==null) {
            $q=$db->prepare('SELECT id FROM coupon_redemptions WHERE discount_id=? AND active_slot=1 FOR UPDATE');
            $q->execute([$discount]);
            if (count($q->fetchAll(PDO::FETCH_COLUMN)) >= (int)$discountRow['usage_limit']) {
                throw new DomainException('This offer has reached its booking limit. Choose another offer or contact support.');
            }
        }
    }
    if ($old!==false) {
        $db->prepare('UPDATE coupon_redemptions SET active_slot=NULL,released_at=UTC_TIMESTAMP() WHERE booking_id=? AND active_slot=1')->execute([$booking]);
    }
    if ($discount!==null) {
        $db->prepare('INSERT INTO coupon_redemptions(booking_id,discount_id,active_slot) VALUES(?,?,1)')->execute([$booking,$discount]);
    }
}

function booking_create(PDO $db,array $quote,array $contact,string $request,string $accepted,string $currency,?int $actor,?int $enquiry,?int $customer,?array $agreed=null): array
{
    if (!preg_match('/\A[0-9a-f]{48}\z/',$request)) {throw new DomainException('Invalid booking request.');}
    $requestHash=hash('sha256',$request,true);
    $ownsTransaction=!$db->inTransaction();
    if ($ownsTransaction) {$db->beginTransaction();}
    try {
        $previous=$db->prepare('SELECT id FROM bookings WHERE request_key=?');
        $previous->execute([$requestHash]);
        if ($previous->fetch()) {
            throw new DomainException('This request has already been received. Use your confirmation or contact support.');
        }
        if ($actor===null && $agreed===null) {
            $quote=booking_quote_input($db,$quote,false);
            $bookingSettings = settings_load($db,'booking-settings',settings_booking_defaults());
            if (array_key_exists($quote['service'],$bookingSettings['services']) && empty($bookingSettings['services'][$quote['service']])) {
                throw new DomainException('This booking service is currently disabled.');
            }
            booking_public_scope($quote,booking_options($db));
        }
        $zone=cab_business_timezone();
        $trip=pricing_context($db,$quote,$zone);
        if ($actor===null && $agreed===null) {
            settings_validate_booking_time($trip['start'],$bookingSettings,$zone);
        } elseif ($trip['start']->getTimestamp() <= time()) {
            throw new DomainException('Select a future pickup time.');
        }
        $category=$trip['service']==='driver-only' && $agreed!==null ? null : pricing_active_master($db,'vehicle_categories',$trip['category_id']);
        if ($actor===null && $category && !(int)$category['visible']) {throw new DomainException('This category is no longer published.');}
        if ($category && ($contact['passengers']>(int)$category['seats'] || $contact['luggage']>(int)$category['luggage'])) {
            throw new DomainException('The selected category does not have enough passenger or luggage capacity.');
        }
        $estimate=$agreed ?? booking_estimate($db,$quote,$currency);
        if ($agreed===null) {
            $estimate['financial_terms']=booking_policy_preview($db,$quote,$estimate,$actor===null ? null : $customer);
        }
        if (!hash_equals(booking_fare_fingerprint($estimate),$accepted)) {
            if ($ownsTransaction) {$db->rollBack();}
            return ['changed'=>true,'estimate'=>$estimate];
        }
        if ($enquiry!==null) {
            $q=$db->prepare('SELECT customer_id,status FROM enquiries WHERE id=? FOR UPDATE');
            $q->execute([$enquiry]);
            $lead=$q->fetch();
            if (!$lead || in_array($lead['status'],['converted','lost'],true)) {
                throw new DomainException('This enquiry cannot be converted. Create a separate booking for an additional trip.');
            }
            $customer=(int)$lead['customer_id'];
        }
        $customer=$customer??crm_resolve_customer($db,$contact,$actor===null?'web':'walk-in');
        $account=booking_customer_active($db,$customer);
        $reference='VC-'.strtoupper(bin2hex(random_bytes(12)));
        $tracking=bin2hex(random_bytes(24));
        $directToken=bin2hex(random_bytes(32));
        $directExpiry=gmdate('Y-m-d H:i:s',time()+90*86400);
        $utc=new DateTimeZone('UTC');
        $end=$trip['end'];
        $quotedEnd=$end ? $end->setTimezone($utc)->format('Y-m-d H:i:s')
            : ($trip['minutes']===null ? null : gmdate('Y-m-d H:i:s',$trip['start']->getTimestamp()+60*$trip['minutes']));
        $insert=$db->prepare('INSERT INTO bookings(reference,request_key,tracking_hash,direct_tracking_hash,direct_tracking_expires_at,customer_id,enquiry_id,source,created_by,service,category_id,
          pickup_id,drop_id,location_id,area_id,airport_id,terminal_id,package_id,direction,starts_at,return_at,quoted_end_at,
          customer_name,customer_mobile,customer_email,pickup_address,drop_address,passengers,luggage,flight,requirements,terms_accepted_at)
          VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
        $insert->execute([$reference,$requestHash,hash('sha256',$tracking,true),hash('sha256',$directToken,true),$directExpiry,$customer,$enquiry,$actor===null?'web':'admin',$actor,$trip['service'],$trip['category_id'],
            $trip['pickup_id'],$trip['drop_id'],$trip['location_id'],$trip['area_id'],$trip['airport_id'],$trip['terminal_id'],$trip['package_id'],$trip['direction'] ?: null,
            $trip['start']->setTimezone($utc)->format('Y-m-d H:i:s'),$end?$end->setTimezone($utc)->format('Y-m-d H:i:s'):null,
            $quotedEnd,$contact['name'],$contact['mobile'],$contact['email'],
            $contact['pickup_address'],$contact['drop_address'],$contact['passengers'],$contact['luggage'],$contact['flight'],$contact['requirements']]);
        $id=(int)$db->lastInsertId();
        if ($account['customer_type']==='corporate') {
            require_once __DIR__.'/corporate.php';
            $corporate=corporate_booking_values($db,$account,$actor===null?[]:($contact['corporate_input'] ?? []));
            if (!empty($estimate['corporate_billing']) && (int)$estimate['corporate_billing']['id']===$customer) {
                $corporate['corporate_snapshot']=json_encode($estimate['corporate_billing'],JSON_THROW_ON_ERROR);
            }
            if (billing_minor($corporate['corporate_advance'])>billing_minor($estimate['payable'])) {throw new DomainException('The corporate advance cannot exceed the accepted fare.');}
            $db->prepare('UPDATE bookings SET corporate_details=?,corporate_snapshot=?,payment_arrangement=?,corporate_advance=? WHERE id=?')->execute(array_merge(array_values($corporate),[$id]));
            $estimate['corporate_billing']=json_decode($corporate['corporate_snapshot'],true);
            $estimate['corporate_details']=json_decode($corporate['corporate_details'],true);
            $estimate['corporate_payment_arrangement']=['mode'=>$corporate['payment_arrangement'],'advance'=>$corporate['corporate_advance']];
            $estimate['commercial_arrangement']=isset($estimate['quotation'])?'quotation':(!empty($estimate['discount']['id'])?'approved-discount':'standard');
        }
        if (isset($agreed['quotation']['group_code'])) {
            $db->prepare('UPDATE bookings SET group_code=? WHERE id=?')->execute([$agreed['quotation']['group_code'],$id]);
        }
        if (isset($estimate['discount']['id'])) {
            booking_redeem($db,$id,(int)$estimate['discount']['id'],$estimate['pickup_date']);
        }
        booking_snapshot($db,$id,$quote,$estimate,$actor,$agreed===null ? 'original' : 'quotation');
        booking_history_add($db,$id,$actor,null,'new');
        if ($enquiry!==null) {
            $db->prepare("UPDATE enquiries SET status='converted' WHERE id=?")->execute([$enquiry]);
            crm_enquiry_history($db,$enquiry,$actor,$lead['status'],'converted');
            cab_record_activity($db,$actor,'crm.enquiries-leads.convert','success');
        }
        cab_record_activity($db,$actor,'bookings.create-booking.create','success');
        if ($ownsTransaction) {
            $db->commit();
            require_once __DIR__ . '/../notification-delivery.php';
            notif_queue_event_safe($db, 'booking.requested', notif_booking_context($db, $id, [
                'direct_tracking_token' => $directToken,
                'document' => ['type' => 'confirmation', 'id' => $id, 'booking_id' => $id],
            ]));
            $advRequired = isset($estimate['financial_terms']['advance']['required'])
                ? (int) $estimate['financial_terms']['advance']['required']
                : 0;
            if ($advRequired > 0) {
                $advCurrency = (string) ($estimate['currency'] ?? 'INR');
                $advDeadline = (string) ($estimate['financial_terms']['advance']['deadline'] ?? '');
                notif_queue_event_safe($db, 'payment.advance_required', notif_booking_context($db, $id, [
                    'direct_tracking_token' => $directToken,
                    'dedupe_suffix' => 'booking-create',
                    'variables' => [
                        'required_advance' => $advCurrency . ' ' . pricing_money($advRequired),
                        'advance_deadline' => $advDeadline,
                    ],
                ]));
            }
        }
        return ['id'=>$id,'reference'=>$reference,'tracking'=>$tracking,'direct_token'=>$directToken,'direct_expires_at'=>$directExpiry];
    } catch (Throwable $failure) {
        if ($ownsTransaction && $db->inTransaction()) {$db->rollBack();}
        throw $failure;
    }
}

function booking_detail(PDO $db,int $id,bool $lock=false): ?array
{
    $q=$db->prepare('SELECT * FROM bookings WHERE id=?'.($lock?' FOR UPDATE':''));
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

function booking_snapshot_latest(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT * FROM booking_fare_snapshots WHERE booking_id=? ORDER BY id DESC LIMIT 1');
    $q->execute([$id]);
    $snapshot=$q->fetch();
    if (!$snapshot) {throw new RuntimeException('Booking fare snapshot unavailable.');}
    return $snapshot;
}

function booking_tracking(PDO $db,string $reference,string $token): ?array
{
    if (!preg_match('/\AVC-[A-F0-9]{24}\z/',$reference) || !preg_match('/\A[0-9a-f]{48}\z/',$token)) {return null;}
    return booking_tracking_record($db,$reference,$token);
}

function booking_tracking_record(PDO $db,string $reference,?string $token,?int $authorizedId=null): ?array
{
    if ($authorizedId===null && $token===null) {return null;}
    $filter=$authorizedId!==null ? 'b.id=?' : 'b.reference=?';
    $q=$db->prepare("SELECT b.id,b.reference,b.service,b.starts_at,b.status,b.pickup_address,b.drop_address,c.name AS category,
              p.name AS pickup_label,d.name AS drop_label,l.name AS city_label,a.name AS airport_name,t.name AS terminal_name,
              x.starts_at AS dispatch_at,v.name AS vehicle_name, v.registration, dr.name AS driver_name,s.payable,s.currency,s.breakdown,b.tracking_hash
       FROM bookings b LEFT JOIN vehicle_categories c ON c.id=b.category_id
       LEFT JOIN locations p ON p.id=b.pickup_id LEFT JOIN locations d ON d.id=b.drop_id LEFT JOIN locations l ON l.id=b.location_id
       LEFT JOIN airports a ON a.id=b.airport_id LEFT JOIN airport_terminals t ON t.id=b.terminal_id
       LEFT JOIN trip_assignments x ON x.booking_id=b.id AND x.active_slot=1
       LEFT JOIN vehicles v ON v.id=x.vehicle_id LEFT JOIN drivers dr ON dr.id=x.driver_id
       JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(z.id) FROM booking_fare_snapshots z WHERE z.booking_id=b.id)
       WHERE ".$filter);
    $q->execute([$authorizedId ?? $reference]);
    $row=$q->fetch();
    if (!$row || ($authorizedId===null && !hash_equals($row['tracking_hash'],hash('sha256',$token,true)))) {return null;}
    $estimate=json_decode($row['breakdown'],true,512,JSON_THROW_ON_ERROR);
    $row['stops']=$estimate['quotation']['stops'] ?? [];
    $row['advance']=isset($estimate['financial_terms']['advance'])
        ? pricing_money($estimate['financial_terms']['advance']['required']) : ($estimate['quotation']['advance'] ?? null);
    $row['advance_deadline']=$estimate['financial_terms']['advance']['deadline'] ?? null;
    $row['special']=$estimate['quotation']['special']['label'] ?? null;
    unset($row['tracking_hash'],$row['breakdown']);
    return $row;
}

function booking_tracking_settings(PDO $db): array
{
    require_once __DIR__.'/system-settings.php';
    $defaults = settings_booking_defaults();
    $saved = settings_load($db, 'booking-settings', $defaults);
    $tracking = $saved['tracking'] ?? $defaults['tracking'];
    $mobileRef = !empty($tracking['mobile_reference_enabled']);
    $directLink = !empty($tracking['direct_link_enabled']);
    // Ensure at least one implemented tracking method remains available.
    if (!$mobileRef && !$directLink) {
        $mobileRef = true;
        $directLink = true;
    }
    return [
        'mobile_reference_enabled' => $mobileRef,
        'direct_link_enabled' => $directLink,
        'mobile_otp_enabled' => false,
    ];
}

function booking_normalize_mobile(string $mobile): string
{
    return preg_replace('/[^0-9]/', '', $mobile);
}

function booking_tracking_basic(PDO $db, string $reference, string $mobile): ?array
{
    $reference = strtoupper(trim($reference));
    $digits = booking_normalize_mobile($mobile);
    if (!preg_match('/\AVC-[A-F0-9]{24}\z/', $reference) || strlen($digits) < 7 || strlen($digits) > 15) {
        return null;
    }
    $q = $db->prepare('SELECT b.id, b.reference, b.service, b.starts_at, b.status, b.customer_mobile,
            c.name AS category, p.name AS pickup_label, d.name AS drop_label, l.name AS city_label,
            a.name AS airport_name
        FROM bookings b
        LEFT JOIN vehicle_categories c ON c.id = b.category_id
        LEFT JOIN locations p ON p.id = b.pickup_id
        LEFT JOIN locations d ON d.id = b.drop_id
        LEFT JOIN locations l ON l.id = b.location_id
        LEFT JOIN airports a ON a.id = b.airport_id
        WHERE b.reference = ?
        LIMIT 1');
    $q->execute([$reference]);
    $row = $q->fetch();
    if (!$row) {
        return null;
    }
    $stored = booking_normalize_mobile((string)$row['customer_mobile']);
    $match = ($stored !== '' && hash_equals($stored, $digits));
    if (!$match && strlen($stored) >= 10 && strlen($digits) >= 10) {
        $match = hash_equals(substr($stored, -10), substr($digits, -10));
    }
    if (!$match) {
        return null;
    }
    // Return basic booking status only — no PII, full addresses, driver, payment, corporate or document data.
    return [
        'id' => (int)$row['id'],
        'reference' => $row['reference'],
        'service' => $row['service'],
        'starts_at' => $row['starts_at'],
        'status' => $row['status'],
        'category' => $row['category'] ?: 'Driver only',
        'pickup_label' => $row['pickup_label'] ?: ($row['city_label'] ?: null),
        'drop_label' => $row['drop_label'] ?: ($row['airport_name'] ?: null),
    ];
}

function booking_tracking_direct(PDO $db, string $token): ?array
{
    $token = strtolower(trim($token));
    if (!preg_match('/\A[0-9a-f]{64}\z/', $token)) {
        return null;
    }
    $hash = hash('sha256', $token, true);
    $q = $db->prepare('SELECT id, direct_tracking_expires_at, direct_tracking_revoked_at
        FROM bookings
        WHERE direct_tracking_hash = ?
        LIMIT 1');
    $q->execute([$hash]);
    $row = $q->fetch();
    if (!$row) {
        return null;
    }
    if (!empty($row['direct_tracking_revoked_at'])) {
        return null;
    }
    if (!empty($row['direct_tracking_expires_at']) && $row['direct_tracking_expires_at'] <= gmdate('Y-m-d H:i:s')) {
        return null;
    }
    return booking_tracking_record($db, '', null, (int)$row['id']);
}

function booking_direct_link_regenerate(PDO $db, int $bookingId, int $actor, int $expiryDays = 90): string
{
    $expiryDays = max(1, min(365, $expiryDays));
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token, true);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + $expiryDays * 86400);
    $q = $db->prepare('UPDATE bookings
        SET direct_tracking_hash = ?, direct_tracking_expires_at = ?, direct_tracking_revoked_at = NULL
        WHERE id = ?');
    $q->execute([$hash, $expiresAt, $bookingId]);
    if (!$q->rowCount()) {
        $check = $db->prepare('SELECT id FROM bookings WHERE id = ?');
        $check->execute([$bookingId]);
        if (!$check->fetchColumn()) {
            throw new DomainException('Booking not found.');
        }
    }
    cab_record_activity($db, $actor, 'bookings.tracking.regenerate.' . $bookingId, 'success');
    return $token;
}

function booking_direct_link_revoke(PDO $db, int $bookingId, int $actor): void
{
    $q = $db->prepare('UPDATE bookings
        SET direct_tracking_revoked_at = UTC_TIMESTAMP()
        WHERE id = ? AND direct_tracking_hash IS NOT NULL AND direct_tracking_revoked_at IS NULL');
    $q->execute([$bookingId]);
    cab_record_activity($db, $actor, 'bookings.tracking.revoke.' . $bookingId, 'success');
}

function booking_direct_link_status(PDO $db, int $bookingId): array
{
    $q = $db->prepare('SELECT direct_tracking_hash IS NOT NULL AS has_token,
            direct_tracking_expires_at, direct_tracking_revoked_at
        FROM bookings WHERE id = ? LIMIT 1');
    $q->execute([$bookingId]);
    $row = $q->fetch();
    if (!$row || empty($row['has_token'])) {
        return ['state' => 'none', 'expires_at' => null, 'revoked_at' => null];
    }
    if (!empty($row['direct_tracking_revoked_at'])) {
        return ['state' => 'revoked', 'expires_at' => $row['direct_tracking_expires_at'], 'revoked_at' => $row['direct_tracking_revoked_at']];
    }
    if (!empty($row['direct_tracking_expires_at']) && $row['direct_tracking_expires_at'] <= gmdate('Y-m-d H:i:s')) {
        return ['state' => 'expired', 'expires_at' => $row['direct_tracking_expires_at'], 'revoked_at' => null];
    }
    return ['state' => 'active', 'expires_at' => $row['direct_tracking_expires_at'], 'revoked_at' => null];
}

function booking_direct_link_active_hash(PDO $db, int $bookingId, string $expectedHashHex): bool
{
    $q = $db->prepare('SELECT direct_tracking_hash, direct_tracking_expires_at, direct_tracking_revoked_at
        FROM bookings WHERE id = ? LIMIT 1');
    $q->execute([$bookingId]);
    $row = $q->fetch();
    if (!$row || empty($row['direct_tracking_hash']) || !empty($row['direct_tracking_revoked_at'])) {
        return false;
    }
    if (!empty($row['direct_tracking_expires_at']) && $row['direct_tracking_expires_at'] <= gmdate('Y-m-d H:i:s')) {
        return false;
    }
    return hash_equals(bin2hex($row['direct_tracking_hash']), $expectedHashHex);
}

function booking_tracking_url(string $token): string
{
    $rel = 'track-booking.php?token=' . urlencode($token);
    if (function_exists('page_url')) {
        return page_url($rel);
    }
    $prefix = function_exists('base_path') ? rtrim(base_path(), '/') : '';
    return $prefix . '/' . $rel;
}

function booking_category_photo(PDO $db,int $category): ?array
{
    $q=$db->prepare("SELECT f.mime_type,f.size_bytes,f.file_data FROM vehicle_categories c
        JOIN vehicles v ON v.category_id=c.id JOIN vehicle_images i ON i.vehicle_id=v.id JOIN b2_files f ON f.id=i.file_id
        WHERE c.id=? AND c.status='active' AND c.visible=1 AND v.status='active' AND v.visible=1
        AND f.mime_type IN ('image/jpeg','image/png','image/webp') ORDER BY i.id LIMIT 1");
    $q->execute([$category]);
    return $q->fetch() ?: null;
}

function booking_category_has_photo(PDO $db,int $category): bool
{
    $q=$db->prepare("SELECT 1 FROM vehicles v JOIN vehicle_images i ON i.vehicle_id=v.id
        WHERE v.category_id=? AND v.status='active' AND v.visible=1 LIMIT 1");
    $q->execute([$category]);
    return (bool)$q->fetchColumn();
}

function booking_admin_options(PDO $db): array
{
    $options=booking_options($db,false);
    $options['fare_choices']=$db->query("SELECT id,name,category_id,service FROM fare_rules WHERE status='active' AND service<>'hourly' ORDER BY name,id")->fetchAll();
    $options['customers']=$db->query("SELECT id,name,mobile,email,customer_type FROM customers WHERE status='active' ORDER BY name,id")->fetchAll();
    $options['corporate_contacts']=$db->query("SELECT * FROM corporate_contacts WHERE status='active' ORDER BY name,id")->fetchAll();
    return $options;
}

function booking_enquiry(PDO $db,int $id): ?array
{
    $q=$db->prepare('SELECT * FROM enquiries WHERE id=?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

function booking_for_enquiry(PDO $db,int $enquiry): ?array
{
    $q=$db->prepare('SELECT id,reference FROM bookings WHERE enquiry_id=?');
    $q->execute([$enquiry]);
    return $q->fetch() ?: null;
}

function booking_list(PDO $db,string $view,array $filters,int $page,int $size,string $sort,string $direction,?int $customer=null): array
{
    $where=['1=1'];$args=[];
    $views=['requests'=>'new','confirmed'=>'confirmed','ongoing'=>'ongoing','completed'=>'completed','cancelled'=>'cancelled'];
    if (isset($views[$view])) {$where[]='b.status=?'; $args[]=$views[$view];}
    if ($view==='upcoming') {$where[]="b.status='confirmed' AND b.starts_at>=UTC_TIMESTAMP()";}
    if ($view==='dispatch') {$where[]="b.status IN ('confirmed','ongoing')";}
    if ($customer!==null) {$where[]='b.customer_id=?';$args[]=$customer;}
    if (!empty($filters['q'])) {
        $where[]="(b.reference LIKE ? ESCAPE '!' OR b.customer_name LIKE ? ESCAPE '!' OR b.customer_mobile LIKE ? ESCAPE '!')";
        $term='%'.strtr($filters['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        array_push($args,$term,$term,$term);
    }
    foreach (['service','status'] as $column) {
        if (!empty($filters[$column])) {$where[]="b.$column=?";$args[]=$filters[$column];}
    }
    foreach (['from'=>'>=','until'=>'<'] as $key=>$comparison) {
        if (!empty($filters[$key])) {$where[]="b.starts_at $comparison ?";$args[]=$filters[$key];}
    }
    $criteria=implode(' AND ',$where);
    $q=$db->prepare("SELECT COUNT(*) FROM bookings b WHERE $criteria");
    $q->execute($args);
    $total=(int)$q->fetchColumn();$pages=max(1,(int)ceil($total/$size));$page=min($page,$pages);$offset=($page-1)*$size;
    $order=['reference'=>'b.reference','schedule'=>'b.starts_at','customer'=>'b.customer_name','status'=>'b.status','created'=>'b.created_at'][$sort] ?? 'b.created_at';
    $dir=$direction==='asc'?'ASC':'DESC';
    $q=$db->prepare("SELECT b.id,b.reference,b.service,b.status,b.starts_at,b.customer_name,b.customer_mobile,c.name AS category,
        s.payable,s.currency,x.id AS assignment_id,v.registration,d.name AS driver
        FROM bookings b LEFT JOIN vehicle_categories c ON c.id=b.category_id
        LEFT JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(z.id) FROM booking_fare_snapshots z WHERE z.booking_id=b.id)
        LEFT JOIN trip_assignments x ON x.booking_id=b.id AND x.active_slot=1
        LEFT JOIN vehicles v ON v.id=x.vehicle_id LEFT JOIN drivers d ON d.id=x.driver_id
        WHERE $criteria ORDER BY $order $dir,b.id DESC LIMIT $size OFFSET $offset");
    $q->execute($args);
    return ['rows'=>$q->fetchAll(),'total'=>$total,'pages'=>$pages,'page'=>$page];
}

function booking_history_list(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT h.*,a.display_name FROM booking_status_history h LEFT JOIN admin_users a ON a.id=h.actor_id WHERE h.booking_id=? ORDER BY h.id DESC');
    $q->execute([$id]);
    return $q->fetchAll();
}

function booking_versions(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT payable,currency,kind,created_at,reason FROM booking_fare_snapshots WHERE booking_id=? ORDER BY id DESC');
    $q->execute([$id]);
    return $q->fetchAll();
}

function booking_rows_for_customer(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT id,reference,service,status,starts_at FROM bookings WHERE customer_id=? ORDER BY id DESC LIMIT 10');
    $q->execute([$customer]);
    return $q->fetchAll();
}

function booking_accept_revision(PDO $db,array $booking,array $quote,array $contact,array $estimate,int $actor): array
{
    $id=(int)$booking['id'];
    if (!$db->inTransaction() || !in_array($booking['status'],['new','confirmed'],true)) {
        throw new DomainException('This booking can no longer be revised.');
    }
    $request=json_decode($booking['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    if (($request['status'] ?? '')==='pending') {
        throw new DomainException('Resolve the requested cancellation before revising this booking.');
    }
    $query=$db->prepare('SELECT id FROM trip_assignments WHERE booking_id=? AND active_slot=1 FOR UPDATE');
    $query->execute([$id]);
    if ($query->fetchColumn()) {
        throw new DomainException('Release the existing assignment before accepting a changed trip.');
    }
    $trip=pricing_context($db,$quote,cab_business_timezone());
    $bookingSettings=settings_load($db,'booking-settings',settings_booking_defaults());
    $oldStart=DateTimeImmutable::createFromFormat('Y-m-d H:i:s',(string)$booking['starts_at'],new DateTimeZone('UTC'));
    $newStartUtc=$trip['start']->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $modKind=($oldStart && $oldStart->format('Y-m-d H:i:s')!==$newStartUtc) ? 'reschedule' : 'modification';
    settings_validate_modification_notice((string)$booking['starts_at'],$bookingSettings,$modKind);
    if ($trip['start']->getTimestamp()<=time()) {
        throw new DomainException('The revised pickup time must be in the future.');
    }
    $category=$trip['service']==='driver-only' ? null : pricing_active_master($db,'vehicle_categories',$trip['category_id']);
    if ($category && ($contact['passengers']>(int)$category['seats'] || $contact['luggage']>(int)$category['luggage'])) {
        throw new DomainException('The selected category no longer meets passenger or luggage requirements.');
    }
    $snapshot=booking_snapshot_latest($db,$id);
    if ($snapshot['currency']!==$estimate['currency']) {
        throw new DomainException('A booking revision must use the original booking currency.');
    }
    $utc=new DateTimeZone('UTC');
    $start=$trip['start']->setTimezone($utc)->format('Y-m-d H:i:s');
    $return=$trip['end'] ? $trip['end']->setTimezone($utc)->format('Y-m-d H:i:s') : null;
    $end=$return ?? ($trip['minutes']===null ? null : gmdate('Y-m-d H:i:s',$trip['start']->getTimestamp()+60*$trip['minutes']));
    booking_redeem($db,$id,$estimate['discount']['id'] ?? null,$estimate['pickup_date']);
    booking_snapshot($db,$id,$quote,$estimate,$actor,'quotation','Customer accepted revised trip terms.');
    $query=$db->prepare("UPDATE bookings SET status='new',service=?,category_id=?,pickup_id=?,drop_id=?,location_id=?,
        area_id=?,airport_id=?,terminal_id=?,package_id=?,direction=?,starts_at=?,return_at=?,quoted_end_at=?,
        pickup_address=?,drop_address=?,passengers=?,luggage=?,flight=?,requirements=?,terms_accepted_at=UTC_TIMESTAMP() WHERE id=?");
    $query->execute([$trip['service'],$trip['category_id'],$trip['pickup_id'],$trip['drop_id'],$trip['location_id'],$trip['area_id'],
        $trip['airport_id'],$trip['terminal_id'],$trip['package_id'],$trip['direction'] ?: null,$start,$return,$end,
        $contact['pickup_address'],$contact['drop_address'],$contact['passengers'],$contact['luggage'],$contact['flight'],$contact['requirements'],$id]);
    booking_history_add($db,$id,$actor,$booking['status'],'new','Customer accepted revised trip terms.');
    return ['id'=>$id,'reference'=>$booking['reference']];
}

function booking_group_rows(PDO $db,string $group): array
{
    $query=$db->prepare('SELECT id,reference,status,starts_at FROM bookings WHERE group_code=? ORDER BY starts_at,id');
    $query->execute([$group]);
    return $query->fetchAll();
}
