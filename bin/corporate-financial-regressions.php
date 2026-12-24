<?php
if ($suite!=='credit-permissions') {
// A proof approval must not become an account-wide payment merely because POST says so.
$proofCustomer=corporate_verify_account($db,$actor);$proofBooking=corporate_verify_booking($db,$f,$proofCustomer);
$db->prepare("INSERT INTO payment_proofs(booking_id,request_key,method,reference,amount,currency,purpose,paid_at,payer,destination,submitted_by) VALUES(?,?,'bank','FORGED-PROOF','150.00','INR','partial',UTC_TIMESTAMP(),'Synthetic payer','{}',?)")->execute([$proofBooking,random_bytes(32),$actor]);$proof=(int)$db->lastInsertId();
corporate_verify_reject(static function () use ($db,$proof,$verifier) {payment_proof_resolve($db,$proof,'approve',['amount'=>'150.00','reference'=>'FORGED-PROOF','corporate_payment'=>'1','credit_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')],$verifier);},'forged corporate flag cannot bypass excess-payment approval on a payment proof');

$repeatCustomer=corporate_verify_account($db,$actor);$repeatA=corporate_verify_booking($db,$f,$repeatCustomer);$repeatB=corporate_verify_booking($db,$f,$repeatCustomer);
corporate_verify_complete($db,$f,$repeatA);corporate_verify_complete($db,$f,$repeatB);$repeatInput=corporate_verify_invoice_input([$repeatA,$repeatB]);$repeatInvoice=invoice_issue($db,$repeatA,$repeatInput,$actor);
try {$again=invoice_issue($db,$repeatA,$repeatInput,$actor);corporate_verify_check($again===$repeatInvoice,'replayed consolidated invoice request returns its existing invoice');}
catch (DomainException $e) {corporate_verify_check(false,'replayed consolidated invoice request returns its existing invoice');}
// The original explicit excess workflow remains available after blocking the forged flag.
$proofBefore=(int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.(int)$proofBooking)->fetchColumn();
corporate_verify_check($proofBefore===0 && payment_proof_row($db,$proof)['status']==='pending','rejected forged proof creates no payment or credit');
payment_proof_resolve($db,$proof,'approve',['amount'=>'150.00','reference'=>'FORGED-PROOF','excess'=>'1','reason'=>'Explicitly approved excess',
    'credit_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')],$verifier);
corporate_verify_check(billing_summary($db,booking_detail($db,$proofBooking))['excess']===5000,'explicit authorized excess-payment workflow remains intact');

$receiptCustomer=corporate_verify_account($db,$actor);$receiptBooking=corporate_verify_booking($db,$f,$receiptCustomer);corporate_verify_complete($db,$f,$receiptBooking);
$receiptInvoice=invoice_issue($db,$receiptBooking,corporate_verify_invoice_input(),$actor);
$key=bin2hex(random_bytes(32));$reference='IDEMPOTENT-'.bin2hex(random_bytes(5));
$payment=corporate_verify_payment($db,$f,$receiptBooking,'150.00',true,false,['request_key'=>$key,'reference'=>$reference]);
$again=billing_payment($db,$receiptBooking,null,'record',['request_key'=>$key],$actor);
corporate_verify_check($again===$payment,'replayed customer-payment request returns one ledger record');
billing_payment($db,$receiptBooking,$payment,'successful',[],$verifier);
corporate_verify_check(corporate_payment_available($db,billing_row($db,'payment',$payment))===15000 && billing_summary($db,booking_detail($db,$receiptBooking))['net']===0,'legitimate account-wide recording still accepts an advance above its anchor fare');
corporate_verify_reject(static function () use ($db,$f,$receiptBooking,$reference) {corporate_verify_payment($db,$f,$receiptBooking,'150.00',true,false,['reference'=>$reference]);},'verified external transaction reference cannot create a second customer payment');
$failed=corporate_verify_payment($db,$f,$receiptBooking,'10.00',true,false);billing_payment($db,$receiptBooking,$failed,'failed',[],$verifier);
corporate_verify_reject(static function () use ($db,$receiptCustomer,$failed,$receiptInvoice,$actor) {corporate_allocate($db,$receiptCustomer,$failed,[$receiptInvoice=>'10.00'],false,$actor);},'rejected customer payment cannot release credit through allocation');

// Driver custody changes for actual verified cash, never for merely allocating that cash.
$cashBefore=driver_finance_balance($db,$driver,'INR');
$cash=corporate_verify_payment($db,$f,$receiptBooking,'100.00',true,false,['method'=>'cash','collector_type'=>'driver','collector_driver_id'=>(string)$driver,'collection_stage'=>'after-trip']);
corporate_verify_reject(static function () use ($db,$receiptBooking,$cash,$actor) {billing_payment($db,$receiptBooking,$cash,'successful',[],$actor);},'corporate cash collector cannot independently approve their own payment');
billing_payment($db,$receiptBooking,$cash,'successful',[],$verifier);$verifiedCash=driver_finance_balance($db,$driver,'INR');
corporate_allocate($db,$receiptCustomer,$cash,[$receiptInvoice=>'100.00'],false,$actor);
corporate_verify_check($verifiedCash['cash']['collected']===$cashBefore['cash']['collected']+10000 && driver_finance_balance($db,$driver,'INR')===$verifiedCash,'cash allocation leaves verified driver cash custody unchanged');

