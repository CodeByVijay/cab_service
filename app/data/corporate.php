<?php

require_once __DIR__.'/billing.php';

function corporate_require(PDO $db,int $actor,string $verb): void
{
    if (!cab_admin_can($db,$actor,$verb)) {throw new DomainException('Corporate account permission is required.');}
}

function corporate_account(PDO $db,int $id,bool $lock=false): array
{
    $q=$db->prepare("SELECT * FROM customers WHERE id=? AND customer_type='corporate'".($lock?' FOR UPDATE':''));
    $q->execute([$id]);
    $row=$q->fetch();
    if (!$row) {throw new DomainException('Select a corporate customer.');}
    return $row;
}

// All account operations take this lock before booking, payment and invoice locks.
function corporate_lock_booking(PDO $db,int $booking): void
{
    $q=$db->prepare('SELECT customer_id FROM bookings WHERE id=?');
    $q->execute([$booking]);
    $customer=$q->fetchColumn();
    if ($customer) {
        $q=$db->prepare('SELECT id FROM customers WHERE id=? FOR UPDATE');
        $q->execute([$customer]);
    }
}

function corporate_customer_values(PDO $db,array $values,?array $before,int $actor): array
{
    $fields=['company_legal_name','gstin','pan','registered_address','billing_address','contact_person','accounts_email','corporate_code',
        'payment_terms_days','billing_period','credit_limit','credit_status'];
    $isCorporate=$values['customer_type']==='corporate';
    if ($before && $before['customer_type']==='corporate' && !$isCorporate) {
        $q=$db->prepare('SELECT id FROM bookings WHERE customer_id=? LIMIT 1');$q->execute([$before['id']]);
        if ($q->fetchColumn()) {throw new DomainException('A corporate customer with bookings must retain its account type.');}
    }
    if ($isCorporate || ($before['customer_type'] ?? '')==='corporate') {
        corporate_require($db,$actor,'crm.corporate-accounts.edit');
    }
    foreach ($fields as $field) {
        if (!$isCorporate) {$values[$field]=in_array($field,['payment_terms_days','credit_limit'],true)?'0':($field==='credit_status'?'disabled':($field==='billing_period'?'monthly':null));}
    }
    if (!$isCorporate) {return $values;}
    $values['payment_terms_days']=$values['payment_terms_days'] ?? '30';
    if (!preg_match('/\A[0-9]{1,3}\z/',(string)$values['payment_terms_days'])) {throw new DomainException('Payment terms must be between 0 and 999 days.');}
    $values['billing_period']=$values['billing_period'] ?? 'monthly';
    $values['credit_limit']=$values['credit_limit'] ?? ($before['credit_limit'] ?? '0.00');
    $values['credit_status']=$values['credit_status'] ?? 'disabled';
    foreach (['credit_limit','credit_status','payment_terms_days'] as $field) {
        $default=$field==='credit_status'?'disabled':($field==='payment_terms_days'?'30':'0.00');
        if ((string)$values[$field] !== (string)($before[$field] ?? $default)) {
            corporate_require($db,$actor,'payments.corporate-billing.credit');
        }
    }
    $values['gstin']=strtoupper($values['gstin'] ?? '') ?: null;
    $values['pan']=strtoupper($values['pan'] ?? '') ?: null;
    if ($values['gstin'] && !preg_match('/\A[0-9]{2}[A-Z0-9]{13}\z/',$values['gstin'])) {throw new DomainException('Enter a valid GSTIN.');}
    if ($values['pan'] && !preg_match('/\A[A-Z]{5}[0-9]{4}[A-Z]\z/',$values['pan'])) {throw new DomainException('Enter a valid PAN.');}
    return $values;
}

function corporate_accounts(PDO $db): array
{
    return $db->query("SELECT id,name,company_legal_name,status,credit_status,credit_limit FROM customers WHERE customer_type='corporate' ORDER BY name,id")->fetchAll();
}

