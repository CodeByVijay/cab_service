<?php
// Part B only: isolated financial fixtures and genuinely competing PDO sessions.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
define('CAB_CORPORATE_SMOKE_HELPERS_ONLY',true);
require __DIR__.'/check-corporate-billing.php';
require_once __DIR__.'/../app/data/driver-finance.php';
require_once __DIR__.'/../app/data/vendor-finance.php';

function corporate_verify_db(string $name): PDO
{
    if (!preg_match('/\Acab_corporate_verify_[a-f0-9]{12}\z/',$name)) {throw new RuntimeException('Not an isolated verification database.');}
    $c=cab_database_config();
    $db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$name.';charset=utf8mb4',$c['user'],$c['password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec("SET time_zone='+00:00'");$db->exec('SET SESSION innodb_lock_wait_timeout=10');return $db;
}

function corporate_verify_action(PDO $db,array $job)
{
    switch ($job['action']) {
        case 'confirm': trip_manage($db,$job['booking'],'confirm',$job['input'] ?? [],$job['actor'],false);return true;
        case 'invoice': return invoice_issue($db,$job['booking'],$job['input'],$job['actor']);
        case 'auto-invoice': return invoice_auto_issue($db,$job['booking'],$job['actor']);
        case 'allocate': corporate_allocate($db,$job['customer'],$job['payment'],$job['amounts'] ?? [],!empty($job['oldest']),$job['actor']);return true;
        case 'payment': return billing_payment($db,$job['booking'],$job['payment'],$job['transition'],$job['input'] ?? [],$job['actor']);
        case 'refund': return billing_refund($db,$job['payment'],$job['refund'] ?? null,$job['transition'],$job['input'],$job['actor']);
        default: throw new RuntimeException('Unknown worker action.');
    }
}
if (($argv[1] ?? '')==='--worker') {
    $job=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    try {
        $db=corporate_verify_db($job['database']);echo json_encode(['ready'=>(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn()]).PHP_EOL;flush();
        $result=corporate_verify_action($db,$job);echo json_encode(['status'=>'ok','result'=>$result]).PHP_EOL;
    } catch (DomainException $e) {echo json_encode(['status'=>'rejected','reason'=>$e->getMessage()]).PHP_EOL;}
    catch (Throwable $e) {echo json_encode(['status'=>'error','reason'=>$e->getMessage()]).PHP_EOL;}
    exit;
}

$checks=0;$failures=0;
function corporate_verify_check(bool $condition,string $label): void
{
    global $checks,$failures;$checks++;
    if (!$condition) {$failures++;}
    echo ($condition?'PASS: ':'FAIL: ').$label.PHP_EOL;
}
function corporate_verify_reject(callable $operation,string $label): void
{
    try {$operation();corporate_verify_check(false,$label);} catch (DomainException $e) {corporate_verify_check(true,$label);}
}
function corporate_verify_account(PDO $db,int $actor,string $limit='1000.00'): int
{
    static $number=0;$number++;
    return crm_save($db,'customers',null,['name'=>'Verification '.$number,'mobile'=>'+9198'.str_pad((string)$number,8,'0',STR_PAD_LEFT),'source'=>'phone',
        'customer_type'=>'corporate','company_legal_name'=>'Synthetic Corporation','billing_address'=>'Synthetic billing address',
        'payment_terms_days'=>'30','billing_period'=>'monthly','credit_limit'=>$limit,'credit_status'=>'enabled'],'create',$actor);
}
function corporate_verify_booking(PDO $db,array $fixture,int $customer,string $fare='100.00',string $mode='credit'): int
{
    $quote=booking_quote_input($db,['service'=>'one-way','category_id'=>(string)$fixture['category'],'pickup_id'=>(string)$fixture['pickup'],
        'drop_id'=>(string)$fixture['drop'],'pickup_at'=>(new DateTimeImmutable('+5 days',cab_business_timezone()))->format('Y-m-d\TH:i'),
        'duration_minutes'=>'60','customer_id'=>(string)$customer],true);
    $estimate=booking_estimate($db,$quote,'INR');$estimate['base_fare']=$fare;$estimate['subtotal']=$fare;$estimate['payable']=$fare;
    $estimate['financial_terms']=booking_policy_preview($db,$quote,$estimate,$customer);
    $contact=['name'=>'Synthetic Passenger','mobile'=>'+919900000004','email'=>'passenger@example.invalid','pickup_address'=>'Start','drop_address'=>'End',
        'passengers'=>1,'luggage'=>0,'flight'=>null,'requirements'=>null,'corporate_input'=>['payment_arrangement'=>$mode,'corporate_advance'=>'25.00']];
    $b=booking_create($db,$quote,$contact,bin2hex(random_bytes(24)),booking_fare_fingerprint($estimate),'INR',$fixture['actor'],null,$customer,$estimate);return (int)$b['id'];
}
function corporate_verify_complete(PDO $db,array $f,int $booking): void
{
    $fare=booking_snapshot_latest($db,$booking)['payable'];
    $db->prepare("INSERT INTO trip_assignments(booking_id,vehicle_id,driver_id,assigned_by,starts_at,ends_at,status) VALUES(?,?,?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR),'completed')")->execute([$booking,$f['vehicle'],$f['driver'],$f['actor']]);$assignment=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO trip_actuals(booking_id,assignment_id,started_at,ended_at,final_payable,final_breakdown,started_by,completed_by) VALUES(?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP(),?,'{}',?,?)")->execute([$booking,$assignment,$fare,$f['actor'],$f['actor']]);
    $db->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([$booking]);
}
function corporate_verify_invoice_input(array $bookings=[]): array
{
    $input=['request_key'=>bin2hex(random_bytes(32))];
    if ($bookings) {$input+=['corporate_booking_ids'=>array_map('strval',$bookings),'period_start'=>(new DateTimeImmutable('-1 day',cab_business_timezone()))->format('Y-m-d'),
        'period_end'=>(new DateTimeImmutable('+1 day',cab_business_timezone()))->format('Y-m-d')];}
    return $input;
}
function corporate_verify_payment(PDO $db,array $f,int $booking,string $amount,bool $account=true,bool $verify=true,array $extra=[]): int
{
    $input=$extra+['request_key'=>bin2hex(random_bytes(32)),'purpose'=>'partial','amount'=>$amount,'method'=>'bank','reference'=>'VERIFY-'.bin2hex(random_bytes(6)),
        'paid_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i'),'corporate_payment'=>$account?'1':'0'];
    $id=billing_payment($db,$booking,null,'record',$input,$f['actor']);
    if ($verify) {billing_payment($db,$booking,$id,'successful',[],$f['verifier']);}
    return $id;
}
function corporate_verify_start(array $job): array
{
    $pipes=[];$process=proc_open(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__FILE__).' --worker',[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__.'/..');
    if (!is_resource($process)) {throw new RuntimeException('Could not launch worker.');}
    fwrite($pipes[0],json_encode($job));fclose($pipes[0]);stream_set_timeout($pipes[1],12);
    $ready=json_decode(fgets($pipes[1]) ?: '',true);
    if (!isset($ready['ready'])) {throw new RuntimeException('Worker did not connect.');}
    return ['process'=>$process,'pipes'=>$pipes,'connection'=>$ready['ready']];
}
function corporate_verify_wait_lock(PDO $db,int $connection): void
{
    $deadline=microtime(true)+5;
    $q=$db->prepare('SELECT COUNT(*) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID WHERE t.PROCESSLIST_ID=?');
    do {$q->execute([$connection]);if ((int)$q->fetchColumn()>0) {return;}usleep(10000);} while (microtime(true)<$deadline);
    throw new RuntimeException('Worker did not overlap on the corporate account row lock.');
}
function corporate_verify_race(PDO $db,string $database,int $customer,array $a,array $b,string $label): array
{
    $locker=corporate_verify_db($database);$locker->beginTransaction();corporate_account($locker,$customer,true);$workers=[];
    try {
        foreach ([$a,$b] as $job) {
            $worker=corporate_verify_start($job+['database'=>$database]);$workers[]=$worker;corporate_verify_wait_lock($db,$worker['connection']);
        }
        $locker->commit();$results=[];
        foreach ($workers as $worker) {
            $result=json_decode(fgets($worker['pipes'][1]) ?: '',true);$stderr=stream_get_contents($worker['pipes'][2]);
            fclose($worker['pipes'][1]);fclose($worker['pipes'][2]);$exit=proc_close($worker['process']);
            if ($exit!==0 || $stderr!=='' || !$result || $result['status']==='error') {throw new RuntimeException('Worker failed: '.($stderr ?: json_encode($result)));}
            $results[]=$result;
        }
        echo 'RACE: '.$label.' — '.$results[0]['status'].' / '.$results[1]['status'].' (two observed InnoDB lock waits)'.PHP_EOL;
        return $results;
    } finally {
        if ($locker->inTransaction()) {$locker->rollBack();}
        foreach ($workers as $worker) {if (is_resource($worker['process'])) {proc_terminate($worker['process']);proc_close($worker['process']);}}
    }
}

$suite=$argv[1] ?? 'all';
if (!in_array($suite,['all','financial','regressions','credit-permissions','security','concurrency','invoice-concurrency','automatic-invoices'],true)) {fwrite(STDERR,"Unknown verification suite.\n");exit(2);}

$c=cab_database_config();$server=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$database='cab_corporate_verify_'.bin2hex(random_bytes(6));$created=false;
try {
    $server->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$created=true;$db=corporate_verify_db($database);
    corporate_smoke_import($db,file_get_contents(__DIR__.'/../database/cab.sql'));
    $db->exec("INSERT INTO admin_users(role_id,username,email,display_name,password_hash,owner_slot) SELECT id,'verify-owner','owner@example.invalid','Verification Owner','disabled',1 FROM roles WHERE code='owner'");$actor=(int)$db->lastInsertId();
    $db->exec("INSERT INTO admin_users(role_id,username,email,display_name,password_hash) SELECT id,'verify-reviewer','reviewer@example.invalid','Verification Reviewer','disabled' FROM roles WHERE code='owner'");$verifier=(int)$db->lastInsertId();
    $db->exec("INSERT INTO roles(code,name) VALUES('corporate-viewer','Corporate Viewer')");$viewerRole=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO admin_users(role_id,username,email,display_name,password_hash) VALUES(?,'verify-viewer','viewer@example.invalid','Verification Viewer','disabled')")->execute([$viewerRole]);$viewer=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO role_permissions(role_id,permission_id) SELECT ?,id FROM permissions WHERE code IN ('payments.corporate-billing.view','payments.corporate-statements.view','payments.payment-transactions.view','payments.refunds.view','payments.invoices.view','bookings.all-bookings.view','crm.customer-directory.view','crm.customer-directory.edit')")->execute([$viewerRole]);
    $db->exec("INSERT INTO locations(scope_key,kind,name,coverage) VALUES('city','city','Verification Origin','origin-drop'),('city','city','Verification Destination','origin-drop')");$locations=$db->query('SELECT id FROM locations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $db->exec("INSERT INTO vehicle_categories(name,seats,luggage,visible) VALUES('Verification Category',4,4,1)");$category=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO fare_rules(name,service,category_id,pickup_id,drop_id,method,base_amount,starts_on,status) VALUES('Verification Fare','one-way',?,?,?,'fixed','100.00','2020-01-01','active')")->execute([$category,$locations[0],$locations[1]]);
    $db->exec("INSERT INTO drivers(name,phone,licence,licence_key) VALUES('Verification Driver','+919900000003','VERIFY','VERIFY')");$driver=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO vehicles(category_id,registration,registration_key,name,fuel,transmission,seats) VALUES(?,'VERIFY','VERIFY','Verification Vehicle','diesel','manual',4)")->execute([$category]);$vehicle=(int)$db->lastInsertId();
    $db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([json_encode(['legal_name'=>'Synthetic Operator','billing_address'=>'Synthetic Address','business_name'=>'Synthetic Brand'])]);
    $db->prepare("UPDATE company_settings SET details=? WHERE code='payments'")->execute([json_encode(['methods'=>['bank','cash'],'cash_policy'=>'independent'])]);
    $f=['actor'=>$actor,'verifier'=>$verifier,'viewer'=>$viewer,'pickup'=>(int)$locations[0],'drop'=>(int)$locations[1],'category'=>$category,'driver'=>$driver,'vehicle'=>$vehicle];
    if ($suite==='all' || $suite==='financial') {require __DIR__.'/corporate-financial-scenarios.php';}
    if (in_array($suite,['all','financial','regressions','credit-permissions'],true)) {require __DIR__.'/corporate-financial-regressions.php';}
    if ($suite==='all' || $suite==='security') {require __DIR__.'/corporate-security-scenarios.php';}
    if (in_array($suite,['all','concurrency','invoice-concurrency'],true)) {require __DIR__.'/corporate-concurrency-scenarios.php';}
    if ($suite==='automatic-invoices') {require __DIR__.'/automatic-invoice-scenarios.php';}
    echo 'RESULT: '.($checks-$failures).'/'.$checks.' checks passed'.PHP_EOL;
} catch (Throwable $e) {$failures++;fwrite(STDERR,'Verification error: '.$e->getMessage().PHP_EOL.$e->getTraceAsString().PHP_EOL);}
finally {
    if ($created) {$server->exec('DROP DATABASE `'.$database.'`');echo 'Removed isolated '.$database.PHP_EOL;}
}
exit($failures?1:0);