// Tax is derived per trip from the accepted inclusive policy and aggregated once.
$taxCustomer=corporate_verify_account($db,$actor);$taxPolicy=['enabled'=>true,'gst'=>true,'rate'=>500,'taxable_codes'=>['base'],'state_code'=>'27','gstin'=>'27ABCDE1234F1Z5','state'=>'Synthetic State'];
$db->prepare("UPDATE company_settings SET details=? WHERE code='tax'")->execute([json_encode($taxPolicy)]);
$taxA=corporate_verify_booking($db,$f,$taxCustomer,'105.00');$taxB=corporate_verify_booking($db,$f,$taxCustomer,'105.00');
corporate_verify_complete($db,$f,$taxA);corporate_verify_complete($db,$f,$taxB);
$taxInvoice=invoice_issue($db,$taxA,corporate_verify_invoice_input([$taxA,$taxB])+['place'=>'27'],$actor);$taxRow=billing_row($db,'invoice',$taxInvoice);$taxDetails=json_decode($taxRow['snapshot'],true);
corporate_verify_check($taxRow['total']==='210.00' && $taxDetails['fare']['before_tax']===20000 && array_sum($taxDetails['fare']['tax'])===1000,'consolidation preserves inclusive tax totals and per-trip rounding');
$immutable=$taxRow['snapshot'];$db->prepare('UPDATE customers SET company_legal_name=?,gstin=? WHERE id=?')->execute(['Changed after issue','29ABCDE1234F1Z5',$taxCustomer]);
corporate_verify_check(billing_row($db,'invoice',$taxInvoice)['snapshot']===$immutable,'issued consolidated invoice remains unchanged after corporate tax/master changes');
invoice_cancel($db,$taxRow,['reason'=>'Authorized consolidated invoice correction'],$actor);
corporate_verify_check(billing_row($db,'invoice',$taxInvoice)['snapshot']===$immutable && !billing_summary($db,booking_detail($db,$taxB))['invoice_id'],'authorized cancellation preserves snapshot and releases every consolidated trip link');
$db->exec("UPDATE company_settings SET details='{}' WHERE code='tax'");
}

// Staff may edit profiles without being permitted to change the credit facility.
$db->exec("INSERT INTO roles(code,name) VALUES('corporate-editor','Corporate Profile Editor')");$editRole=(int)$db->lastInsertId();
$db->prepare("INSERT INTO role_permissions(role_id,permission_id) SELECT ?,id FROM permissions WHERE code IN ('crm.customer-directory.view','crm.customer-directory.edit','crm.corporate-accounts.edit')")->execute([$editRole]);
$db->prepare("INSERT INTO admin_users(role_id,username,email,display_name,password_hash) VALUES(?,'credit-editor','editor@example.invalid','Profile Editor','disabled')")->execute([$editRole]);$editor=(int)$db->lastInsertId();
$editCustomer=corporate_verify_account($db,$actor);$saved=corporate_account($db,$editCustomer);
$profile=[];foreach (crm_catalog()['customers']['fields'] as $key=>$definition) {$profile[$key]=(string)($saved[$key] ?? '');}
$profile['name']='Edited display name';unset($profile['payment_terms_days'],$profile['credit_limit'],$profile['credit_status']);
try {
    crm_save($db,'customers',$editCustomer,$profile,'edit',$editor);$edited=corporate_account($db,$editCustomer);
    corporate_verify_check($edited['name']==='Edited display name' && $edited['payment_terms_days']===$saved['payment_terms_days'] && $edited['credit_limit']===$saved['credit_limit'],'profile editor can save while permission-restricted credit controls are omitted');
} catch (DomainException $e) {corporate_verify_check(false,'profile editor can save while permission-restricted credit controls are omitted');}
$profile['credit_limit']='9999.00';$profile['payment_terms_days']='999';$profile['credit_status']='suspended';
try {
    crm_save($db,'customers',$editCustomer,$profile,'edit',$editor);$edited=corporate_account($db,$editCustomer);
    corporate_verify_check($edited['credit_limit']===$saved['credit_limit'] && $edited['payment_terms_days']===$saved['payment_terms_days'] && $edited['credit_status']===$saved['credit_status'],'forged credit configuration cannot change values without credit permission');
} catch (DomainException $e) {corporate_verify_check(false,'forged credit configuration cannot change values without credit permission');}