function corporate_contacts(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT * FROM corporate_contacts WHERE customer_id=? ORDER BY name,id');$q->execute([$customer]);return $q->fetchAll();
}

function corporate_contact_save(PDO $db,int $customer,array $input,int $actor): void
{
    corporate_require($db,$actor,'crm.corporate-accounts.edit');
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        corporate_account($db,$customer,true);
        $id=pricing_id($input['contact_id'] ?? null);
        $values=[billing_text($input['name'] ?? null,120,true),billing_text($input['employee_id'] ?? null,80) ?: null,
            billing_text($input['department'] ?? null,120) ?: null];
        $mobile=billing_text($input['mobile'] ?? null,30);$email=billing_text($input['email'] ?? null,254);
        if ($mobile!=='') {$mobile=crm_mobile($mobile);}
        if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) {throw new DomainException('Enter a valid contact email.');}
        $status=$input['status'] ?? 'active';
        if (!in_array($status,['active','inactive'],true)) {throw new DomainException('Select a contact status.');}
        array_push($values,$mobile ?: null,$email ?: null,$status);
        if ($id) {
            $q=$db->prepare('SELECT id FROM corporate_contacts WHERE id=? AND customer_id=? FOR UPDATE');$q->execute([$id,$customer]);
            if (!$q->fetchColumn()) {throw new DomainException('Contact does not belong to this account.');}
            $db->prepare('UPDATE corporate_contacts SET name=?,employee_id=?,department=?,mobile=?,email=?,status=? WHERE id=? AND customer_id=?')->execute(array_merge($values,[$id,$customer]));
        } else {
            $db->prepare('INSERT INTO corporate_contacts(name,employee_id,department,mobile,email,status,customer_id) VALUES(?,?,?,?,?,?,?)')->execute(array_merge($values,[$customer]));
        }
        cab_record_activity($db,$actor,'crm.corporate-accounts.contact.save.'.$customer,'success');$db->commit();
    } catch (Throwable $e) {if ($db->inTransaction()) {$db->rollBack();}throw $e;}
}

function corporate_booking_profile(PDO $db,array $booking,bool $newOnly=true): ?array
{
    $snapshot=json_decode($booking['corporate_snapshot'] ?? 'null',true);
    if ($snapshot) {return $snapshot;}
    if ($newOnly && $booking['status']!=='new') {return null;}
    $q=$db->prepare("SELECT * FROM customers WHERE id=? AND customer_type='corporate'");$q->execute([$booking['customer_id']]);
    return $q->fetch() ?: null;
}

function corporate_booking_fields(): array
{
    return ['corp_employee_name'=>'Employee name','corp_employee_id'=>'Employee ID','corp_department'=>'Department',
        'corp_cost_centre'=>'Cost centre','corp_po_number'=>'Purchase order number','corp_project_reference'=>'Project / reference number',
        'corp_booking_reference'=>'Corporate booking reference','corp_billing_email'=>'Billing email'];
}

function corporate_booking_values(PDO $db,array $account,array $input): array
{
    $details=[];
    foreach (corporate_booking_fields() as $key=>$label) {$details[$key]=billing_text($input[$key] ?? null,$key==='corp_billing_email'?254:120);}
    if ($details['corp_billing_email']!=='' && !filter_var($details['corp_billing_email'],FILTER_VALIDATE_EMAIL)) {throw new DomainException('Enter a valid billing email.');}
    $id=pricing_id($input['corporate_contact_id'] ?? null);
    if ($id) {
        $q=$db->prepare("SELECT * FROM corporate_contacts WHERE id=? AND customer_id=? AND status='active'");$q->execute([$id,$account['id']]);
        $contact=$q->fetch();if (!$contact) {throw new DomainException('Select an active booking contact belonging to this account.');}
        $details['authorized_contact']=$contact;
    }
    $mode=$input['payment_arrangement'] ?? 'immediate';
    if (!in_array($mode,['immediate','partial','credit'],true)) {throw new DomainException('Select a payment arrangement.');}
    $advance=$mode==='partial'?billing_minor($input['corporate_advance'] ?? ''):0;
    if ($mode==='partial' && !$advance) {throw new DomainException('Enter the partial advance required before confirmation.');}
    return ['corporate_details'=>json_encode($details,JSON_THROW_ON_ERROR),'corporate_snapshot'=>json_encode(array_intersect_key($account,array_flip([
        'id','name','company_legal_name','gstin','pan','billing_address','registered_address','contact_person','mobile','email','accounts_email','corporate_code','payment_terms_days','billing_period'])),JSON_THROW_ON_ERROR),
        'payment_arrangement'=>$mode,'corporate_advance'=>pricing_money($advance)];
}

