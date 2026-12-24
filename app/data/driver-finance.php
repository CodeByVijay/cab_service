<?php

require_once __DIR__.'/cash-collections.php';

function driver_finance_balance(PDO $db,int $driver,string $currency): array
{
    $cash=cash_balance($db,null,$driver,$currency);
    $query=$db->prepare("SELECT COALESCE(SUM(CASE WHEN status='verified' THEN amount*100 ELSE 0 END),0) verified,
        COALESCE(SUM(CASE WHEN status='pending' THEN amount*100 ELSE 0 END),0) pending
        FROM driver_advances WHERE driver_id=? AND currency=?");
    $query->execute([$driver,$currency]);
    $advance=$query->fetch();
    $query=$db->prepare("SELECT COALESCE(SUM(CASE WHEN e.status='approved' THEN COALESCE(e.approved_amount,e.amount)*100 ELSE 0 END),0) approved,
        COALESCE(SUM(CASE WHEN e.status='pending' THEN e.amount*100 ELSE 0 END),0) pending
        FROM trip_expenses e JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(z.id) FROM booking_fare_snapshots z WHERE z.booking_id=e.booking_id)
        WHERE e.driver_id=? AND e.funding IN ('driver','advance') AND e.status IN ('pending','approved') AND e.reversed_at IS NULL AND s.currency=?");
    $query->execute([$driver,$currency]);
    $expenseTotals=$query->fetch();
    $expenses=(int)$expenseTotals['approved'];
    $query=$db->prepare("SELECT
        COALESCE(SUM(CASE WHEN status='verified' AND direction='to-driver' THEN amount*100 ELSE 0 END),0) paid,
        COALESCE(SUM(CASE WHEN status='verified' AND direction='to-company' THEN amount*100 ELSE 0 END),0) received,
        COALESCE(SUM(CASE WHEN status='pending' AND direction='to-driver' THEN amount*100 ELSE 0 END),0) pending_paid,
        COALESCE(SUM(CASE WHEN status='pending' AND direction='to-company' THEN amount*100 ELSE 0 END),0) pending_received
        FROM driver_settlements WHERE driver_id=? AND currency=?");
    $query->execute([$driver,$currency]);
    $settlement=$query->fetch();
    $balance=(int)$advance['verified']+$cash['collected']-$expenses-$cash['deposited']
        +(int)$settlement['paid']-(int)$settlement['received'];
    return ['advance'=>(int)$advance['verified'],'advance_pending'=>(int)$advance['pending'],'cash'=>$cash,
        'expenses'=>$expenses,'expenses_pending'=>(int)$expenseTotals['pending'],'paid'=>(int)$settlement['paid'],'received'=>(int)$settlement['received'],
        'pending_paid'=>(int)$settlement['pending_paid'],'pending_received'=>(int)$settlement['pending_received'],
        'balance'=>$balance];
}

function driver_finance_check_reservations(array $balance): void
{
    if ($balance['balance']-$balance['cash']['pending']-$balance['pending_received'] < 0 && ($balance['pending_received']>0 || $balance['cash']['pending']>0)
        || $balance['balance']+$balance['pending_paid']>0 && $balance['pending_paid']>0) {
        throw new DomainException('Resolve pending settlements before changing the underlying balance.');
    }
}

function driver_finance_check_reversal(array $balance,int $direction): void
{
    driver_finance_check_reservations($balance);
    if ($direction<0 && $balance['balance']<0 && ($balance['received']>0 || $balance['cash']['deposited']>0)
        || $direction>0 && $balance['balance']>0 && $balance['paid']>0) {
        throw new DomainException('Resolve dependent verified settlements before reversing this record.');
    }
}

function driver_finance_check_reference(PDO $db,int $driver,string $method,string $reference,string $direction): void
{
    if ($reference==='') {return;}
    $methods=billing_reference_scope($method)==='bank' ? ['bank','imps','neft','rtgs']
        : (billing_reference_scope($method)==='upi' ? ['upi','upi-qr'] : [$method]);
    $marks=implode(',',array_fill(0,count($methods),'?'));
    $query=$db->prepare("SELECT id FROM driver_settlements WHERE driver_id=? AND direction=?
        AND reference=? AND status IN ('pending','verified') AND method IN ($marks)");
    $query->execute(array_merge([$driver,$direction,$reference],$methods));
    if ($query->fetchColumn()) {throw new DomainException('This driver transaction reference is already recorded.');}
    if ($direction==='to-driver') {
        $query=$db->prepare("SELECT id FROM driver_advances WHERE driver_id=? AND reference=?
            AND status IN ('pending','verified') AND method IN ($marks)");
        $query->execute(array_merge([$driver,$reference],$methods));
    } elseif (in_array('bank',$methods,true)) {
        $query=$db->prepare("SELECT id FROM cash_deposits WHERE collector_driver_id=? AND reference=?
            AND method='bank' AND status IN ('pending','verified')");
        $query->execute([$driver,$reference]);
    } else {
        return;
    }
    if ($query->fetchColumn()) {throw new DomainException('This driver transaction reference is already recorded.');}
}

function driver_finance_record(PDO $db,string $kind,?int $id,string $action,array $input,int $actor,?array $upload=null): int
{
    if (!in_array($kind,['advance','settlement'],true)) {throw new DomainException('Invalid financial record.');}
    $section=$kind==='advance' ? 'driver-advances' : 'driver-settlements';
    $verb=['record'=>'record','verify'=>'verify','reject'=>'verify','reverse'=>'reverse'][$action] ?? '';
    $permission=$action==='reverse' ? 'payments.driver-settlements.reverse' : 'payments.'.$section.'.'.$verb;
    if (!$verb || !cab_admin_can($db,$actor,$permission)) {throw new DomainException('Financial permission is required.');}
    $table=$kind==='advance' ? 'driver_advances' : 'driver_settlements';
    $file=null;
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        if ($action==='record') {
            $driver=pricing_id($input['driver_id'] ?? null);
            cash_collector_lock($db,null,$driver,true);
            $key=billing_request_key($input['request_key'] ?? null);
            $query=$db->prepare("SELECT id,recorded_by FROM $table WHERE request_key=?");
            $query->execute([$key]);
            if ($previous=$query->fetch()) {
                if ((int)$previous['recorded_by']!==$actor) {throw new DomainException('Reload the form.');}
                $db->commit();return (int)$previous['id'];
            }
            $currency=strtoupper(billing_text($input['currency'] ?? null,3,true));
            if (!preg_match('/\A[A-Z]{3}\z/',$currency)) {throw new DomainException('Enter a valid currency.');}
            $amount=billing_minor($input['amount'] ?? null);
            if ($amount<=0) {throw new DomainException('Enter a positive amount.');}
            $method=billing_text($input['method'] ?? null,32,true);
            if (!isset(billing_methods()[$method]) || $method==='online') {throw new DomainException('Select a manual payment method.');}
            $reference=billing_text($input['reference'] ?? null,120,!in_array($method,['cash','other'],true));
            $at=crm_utc(billing_text($input['date'] ?? null,25,true));
            if ($at>gmdate('Y-m-d H:i:s')) {throw new DomainException('The payment date cannot be in the future.');}
            $remarks=billing_text($input['remarks'] ?? null,400);
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {$file=payment_save_evidence($upload);}
            if ($kind==='advance') {
                $booking=pricing_id($input['booking_id'] ?? null);
                if ($booking) {
                    $query=$db->prepare('SELECT id FROM trip_assignments WHERE booking_id=? AND driver_id=? LIMIT 1');
                    $query->execute([$booking,$driver]);
                    if (!$query->fetchColumn()) {throw new DomainException('Select a trip assigned to the driver.');}
                    if (booking_snapshot_latest($db,$booking)['currency']!==$currency) {throw new DomainException('Advance currency must match the booking.');}
                }
                driver_finance_check_reference($db,$driver,$method,$reference,'to-driver');
                $purpose=billing_text($input['purpose'] ?? null,200,true);
                $db->prepare("INSERT INTO driver_advances(request_key,driver_id,booking_id,amount,currency,method,reference,advance_at,purpose,remarks,proof_mime,proof_path,recorded_by)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([$key,$driver,$booking,pricing_money($amount),$currency,$method,$reference ?: null,$at,
                        $purpose,$remarks ?: null,$file['proof_mime'] ?? null,$file['proof_path'] ?? null,$actor]);
            } else {
                $direction=billing_text($input['direction'] ?? null,12,true);
                if (!in_array($direction,['to-driver','to-company'],true)) {throw new DomainException('Select a settlement direction.');}
                if ($direction==='to-company' && $method==='cash') {
                    throw new DomainException('Record cash returned by the driver in Cash Collections & Settlements.');
                }
                driver_finance_check_reference($db,$driver,$method,$reference,$direction);
                $balance=driver_finance_balance($db,$driver,$currency);
                $available=$direction==='to-driver' ? max(0,-$balance['balance']-$balance['pending_paid'])
                    : max(0,$balance['balance']-$balance['pending_received']-$balance['cash']['pending']);
                if ($amount>$available) {throw new DomainException('Settlement exceeds the unreserved driver balance.');}
                $db->prepare("INSERT INTO driver_settlements(request_key,driver_id,amount,currency,direction,method,reference,settled_at,remarks,proof_mime,proof_path,recorded_by)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")->execute([$key,$driver,pricing_money($amount),$currency,$direction,$method,$reference ?: null,$at,
                        $remarks ?: null,$file['proof_mime'] ?? null,$file['proof_path'] ?? null,$actor]);
            }
            $id=(int)$db->lastInsertId();
        } else {
            $query=$db->prepare("SELECT * FROM $table WHERE id=?");$query->execute([$id]);$row=$query->fetch();
            if (!$row) {throw new DomainException('Financial record not found.');}
            cash_collector_lock($db,null,(int)$row['driver_id']);
            $query=$db->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE");$query->execute([$id]);$row=$query->fetch();
            if (in_array($action,['verify','reject'],true) && $row['status']==='pending') {
                if ((int)$row['recorded_by']===$actor) {throw new DomainException('A different staff member must review this record.');}
                $reason=billing_text($input['reason'] ?? null,400,$action==='reject');
                if ($action==='verify' && $kind==='settlement') {
                    $balance=driver_finance_balance($db,(int)$row['driver_id'],$row['currency']);
                    $available=$row['direction']==='to-driver' ? max(0,-$balance['balance']) : max(0,$balance['balance']-$balance['cash']['pending']);
                    if (billing_minor($row['amount'])>$available) {throw new DomainException('The settlement no longer fits the driver balance.');}
                }
                $db->prepare("UPDATE $table SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),reason=? WHERE id=?")
                    ->execute([$action==='verify'?'verified':'rejected',$actor,$reason ?: null,$id]);
                if ($action==='verify' && $kind==='advance') {
                    driver_finance_check_reservations(driver_finance_balance($db,(int)$row['driver_id'],$row['currency']));
                }
            } elseif ($action==='reverse' && $row['status']==='verified') {
                $reason=billing_text($input['reason'] ?? null,400,true);
                $db->prepare("UPDATE $table SET status='reversed',reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?")->execute([$actor,$reason,$id]);
                $balance=driver_finance_balance($db,(int)$row['driver_id'],$row['currency']);
                if ($kind==='advance' || $row['direction']==='to-driver') {
                    driver_finance_check_reversal($balance,-1);
                } else {
                    driver_finance_check_reversal($balance,1);
                }
            } else {throw new DomainException('This record has already been resolved.');}
        }
        cab_record_activity($db,$actor,'payments.driver-'.$kind.'.'.$action.'.'.$id,'success');
        $db->commit();return $id;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
            if ($file) {@unlink(cms_media_file_path($file['proof_path'],'payment-evidence'));}
        }
        throw $failure;
    }
}

function driver_finance_history(PDO $db,int $driver,string $currency,string $from,string $to): array
{
    foreach ([$from,$to] as $date) {
        if ($date!=='' && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$date,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]))) {throw new DomainException('Enter valid dates.');}
    }
    if ($from!=='' && $to!=='' && $from>$to) {throw new DomainException('Check the date range.');}
    $query=$db->prepare("SELECT events.*,b.reference booking_reference FROM (
        SELECT 'Advance' kind,id,booking_id,COALESCE(reviewed_at,advance_at) occurred,amount*100 amount,status,reversed_at,reference
            FROM driver_advances WHERE driver_id=? AND currency=?
        UNION ALL SELECT 'Cash collection',id,booking_id,COALESCE(verified_at,credited_at,paid_at),amount*100,status,reversed_at,reference
            FROM payments WHERE collector_driver_id=? AND method='cash' AND currency=?
        UNION ALL SELECT 'Expense',e.id,e.booking_id,COALESCE(e.reviewed_at,e.expense_at,e.recorded_at),
            -COALESCE(e.approved_amount,e.amount)*100,e.status,e.reversed_at,e.expense_label
            FROM trip_expenses e JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(f.id) FROM booking_fare_snapshots f WHERE f.booking_id=e.booking_id)
            WHERE e.driver_id=? AND e.funding IN ('driver','advance') AND s.currency=?
        UNION ALL SELECT 'Deposit',id,NULL,COALESCE(verified_at,rejected_at,deposited_at),-amount*100,status,reversed_at,reference
            FROM cash_deposits WHERE collector_driver_id=? AND currency=?
        UNION ALL SELECT IF(direction='to-driver','Paid to driver','Paid to company'),id,NULL,COALESCE(reviewed_at,settled_at),
            IF(direction='to-driver',amount*100,-amount*100),status,reversed_at,reference
            FROM driver_settlements WHERE driver_id=? AND currency=?
        ) events LEFT JOIN bookings b ON b.id=events.booking_id");
    $query->execute([$driver,$currency,$driver,$currency,$driver,$currency,$driver,$currency,$driver,$currency]);
    $events=[];
    foreach ($query as $row) {
        $reversedAt=$row['reversed_at'];
        if ($reversedAt!==null && $row['status']==='reversed') {$row['status']='verified';}
        $row['movement']=in_array($row['status'],['successful','approved','verified'],true) ? (int)$row['amount'] : 0;
        $events[]=$row;
        if ($reversedAt!==null) {
            $row['occurred']=$reversedAt;
            $row['status']='reversed';
            $row['amount']=-$row['movement'];
            $row['movement']=(int)$row['amount'];
            $events[]=$row;
        }
    }
    usort($events,static function(array $left,array $right): int {
        return [$left['occurred'],$left['kind'],(int)$left['id'],$left['status']==='reversed']
            <=> [$right['occurred'],$right['kind'],(int)$right['id'],$right['status']==='reversed'];
    });
    $rows=[];$opening=0;$period=0;
    $start=$from!=='' ? crm_utc($from.'T00:00') : null;
    $end=$to!=='' ? crm_utc((new DateTimeImmutable($to,cab_business_timezone()))->modify('+1 day')->format('Y-m-d').'T00:00') : null;
    foreach ($events as $row) {
        $amount=$row['movement'];
        if ($start!==null && $row['occurred']<$start) {$opening+=$amount;continue;}
        if ($end!==null && $row['occurred']>=$end) {continue;}
        $period+=$amount;
        $rows[]=$row;
    }
    return ['opening'=>$opening,'period'=>$period,'closing'=>$opening+$period,'rows'=>$rows];
}

