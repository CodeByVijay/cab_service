<?php

require_once __DIR__.'/billing.php';
require_once __DIR__.'/cms-media.php';

function payment_proof_methods(array $settings,bool $customer): array
{
    $methods = billing_enabled_methods($settings);
    unset($methods['cash'],$methods['online']);
    if ($customer) {
        $methods = array_intersect_key($methods,array_flip($settings['published_methods'] ?? []));
    }
    return $methods;
}

function payment_proof_destination(array $settings,string $method): array
{
    if (in_array($method,['upi','upi-qr'],true)) {
        return $settings['upi'] ?? [];
    }
    if (in_array($method,['bank','imps','neft','rtgs'],true)) {
        return $settings['bank'] ?? [];
    }
    return $settings['proof'][$method] ?? [];
}

function payment_proof_submit(PDO $db,int $bookingId,array $input,?array $upload,?int $actor): int
{
    if ($actor!==null && !cab_admin_can($db,$actor,'payments.payment-proofs.submit')) {
        throw new DomainException('Offline evidence recording permission is required.');
    }
    $written=null;
    $proofId = billing_transaction($db,$bookingId,function(array $booking) use ($db,$bookingId,$input,$upload,$actor,&$written): int {
        $key = billing_request_key($input['request_key'] ?? null);
        $query = $db->prepare('SELECT id,booking_id,submitted_by FROM payment_proofs WHERE request_key=?');
        $query->execute([$key]);
        if ($prior=$query->fetch()) {
            if ((int)$prior['booking_id']!==$bookingId || $actor!==($prior['submitted_by']===null ? null : (int)$prior['submitted_by'])) {
                throw new DomainException('Reload the payment form.');
            }
            return (int)$prior['id'];
        }
        $settings = company_settings($db,'payments');
        $method = billing_text($input['method'] ?? null,32,true);
        if (!isset(payment_proof_methods($settings,$actor===null)[$method])) {
            throw new DomainException('Select an available proof submission method.');
        }
        $summary = billing_summary($db,$booking);
        $amount = billing_minor($input['amount'] ?? null);
        if ($amount<=0) {
            throw new DomainException('Enter a positive payment amount.');
        }
        $destination = payment_proof_destination($settings,$method);
        $reference = billing_text($input['reference'] ?? null,120,!empty($destination['reference_required']) || $method==='cheque');
        $date = crm_utc(billing_text($input['paid_at'] ?? null,25,true));
        if ($date>gmdate('Y-m-d H:i:s')) {
            throw new DomainException('The payment date cannot be in the future.');
        }
        $purpose = billing_text($input['purpose'] ?? null,12,true);
        if (!in_array($purpose,['advance','partial','full','final'],true)
            || ($purpose==='final' && $booking['status']!=='completed')
            || ($purpose==='advance' && !in_array($booking['status'],['new','confirmed'],true))) {
            throw new DomainException('Select a valid payment purpose.');
        }
        $query = $db->prepare("SELECT COUNT(*) FROM payment_proofs WHERE booking_id=? AND
            (status='pending' OR submitted_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY)");
        $query->execute([$bookingId]);
        if ((int)$query->fetchColumn()>=20) {
            throw new DomainException('The booking has reached its recent proof limit. Contact support for help.');
        }
        if ($reference!=='') {
            $query = $db->prepare("SELECT id FROM payment_proofs WHERE booking_id=? AND method=? AND reference=? AND status='pending'");
            $query->execute([$bookingId,$method,$reference]);
            if ($query->fetchColumn()) {throw new DomainException('This reference is already under review.');}
        }
        $file = null;
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE || !empty($destination['screenshot_required'])) {
            $file = payment_save_evidence($upload);
            $written=$file['proof_path'];
        }
        $db->prepare('INSERT INTO payment_proofs (booking_id,request_key,method,reference,amount,currency,purpose,paid_at,
            payer,third_party,remarks,destination,proof_mime,proof_path,submitted_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$bookingId,$key,$method,$reference ?: null,pricing_money($amount),$summary['currency'],$purpose,$date,
                billing_text($input['payer'] ?? null,120,true),billing_text($input['third_party'] ?? null,200),
                billing_text($input['remarks'] ?? null,400),json_encode($destination,JSON_THROW_ON_ERROR),$file['proof_mime'] ?? null,$file['proof_path'] ?? null,$actor]);
        $id=(int)$db->lastInsertId();
        cab_record_activity($db,$actor,'payments.proof.submit.'.$id,'success');
        return $id;
    },static function () use (&$written): void {
        if ($written!==null) {@unlink(cms_media_file_path($written,'payment-evidence'));}
    });
    if ($proofId > 0) {
        require_once __DIR__ . '/../notification-delivery.php';
        $pfRow = payment_proof_row($db, $proofId);
        if ($pfRow && ($pfRow['status'] ?? '') === 'pending') {
            $pfCtx = notif_booking_context($db, $bookingId, [
                'reference_type' => 'payment_proof',
                'reference_id' => $proofId,
                'dedupe_suffix' => 'proof-submit:' . $proofId,
                'variables' => [
                    'submitted_amount' => (string) ($pfRow['currency'] ?? 'INR') . ' ' . number_format((float) ($pfRow['amount'] ?? 0), 2),
                    'payment_reference' => (string) ($pfRow['reference'] ?? ''),
                ],
            ]);
            notif_queue_event_safe($db, 'payment.proof_submitted', $pfCtx);
        }
    }
    return $proofId;
}