function corporate_booking_save(PDO $db,int $booking,array $input,int $actor): void
{
    corporate_require($db,$actor,'bookings.all-bookings.edit');
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        corporate_lock_booking($db,$booking);$row=booking_detail($db,$booking,true);
        if (!$row || $row['status']!=='new') {throw new DomainException('Corporate billing details can be saved only on a new request.');}
        $account=corporate_account($db,(int)$row['customer_id']);
        $values=corporate_booking_values($db,$account,$input);
        $old=json_decode($row['corporate_snapshot'] ?? 'null',true);
        if ($old) {$values['corporate_snapshot']=$row['corporate_snapshot'];}
        if (billing_minor($values['corporate_advance'])>billing_minor(booking_snapshot_latest($db,$booking)['payable'])) {throw new DomainException('The advance cannot exceed the accepted fare.');}
        $db->prepare('UPDATE bookings SET corporate_details=?,corporate_snapshot=?,payment_arrangement=?,corporate_advance=? WHERE id=?')
            ->execute(array_merge(array_values($values),[$booking]));
        cab_record_activity($db,$actor,'bookings.corporate-details.save.'.$booking,'success');$db->commit();
    } catch (Throwable $e) {if ($db->inTransaction()) {$db->rollBack();}throw $e;}
}

function corporate_bookings(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT * FROM bookings WHERE customer_id=? ORDER BY starts_at,id');$q->execute([$customer]);return $q->fetchAll();
}

function corporate_invoices(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT i.* FROM invoices i JOIN bookings b ON b.id=i.booking_id WHERE i.corporate_customer_id=? OR b.customer_id=? ORDER BY i.issued_at,i.id');$q->execute([$customer,$customer]);
    $rows=$q->fetchAll();
    foreach ($rows as &$row) {if (!$row['due_date']) {$row['due_date']=crm_local($row['issued_at'],'Y-m-d');}}
    unset($row);return $rows;
}

function corporate_invoice_bookings(PDO $db,int $invoice): array
{
    $q=$db->prepare('SELECT b.* FROM corporate_invoice_trips t JOIN bookings b ON b.id=t.booking_id WHERE t.invoice_id=? ORDER BY b.id');$q->execute([$invoice]);$rows=$q->fetchAll();
    if (!$rows) {$q=$db->prepare('SELECT b.* FROM bookings b JOIN invoices i ON i.booking_id=b.id WHERE i.id=?');$q->execute([$invoice]);$rows=$q->fetchAll();}
    return $rows;
}

function corporate_invoice_outstanding(PDO $db,array $invoice): int
{
    if ($invoice['cancelled_at']) {return 0;}
    $net=0;
    foreach (corporate_invoice_bookings($db,(int)$invoice['id']) as $b) {$net+=billing_summary($db,$b)['net'];}
    return max(0,billing_minor($invoice['total'])-$net);
}

