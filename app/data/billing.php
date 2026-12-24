<?php

require_once __DIR__ . '/../bookings.php';
require_once __DIR__ . '/trips.php';
require_once __DIR__ . '/company.php';

function billing_methods(): array
{
    return ['cash'=>'Cash','upi-qr'=>'UPI QR','upi'=>'UPI ID','bank'=>'Bank Transfer','imps'=>'IMPS','neft'=>'NEFT',
        'rtgs'=>'RTGS','card'=>'Card / POS (manual)','cheque'=>'Cheque','online'=>'Online Payment (manual record)','other'=>'Other'];
}

function billing_text($value, int $limit, bool $required = false): string
{
    $value = pricing_text($value);
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $limit || strpos($value, "\0") !== false) {
        throw new DomainException('Check required fields and their maximum lengths.');
    }
    return $value;
}

function billing_request_key($value): string
{
    if (!is_string($value) || !preg_match('/\A[a-f0-9]{64}\z/', $value)) {
        throw new DomainException('Reload the form and try again.');
    }
    return hex2bin($value);
}

function billing_minor($amount): int
{
    if ((!is_string($amount) && !is_int($amount)) ||
        !preg_match('/\A([0-9]{1,10})(?:\.([0-9]{1,2}))?\z/',(string)$amount,$parts)) {
        throw new DomainException('Use a non-negative amount with up to two decimal places.');
    }
    return (int)$parts[1]*100 + (int)str_pad($parts[2] ?? '',2,'0');
}