function payment_proof_row(PDO $db,int $id): ?array
{
    $query = $db->prepare('SELECT p.id,p.booking_id,p.method,p.reference,p.amount,p.currency,p.purpose,p.paid_at,p.payer,p.third_party,
        p.remarks,p.destination,p.proof_mime,p.status,p.submitted_by,p.submitted_at,p.resolved_by,p.resolved_at,p.decision_reason,
        p.payment_id,b.reference booking_reference,b.customer_name,a.display_name recorder,v.display_name reviewer,
        payment.amount verified_amount,payment.reference verified_reference,payment.credited_at
        FROM payment_proofs p JOIN bookings b ON b.id=p.booking_id
        LEFT JOIN admin_users a ON a.id=p.submitted_by LEFT JOIN admin_users v ON v.id=p.resolved_by
        LEFT JOIN payments payment ON payment.id=p.payment_id WHERE p.id=?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function payment_proof_file(PDO $db,int $id): ?array
{
    $query = $db->prepare('SELECT proof_mime,proof_path FROM payment_proofs WHERE id=? AND proof_path IS NOT NULL');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function payment_proof_list(PDO $db,array $filters,int $page=1,?int $booking=null): array
{
    $where = [];
    $params = [];
    if ($booking) {$where[]='p.booking_id=?'; $params[]=$booking;}
    if (!empty($filters['query'])) {
        $term='%'.billing_text($filters['query'],100).'%';
        $where[]='(b.reference LIKE ? OR b.customer_name LIKE ? OR p.reference LIKE ?)';
        array_push($params,$term,$term,$term);
    }
    foreach (['status','method'] as $field) {
        if (!empty($filters[$field])) {$where[]='p.'.$field.'=?'; $params[]=billing_text($filters[$field],32);}
    }
    if (!empty($filters['date'])) {
        $from = crm_utc(billing_text($filters['date'],10).'T00:00');
        $where[]='p.submitted_at>=? AND p.submitted_at<DATE_ADD(?,INTERVAL 1 DAY)';
        array_push($params,$from,$from);
    }
    foreach (['min'=>'>=','max'=>'<='] as $field=>$operator) {
        if (isset($filters[$field]) && $filters[$field]!=='') {
            $where[]='p.amount'.$operator.'?'; $params[]=pricing_money(billing_minor($filters[$field]));
        }
    }
    $from=' FROM payment_proofs p JOIN bookings b ON p.booking_id=b.id'.($where ? ' WHERE '.implode(' AND ',$where) : '');
    $query=$db->prepare('SELECT COUNT(*)'.$from);
    $query->execute($params);
    $count=(int)$query->fetchColumn();
    $pages=max(1,(int)ceil($count/25));
    $page=max(1,min($page,$pages));
    $offset=($page-1)*25;
    $query=$db->prepare('SELECT p.id,p.booking_id,p.amount,p.currency,p.method,p.reference,p.status,p.submitted_at,p.decision_reason,
        p.payment_id,b.reference booking_reference,b.customer_name'.$from." ORDER BY p.id DESC LIMIT 25 OFFSET $offset");
    $query->execute($params);
    return ['rows'=>$query->fetchAll(),'page'=>$page,'pages'=>$pages];
}

function payment_proof_resolve(PDO $db,int $id,string $action,array $input,int $actor): int
{
    $row=payment_proof_row($db,$id);
    $permissions=['approve'=>'verify','reject'=>'reject','correct'=>'reject'];
    if (!$row || !isset($permissions[$action]) || !cab_admin_can($db,$actor,'payments.payment-proofs.'.$permissions[$action])) {
        throw new DomainException('Payment evidence or review permission is unavailable.');
    }
    $resolvedPaymentId = null;
    $resolvedId = billing_transaction($db,(int)$row['booking_id'],function(array $booking) use ($db,$id,$action,$input,$actor,&$resolvedPaymentId): int {
        $proof=payment_proof_row($db,$id);
        if ($proof['status']!=='pending') {
            throw new DomainException('This proof already has a decision.');
        }
        $reason=billing_text($input['reason'] ?? null,400,$action!=='approve');
        $payment=null;
        $status=$action==='correct' ? 'correction' : 'rejected';
        if ($action==='approve') {
            $amount=billing_minor($input['amount'] ?? null);
            $destination=json_decode($proof['destination'] ?? '{}',true,512,JSON_THROW_ON_ERROR);
            $reference=billing_text($input['reference'] ?? null,120,!empty($destination['reference_required']) || $proof['method']==='cheque');
            if (($amount!==billing_minor($proof['amount']) || $reference!==($proof['reference'] ?? '')) && $reason==='') {
                throw new DomainException('Explain the difference between the submitted and verified evidence.');
            }
            $at=crm_utc(billing_text($input['credit_at'] ?? null,25,true));
            if ($at>gmdate('Y-m-d H:i:s')) {throw new DomainException('The credit date cannot be in the future.');}
            billing_check_posting($db,$booking,billing_summary($db,$booking),$amount,$proof['currency'],
                $proof['method'],$reference,$actor,$input);
            $db->prepare("INSERT INTO payments(booking_id,request_key,amount,currency,method,reference,status,purpose,paid_at,
                remarks,recorded_by,verified_by,verified_at,reference_checked,channel,decision_reason,credited_at)
                VALUES(?,?,?,?,?,?,'successful',?,?,?,?,?,UTC_TIMESTAMP(),1,?,?,?)")
                ->execute([$booking['id'],random_bytes(32),pricing_money($amount),$proof['currency'],$proof['method'],$reference ?: null,
                    $proof['purpose'],$at,$proof['remarks'],$proof['submitted_by'] ?? $actor,$actor,
                    $proof['submitted_by']===null?'customer-proof':'offline-proof',$reason ?: null,$at]);
            $payment=(int)$db->lastInsertId();
            $resolvedPaymentId = $payment;
            $status='approved';
        }
        $db->prepare('UPDATE payment_proofs SET status=?,resolved_by=?,resolved_at=UTC_TIMESTAMP(),decision_reason=?,payment_id=? WHERE id=?')
            ->execute([$status,$actor,$reason ?: null,$payment,$id]);
        cab_record_activity($db,$actor,'payments.proof.'.$action.'.'.$id,'success');
        return $id;
    });
    require_once __DIR__ . '/../notification-delivery.php';
    $pCtx = notif_booking_context($db, (int) $row['booking_id'], [
        'dedupe_suffix' => 'proof:' . $id,
        'variables' => [
            'verified_payment_amount' => (string) ($row['currency'] ?? 'INR') . ' ' . number_format((float) ($action === 'approve' ? ($input['amount'] ?? $row['amount'] ?? 0) : ($row['amount'] ?? 0)), 2),
        ],
    ]);
    if ($action === 'approve') {
        notif_queue_event_safe($db, 'payment.verified', $pCtx);
        if ($resolvedPaymentId) {
            $rCtx = $pCtx;
            $rCtx['reference_type'] = 'payment';
            $rCtx['reference_id'] = $resolvedPaymentId;
            $rCtx['document'] = ['type' => 'payment', 'id' => $resolvedPaymentId, 'booking_id' => (int) $row['booking_id']];
            notif_queue_event_safe($db, 'payment.receipt_generated', $rCtx);
        }
    } else {
        notif_queue_event_safe($db, 'payment.rejected', $pCtx);
    }
    return $resolvedId;
}

function payment_send_private_image(array $file,string $name): void
{
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $mime=$file['proof_mime'];
    if (!isset($extensions[$mime]) || empty($file['proof_path'])) {
        http_response_code(404);
        return;
    }
    $path=cms_media_file_path($file['proof_path'],'payment-evidence');
    $bytes=is_file($path) ? @file_get_contents($path,false,null,0,2*1024*1024+1) : false;
    if (!is_string($bytes) || strlen($bytes)>2*1024*1024 ||
        (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes)!==$mime) {
        http_response_code(404);
        return;
    }
    cab_private_headers();
    header('Content-Type: '.$mime);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Disposition: attachment; filename="'.$name.'.'.$extensions[$mime].'"');
    echo $bytes;
}

function payment_save_evidence(?array $upload): array
{
    $file=cms_media_upload_values($upload);
    $name=cms_media_file_name(bin2hex(random_bytes(16)),$file[1]);
    cms_media_write_file($name,$file[5],'payment-evidence');
    return ['proof_mime'=>$file[1],'proof_path'=>$name];
}

function booking_payment_history(PDO $db,int $booking): array
{
    $query=$db->prepare("SELECT id,amount,currency,method,purpose,COALESCE(credited_at,paid_at) paid_at,status,reversed_at FROM payments
        WHERE booking_id=? AND corporate_customer_id IS NULL AND status='successful' ORDER BY paid_at DESC,id DESC");
    $query->execute([$booking]);
    $payments=$query->fetchAll();
    $query=$db->prepare('SELECT r.id,r.amount,r.status,r.requested_at,r.processed_at FROM refunds r
        JOIN payments p ON p.id=r.payment_id WHERE p.booking_id=? AND p.corporate_customer_id IS NULL ORDER BY r.id DESC');
    $query->execute([$booking]);
    return ['payments'=>$payments,'refunds'=>$query->fetchAll()];
}