function corporate_payment_available(PDO $db,array $payment): int
{
    if ($payment['status']!=='successful' || $payment['reversed_at']) {return 0;}
    $q=$db->prepare("SELECT COALESCE(SUM(amount*100),0) FROM corporate_payment_allocations WHERE payment_id=? AND reversed_at IS NULL");$q->execute([$payment['id']]);$used=(int)$q->fetchColumn();
    $q=$db->prepare("SELECT COALESCE(SUM(amount*100),0) FROM refunds WHERE payment_id=? AND status IN ('requested','approved','processed')");$q->execute([$payment['id']]);
    return max(0,billing_minor($payment['amount'])-$used-(int)$q->fetchColumn());
}

function corporate_payments(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT p.* FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE b.customer_id=? ORDER BY p.id');$q->execute([$customer]);return $q->fetchAll();
}

function corporate_summary(PDO $db,int $customer): array
{
    $account=corporate_account($db,$customer);
    $out=['limit'=>billing_minor($account['credit_limit']),'unbilled'=>0,'invoiced'=>0,'payments'=>0,'unallocated'=>0,'outstanding'=>0,'overdue'=>0,
        'ageing'=>['Not yet due'=>0,'1–30 days'=>0,'31–60 days'=>0,'61–90 days'=>0,'More than 90 days'=>0]];
    $today=new DateTimeImmutable('today',cab_business_timezone());
    foreach (corporate_invoices($db,$customer) as $i) {
        if ($i['cancelled_at']) {continue;}
        $out['invoiced']+=billing_minor($i['total']);$due=corporate_invoice_outstanding($db,$i);$out['outstanding']+=$due;
        $days=(int)(new DateTimeImmutable($i['due_date'],cab_business_timezone()))->diff($today)->format('%r%a');
        $bucket=$days<=0?'Not yet due':($days<=30?'1–30 days':($days<=60?'31–60 days':($days<=90?'61–90 days':'More than 90 days')));
        $out['ageing'][$bucket]+=$due;if ($days>0) {$out['overdue']+=$due;}
    }
    foreach (corporate_bookings($db,$customer) as $b) {
        if (!in_array($b['status'],['confirmed','ongoing','completed'],true)) {continue;}
        $s=billing_summary($db,$b);
        if (!$s['invoice_id']) {$out['unbilled']+=$s['outstanding'];}
    }
    foreach (corporate_payments($db,$customer) as $p) {
        if ($p['status']!=='successful' || $p['reversed_at']) {continue;}
        $q=$db->prepare("SELECT COALESCE(SUM(amount*100),0) FROM refunds WHERE payment_id=? AND status='processed'");$q->execute([$p['id']]);
        $out['payments']+=billing_minor($p['amount'])-(int)$q->fetchColumn();
        if ($p['corporate_customer_id']) {$out['unallocated']+=corporate_payment_available($db,$p);}
    }
    $out['used']=max(0,$out['unbilled']+$out['outstanding']-$out['unallocated']);
    $out['available']=max(0,$out['limit']-$out['used']);return $out;
}

function corporate_confirm(PDO $db,array $booking,array $input,int $actor): void
{
    if (!$booking['corporate_snapshot']) {
        $q=$db->prepare("SELECT id FROM customers WHERE id=? AND customer_type='corporate'");$q->execute([$booking['customer_id']]);
        if (!$q->fetchColumn()) {return;}
    }
    $account=corporate_account($db,(int)$booking['customer_id'],true);
    if ($account['status']!=='active') {throw new DomainException('The corporate account is inactive.');}
    $summary=billing_summary($db,$booking);
    if (($booking['payment_arrangement'] ?? 'immediate')==='immediate') {
        if ($summary['outstanding']) {throw new DomainException('Verify full immediate payment before confirming this corporate booking.');}
        return;
    }
    if ($summary['net']<billing_minor($booking['corporate_advance'])) {throw new DomainException('Verify the agreed corporate advance before confirmation.');}
    $balance=corporate_summary($db,(int)$account['id']);
    $exceeds=max(0,$balance['unbilled']+$balance['outstanding']+$summary['outstanding']-$balance['unallocated'])>$balance['limit'];
    if ($account['credit_status']!=='enabled' || $exceeds) {
        corporate_require($db,$actor,'payments.corporate-billing.exception');
        $reason=billing_text($input['credit_exception_reason'] ?? null,400,true);
        $exception=['reason'=>$reason,'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s'),'limit'=>$balance['limit'],'used'=>$balance['used'],'booking'=>$summary['outstanding']];
        $db->prepare('UPDATE bookings SET credit_exception=? WHERE id=?')->execute([json_encode($exception,JSON_THROW_ON_ERROR),$booking['id']]);
        booking_history_add($db,(int)$booking['id'],$actor,'new','new',mb_substr('Corporate credit exception: '.$reason,0,400,'UTF-8'));
        cab_record_activity($db,$actor,'payments.corporate-billing.exception.'.$booking['id'],'success');
    }
}

