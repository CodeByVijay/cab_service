<?php
require_once __DIR__.'/vendor-commercials.php';
require_once __DIR__.'/payment-proofs.php';

function vendor_finance_balance(PDO $db,int $vendor,string $currency): array
{
    $query=$db->prepare("SELECT COALESCE(SUM(approved_amount*100),0) FROM vendor_trip_agreements WHERE vendor_id=? AND currency=? AND status='approved' AND reversed_at IS NULL");
    $query->execute([$vendor,$currency]);$payout=(int)$query->fetchColumn();
    $query=$db->prepare("SELECT COALESCE(SUM(COALESCE(e.approved_amount,e.amount)*100),0) FROM trip_expenses e
        JOIN vendor_trip_agreements a ON a.id=e.vendor_agreement_id WHERE a.vendor_id=? AND a.currency=?
        AND e.funding='vendor' AND e.driver_id IS NULL AND e.status='approved' AND e.reversed_at IS NULL");
    $query->execute([$vendor,$currency]);$expenses=(int)$query->fetchColumn();
    $query=$db->prepare("SELECT transaction_type,status,COALESCE(SUM(amount*100),0) amount FROM vendor_transactions WHERE vendor_id=? AND currency=? GROUP BY transaction_type,status");
    $query->execute([$vendor,$currency]);$balance=$payout+$expenses;$pendingPay=0;$pendingReturn=0;$totals=[];
    foreach ($query as $row) {
        $type=$row['transaction_type'];$amount=(int)$row['amount'];
        if ($row['status']==='pending' && $type==='payment') {$pendingPay+=$amount;}
        if ($row['status']==='pending' && $type==='return') {$pendingReturn+=$amount;}
        if ($row['status']!=='verified') {continue;}
        $totals[$type]=$amount;
        $balance+=in_array($type,['return','increase'],true) ? $amount : -$amount;
    }
    return ['payout'=>$payout,'expenses'=>$expenses,'balance'=>$balance,'payable'=>max(0,$balance),
        'recoverable'=>max(0,-$balance),'pending_pay'=>$pendingPay,'pending_return'=>$pendingReturn,'totals'=>$totals];
}

function vendor_finance_guard(array $balance,int $change,bool $reversal=false): void
{
    $next=$balance['balance']+$change;
    if ($balance['pending_pay']>max(0,$next) || $balance['pending_return']>max(0,-$next)
        || $reversal && $change<0 && $next<0 && (($balance['totals']['payment'] ?? 0)>0)
        || $reversal && $change>0 && $next>0 && (($balance['totals']['return'] ?? 0)>0)) {
        throw new DomainException('Resolve dependent vendor settlements before changing this balance.');
    }
}

function vendor_payout_review(PDO $db,int $id,string $action,array $input,int $actor): void
{
    $permission=$action==='reverse'?'vendors.settlements.reverse':'vendors.trips.approve';
    if (!cab_admin_can($db,$actor,$permission)) {throw new DomainException('Vendor payout permission is required.');}
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();
    try {
        $query=$db->prepare('SELECT vendor_id FROM vendor_trip_agreements WHERE id=?');$query->execute([$id]);$vendor=(int)$query->fetchColumn();
        if (!$vendor || !vendor_row($db,$vendor,true)) {throw new DomainException('Agreement not found.');}
        $query=$db->prepare('SELECT a.*,b.status booking_status,t.status assignment_status FROM vendor_trip_agreements a
            JOIN bookings b ON b.id=a.booking_id JOIN trip_assignments t ON t.id=a.assignment_id WHERE a.id=? FOR UPDATE');
        $query->execute([$id]);$row=$query->fetch();
        if ($action==='approve' && $row['status']==='estimated') {
            $amount=billing_minor($input['amount'] ?? null);
            $reason=billing_text($input['reason'] ?? null,400,true);
            if ($row['booking_status']!=='cancelled' && ($row['booking_status']!=='completed' || $row['assignment_status']!=='completed')) {
                throw new DomainException('Approve a completed assignment or record an agreed cancellation payout.');
            }
            if ($row['booking_status']!=='cancelled' && $amount!==billing_minor($row['agreed_amount'])) {
                throw new DomainException('Approve the agreed payout and record differences as authorized adjustments.');
            }
            vendor_finance_guard(vendor_finance_balance($db,$vendor,$row['currency']),$amount);
            $db->prepare("UPDATE vendor_trip_agreements SET status='approved',approved_amount=?,approved_by=?,approved_at=UTC_TIMESTAMP(),approval_reason=? WHERE id=?")
                ->execute([pricing_money($amount),$actor,$reason,$id]);
        } elseif ($action==='reverse' && $row['status']==='approved' && !$row['reversed_at']) {
            $reason=billing_text($input['reason'] ?? null,400,true);
            vendor_finance_guard(vendor_finance_balance($db,$vendor,$row['currency']),-billing_minor($row['approved_amount']),true);
            $db->prepare('UPDATE vendor_trip_agreements SET reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?')->execute([$actor,$reason,$id]);
        } else {throw new DomainException('This payout has already been resolved.');}
        cab_record_activity($db,$actor,'vendors.payout.'.$action.'.'.$id,'success');$db->commit();
    } catch (Throwable $failure) {if ($db->inTransaction()) {$db->rollBack();}throw $failure;}
}

function vendor_transaction(PDO $db,?int $id,string $action,array $input,int $actor,?array $upload=null): int
{
    $verb=['record'=>'record','verify'=>'verify','reject'=>'verify','reverse'=>'reverse'][$action] ?? '';
    if (!$verb || !cab_admin_can($db,$actor,'vendors.settlements.'.$verb)) {throw new DomainException('Vendor financial permission is required.');}
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();$file=null;
    try {
        if ($action==='record') {
            $vendor=pricing_id($input['vendor_id'] ?? null);
            $master=$vendor ? vendor_row($db,$vendor,true) : null;
            if (!$master) {throw new DomainException('Select an existing vendor.');}
            $key=billing_request_key($input['request_key'] ?? null);
            $query=$db->prepare('SELECT id,vendor_id,recorded_by FROM vendor_transactions WHERE request_key=?');$query->execute([$key]);
            if ($previous=$query->fetch()) {
                if ((int)$previous['vendor_id']!==$vendor || (int)$previous['recorded_by']!==$actor) {throw new DomainException('Reload this form.');}
                $db->commit();return (int)$previous['id'];
            }
            $type=billing_text($input['transaction_type'] ?? null,16,true);
            if (!in_array($type,['advance','payment','return','increase','decrease'],true)) {throw new DomainException('Select a transaction type.');}
            if (in_array($type,['increase','decrease'],true) && !cab_admin_can($db,$actor,'vendors.trips.approve')) {
                throw new DomainException('Payout approval permission is required for adjustments.');
            }
            $currency=strtoupper(billing_text($input['currency'] ?? null,3,true));
            if (!preg_match('/\A[A-Z]{3}\z/',$currency)) {throw new DomainException('Enter a valid currency.');}
            $amount=billing_minor($input['amount'] ?? null);
            if (!$amount) {throw new DomainException('Enter a positive amount.');}
            $balance=vendor_finance_balance($db,$vendor,$currency);
            if ($type==='payment' && $amount>max(0,$balance['balance']-$balance['pending_pay'])
                || $type==='return' && $amount>max(0,-$balance['balance']-$balance['pending_return'])) {
                throw new DomainException('This amount exceeds the available vendor balance.');
            }
            $booking=pricing_id($input['booking_id'] ?? null);
            if ($booking) {
                $query=$db->prepare('SELECT id FROM vendor_trip_agreements WHERE vendor_id=? AND booking_id=? AND currency=?');
                $query->execute([$vendor,$booking,$currency]);
                if (!$query->fetchColumn()) {throw new DomainException('Select a booking linked to this vendor and currency.');}
            }
            if (in_array($type,['increase','decrease'],true) && !$booking) {throw new DomainException('Link the adjustment to its booking.');}
            $method=in_array($type,['increase','decrease'],true)?'other':billing_text($input['method'] ?? null,32,true);
            if (!in_array($type,['increase','decrease'],true) && (!isset(billing_enabled_methods(company_settings($db,'payments'))[$method]) || $method==='online')) {
                throw new DomainException('Select an enabled manual method.');
            }
            $reference=billing_text($input['reference'] ?? null,120,!in_array($method,['cash','other'],true));
            if ($reference!=='') {
                $query=$db->prepare("SELECT id FROM vendor_transactions WHERE vendor_id=? AND reference=? AND status IN ('pending','verified')");
                $query->execute([$vendor,$reference]);if ($query->fetchColumn()) {throw new DomainException('This vendor reference is already recorded.');}
            }
            $date=crm_utc(billing_text($input['date'] ?? null,25,true));
            if ($date>gmdate('Y-m-d H:i:s')) {throw new DomainException('The transaction date cannot be in the future.');}
            $reason=billing_text($input['remarks'] ?? null,400,true);
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {$file=payment_save_evidence($upload);}
            $db->prepare('INSERT INTO vendor_transactions(request_key,vendor_id,booking_id,transaction_type,currency,amount,method,reference,
                transacted_at,remarks,proof_mime,proof_path,recorded_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$key,$vendor,$booking,$type,$currency,pricing_money($amount),$method,$reference ?: null,$date,$reason,$file['proof_mime'] ?? null,$file['proof_path'] ?? null,$actor]);
            $id=(int)$db->lastInsertId();
        } else {
            $query=$db->prepare('SELECT vendor_id FROM vendor_transactions WHERE id=?');$query->execute([$id]);$vendor=(int)$query->fetchColumn();
            if (!$vendor || !vendor_row($db,$vendor,true)) {throw new DomainException('Vendor transaction not found.');}
            $query=$db->prepare('SELECT * FROM vendor_transactions WHERE id=? FOR UPDATE');$query->execute([$id]);$row=$query->fetch();
            $amount=billing_minor($row['amount']);$type=$row['transaction_type'];
            $sign=in_array($type,['return','increase'],true)?1:-1;
            $balance=vendor_finance_balance($db,$vendor,$row['currency']);
            if (in_array($action,['verify','reject'],true) && $row['status']==='pending') {
                if ((int)$row['recorded_by']===$actor) {throw new DomainException('A different user must review this transaction.');}
                if (in_array($type,['increase','decrease'],true) && !cab_admin_can($db,$actor,'vendors.trips.approve')) {throw new DomainException('Payout approval permission is required.');}
                $reason=billing_text($input['reason'] ?? null,400,$action==='reject');
                if ($action==='verify') {
                    if ($type==='payment' && $amount>max(0,$balance['balance']-$balance['pending_pay']+$amount)
                        || $type==='return' && $amount>max(0,-$balance['balance']-$balance['pending_return']+$amount)) {
                        throw new DomainException('The vendor balance no longer supports this transaction.');
                    }
                    if ($type==='payment') {$balance['pending_pay']-=$amount;}
                    if ($type==='return') {$balance['pending_return']-=$amount;}
                    vendor_finance_guard($balance,$sign*$amount);
                }
                $db->prepare('UPDATE vendor_transactions SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),reason=? WHERE id=?')
                    ->execute([$action==='verify'?'verified':'rejected',$actor,$reason ?: null,$id]);
            } elseif ($action==='reverse' && $row['status']==='verified') {
                $reason=billing_text($input['reason'] ?? null,400,true);
                vendor_finance_guard($balance,-$sign*$amount,true);
                $db->prepare("UPDATE vendor_transactions SET status='reversed',reversed_by=?,reversed_at=UTC_TIMESTAMP(),reversal_reason=? WHERE id=?")->execute([$actor,$reason,$id]);
            } else {throw new DomainException('This transaction has already been resolved.');}
        }
        cab_record_activity($db,$actor,'vendors.transaction.'.$action.'.'.$id,'success');$db->commit();return $id;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {$db->rollBack();if ($file) {@unlink(cms_media_file_path($file['proof_path'],'payment-evidence'));}}
        throw $failure;
    }
}

function vendor_finance_rows(PDO $db,bool $trips,?int $vendor,int $page): array
{
    $table=$trips?'vendor_trip_agreements':'vendor_transactions';$values=[];$where='';
    if ($vendor) {$where=' WHERE a.vendor_id=?';$values[]=$vendor;}
    $query=$db->prepare("SELECT COUNT(*) FROM $table a".$where);$query->execute($values);
    $pages=max(1,(int)ceil((int)$query->fetchColumn()/25));$page=max(1,min($pages,$page));$offset=($page-1)*25;
    $query=$db->prepare("SELECT a.*,v.name vendor,b.reference booking_reference FROM $table a JOIN vendors v ON v.id=a.vendor_id
        LEFT JOIN bookings b ON b.id=a.booking_id".$where." ORDER BY a.id DESC LIMIT 25 OFFSET $offset");
    $query->execute($values);return ['rows'=>$query->fetchAll(),'page'=>$page,'pages'=>$pages];
}

function vendor_finance_detail(PDO $db,bool $trips,int $id): ?array
{
    $table=$trips?'vendor_trip_agreements':'vendor_transactions';
    $query=$db->prepare("SELECT a.*,v.name vendor FROM $table a JOIN vendors v ON v.id=a.vendor_id WHERE a.id=?");
    $query->execute([$id]);return $query->fetch() ?: null;
}

function vendor_finance_history(PDO $db,int $vendor,string $currency,string $from,string $to): array
{
    foreach ([$from,$to] as $date) {
        if ($date!=='' && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$date,$parts)
            || !checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1]))) {throw new DomainException('Enter valid dates.');}
    }
    if ($from!=='' && $to!=='' && $from>$to) {throw new DomainException('Check the date range.');}
    $query=$db->prepare("SELECT 'Payout' kind,id,booking_id,approved_at occurred,approved_amount*100 amount,'verified' status,reversed_at
        FROM vendor_trip_agreements WHERE vendor_id=? AND currency=? AND status='approved'
        UNION ALL SELECT transaction_type,id,booking_id,COALESCE(reviewed_at,transacted_at),
        IF(transaction_type IN ('return','increase'),amount*100,-amount*100),status,reversed_at
        FROM vendor_transactions WHERE vendor_id=? AND currency=?
        UNION ALL SELECT 'Expense',e.id,e.booking_id,e.reviewed_at,COALESCE(e.approved_amount,e.amount)*100,e.status,e.reversed_at
        FROM trip_expenses e JOIN vendor_trip_agreements a ON a.id=e.vendor_agreement_id
        WHERE a.vendor_id=? AND a.currency=? AND e.funding='vendor' AND e.status='approved' AND e.driver_id IS NULL");
    $query->execute([$vendor,$currency,$vendor,$currency,$vendor,$currency]);$events=[];
    foreach ($query as $row) {
        $verified=in_array($row['status'],['verified','reversed','approved'],true);
        if ($row['status']==='reversed') {$row['status']='verified';}
        $row['movement']=$verified?(int)$row['amount']:0;
        $events[]=$row;
        if ($row['reversed_at']) {$row['occurred']=$row['reversed_at'];$row['movement']=-$row['movement'];$row['amount']=$row['movement'];$row['status']='reversal';$events[]=$row;}
    }
    usort($events,static function($a,$b){return [$a['occurred'],$a['kind'],$a['id'],$a['status']==='reversal']<=>[$b['occurred'],$b['kind'],$b['id'],$b['status']==='reversal'];});
    $start=$from!==''?crm_utc($from.'T00:00'):null;
    $end=$to!==''?crm_utc((new DateTimeImmutable($to,cab_business_timezone()))->modify('+1 day')->format('Y-m-d').'T00:00'):null;
    $opening=0;$period=0;$rows=[];
    foreach ($events as $row) {
        if ($start!==null && $row['occurred']<$start) {$opening+=$row['movement'];continue;}
        if ($end!==null && $row['occurred']>=$end) {continue;}
        $period+=$row['movement'];$rows[]=$row;
    }
    return ['opening'=>$opening,'period'=>$period,'closing'=>$opening+$period,'rows'=>$rows];
}

function vendor_booking_agreements(PDO $db,int $booking): array
{
    $query=$db->prepare('SELECT a.id,v.name FROM vendor_trip_agreements a JOIN vendors v ON v.id=a.vendor_id WHERE a.booking_id=? ORDER BY a.id');
    $query->execute([$booking]);$options=[];
    foreach ($query as $row) {$options[$row['id']]=$row['name'].' · Agreement #'.$row['id'];}
    return $options;
}


function vendor_finance_options(PDO $db): array
{
    return $db->query('SELECT id,name FROM vendors ORDER BY name,id')->fetchAll();
}
