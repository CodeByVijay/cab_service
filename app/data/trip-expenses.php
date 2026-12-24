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
        if (!in_array($treatment,['direct','actual'],true)) {
            throw new DomainException('Select a direct or reimbursable expense included in the agreed terms.');
        }
        $amount=billing_minor($input['amount'] ?? null);
        $remarks=billing_text($input['remarks'] ?? null,400,true);
        if (!$amount) {throw new DomainException('Enter a positive expense amount.');}
        $fileId=$file ? b2_insert_file($db,$file) : null;
        $db->prepare('INSERT INTO trip_expenses(booking_id,expense_code,expense_label,payer,amount,receipt_file_id,request_key,remarks,status,recorded_by)
            VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$booking,$code,$expense['name'],$treatment==='direct' ? 'customer' : 'operator',
                pricing_money($amount),$fileId,$key,$remarks,$treatment==='direct' ? 'reported' : 'pending',$actor]);
        $id=(int)$db->lastInsertId();
        cab_record_activity($db,$actor,'bookings.trip-expenses.record.'.$id,'success');
        return $id;
    });
}

function trip_expense_review(PDO $db,int $booking,int $id,string $decision,int $actor): void
{
    billing_transaction($db,$booking,function (array $record) use ($db,$booking,$id,$decision,$actor): int {
        if ($record['status']!=='ongoing' || !in_array($decision,['approved','rejected'],true)) {
            throw new DomainException('Review operator expenses before completing the trip.');
        }
        $query=$db->prepare("UPDATE trip_expenses SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP()
            WHERE id=? AND booking_id=? AND status='pending' AND payer='operator'");
        $query->execute([$decision,$actor,$id,$booking]);
        if (!$query->rowCount()) {throw new DomainException('This expense is no longer awaiting approval.');}
        cab_record_activity($db,$actor,'bookings.trip-expenses.'.$decision.'.'.$id,'success');
        return $id;
    });
}