function corporate_eligible(PDO $db,int $customer,string $from,string $to): array
{
    $rows=[];
    foreach (corporate_bookings($db,$customer) as $b) {
        $actual=trip_actual_record($db,(int)$b['id']);
        if ($b['status']!=='completed' || !isset($actual['final_payable'],$actual['completed_by'])) {continue;}
        $date=crm_local($actual['ended_at'],'Y-m-d');
        if ($date<$from || $date>$to || billing_summary($db,$b)['invoice_id']) {continue;}
        $rows[]=$b;
    }
    return $rows;
}

function corporate_allocate(PDO $db,int $customer,int $paymentId,array $amounts,bool $oldest,int $actor): void
{
    corporate_require($db,$actor,'payments.corporate-billing.allocate');
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        corporate_account($db,$customer,true);
        $q=$db->prepare('SELECT * FROM payments WHERE id=? FOR UPDATE');$q->execute([$paymentId]);$payment=$q->fetch();
        if (!$payment || (int)$payment['corporate_customer_id']!==$customer) {throw new DomainException('Select a verified account payment.');}
        $available=corporate_payment_available($db,$payment);
        if (!$available) {throw new DomainException('This payment has no verified unallocated amount.');}
        $invoices=corporate_invoices($db,$customer);
        $allocated=0;
        foreach ($invoices as $i) {
            if ($i['cancelled_at'] || $i['currency']!==$payment['currency']) {continue;}
            $due=corporate_invoice_outstanding($db,$i);
            $amount=$oldest?min($due,$available):billing_minor($amounts[$i['id']] ?? '0');
            if (!$amount) {continue;}
            if ($amount>$due || $amount>$available) {throw new DomainException('Allocation exceeds the payment balance or invoice outstanding.');}
            $remaining=$amount;
            foreach (corporate_invoice_bookings($db,(int)$i['id']) as $b) {
                $q=$db->prepare('SELECT id FROM bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);
                $take=min($remaining,billing_summary($db,$b)['outstanding']);
                if ($take) {
                    $db->prepare('INSERT INTO corporate_payment_allocations(payment_id,invoice_id,booking_id,amount,allocated_by) VALUES(?,?,?,?,?)')
                        ->execute([$paymentId,$i['id'],$b['id'],pricing_money($take),$actor]);
                    $remaining-=$take;
                }
            }
            if ($remaining) {throw new DomainException('Invoice and trip balances no longer reconcile.');}
            $available-=$amount;$allocated+=$amount;
        }
        if (!$allocated) {throw new DomainException('Enter an amount against an outstanding invoice.');}
        cab_record_activity($db,$actor,'payments.corporate-billing.allocate.'.$paymentId,'success');$db->commit();
    } catch (Throwable $e) {if ($db->inTransaction()) {$db->rollBack();}throw $e;}
}