function driver_finance_options(PDO $db): array
{
    return ['drivers'=>$db->query("SELECT id,name FROM drivers WHERE status='active' ORDER BY name")->fetchAll(),
        'bookings'=>$db->query("SELECT DISTINCT b.id,b.reference,t.driver_id FROM bookings b JOIN trip_assignments t ON t.booking_id=b.id ORDER BY b.id DESC LIMIT 500")->fetchAll()];
}

function driver_finance_row(PDO $db,string $kind,int $id): ?array
{
    $table=$kind==='advance' ? 'driver_advances' : 'driver_settlements';
    $query=$db->prepare("SELECT a.*,d.name driver,b.reference booking_reference,r.display_name recorder,v.display_name reviewer,x.display_name reverser FROM $table a JOIN drivers d ON d.id=a.driver_id
        LEFT JOIN bookings b ON b.id=".($kind==='advance'?'a.booking_id':'NULL')."
        JOIN admin_users r ON r.id=a.recorded_by LEFT JOIN admin_users v ON v.id=a.reviewed_by
        LEFT JOIN admin_users x ON x.id=a.reversed_by WHERE a.id=?");
    $query->execute([$id]);return $query->fetch() ?: null;
}

function driver_finance_list(PDO $db,string $kind,?int $driver,string $status,int $page): array
{
    $table=$kind==='advance' ? 'driver_advances' : 'driver_settlements';
    $date=$kind==='advance' ? 'advance_at' : 'settled_at';
    $where=[];$values=[];
    if ($driver) {$where[]='driver_id=?';$values[]=$driver;}
    if ($status!=='') {$where[]='status=?';$values[]=$status;}
    $condition=$where ? ' WHERE '.implode(' AND ',$where) : '';
    $query=$db->prepare("SELECT COUNT(*) FROM $table".$condition);$query->execute($values);
    $pages=max(1,(int)ceil((int)$query->fetchColumn()/25));$page=max(1,min($page,$pages));$offset=($page-1)*25;
    $query=$db->prepare("SELECT a.*,d.name driver FROM $table a JOIN drivers d ON d.id=a.driver_id".
        ($where ? ' WHERE '.implode(' AND ',array_map(static function($part){return 'a.'.$part;},$where)) : '').
        " ORDER BY a.$date DESC,a.id DESC LIMIT 25 OFFSET $offset");
    $query->execute($values);return ['rows'=>$query->fetchAll(),'page'=>$page,'pages'=>$pages];
}
