<?php
// CLI smoke check. Creates and removes only uniquely named, isolated test databases.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/masters.php';
require_once __DIR__.'/../app/data/invoices.php';
require_once __DIR__.'/../app/data/corporate.php';
require_once __DIR__.'/../app/data/billing-lists.php';
require_once __DIR__.'/../app/data/quotations.php';
function corporate_smoke_import(PDO $db,string $sql): void
{
    $delimiter=';';$statement='';
    foreach (explode("\n",$sql) as $line) {
        if (preg_match('/^DELIMITER\s+(\S+)/i',trim($line),$m)) {$delimiter=$m[1];continue;}
        if (trim($statement)==='' && (trim($line)==='' || strpos(ltrim($line),'--')===0)) {continue;}
        $statement.=$line."\n";
        if (substr(rtrim($statement),-strlen($delimiter))===$delimiter) {
            $db->exec(substr(rtrim($statement),0,-strlen($delimiter)));$statement='';
        }
    }
    if (trim($statement)!=='') {throw new RuntimeException('Incomplete SQL import.');}
}
function corporate_smoke_check(bool $condition,string $label): void
{
    if (!$condition) {throw new RuntimeException('FAIL: '.$label);}
    echo 'PASS: '.$label.PHP_EOL;
}
function corporate_smoke_reject(callable $operation,string $label): void
{
    try {$operation();} catch (DomainException $e) {corporate_smoke_check(true,$label);return;}
    throw new RuntimeException('FAIL: '.$label);
}
if (defined('CAB_CORPORATE_SMOKE_HELPERS_ONLY') && CAB_CORPORATE_SMOKE_HELPERS_ONLY) {return;}