function corporate_allocations(PDO $db,int $customer): array
{
    $q=$db->prepare('SELECT a.*,i.number FROM corporate_payment_allocations a JOIN invoices i ON i.id=a.invoice_id JOIN bookings b ON b.id=i.booking_id WHERE b.customer_id=? ORDER BY a.id DESC');$q->execute([$customer]);return $q->fetchAll();
}

function corporate_allocation_reverse(PDO $db,int $customer,int $id,string $reason,int $actor): void
{
    corporate_require($db,$actor,'payments.corporate-billing.reverse');$reason=billing_text($reason,400,true);
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        corporate_account($db,$customer,true);
        $q=$db->prepare('SELECT a.* FROM corporate_payment_allocations a JOIN invoices i ON i.id=a.invoice_id JOIN bookings b ON b.id=i.booking_id WHERE a.id=? AND b.customer_id=? FOR UPDATE');$q->execute([$id,$customer]);$row=$q->fetch();
        if (!$row || $row['reversed_at']) {throw new DomainException('Select an active allocation.');}
        $db->prepare('UPDATE corporate_payment_allocations SET reversed_at=UTC_TIMESTAMP(),reversed_by=?,reversal_reason=? WHERE id=?')->execute([$actor,$reason,$id]);
        cab_record_activity($db,$actor,'payments.corporate-billing.allocation.reverse.'.$id,'success');$db->commit();
    } catch (Throwable $e) {if ($db->inTransaction()) {$db->rollBack();}throw $e;}
}

function corporate_dates(string $from,string $to): array
{
    foreach ([$from,$to] as $day) {
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$day,cab_business_timezone());
        if (!$date || $date->format('Y-m-d')!==$day) {throw new DomainException('Select valid billing dates.');}
    }
    if ($from>$to) {throw new DomainException('The end date must follow the start date.');}
    return [crm_utc($from.'T00:00'),(new DateTimeImmutable($to.' 00:00:00',cab_business_timezone()))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')];
}

function corporate_statement(PDO $db,int $customer,string $from,string $to): array
{
    [$start,$end]=corporate_dates($from,$to);$events=[];
    foreach (corporate_invoices($db,$customer) as $i) {
        $amount=billing_minor($i['total']);$events[]=['at'=>$i['issued_at'],'label'=>'Invoice '.$i['number'],'amount'=>$amount];
        if ($i['cancelled_at']) {$events[]=['at'=>$i['cancelled_at'],'label'=>'Cancelled invoice '.$i['number'],'amount'=>-$amount];}
    }
    foreach (corporate_payments($db,$customer) as $p) {
        if ($p['status']!=='successful' || !$p['verified_at']) {continue;}
        $amount=billing_minor($p['amount']);$events[]=['at'=>$p['verified_at'],'label'=>'Verified payment #'.$p['id'],'amount'=>-$amount];
        if ($p['reversed_at']) {$events[]=['at'=>$p['reversed_at'],'label'=>'Reversed payment #'.$p['id'],'amount'=>$amount];}
    }
    $q=$db->prepare("SELECT r.id,r.amount,r.processed_at FROM refunds r JOIN payments p ON p.id=r.payment_id JOIN bookings b ON b.id=p.booking_id WHERE b.customer_id=? AND r.status='processed'");$q->execute([$customer]);
    foreach ($q->fetchAll() as $r) {$events[]=['at'=>$r['processed_at'],'label'=>'Refund #'.$r['id'],'amount'=>billing_minor($r['amount'])];}
    usort($events,static function ($a,$b) {return strcmp($a['at'],$b['at']);});
    $opening=0;$period=[];$balance=0;
    foreach ($events as $event) {
        if ($event['at']>=$end) {continue;}
        $balance+=$event['amount'];
        if ($event['at']<$start) {$opening+=$event['amount'];} else {$event['balance']=$balance;$period[]=$event;}
    }
    return ['opening'=>$opening,'transactions'=>$period,'closing'=>$balance];
}