function billing_summary(PDO $db, array $booking, ?array $snapshot = null, ?array $actual = null): array
{
    $id = (int) $booking['id'];
    $snapshot = $snapshot ?? booking_snapshot_latest($db, $id);
    $actual = $actual ?? trip_actual_record($db, $id);
    $estimated = billing_minor($snapshot['payable']);
    $final = isset($actual['final_payable']) ? billing_minor($actual['final_payable']) : null;
    $cancellation = json_decode($booking['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    $payable = $booking['status'] === 'cancelled' ? (int)($cancellation['fee'] ?? 0) : ($final ?? $estimated);
    $query = $db->prepare("SELECT COALESCE(SUM(amount*100),0) received,
        COALESCE(SUM(CASE WHEN purpose='advance' THEN amount*100 ELSE 0 END),0) advance
        FROM payments WHERE booking_id=? AND corporate_customer_id IS NULL AND status='successful' AND reversed_at IS NULL");
    $query->execute([$id]);
    $totals = $query->fetch();
    $query = $db->prepare("SELECT COALESCE(SUM(r.amount*100),0) FROM refunds r JOIN payments p ON p.id=r.payment_id
        WHERE p.booking_id=? AND p.corporate_customer_id IS NULL AND r.status='processed'");
    $query->execute([$id]);
    $refunded = (int) $query->fetchColumn();
    $received = (int) $totals['received'];
    $q=$db->prepare("SELECT COALESCE(SUM(a.amount*100),0) FROM corporate_payment_allocations a JOIN payments p ON p.id=a.payment_id
        WHERE a.booking_id=? AND a.reversed_at IS NULL AND p.status='successful' AND p.reversed_at IS NULL");
    $q->execute([$id]);
    $allocated=(int)$q->fetchColumn();
    $received+=$allocated;
    $net = $received - $refunded;
    $query = $db->prepare('SELECT i.id FROM invoices i LEFT JOIN corporate_invoice_trips t ON t.invoice_id=i.id AND t.active_slot=1 WHERE (i.booking_id=? OR t.booking_id=?) AND i.active_slot=1 LIMIT 1');
    $query->execute([$id,$id]);
    return [
        'currency'=>$snapshot['currency'],'estimated'=>$estimated,'final'=>$final,'payable'=>$payable,
        'received'=>$received,'advance'=>(int)$totals['advance'],'refunded'=>$refunded,'net'=>$net,
        'outstanding'=>max(0,$payable-$net),'excess'=>max(0,$net-$payable),
        'status'=>$net>$payable ? 'Excess received' : ($net===$payable ? 'Settled' : ($net ? 'Partially paid' : 'Unpaid')),
        'invoice_id'=>$query->fetchColumn() ?: null,
    ];
}

function billing_row(PDO $db, string $type, int $id): ?array
{
    $sources = [
        'payment'=>"SELECT p.*,b.reference booking_reference,b.customer_name,b.customer_id,
            a.display_name recorder,v.display_name verifier,x.display_name reverser,c.display_name collector,dr.name driver_collector
            FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN admin_users a ON a.id=p.recorded_by
            LEFT JOIN admin_users v ON v.id=p.verified_by LEFT JOIN admin_users x ON x.id=p.reversed_by
            LEFT JOIN admin_users c ON c.id=p.collected_by LEFT JOIN drivers dr ON dr.id=p.collector_driver_id WHERE p.id=?",
        'refund'=>"SELECT r.id,r.payment_id,r.request_key,r.amount,r.reason,r.kind,r.status,r.method,r.reference,r.requested_at,
            r.approved_at,r.processed_at,r.history,r.proof_mime,p.booking_id,p.reference payment_reference,p.currency,b.reference booking_reference,b.customer_name,b.cancellation_finance,
            a.display_name requester,v.display_name approver,x.display_name processor
            FROM refunds r JOIN payments p ON p.id=r.payment_id JOIN bookings b ON b.id=p.booking_id
            JOIN admin_users a ON a.id=r.requested_by LEFT JOIN admin_users v ON v.id=r.approved_by
            LEFT JOIN admin_users x ON x.id=r.processed_by WHERE r.id=?",
        'invoice'=>"SELECT i.*,b.reference booking_reference,b.customer_name,b.customer_id
            FROM invoices i JOIN bookings b ON b.id=i.booking_id WHERE i.id=?",
    ];
    $query = $db->prepare($sources[$type]);
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function billing_transaction(PDO $db, int $bookingId, callable $operation, ?callable $afterRollback=null): int
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        require_once __DIR__.'/corporate.php';
        corporate_lock_booking($db,$bookingId);
        $booking = booking_detail($db, $bookingId, true);
        if (!$booking) {
            throw new DomainException('Select an existing booking.');
        }
        $result = $operation($booking);
        $db->commit();
        return $result;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
            if ($afterRollback) {$afterRollback();}
        }
        throw $failure;
    }
}

function billing_reference_scope(string $method): string
{
    $scope = $method;
    if (in_array($method,['upi','upi-qr'],true)) {$scope='upi';}
    if (in_array($method,['bank','imps','neft','rtgs'],true)) {$scope='bank';}
    return $scope;
}

function billing_reference_used(PDO $db,string $method,string $reference,?int $ignore=null): bool
{
    if ($reference==='') {return false;}
    $query = $db->prepare("SELECT id FROM payments WHERE reference_scope=? AND TRIM(reference)=?
        AND status='successful' AND reversed_at IS NULL AND id<>? LIMIT 1");
    $query->execute([billing_reference_scope($method),$reference,$ignore ?? 0]);
    return (bool)$query->fetchColumn();
}

function billing_enabled_methods(array $settings): array
{
    $defaults = ['cash','upi','bank','card','online','other'];
    $methods = array_intersect_key(billing_methods(),array_flip($settings['methods'] ?? $defaults));
    if (isset($methods['other']) && !empty($settings['other_label'])) {
        $methods['other'] = $settings['other_label'];
    }
    return $methods;
}

function billing_check_posting(PDO $db,array $booking,array $summary,int $amount,string $currency,string $method,
    string $reference,int $actor,array $input,?int $id=null,bool $accountPayment=false): void
{
    if ($amount<=0 || $currency!==$summary['currency']) {
        throw new DomainException('Enter a verified amount in the booking currency.');
    }
    // New account payments pass an already authorized flag; proof POST data cannot set it.
    if ($id) {
        $q=$db->prepare('SELECT corporate_customer_id FROM payments WHERE id=?');$q->execute([$id]);$accountPayment=(bool)$q->fetchColumn();
    }
    if (!$accountPayment && ($amount>$summary['outstanding'] || $booking['status']==='cancelled')) {
        if (($input['excess'] ?? '')!=='1' || !cab_admin_can($db,$actor,'payments.payment-transactions.excess')) {
            throw new DomainException('This payment exceeds the current booking balance. Use authorized excess payment recording.');
        }
        billing_text($input['reason'] ?? null,400,true);
    }
    if (billing_reference_used($db,$method,$reference,$id)) {
        throw new DomainException('A verified payment already uses this transaction reference.');
    }
}

function billing_payment(PDO $db, int $bookingId, ?int $id, string $action, array $input, int $actor): int
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $becameVerified = false;
    $paymentId = billing_transaction($db, $bookingId, function (array $booking) use ($db,$bookingId,$id,$action,$input,$actor,&$becameVerified) {
        if ($action === 'record') {
            $key = billing_request_key($input['request_key'] ?? null);
            $query = $db->prepare('SELECT id,booking_id,recorded_by FROM payments WHERE request_key=?');
            $query->execute([$key]);
            if ($existing = $query->fetch()) {
                if ((int)$existing['booking_id'] !== $bookingId || (int)$existing['recorded_by'] !== $actor) {
                    throw new DomainException('Reload the form and try again.');
                }
                return (int) $existing['id'];
            }
            $accountPayment=($input['corporate_payment'] ?? '')==='1';
            if ($accountPayment) {
                corporate_account($db,(int)$booking['customer_id']);corporate_require($db,$actor,'payments.corporate-billing.allocate');
            }
            $summary = billing_summary($db, $booking);
            $purpose = billing_text($input['purpose'] ?? null, 12, true);
            if (!in_array($purpose, ['advance','partial','full','final'], true) || ($purpose==='final' && $booking['status']!=='completed') ||
                ($purpose === 'advance' && !in_array($booking['status'], ['new','confirmed'], true))) {
                throw new DomainException('Select a valid purpose for the current booking state.');
            }
            $amount = $purpose === 'full' ? $summary['outstanding'] : billing_minor($input['amount'] ?? null);
            $method = billing_text($input['method'] ?? null, 32, true);
            $settings = company_settings($db, 'payments');
            if (!isset(billing_enabled_methods($settings)[$method])) {
                throw new DomainException('Select an enabled payment method.');
            }
            $reference = billing_text($input['reference'] ?? null, 120, $method !== 'cash' && $method !== 'other');
            $paidAt = crm_utc(billing_text($input['paid_at'] ?? null, 25, true));
            if ($paidAt > gmdate('Y-m-d H:i:s')) {
                throw new DomainException('The payment date cannot be in the future.');
            }
            if ($amount<=0) {throw new DomainException('Enter a positive payment amount.');}
            if ($accountPayment || $amount>$summary['outstanding'] || $booking['status']==='cancelled') {
                billing_check_posting($db,$booking,$summary,$amount,$summary['currency'],$method,$reference,$actor,$input,null,$accountPayment);
            }
            $remarks = billing_text($input['remarks'] ?? null, 400);
            $collector = null;
            $driver = null;
            $stage = null;
            $independent = false;
            $direct = false;
            if ($method==='cash') {
                if (!cab_admin_can($db,$actor,'payments.payment-transactions.cash-record')) {
                    throw new DomainException('Cash collection permission is required.');
                }
                $stage=billing_text($input['collection_stage'] ?? 'office',20,true);
                if (!in_array($stage,['office','booking','before-trip','during-trip','after-trip'],true)) {
                    throw new DomainException('Select a valid cash collection stage.');
                }
                $collectorType=billing_text($input['collector_type'] ?? 'staff',10,true);
                if (!in_array($collectorType,['staff','driver'],true)) {throw new DomainException('Select a valid collector type.');}
                $driver=$collectorType==='driver' ? pricing_id($input['collector_driver_id'] ?? null) : null;
                $collector=$collectorType==='staff' ? (pricing_id($input['collected_by'] ?? null) ?? $actor) : null;
                require_once __DIR__.'/cash-collections.php';
                cash_collector_lock($db,$collector,$driver,true);
                if ($driver!==null) {
                    $query=$db->prepare('SELECT id FROM trip_assignments WHERE booking_id=? AND driver_id=? LIMIT 1');
                    $query->execute([$bookingId,$driver]);
                    if (!$query->fetchColumn()) {throw new DomainException('Select a driver assigned to this booking.');}
                }
                if ($collectorType==='driver' && !$driver) {throw new DomainException('Select an assigned driver.');}
                $independent = ($settings['cash_policy'] ?? 'independent')==='independent'
                    || !cab_admin_can($db,$actor,'payments.payment-transactions.cash-direct');
                $direct = ($input['cash_direct'] ?? '')==='1';
                if ($direct && $independent) {
                    throw new DomainException('This collection requires a separate cash approval.');
                }
            }
            if ($direct) {billing_check_posting($db,$booking,$summary,$amount,$summary['currency'],$method,$reference,$actor,$input,null,$accountPayment);}
            $db->prepare("INSERT INTO payments(booking_id,request_key,amount,currency,method,reference,status,purpose,paid_at,remarks,decision_reason,
                recorded_by,collected_by,collector_driver_id,cash_independent,verified_by,verified_at,reference_checked,collection_stage,credited_at)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $bookingId,$key,pricing_money($amount),$summary['currency'],$method,$reference ?: null,$direct?'successful':'pending',
                $purpose,$paidAt,$remarks ?: null,
                billing_text($input['reason'] ?? null,400) ?: null,$actor,$collector,$driver,(int)$independent,$direct?$actor:null,
                $direct?gmdate('Y-m-d H:i:s'):null,(int)$direct,$stage,$direct?$paidAt:null
            ]);
            $id = (int) $db->lastInsertId();
            if ($accountPayment) {$db->prepare('UPDATE payments SET corporate_customer_id=? WHERE id=?')->execute([$booking['customer_id'],$id]);}
            if ($direct && $driver!==null) {
                require_once __DIR__.'/driver-finance.php';
                driver_finance_check_reservations(driver_finance_balance($db,$driver,$summary['currency']));
            }
            if ($direct) {
                $becameVerified = true;
            }
        } else {
            $row = $id ? billing_row($db, 'payment', $id) : null;
            if (!$row || (int)$row['booking_id'] !== $bookingId) {
                throw new DomainException('Payment record not found.');
            }
            if ($action === 'reverse' && $row['status'] === 'successful' && !$row['reversed_at']) {
                $reason = billing_text($input['reason'] ?? null, 400, true);
                $query = $db->prepare("SELECT COUNT(*) FROM refunds WHERE payment_id=? AND status IN ('requested','approved','processed')");
                $query->execute([$id]);
                if ($query->fetchColumn()) {
                    throw new DomainException('Resolve the linked refund history before reversing this payment.');
                }
                if ($row['method']==='cash' && ($row['collected_by'] || $row['collector_driver_id'])) {
                    require_once __DIR__.'/cash-collections.php';
                    $staff=$row['collected_by'] ? (int)$row['collected_by'] : null;
                    $driver=$row['collector_driver_id'] ? (int)$row['collector_driver_id'] : null;
                    cash_collector_lock($db,$staff,$driver);
                    if ($driver===null && cash_balance($db,$staff,$driver,$row['currency'])['available']<billing_minor($row['amount'])) {
                        throw new DomainException('Resolve deposits reserved against this collector balance before reversing the payment.');
                    }
                }
                $db->prepare('UPDATE payments SET reversed_at=UTC_TIMESTAMP(),reversed_by=?,reversal_reason=? WHERE id=?')
                    ->execute([$actor,$reason,$id]);
                if ($row['collector_driver_id']) {
                    require_once __DIR__.'/driver-finance.php';
                    $finance=driver_finance_balance($db,(int)$row['collector_driver_id'],$row['currency']);
                    driver_finance_check_reversal($finance,-1);
                }
            } elseif ($row['status'] === 'pending' && in_array($action, ['successful','failed','cancelled'], true)) {
                $credit=null;
                if ($row['method']==='cash' && ($row['collected_by'] || $row['collector_driver_id'])) {
                    require_once __DIR__.'/cash-collections.php';
                    cash_collector_lock($db,$row['collected_by'] ? (int)$row['collected_by'] : null,
                        $row['collector_driver_id'] ? (int)$row['collector_driver_id'] : null);
                }
                if ($action === 'successful') {
                    $entered=pricing_text($input['credit_at'] ?? null);
                    $credit=$entered==='' ? $row['paid_at'] : crm_utc(billing_text($entered,25,true));
                    if (($row['method']==='cheque' && $entered==='') || $credit>gmdate('Y-m-d H:i:s') ||
                        ($row['method']==='cheque' && substr($credit,0,16)<substr($row['paid_at'],0,16))) {
                        throw new DomainException('Enter the actual credit or cheque clearance date.');
                    }
                    $summary = billing_summary($db, $booking);
                    if ($row['method']==='cash' && (!cab_admin_can($db,$actor,'payments.payment-transactions.cash-approve') ||
                        $row['cash_independent'] && in_array($actor,[(int)$row['collected_by'],(int)$row['recorded_by']],true))) {
                        throw new DomainException('An independent authorized cash approver is required.');
                    }
                    billing_check_posting($db,$booking,$summary,billing_minor($row['amount']),$row['currency'],
                        $row['method'],$row['reference'] ?? '',$actor,$input,$id);
                }
                $reason = billing_text($input['reason'] ?? null,400,in_array($row['method'],['cheque','cash'],true) && $action==='failed');
                $db->prepare('UPDATE payments SET status=?,verified_by=?,verified_at=UTC_TIMESTAMP(),reference_checked=1,
                    decision_reason=?,credited_at=? WHERE id=?')->execute([$action,$actor,$reason ?: null,$credit,$id]);
                if ($action==='successful' && $row['collector_driver_id']) {
                    require_once __DIR__.'/driver-finance.php';
                    driver_finance_check_reservations(driver_finance_balance($db,(int)$row['collector_driver_id'],$row['currency']));
                }
                if ($action === 'successful') {
                    $becameVerified = true;
                }
            } else {
                throw new DomainException('This action is unavailable in the current payment state.');
            }
        }
        cab_record_activity($db, $actor, 'payments.transaction.' . $action . '.' . $id, 'success');
        return $id;
    });
    if ($becameVerified && $paymentId > 0) {
        require_once __DIR__ . '/../notification-delivery.php';
        $pRow = billing_row($db, 'payment', $paymentId);
        if ($pRow && ($pRow['status'] ?? '') === 'successful' && empty($pRow['reversed_at'])) {
            $pCtx = notif_booking_context($db, $bookingId, [
                'reference_type' => 'payment',
                'reference_id' => $paymentId,
                'dedupe_suffix' => 'payment:' . $paymentId,
                'document' => ['type' => 'payment', 'id' => $paymentId, 'booking_id' => $bookingId],
                'variables' => [
                    'verified_payment_amount' => (string) ($pRow['currency'] ?? 'INR') . ' ' . number_format((float) ($pRow['amount'] ?? 0), 2),
                ],
            ]);
            notif_queue_event_safe($db, 'payment.verified', $pCtx);
            notif_queue_event_safe($db, 'payment.receipt_generated', $pCtx);
        }
    }
    return $paymentId;
}

function billing_refundable(PDO $db, int $paymentId): int
{
    $source=billing_row($db,'payment',$paymentId);
    $booking=$source ? booking_detail($db,(int)$source['booking_id']) : null;
    return $booking ? billing_refund_available($db,$booking,$paymentId,'other') : 0;
}

function billing_refund_available(PDO $db,array $booking,int $paymentId,string $kind,?int $ignore=null): int
{
    $query=$db->prepare("SELECT (p.amount-COALESCE(SUM(r.amount),0))*100
        FROM payments p LEFT JOIN refunds r ON r.payment_id=p.id AND r.status IN ('requested','approved','processed')
        AND r.id<>? WHERE p.id=? AND p.status='successful' AND p.reversed_at IS NULL GROUP BY p.id,p.amount");
    $query->execute([$ignore ?? 0,$paymentId]);
    $available=(int)$query->fetchColumn();
    if ($booking['status']==='cancelled' || in_array($kind,['excess','fare-reduction'],true)) {
        $query=$db->prepare("SELECT COALESCE(SUM(r.amount*100),0) FROM refunds r JOIN payments p ON p.id=r.payment_id
            WHERE p.booking_id=? AND r.status IN ('requested','approved') AND r.id<>?");
        $query->execute([$booking['id'],$ignore ?? 0]);
        $reserved=(int)$query->fetchColumn();
        $balance=billing_summary($db,$booking);
        if (empty(billing_row($db,'payment',$paymentId)['corporate_customer_id'])) {
            $available=min($available,max(0,$balance['net']-$balance['payable']-$reserved));
        }
    }
    $q=$db->prepare('SELECT COALESCE(SUM(amount*100),0) FROM corporate_payment_allocations WHERE payment_id=? AND reversed_at IS NULL');$q->execute([$paymentId]);
    $available=max(0,$available-(int)$q->fetchColumn());
    return $available;
}

function billing_refund_file(PDO $db,int $id): ?array
{
    $query=$db->prepare("SELECT proof_mime,proof_path FROM refunds WHERE id=? AND status='processed' AND proof_path IS NOT NULL");
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function billing_refund(PDO $db, int $paymentId, ?int $id, string $action, array $input, int $actor): int
{
    $payment = billing_row($db, 'payment', $paymentId);
    if (!$payment) {
        throw new DomainException('Select an existing payment.');
    }
    $written=null;
    $refundId = billing_transaction($db,(int)$payment['booking_id'],function (array $booking) use ($db,$paymentId,$id,$action,$input,$actor,&$written) {
        if ($action === 'request') {
            $key = billing_request_key($input['request_key'] ?? null);
            $query = $db->prepare('SELECT id,payment_id,requested_by FROM refunds WHERE request_key=?');
            $query->execute([$key]);
            if ($existing = $query->fetch()) {
                if ((int)$existing['payment_id'] !== $paymentId || (int)$existing['requested_by'] !== $actor) {
                    throw new DomainException('Reload the form and try again.');
                }
                return (int) $existing['id'];
            }
            $amount = billing_minor($input['amount'] ?? null);
            $kind=billing_text($input['kind'] ?? 'other',20,true);
            if (!in_array($kind,['cancellation','excess','fare-reduction','duplicate','other'],true)
                || $kind==='cancellation' && $booking['status']!=='cancelled') {
                throw new DomainException('Choose a refund type applicable to the booking.');
            }
            if ($amount <= 0 || $amount > billing_refund_available($db,$booking,$paymentId,$kind)) {
                throw new DomainException('Enter an amount within the available refundable balance.');
            }
            $reason = billing_text($input['reason'] ?? null, 400, true);
            $history = [['status'=>'requested','at'=>gmdate('Y-m-d H:i:s'),'actor'=>$actor]];
            $db->prepare("INSERT INTO refunds(payment_id,request_key,amount,reason,kind,status,requested_by,history)
                VALUES(?,?,?,?,?,'requested',?,?)")->execute([
                $paymentId,$key,pricing_money($amount),$reason,$kind,$actor,json_encode($history, JSON_THROW_ON_ERROR)
            ]);
            $id = (int)$db->lastInsertId();
        } else {
            $row = $id ? billing_row($db, 'refund', $id) : null;
            $transitions = ['requested'=>['approved','rejected','cancelled'],'approved'=>['processed','failed','cancelled']];
            if (!$row || (int)$row['payment_id'] !== $paymentId || !in_array($action, $transitions[$row['status']] ?? [], true)) {
                throw new DomainException('This action is unavailable in the current refund state.');
            }
            if (in_array($action,['approved','processed'],true) &&
                billing_minor($row['amount'])>billing_refund_available($db,$booking,$paymentId,$row['kind'],$id)) {
                throw new DomainException('This refund no longer fits the refundable balance. Review other reservations or the cancellation charge.');
            }
            $reason = billing_text($input['transition_reason'] ?? null, 400, in_array($action, ['rejected','cancelled','failed'], true));
            $history = json_decode($row['history'], true, 512, JSON_THROW_ON_ERROR);
            $history[] = ['status'=>$action,'at'=>gmdate('Y-m-d H:i:s'),'actor'=>$actor,'reason'=>$reason];
            $sql = 'UPDATE refunds SET status=?,history=?';
            $values = [$action,json_encode($history, JSON_THROW_ON_ERROR)];
            if ($action === 'approved') {
                $sql .= ',approved_by=?,approved_at=UTC_TIMESTAMP()';
                $values[] = $actor;
            }
            if ($action === 'processed') {
                $method = billing_text($input['method'] ?? null, 32, true);
                if (!isset(billing_methods()[$method])) {
                    throw new DomainException('Select the method used to send the refund.');
                }
                $at = empty($input['processed_at']) ? gmdate('Y-m-d H:i:s') : crm_utc(billing_text($input['processed_at'],25,true));
                if ($at>gmdate('Y-m-d H:i:s') || substr($at,0,16)<substr($row['requested_at'],0,16)) {
                    throw new DomainException('Enter the actual refund time between the request and now.');
                }
                $reference=billing_text($input['reference'] ?? null,120,!in_array($method,['cash','other'],true));
                if ($reference!=='') {
                    $query=$db->prepare("SELECT id FROM refunds WHERE reference_scope=? AND TRIM(reference)=? AND status='processed' LIMIT 1");
                    $query->execute([billing_reference_scope($method),$reference]);
                    if ($query->fetchColumn()) {throw new DomainException('This refund transaction reference was already processed.');}
                }
                $proof=null;
                if (($input['proof']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                    require_once __DIR__.'/payment-proofs.php';
                    $proof=payment_save_evidence($input['proof']);
                    $written=$proof['proof_path'];
                }
                $sql .= ',processed_by=?,processed_at=?,method=?,reference=?,proof_mime=?,proof_path=?,reference_checked=1';
                array_push($values,$actor,$at,$method,$reference ?: null,$proof['proof_mime'] ?? null,$proof['proof_path'] ?? null);
            }
            $values[] = $id;
            $db->prepare($sql . ' WHERE id=?')->execute($values);
        }
        cab_record_activity($db, $actor, 'payments.refund.' . $action . '.' . $id, 'success');
        return $id;
    },static function () use (&$written): void {
        if ($written!==null) {@unlink(cms_media_file_path($written,'payment-evidence'));}
    });
    if ($action === 'processed' && $refundId > 0) {
        require_once __DIR__ . '/../notification-delivery.php';
        $refRow = billing_row($db, 'refund', $refundId);
        $rAmt = $refRow ? ((string) ($refRow['currency'] ?? $payment['currency'] ?? 'INR') . ' ' . number_format((float) ($refRow['amount'] ?? 0), 2)) : '';
        $rCtx = notif_booking_context($db, (int) $payment['booking_id'], [
            'reference_type' => 'refund',
            'reference_id'   => $refundId,
            'document'       => ['type' => 'refund', 'id' => $refundId, 'booking_id' => (int) $payment['booking_id']],
            'variables'      => ['refund_amount' => $rAmt],
        ]);
        notif_queue_event_safe($db, 'refund.processed', $rCtx);
    }
    return $refundId;
}
