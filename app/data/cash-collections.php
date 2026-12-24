<?php

require_once __DIR__.'/billing.php';
require_once __DIR__.'/payment-proofs.php';

function cash_collector_lock(PDO $db,?int $staff,?int $driver,bool $active=false): void
{
    if (($staff===null)===($driver===null)) {throw new DomainException('Select one staff member or driver.');}
    $table=$driver===null ? 'admin_users' : 'drivers';
    $query=$db->prepare("SELECT status FROM $table WHERE id=? FOR UPDATE");
    $query->execute([$staff ?? $driver]);
    $status=$query->fetchColumn();
    if (!$status || ($active && $status!=='active')) {throw new DomainException('Select an active collector.');}
}

function cash_balance(PDO $db,?int $staff,?int $driver,string $currency): array
{
    $field=$driver===null ? 'collected_by' : 'collector_driver_id';
    $other=$driver===null ? 'collector_driver_id' : 'collected_by';
    $id=$staff ?? $driver;
    $query=$db->prepare("SELECT COALESCE(SUM(amount*100),0) FROM payments WHERE method='cash' AND status='successful'
        AND reversed_at IS NULL AND $field=? AND $other IS NULL AND currency=?");
    $query->execute([$id,$currency]);
    $collected=(int)$query->fetchColumn();
    $field=$driver===null ? 'collector_staff_id' : 'collector_driver_id';
    $query=$db->prepare("SELECT COALESCE(SUM(CASE WHEN status='verified' THEN amount*100 ELSE 0 END),0) deposited,
        COALESCE(SUM(CASE WHEN status='pending' THEN amount*100 ELSE 0 END),0) pending
        FROM cash_deposits WHERE $field=? AND currency=?");
    $query->execute([$id,$currency]);
    $sums=$query->fetch();
    return ['collected'=>$collected,'deposited'=>(int)$sums['deposited'],'pending'=>(int)$sums['pending'],
        'outstanding'=>$collected-(int)$sums['deposited'],'available'=>$collected-(int)$sums['deposited']-(int)$sums['pending']];
}

function cash_deposit(PDO $db,?int $id,string $action,array $input,int $actor,?array $upload=null): int
{
    $permission=['record'=>'deposit','verify'=>'deposit-verify','reject'=>'deposit-verify','reverse'=>'reverse'][$action] ?? '';
    if (!$permission || !cab_admin_can($db,$actor,'payments.cash-collections.'.$permission)) {
        throw new DomainException('Cash deposit permission is required.');
    }
    $file=null;
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        if ($action==='record') {
            $key=billing_request_key($input['request_key'] ?? null);
            $query=$db->prepare('SELECT id,recorded_by FROM cash_deposits WHERE request_key=?');
            $query->execute([$key]);
            if ($existing=$query->fetch()) {
                if ((int)$existing['recorded_by']!==$actor) {throw new DomainException('Reload the form.');}
                $db->commit();
                return (int)$existing['id'];
            }
            $type=billing_text($input['collector_type'] ?? null,10,true);
            $collector=pricing_id($input['collector_'.$type] ?? null);
            $staff=$type==='staff' ? $collector : null;
            $driver=$type==='driver' ? $collector : null;
            cash_collector_lock($db,$staff,$driver,true);
            $currency=strtoupper(billing_text($input['currency'] ?? null,3,true));
            if (!preg_match('/\A[A-Z]{3}\z/',$currency)) {throw new DomainException('Select a valid currency.');}
            $amount=billing_minor($input['amount'] ?? null);
            $available=cash_balance($db,$staff,$driver,$currency)['available'];
            if ($driver!==null) {
                require_once __DIR__.'/driver-finance.php';
                $finance=driver_finance_balance($db,$driver,$currency);
                $available=max(0,$finance['balance']-$finance['pending_received']-$finance['cash']['pending']);
            }
            if ($amount<=0 || $amount>$available) {
                throw new DomainException('The deposit exceeds the unreserved collector cash balance.');
            }
            $method=billing_text($input['method'] ?? null,12,true);
            if (!in_array($method,['handover','bank'],true)) {throw new DomainException('Select a deposit method.');}
            $reference=billing_text($input['reference'] ?? null,120,$method==='bank');
            if ($driver!==null && $method==='bank') {
                driver_finance_check_reference($db,$driver,$method,$reference,'to-company');
            }
            $at=crm_utc(billing_text($input['deposited_at'] ?? null,25,true));
            if ($at>gmdate('Y-m-d H:i:s')) {throw new DomainException('The deposit date cannot be in the future.');}
            $received=pricing_id($input['received_by'] ?? null);
            $query=$db->prepare("SELECT id FROM admin_users WHERE id=? AND status='active'");
            $query->execute([$received]);
            if (!$query->fetchColumn() || $staff!==null && $staff===$received) {
                throw new DomainException('Select an active recipient other than the collector.');
            }
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {$file=payment_save_evidence($upload);}
            $db->prepare('INSERT INTO cash_deposits(request_key,collector_staff_id,collector_driver_id,amount,currency,method,reference,
                deposited_at,received_by,recorded_by,remarks,proof_mime,proof_path) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$key,$staff,$driver,pricing_money($amount),$currency,$method,$reference ?: null,$at,$received,$actor,
                    billing_text($input['remarks'] ?? null,400) ?: null,$file['proof_mime'] ?? null,$file['proof_path'] ?? null]);
            $id=(int)$db->lastInsertId();
        } else {
            $query=$db->prepare('SELECT * FROM cash_deposits WHERE id=?');
            $query->execute([$id]);
            $row=$query->fetch();
            if (!$row) {throw new DomainException('Deposit not found.');}
            $staff=$row['collector_staff_id']===null ? null : (int)$row['collector_staff_id'];
            $driver=$row['collector_driver_id']===null ? null : (int)$row['collector_driver_id'];
            cash_collector_lock($db,$staff,$driver);
            $query=$db->prepare('SELECT * FROM cash_deposits WHERE id=? FOR UPDATE');
            $query->execute([$id]);
            $row=$query->fetch();
            if (in_array($action,['verify','reject'],true) && $row['status']==='pending') {
                if ($staff===$actor) {throw new DomainException('The collector cannot verify their own deposit.');}
                $reason=billing_text($input['reason'] ?? null,400,$action==='reject');
                $available=cash_balance($db,$staff,$driver,$row['currency'])['outstanding'];
                if ($driver!==null) {
                    require_once __DIR__.'/driver-finance.php';
                    $finance=driver_finance_balance($db,$driver,$row['currency']);
                    $available=max(0,$finance['balance']-$finance['pending_received']-$finance['cash']['pending']+billing_minor($row['amount']));
                }
                if ($action==='verify' && $available<billing_minor($row['amount'])) {
                    throw new DomainException('The deposit exceeds the current collector balance.');
                }
                if ($action==='verify') {
                    $db->prepare("UPDATE cash_deposits SET status='verified',verified_by=?,verified_at=UTC_TIMESTAMP(),decision_reason=? WHERE id=?")
                        ->execute([$actor,$reason ?: null,$id]);
                } else {
                    $db->prepare("UPDATE cash_deposits SET status='rejected',rejected_by=?,rejected_at=UTC_TIMESTAMP(),decision_reason=? WHERE id=?")
                        ->execute([$actor,$reason,$id]);
                }
            } elseif ($action==='reverse' && $row['status']==='verified') {
                $reason=billing_text($input['reason'] ?? null,400,true);
                $db->prepare("UPDATE cash_deposits SET status='reversed',reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?")
                    ->execute([$actor,$reason,$id]);
                if ($driver!==null) {
                    require_once __DIR__.'/driver-finance.php';
                    $finance=driver_finance_balance($db,$driver,$row['currency']);
                    driver_finance_check_reversal($finance,1);
                }
            } else {throw new DomainException('This deposit has already been resolved.');}
        }
        cab_record_activity($db,$actor,'payments.cash-deposit.'.$action.'.'.$id,'success');
        $db->commit();
        return $id;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
            if ($file) {@unlink(cms_media_file_path($file['proof_path'],'payment-evidence'));}
        }
        throw $failure;
    }
}

