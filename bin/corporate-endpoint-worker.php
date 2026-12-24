<?php
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
$request=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$root=$request['root'] ?? '';
if (!preg_match('#\A'.preg_quote(dirname(__DIR__).'/app/storage/corporate-verify-','#').'[a-f0-9]{16}\z#',$root)) {exit(1);}
$pages=['corporate-billing.php','corporate-accounts.php','corporate-statements.php','payments.php','invoices.php','invoice-view.php','refunds.php','booking-view.php','payment-proofs.php','customers.php'];
if (!in_array($request['page'],$pages,true)) {exit(1);}
ob_start();
register_shutdown_function(static function (): void {
    $body='';while (ob_get_level()>0) {$body=ob_get_clean().$body;}
    $error=error_get_last();
    echo json_encode(['status'=>http_response_code() ?: 200,'body'=>$body,'fatal'=>$error && in_array($error['type'],[E_ERROR,E_PARSE,E_COMPILE_ERROR],true)]);
});
$_SERVER['SCRIPT_NAME']='/cab/admin/'.$request['page'];$_SERVER['REQUEST_METHOD']=$request['post']?'POST':'GET';
$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['SERVER_ADDR']='127.0.0.1';$_SERVER['HTTPS']='on';
$_GET=$request['get'];$_POST=$request['post'];$_FILES=[];
require $root.'/admin/includes/admin-config.php';require $root.'/app/auth.php';
ini_set('session.save_path',$root.'/app/storage/sessions');cab_start_admin_session();
$_SESSION=['csrf'=>'verification-csrf','admin'=>['id'=>$request['actor'],'started'=>time(),'seen'=>time(),'version'=>1]];
require $root.'/admin/'.$request['page'];
