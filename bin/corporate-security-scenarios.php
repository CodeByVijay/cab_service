<?php
function corporate_verify_copy_php(string $from,string $to): void
{
    if (!is_dir($to)) {mkdir($to,0700,true);}
    foreach (scandir($from) as $entry) {
        if ($entry==='.' || $entry==='..' || $entry==='vendor' || $entry==='storage' || $entry==='database.local.php') {continue;}
        $source=$from.'/'.$entry;$target=$to.'/'.$entry;
        if (is_dir($source)) {corporate_verify_copy_php($source,$target);}
        elseif (substr($entry,-4)==='.php') {copy($source,$target);}
    }
}
function corporate_verify_remove_copy(string $path): void
{
    foreach (scandir($path) as $entry) {
        if ($entry==='.' || $entry==='..') {continue;}
        $child=$path.'/'.$entry;if (is_dir($child) && !is_link($child)) {corporate_verify_remove_copy($child);} else {unlink($child);}
    }
    rmdir($path);
}
function corporate_verify_endpoint(string $root,string $page,int $actor,array $get=[],array $post=[]): array
{
    $pipes=[];$process=proc_open(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/corporate-endpoint-worker.php'),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__.'/..');
    fwrite($pipes[0],json_encode(['root'=>$root,'page'=>$page,'actor'=>$actor,'get'=>$get,'post'=>$post]));fclose($pipes[0]);
    $stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);
    $result=json_decode($stdout,true);
    if ($exit!==0 || $stderr!=='' || !$result || $result['fatal']) {throw new RuntimeException('Endpoint worker error: '.$stderr.' '.substr($stdout,0,250));}
    return $result;
}
$copy=dirname(__DIR__).'/app/storage/corporate-verify-'.bin2hex(random_bytes(8));
try {
    mkdir($copy,0700,true);file_put_contents($copy.'/.htaccess',"Require all denied\n");
    foreach (['app','admin','config'] as $directory) {corporate_verify_copy_php(dirname(__DIR__).'/'.$directory,$copy.'/'.$directory);}
    mkdir($copy.'/app/storage/sessions',0700,true);$testConfig=cab_database_config();$testConfig['name']=$database;
    file_put_contents($copy.'/config/database.local.php',"<?php\nreturn ".var_export($testConfig,true).";\n");chmod($copy.'/config/database.local.php',0600);
    $customer=corporate_verify_account($db,$actor);$b=corporate_verify_booking($db,$f,$customer,'100.00');corporate_verify_complete($db,$f,$b);$invoice=invoice_issue($db,$b,corporate_verify_invoice_input(),$actor);
    $payment=corporate_verify_payment($db,$f,$b,'150.00',true,false);
    $post=['csrf'=>'verification-csrf'];
    foreach ([
        ['payments.php',['id'=>$payment],$post+['operation'=>'successful'],'viewer cannot verify a payment through a direct POST'],
        ['payments.php',['id'=>$payment],$post+['operation'=>'reverse','reason'=>'Forged reversal'],'viewer cannot reverse a payment through a direct POST'],
        ['invoices.php',['action'=>'add'],$post+['operation'=>'issue','booking_id'=>(string)$b],'viewer cannot issue an invoice through a direct POST'],
        ['corporate-billing.php',['customer'=>$customer],$post+['operation'=>'allocate','payment_id'=>(string)$payment,'allocation_mode'=>'oldest'],'viewer cannot allocate through a direct POST'],
        ['refunds.php',['action'=>'add'],$post+['operation'=>'request','payment_id'=>(string)$payment,'amount'=>'10.00','reason'=>'Forged refund'],'viewer cannot request refunds through a direct POST'],
        ['payments.php',['id'=>$payment,'document'=>'receipt'],[],'viewer cannot directly download a receipt'],
        ['invoice-view.php',['id'=>$invoice,'document'=>'pdf'],[],'viewer cannot directly download a protected invoice PDF'],
    ] as [$page,$get,$data,$label]) {
        $r=corporate_verify_endpoint($copy,$page,$viewer,$get,$data);corporate_verify_check(in_array($r['status'],[403,422],true),$label);
    }
    $r=corporate_verify_endpoint($copy,'payments.php',$actor,['id'=>$payment],['csrf'=>'wrong','operation'=>'successful']);corporate_verify_check($r['status']===403,'authorized payment verifier still needs valid CSRF');
    $r=corporate_verify_endpoint($copy,'corporate-billing.php',$actor,['customer'=>$customer],['csrf'=>'wrong','operation'=>'allocate']);corporate_verify_check($r['status']===403,'corporate allocation endpoint requires valid CSRF');
    corporate_verify_check(billing_row($db,'payment',$payment)['status']==='pending' && !corporate_allocations($db,$customer),'rejected direct actions leave the ledger and allocations unchanged');
    $r=corporate_verify_endpoint($copy,'payments.php',$actor,['id'=>$payment,'document'=>'receipt']);corporate_verify_check($r['status']===404,'pending payment has no authorized receipt');
    billing_payment($db,$b,$payment,'successful',[],$verifier);
    $r=corporate_verify_endpoint($copy,'payments.php',$actor,['id'=>$payment,'document'=>'receipt']);$originalReceipt=$r['body'];
    corporate_verify_check($r['status']===200 && strpos($originalReceipt,'150.00')!==false,'one verified account payment produces its own receipt');
    corporate_allocate($db,$customer,$payment,[$invoice=>'100.00'],false,$actor);
    $r=corporate_verify_endpoint($copy,'payments.php',$actor,['id'=>$payment,'document'=>'receipt']);corporate_verify_check($r['status']===200 && $r['body']===$originalReceipt,'invoice allocation does not duplicate or change the payment receipt');
    billing_payment($db,$b,$payment,'reverse',['reason'=>'Synthetic receipt invalidation'],$actor);
    $r=corporate_verify_endpoint($copy,'payments.php',$actor,['id'=>$payment,'document'=>'receipt']);corporate_verify_check($r['status']===404,'reversed payment cannot download a valid receipt');
    $q=$db->prepare('SELECT COUNT(*) FROM payments WHERE corporate_customer_id=?');$q->execute([$customer]);corporate_verify_check((int)$q->fetchColumn()===1,'receipt and allocation operations retain exactly one customer payment');
} finally {
    if (is_dir($copy) && preg_match('#/app/storage/corporate-verify-[a-f0-9]{16}\z#',$copy)) {corporate_verify_remove_copy($copy);echo 'Removed isolated endpoint workspace'.PHP_EOL;}
}