function cash_options(PDO $db): array
{
    return ['staff'=>$db->query("SELECT id,display_name name FROM admin_users WHERE status='active' ORDER BY display_name")->fetchAll(),
        'driver'=>$db->query("SELECT id,name FROM drivers WHERE status='active' ORDER BY name")->fetchAll(),
        'currencies'=>$db->query("SELECT currency FROM payments WHERE method='cash' AND status='successful' AND reversed_at IS NULL
            UNION SELECT currency FROM driver_advances WHERE status='verified' ORDER BY currency")->fetchAll(PDO::FETCH_COLUMN)];
}

function cash_deposit_row(PDO $db,int $id): ?array
{
    $query=$db->prepare('SELECT d.*,a.display_name staff_name,dr.name driver_name,r.display_name recorder,
        v.display_name verifier,h.display_name recipient FROM cash_deposits d
        LEFT JOIN admin_users a ON a.id=d.collector_staff_id LEFT JOIN drivers dr ON dr.id=d.collector_driver_id
        JOIN admin_users r ON r.id=d.recorded_by JOIN admin_users h ON h.id=d.received_by
        LEFT JOIN admin_users v ON v.id=d.verified_by WHERE d.id=?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function cash_overview(PDO $db,array $filters,int $page): array
{
    $params=[];
    $where=["p.method='cash'"];
    foreach (['from'=>'>=','to'=>'<='] as $key=>$operator) {
        if (!empty($filters[$key])) {
            $date=billing_text($filters[$key],10);
            if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/',$date)) {throw new DomainException('Enter a valid date.');}
            $where[]="DATE(p.paid_at)$operator?";$params[]=$date;
        }
    }
    if (!empty($filters['booking'])) {$where[]='b.reference LIKE ?';$params[]='%'.billing_text($filters['booking'],27).'%';}
    if (!empty($filters['status'])) {$where[]='p.status=?';$params[]=billing_text($filters['status'],12);}
    if (($filters['type'] ?? '')==='driver') {$where[]='p.collector_driver_id IS NOT NULL';}
    if (($filters['type'] ?? '')==='staff') {$where[]='p.collected_by IS NOT NULL';}
    if (!empty($filters['collector']) && in_array($filters['type'] ?? '',['staff','driver'],true)) {
        $where[]=($filters['type']==='staff'?'p.collected_by':'p.collector_driver_id').'=?';
        $params[]=pricing_id($filters['collector']);
    }
    $from=" FROM payments p JOIN bookings b ON b.id=p.booking_id LEFT JOIN admin_users a ON a.id=p.collected_by
        LEFT JOIN drivers d ON d.id=p.collector_driver_id WHERE ".implode(' AND ',$where);
    $query=$db->prepare('SELECT COUNT(*)'.$from);$query->execute($params);
    $pages=max(1,(int)ceil((int)$query->fetchColumn()/25));$page=max(1,min($pages,$page));$offset=($page-1)*25;
    $query=$db->prepare("SELECT p.id,p.amount,p.currency,p.status,p.reversed_at,p.paid_at,p.purpose,b.reference,b.customer_name,
        COALESCE(a.display_name,d.name) collector".$from." ORDER BY p.id DESC LIMIT 25 OFFSET $offset");
    $query->execute($params);
    $collections=$query->fetchAll();
    $depositWhere=[];$depositParams=[];
    if (!empty($filters['deposit_status'])) {$depositWhere[]='d.status=?';$depositParams[]=billing_text($filters['deposit_status'],12);}
    if (($filters['type'] ?? '')==='driver') {$depositWhere[]='d.collector_driver_id IS NOT NULL';}
    if (($filters['type'] ?? '')==='staff') {$depositWhere[]='d.collector_staff_id IS NOT NULL';}
    if (!empty($filters['collector']) && in_array($filters['type'] ?? '',['staff','driver'],true)) {
        $depositWhere[]=($filters['type']==='staff'?'d.collector_staff_id':'d.collector_driver_id').'=?';
        $depositParams[]=pricing_id($filters['collector']);
    }
    foreach (['from'=>'>=','to'=>'<='] as $key=>$operator) {
        if (!empty($filters[$key])) {$depositWhere[]="DATE(d.deposited_at)$operator?";$depositParams[]=$filters[$key];}
    }
    $condition=$depositWhere ? ' WHERE '.implode(' AND ',$depositWhere) : '';
    $query=$db->prepare('SELECT COUNT(*) FROM cash_deposits d'.$condition);$query->execute($depositParams);
    $depositPages=max(1,(int)ceil((int)$query->fetchColumn()/25));$depositPage=max(1,min($depositPages,(int)($filters['deposit_page'] ?? 1)));$depositOffset=($depositPage-1)*25;
    $query=$db->prepare("SELECT d.id,d.amount,d.currency,d.method,d.reference,d.status,d.deposited_at,
        COALESCE(a.display_name,r.name) collector FROM cash_deposits d
        LEFT JOIN admin_users a ON a.id=d.collector_staff_id LEFT JOIN drivers r ON r.id=d.collector_driver_id".
        $condition." ORDER BY d.id DESC LIMIT 25 OFFSET $depositOffset");
    $query->execute($depositParams);
    $deposits=$query->fetchAll();
    $totals=$db->query("SELECT currency,SUM(collected) collected,SUM(deposited) deposited,SUM(pending) pending,SUM(pending_collections) pending_collections FROM (
        SELECT currency,SUM(amount*100) collected,0 deposited,0 pending,0 pending_collections FROM payments
        WHERE method='cash' AND status='successful' AND reversed_at IS NULL AND (collected_by IS NOT NULL OR collector_driver_id IS NOT NULL) GROUP BY currency
        UNION ALL SELECT currency,0,SUM(CASE WHEN status='verified' THEN amount*100 ELSE 0 END),
        SUM(CASE WHEN status='pending' THEN amount*100 ELSE 0 END),0 FROM cash_deposits GROUP BY currency
        UNION ALL SELECT currency,0,0,0,SUM(amount*100) FROM payments
        WHERE method='cash' AND status='pending' AND (collected_by IS NOT NULL OR collector_driver_id IS NOT NULL) GROUP BY currency
        ) amounts GROUP BY currency")->fetchAll();
    $collectors=$db->query("SELECT type,collector_id,name,currency,SUM(collected) collected,SUM(deposited) deposited,SUM(pending) pending FROM (
        SELECT 'staff' type,p.collected_by collector_id,a.display_name name,p.currency,SUM(p.amount*100) collected,0 deposited,0 pending
            FROM payments p JOIN admin_users a ON a.id=p.collected_by WHERE p.method='cash' AND p.status='successful' AND p.reversed_at IS NULL GROUP BY p.collected_by,a.display_name,p.currency
        UNION ALL SELECT 'driver',p.collector_driver_id,d.name,p.currency,SUM(p.amount*100),0,0
            FROM payments p JOIN drivers d ON d.id=p.collector_driver_id WHERE p.method='cash' AND p.status='successful' AND p.reversed_at IS NULL GROUP BY p.collector_driver_id,d.name,p.currency
        UNION ALL SELECT 'staff',d.collector_staff_id,a.display_name,d.currency,0,
            SUM(CASE WHEN d.status='verified' THEN d.amount*100 ELSE 0 END),SUM(CASE WHEN d.status='pending' THEN d.amount*100 ELSE 0 END)
            FROM cash_deposits d JOIN admin_users a ON a.id=d.collector_staff_id GROUP BY d.collector_staff_id,a.display_name,d.currency
        UNION ALL SELECT 'driver',d.collector_driver_id,r.name,d.currency,0,
            SUM(CASE WHEN d.status='verified' THEN d.amount*100 ELSE 0 END),SUM(CASE WHEN d.status='pending' THEN d.amount*100 ELSE 0 END)
            FROM cash_deposits d JOIN drivers r ON r.id=d.collector_driver_id GROUP BY d.collector_driver_id,r.name,d.currency
        ) balances GROUP BY type,collector_id,name,currency ORDER BY name LIMIT 200")->fetchAll();
    return compact('collections','deposits','totals','collectors','page','pages','depositPage','depositPages');
}