$config=cab_database_config();$dsn='mysql:host='.$config['host'].';port='.$config['port'].';charset=utf8mb4';
$server=new PDO($dsn,$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$created=[];$passed=false;
try {
    $sql=file_get_contents(__DIR__.'/../database/cab.sql');
    $marker="-- Corporate accounts and billing (incremental source: e3_corporate_billing.sql)";
    $position=strpos($sql,$marker);if ($position===false) {throw new RuntimeException('Corporate schema marker missing.');}
    foreach (['fresh','incremental'] as $mode) {
        $name='cab_corporate_smoke_'.bin2hex(random_bytes(6));
        $server->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$created[]=$name;
        $db=new PDO($dsn.';dbname='.$name,$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$db->exec("SET time_zone='+00:00'");
        if ($mode==='fresh') {corporate_smoke_import($db,$sql);} else {
            corporate_smoke_import($db,substr($sql,0,$position));
            corporate_smoke_check((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'")->fetchColumn()===57,'incremental starting schema: 57 tables');
            corporate_smoke_import($db,file_get_contents(__DIR__.'/../database/e3_corporate_billing.sql'));
        }
        corporate_smoke_check((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'")->fetchColumn()===60,$mode.' MySQL import: 60 tables');
        corporate_smoke_check((int)$db->query('SELECT COUNT(*) FROM message_templates')->fetchColumn()===130 && (int)$db->query('SELECT COUNT(*) FROM notification_events')->fetchColumn()===22,$mode.' preserves 130 templates and 22 events');
    }
    $db->exec("INSERT INTO admin_users(role_id,username,email,display_name,password_hash,owner_slot) SELECT id,'smoke-owner','smoke-owner@example.invalid','Smoke Owner','disabled',1 FROM roles WHERE code='owner'");$actor=(int)$db->lastInsertId();
    $db->exec("INSERT INTO admin_users(role_id,username,email,display_name,password_hash) SELECT id,'smoke-verifier','smoke-verifier@example.invalid','Smoke Verifier','disabled' FROM roles WHERE code='owner'");$verifier=(int)$db->lastInsertId();
    $input=['name'=>'Smoke Corporate','mobile'=>'+919900000001','source'=>'phone','customer_type'=>'corporate','company_legal_name'=>'Smoke Corporate Legal',
        'gstin'=>'27ABCDE1234F1Z5','pan'=>'ABCDE1234F','billing_address'=>'Smoke billing address','accounts_email'=>'accounts@example.invalid',
        'corporate_code'=>'SMOKE','payment_terms_days'=>'30','billing_period'=>'monthly','credit_limit'=>'100000.00','credit_status'=>'enabled'];
    $customer=crm_save($db,'customers',null,$input,'create',$actor);
    corporate_smoke_check(corporate_account($db,$customer)['company_legal_name']==='Smoke Corporate Legal','corporate account creation');
    corporate_contact_save($db,$customer,['name'=>'Booking Contact','mobile'=>'+919900000002','employee_id'=>'EMP-1','status'=>'active'],$actor);$contactId=(int)$db->lastInsertId();
    $contacts=corporate_contacts($db,$customer);$contactId=(int)$contacts[0]['id'];
    $db->exec("INSERT INTO locations(scope_key,kind,name,coverage) VALUES('city','city','Smoke Start','origin-drop'),('city','city','Smoke End','origin-drop')");
    $locations=$db->query('SELECT id FROM locations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);$pickup=(int)$locations[0];$drop=(int)$locations[1];
    $db->exec("INSERT INTO vehicle_categories(name,seats,luggage,visible) VALUES('Smoke Category',4,4,1)");$category=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO fare_rules(name,service,category_id,pickup_id,drop_id,method,base_amount,starts_on,status) VALUES('Smoke Fare','one-way',?,?,?,'fixed','10000.00','2020-01-01','active')")->execute([$category,$pickup,$drop]);
    $db->exec("INSERT INTO drivers(name,phone,licence,licence_key) VALUES('Smoke Driver','+919900000003','SMOKE','SMOKE')");$driver=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO vehicles(category_id,registration,registration_key,name,fuel,transmission,seats) VALUES(?,'SMOKE','SMOKE','Smoke Vehicle','diesel','manual',4)")->execute([$category]);$vehicle=(int)$db->lastInsertId();
    $identity=['legal_name'=>'Smoke Operator','billing_address'=>'Smoke Operator Address','business_name'=>'Smoke Brand'];$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([json_encode($identity)]);
    $db->prepare("UPDATE company_settings SET details=? WHERE code='payments'")->execute([json_encode(['methods'=>['bank','cash'],'cash_policy'=>'independent'])]);
    $quote=booking_quote_input($db,['service'=>'one-way','category_id'=>(string)$category,'pickup_id'=>(string)$pickup,'drop_id'=>(string)$drop,
        'pickup_at'=>(new DateTimeImmutable('+5 days',cab_business_timezone()))->format('Y-m-d\TH:i'),'duration_minutes'=>'60','customer_id'=>(string)$customer],true);
    $makeBooking=static function (string $amount='10000.00',string $mode='credit') use ($db,$quote,$actor,$customer,$contactId): int {
        $estimate=booking_estimate($db,$quote,'INR');$estimate['base_fare']=$amount;$estimate['subtotal']=$amount;$estimate['payable']=$amount;
        $estimate['financial_terms']=booking_policy_preview($db,$quote,$estimate,$customer);
        $contact=['name'=>'Passenger','mobile'=>'+919900000004','email'=>'passenger@example.invalid','pickup_address'=>'Start','drop_address'=>'End',
            'passengers'=>1,'luggage'=>0,'flight'=>null,'requirements'=>null,'corporate_input'=>['corp_employee_name'=>'Employee One','corp_employee_id'=>'EMP-1','corp_department'=>'Finance',
            'corp_cost_centre'=>'CC-1','corp_po_number'=>'PO-1','corp_project_reference'=>'PROJECT-1','corp_booking_reference'=>'CORP-REF','corp_billing_email'=>'trip@example.invalid',
            'corporate_contact_id'=>(string)$contactId,'payment_arrangement'=>$mode,'corporate_advance'=>'1000.00']];
        $result=booking_create($db,$quote,$contact,bin2hex(random_bytes(24)),booking_fare_fingerprint($estimate),'INR',$actor,null,$customer,$estimate);return (int)$result['id'];
    };
    $first=$makeBooking();$second=$makeBooking('15000.00');$third=$makeBooking('20000.00');
    $booking=booking_detail($db,$first);
    corporate_smoke_check(json_decode($booking['corporate_details'],true)['corp_cost_centre']==='CC-1' && $booking['customer_name']==='Passenger','corporate booking details persist separately from passenger');
    $original=$booking['corporate_snapshot'];$db->prepare('UPDATE customers SET company_legal_name=? WHERE id=?')->execute(['Changed Master',$customer]);
    corporate_smoke_check(booking_detail($db,$first)['corporate_snapshot']===$original,'booking billing snapshot survives master changes');
    foreach ([$first,$second,$third] as $id) {trip_manage($db,$id,'confirm',[],$actor,false);}
    $balance=corporate_summary($db,$customer);
    corporate_smoke_check($balance['used']===4500000 && $balance['available']===5500000,'confirmed unbilled credit exposure and availability');
    $tooLarge=$makeBooking('60000.00');
    corporate_smoke_reject(static function () use ($db,$tooLarge,$actor) {trip_manage($db,$tooLarge,'confirm',[],$actor,false);},'credit limit blocks confirmation without an exception reason');
    $complete=static function (int $id) use ($db,$actor,$vehicle,$driver): void {
        $b=booking_detail($db,$id);$fare=booking_snapshot_latest($db,$id)['payable'];
        $db->prepare("INSERT INTO trip_assignments(booking_id,vehicle_id,driver_id,assigned_by,starts_at,ends_at,status) VALUES(?,?,?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR),'completed')")->execute([$id,$vehicle,$driver,$actor]);$assignment=(int)$db->lastInsertId();
        $db->prepare("INSERT INTO trip_actuals(booking_id,assignment_id,started_at,ended_at,final_payable,final_breakdown,started_by,completed_by) VALUES(?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP(),?,'{}',?,?)")->execute([$id,$assignment,$fare,$actor,$actor]);
        $db->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([$id]);
    };
    $from=(new DateTimeImmutable('-1 day',cab_business_timezone()))->format('Y-m-d');$to=(new DateTimeImmutable('+1 day',cab_business_timezone()))->format('Y-m-d');
    corporate_smoke_check(count(corporate_eligible($db,$customer,$from,$to))===0,'uncompleted trips excluded from invoicing');
    foreach ([$first,$second,$third] as $id) {$complete($id);}
    $invoiceA=invoice_issue($db,$first,['request_key'=>bin2hex(random_bytes(32))],$actor);
    $invoiceB=invoice_issue($db,$second,['request_key'=>bin2hex(random_bytes(32)),'corporate_booking_ids'=>[(string)$second,(string)$third],'period_start'=>$from,'period_end'=>$to],$actor);
    $i=billing_row($db,'invoice',$invoiceB);
    corporate_smoke_check($i['total']==='35000.00' && count(json_decode($i['snapshot'],true)['trips'])===2,'consolidated invoice and trip breakdown');
    corporate_smoke_check(invoice_issue($db,$third,['request_key'=>bin2hex(random_bytes(32))],$actor)===$invoiceB,'individual invoice cannot duplicate a consolidated trip');
    corporate_smoke_check(count(corporate_eligible($db,$customer,$from,$to))===0,'invoiced trips excluded from billing eligibility');
    corporate_smoke_check(corporate_summary($db,$customer)['used']===4500000,'invoicing does not double-count credit exposure');
    $payment=billing_payment($db,$first,null,'record',['request_key'=>bin2hex(random_bytes(32)),'purpose'=>'partial','amount'=>'20000.00',
        'method'=>'bank','reference'=>'SMOKE-PAYMENT','paid_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i'),'corporate_payment'=>'1'],$actor);
    corporate_smoke_reject(static function () use ($db,$customer,$payment,$actor) {corporate_allocate($db,$customer,$payment,[],true,$actor);},'pending payments cannot be allocated');
    corporate_smoke_check(corporate_summary($db,$customer)['used']===4500000,'pending payments do not release credit');
    billing_payment($db,$first,$payment,'successful',[],$verifier);
    corporate_smoke_check(corporate_summary($db,$customer)['unallocated']===2000000,'verified unallocated advance');
    corporate_allocate($db,$customer,$payment,[$invoiceA=>'10000.00',$invoiceB=>'10000.00'],false,$actor);
    corporate_smoke_check(corporate_invoice_outstanding($db,billing_row($db,'invoice',$invoiceA))===0 && corporate_invoice_outstanding($db,$i)===2500000,'manual payment allocation and invoice outstanding');
    corporate_smoke_check((int)$db->query('SELECT COUNT(*) FROM payments')->fetchColumn()===1,'allocations record no duplicate customer payment');
    corporate_smoke_reject(static function () use ($db,$customer,$payment,$actor) {corporate_allocate($db,$customer,$payment,[],true,$actor);},'allocations cannot exceed verified payment');
    $balance=corporate_summary($db,$customer);corporate_smoke_check($balance['used']===2500000 && $balance['outstanding']===2500000,'outstanding and credit exposure after allocation');
    $sqlSummary=$db->query('SELECT SUM(outstanding*100) FROM ('.billing_balances_sql().') amounts')->fetchColumn();
    corporate_smoke_check((int)$sqlSummary===8500000,'existing billing balances include allocations');
    $statement=corporate_statement($db,$customer,$from,$to);corporate_smoke_check($statement['closing']===2500000,'statement closing balance');
    billing_payment($db,$first,$payment,'reverse',['reason'=>'Smoke reversal'],$actor);
    corporate_smoke_check(corporate_summary($db,$customer)['used']===4500000 && corporate_invoice_outstanding($db,$i)===3500000,'payment reversal restores outstanding and credit exposure');
    $payment2=billing_payment($db,$first,null,'record',['request_key'=>bin2hex(random_bytes(32)),'purpose'=>'partial','amount'=>'20000.00',
        'method'=>'bank','reference'=>'SMOKE-PAYMENT-2','paid_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i'),'corporate_payment'=>'1'],$actor);
    billing_payment($db,$first,$payment2,'successful',[],$verifier);
    corporate_smoke_reject(static function () use ($db,$customer,$payment2,$invoiceA,$actor) {corporate_allocate($db,$customer,$payment2,[$invoiceA=>'10000.01'],false,$actor);},'allocations cannot exceed invoice outstanding');
    corporate_allocate($db,$customer,$payment2,[],true,$actor);
    corporate_smoke_check(corporate_invoice_outstanding($db,billing_row($db,'invoice',$invoiceA))===0 && corporate_invoice_outstanding($db,$i)===2500000,'oldest outstanding first allocation');
    corporate_smoke_check(billing_refund_available($db,booking_detail($db,$first),$payment2,'other')===0,'allocated corporate funds cannot be refunded');
    $allocations=corporate_allocations($db,$customer);$active=array_values(array_filter($allocations,static function ($a) use ($payment2) {return (int)$a['payment_id']===$payment2;}));
    corporate_allocation_reverse($db,$customer,(int)$active[0]['id'],'Smoke allocation correction',$actor);
    corporate_smoke_check(corporate_payment_available($db,billing_row($db,'payment',$payment2))===billing_minor($active[0]['amount']),'allocation reversal restores unallocated advance');
    $db->prepare("UPDATE customers SET credit_status='suspended' WHERE id=?")->execute([$customer]);
    trip_manage($db,$tooLarge,'confirm',['credit_exception_reason'=>'Approved smoke credit exception'],$actor,false);
    corporate_smoke_check(json_decode(booking_detail($db,$tooLarge)['credit_exception'],true)['reason']==='Approved smoke credit exception','authorized credit exception retains reason and actor');
    $personal=crm_save($db,'customers',null,['name'=>'Smoke Personal','mobile'=>'+919900000010','source'=>'phone','customer_type'=>'individual','accounts_email'=>'irrelevant'], 'create',$actor);
    corporate_smoke_check(crm_record($db,'customers',$personal)['credit_status']==='disabled','personal customer ignores irrelevant corporate fields');
    $quoteDetails=['estimate'=>booking_estimate($db,$quote,'INR'),'corporate_billing'=>json_decode($original,true),'terms'=>'Smoke agreed terms','stops'=>[]];
    $accepted=quotation_accepted_estimate(['id'=>1,'standard_fare'=>'10000.00','offered_fare'=>'9000.00','advance'=>'0.00','reference'=>'SMOKE-QUOTE'],$quoteDetails);
    corporate_smoke_check($accepted['payable']==='9000.00' && $accepted['discount']['amount']==='1000.00' && $accepted['corporate_billing']['company_legal_name']==='Smoke Corporate Legal','accepted quotation retains corporate identity and applies one negotiated discount');
    require_once __DIR__.'/../admin/includes/admin-config.php';require_once __DIR__.'/../admin/includes/billing-fields.php';
    $customerId=$customer;
    $row=$i;$invoiceDetails=json_decode($i['snapshot'],true);$document='pdf';
    ob_start();require __DIR__.'/../admin/includes/invoice-content.php';$html=ob_get_clean();
    corporate_smoke_check(strpos($html,'CC-1')!==false && strpos($html,'PO-1')!==false && strpos($html,'Consolidated Trip Breakdown')!==false,'reused invoice layout renders corporate trip references');
    require_once __DIR__.'/../app/pdf.php';$pdf=new TCPDF('P','mm','A4',true,'UTF-8',false);$pdf->setPrintHeader(false);$pdf->SetFont('dejavusans','',9);$pdf->AddPage();$pdf->writeHTML($html);$pdfData=$pdf->Output('','S');
    corporate_smoke_check(substr($pdfData,0,5)==='%PDF-','consolidated invoice TCPDF output');
    $customer=$customerId;
    $account=corporate_account($db,$customer);$statement=corporate_statement($db,$customer,$from,$to);
    ob_start();require __DIR__.'/../admin/includes/corporate-statement.php';$html=ob_get_clean();
    $pdf=new TCPDF('P','mm','A4',true,'UTF-8',false);$pdf->setPrintHeader(false);$pdf->SetFont('dejavusans','',9);$pdf->AddPage();$pdf->writeHTML($html);$pdfData=$pdf->Output('','S');
    corporate_smoke_check(substr($pdfData,0,5)==='%PDF-' && strpos($html,'Not a Tax Invoice')!==false,'statement PDF remains distinct from tax invoice');
    $passed=true;
} catch (Throwable $e) {fwrite(STDERR,$e->getMessage().PHP_EOL.$e->getTraceAsString().PHP_EOL);}
finally {
    foreach ($created as $name) {
        if (preg_match('/\Acab_corporate_smoke_[a-f0-9]{12}\z/',$name)) {$server->exec('DROP DATABASE `'.$name.'`');echo 'Removed isolated '.$name.PHP_EOL;}
    }
}
exit($passed?0:1);
