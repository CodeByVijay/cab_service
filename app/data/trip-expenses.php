<?php

require_once __DIR__.'/expense-rules.php';

function trip_expense_rows(PDO $db,int $booking): array
{
    $query=$db->prepare('SELECT * FROM trip_expenses WHERE booking_id=? ORDER BY id');
    $query->execute([$booking]);
    return $query->fetchAll();
}

function trip_expense_proof(PDO $db,int $id): ?array
{
    $query=$db->prepare('SELECT f.* FROM trip_expenses e JOIN b2_files f ON f.id=e.receipt_file_id WHERE e.id=?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function trip_expense_record(PDO $db,int $booking,array $input,?array $file,int $actor): int
{
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    return billing_transaction($db,$booking,function (array $record) use ($db,$booking,$input,$file,$actor): int {
        if ($record['status']!=='ongoing') {throw new DomainException('Record an expense while the trip is ongoing.');}
        $key=billing_request_key($input['request_key'] ?? null);
        $query=$db->prepare('SELECT id,booking_id,recorded_by FROM trip_expenses WHERE request_key=?');
        $query->execute([$key]);
        if ($existing=$query->fetch()) {
            if ((int)$existing['booking_id']!==$booking || (int)$existing['recorded_by']!==$actor) {
                throw new DomainException('Reload the expense form before continuing.');
            }
            return (int)$existing['id'];
        }
        $code=billing_text($input['code'] ?? null,40,true);
        $snapshot=booking_snapshot_latest($db,$booking);
        $estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
        $expense=$estimate['expense_responsibility'][$code] ?? [];
        $treatment=$expense['treatment'] ?? '';
        if (!in_array($treatment,['direct','actual','included','fixed'],true)) {
            throw new DomainException('Select an expense covered by the agreed terms.');
        }
        $amount=billing_minor($input['amount'] ?? null);
        $remarks=billing_text($input['remarks'] ?? null,400,true);
        if (!$amount) {throw new DomainException('Enter a positive expense amount.');}
        $funding=billing_text($input['funding'] ?? ($treatment==='direct' ? 'customer' : 'company'),16,true);
        if (!in_array($funding,['customer','company','driver','advance','vendor'],true)
            || $treatment==='direct' && $funding!=='customer' || $treatment!=='direct' && $funding==='customer') {
            throw new DomainException('Select a payer consistent with the agreed expense responsibility.');
        }
        $driver=in_array($funding,['driver','advance'],true) ? pricing_id($input['driver_id'] ?? null) : null;
        if ($driver) {
            require_once __DIR__.'/driver-finance.php';
            cash_collector_lock($db,null,$driver,true);
            $query=$db->prepare('SELECT id FROM trip_assignments WHERE booking_id=? AND driver_id=? LIMIT 1');
            $query->execute([$booking,$driver]);
            if (!$query->fetchColumn()) {throw new DomainException('Select a driver assigned to this trip.');}
        } elseif (in_array($funding,['driver','advance'],true)) {
            throw new DomainException('Select the driver who handled this expense.');
        }
        $agreement=null;
        if ($funding==='vendor') {
            require_once __DIR__.'/vendor-finance.php';
            $agreement=pricing_id($input['vendor_agreement_id'] ?? null);
            $query=$db->prepare('SELECT * FROM vendor_trip_agreements WHERE id=? AND booking_id=?');
            $query->execute([$agreement,$booking]);$vendorAgreement=$query->fetch();
            if (!$vendorAgreement) {throw new DomainException('Select a vendor agreement for this booking.');}
            vendor_row($db,(int)$vendorAgreement['vendor_id'],true);
            $terms=json_decode($vendorAgreement['terms'],true);
            if (!in_array($code,$terms['reimburse'] ?? [],true)) {
                throw new DomainException('This expense is included or is not reimbursable under the vendor agreement.');
            }
        }
        $expenseAt=empty($input['expense_at']) ? gmdate('Y-m-d H:i:s') : crm_utc(billing_text($input['expense_at'],25,true));
        if ($expenseAt>gmdate('Y-m-d H:i:s')) {throw new DomainException('Expense date cannot be in the future.');}
        $fileId=$file ? b2_insert_file($db,$file) : null;
        $db->prepare('INSERT INTO trip_expenses(booking_id,expense_code,expense_label,payer,amount,receipt_file_id,request_key,remarks,status,recorded_by,driver_id,funding,expense_at,vendor_agreement_id)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$booking,$code,$expense['name'],$treatment==='direct' ? 'customer' : 'operator',
                pricing_money($amount),$fileId,$key,$remarks,$treatment==='direct' ? 'reported' : 'pending',$actor,$driver,$funding,$expenseAt,$agreement]);
        $id=(int)$db->lastInsertId();
        cab_record_activity($db,$actor,'bookings.trip-expenses.record.'.$id,'success');
        return $id;
    });
}

function trip_expense_review(PDO $db,int $booking,int $id,string $decision,int $actor,array $input=[]): void
{
    $query=$db->prepare('SELECT vendor_agreement_id FROM trip_expenses WHERE id=? AND booking_id=?');
    $query->execute([$id,$booking]);$vendorExpense=$query->fetchColumn();
    $permission=$decision==='reversed' ? 'payments.driver-settlements.reverse' : 'bookings.trip-expenses.approve';
    if ($vendorExpense) {$permission=$decision==='reversed'?'vendors.settlements.reverse':'vendors.trips.approve';}
    if (!cab_admin_can($db,$actor,$permission)) {throw new DomainException('Expense review permission is required.');}
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    billing_transaction($db,$booking,function (array $record) use ($db,$booking,$id,$decision,$actor,$input): int {
        $query=$db->prepare("SELECT * FROM trip_expenses WHERE id=? AND booking_id=? FOR UPDATE");
        $query->execute([$id,$booking]);
        $expense=$query->fetch();
        if ($expense && $expense['vendor_agreement_id']) {
            require_once __DIR__.'/vendor-finance.php';
            $query=$db->prepare('SELECT * FROM vendor_trip_agreements WHERE id=?');$query->execute([$expense['vendor_agreement_id']]);$agreement=$query->fetch();
            vendor_row($db,(int)$agreement['vendor_id'],true);
            if ($expense['funding']!=='vendor' || $expense['driver_id']) {throw new DomainException('Conflicting expense payer.');}
            if ((int)$expense['recorded_by']===$actor && $decision!=='reversed') {throw new DomainException('Independent expense approval is required.');}
            if ($decision==='reversed') {
                if ($expense['status']!=='approved' || $expense['reversed_at']) {throw new DomainException('Expense already resolved.');}
                $reason=billing_text($input['review_reason'] ?? null,400,true);
                vendor_finance_guard(vendor_finance_balance($db,(int)$agreement['vendor_id'],$agreement['currency']),-billing_minor($expense['approved_amount'] ?? $expense['amount']),true);
                $db->prepare('UPDATE trip_expenses SET reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?')->execute([$actor,$reason,$id]);
                cab_record_activity($db,$actor,'vendors.expense.reverse.'.$id,'success');return $id;
            }
        }
        if ($decision==='reversed') {
            if (!$expense || !$expense['driver_id'] || $expense['status']!=='approved' || $expense['reversed_at']) {
                throw new DomainException('This driver expense cannot be reversed.');
            }
            require_once __DIR__.'/driver-finance.php';
            $driver=(int)$expense['driver_id'];
            cash_collector_lock($db,null,$driver);
            $reason=billing_text($input['review_reason'] ?? null,400,true);
            $db->prepare('UPDATE trip_expenses SET reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?')
                ->execute([$actor,$reason,$id]);
            driver_finance_check_reversal(driver_finance_balance($db,$driver,booking_snapshot_latest($db,$booking)['currency']),1);
            cab_record_activity($db,$actor,'bookings.trip-expenses.reversed.'.$id,'success');
            return $id;
        }
        if ($record['status']!=='ongoing' || !in_array($decision,['approved','rejected'],true)) {
            throw new DomainException('Review operator expenses before completing the trip.');
        }
        if (!$expense || $expense['status']!=='pending' || $expense['payer']!=='operator') {
            throw new DomainException('This expense is no longer awaiting approval.');
        }
        if ($expense['driver_id'] && (int)$expense['recorded_by']===$actor) {
            throw new DomainException('A different staff member must review a driver expense.');
        }
        $amount=billing_minor($expense['amount']);
        $approved=$decision==='approved' && ($input['approved_amount'] ?? '')!=='' ? billing_minor($input['approved_amount']) : $amount;
        if ($decision==='approved' && (!$approved || $approved>$amount)) {
            throw new DomainException('Approved amount must be positive and no greater than the expense.');
        }
        $reason=billing_text($input['review_reason'] ?? null,400,$decision==='rejected' || $approved<$amount);
        if ($expense['driver_id']) {
            require_once __DIR__.'/driver-finance.php';
            cash_collector_lock($db,null,(int)$expense['driver_id']);
        }
        if ($expense['vendor_agreement_id'] && $decision==='approved') {
            vendor_finance_guard(vendor_finance_balance($db,(int)$agreement['vendor_id'],$agreement['currency']),$approved);
        }
        $query=$db->prepare("UPDATE trip_expenses SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),approved_amount=?,review_reason=? WHERE id=?");
        $query->execute([$decision,$actor,$decision==='approved'?pricing_money($approved):null,$reason ?: null,$id]);
        if ($expense['driver_id']) {
            $currency=booking_snapshot_latest($db,$booking)['currency'];
            driver_finance_check_reservations(driver_finance_balance($db,(int)$expense['driver_id'],$currency));
        }
        cab_record_activity($db,$actor,'bookings.trip-expenses.'.$decision.'.'.$id,'success');
        return $id;
    });
}
