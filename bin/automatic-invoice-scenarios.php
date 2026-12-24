<?php
// Targeted E4 automatic invoice integration checks in a disposable database.
require_once __DIR__.'/../app/data/invoices.php';

// Queue email notifications in the isolated database; no worker or transport is run.
$db->prepare("UPDATE company_settings SET details=? WHERE code='notifications'")
    ->execute([json_encode(['global_enabled'=>true,'in_app_enabled'=>true,'email_enabled'=>true,'whatsapp_enabled'=>false,'sms_enabled'=>false])]);
$db->prepare("UPDATE company_settings SET details=? WHERE code='email'")
    ->execute([json_encode(['enabled'=>true,'internal_recipients'=>''])]);

function automatic_invoice_lifecycle(PDO $db,array $fixture,int $actor,int $customer,bool $expectInvoice): int
{
    $booking=corporate_verify_booking($db,$fixture,$customer,'100.00','credit');
    $advance=booking_advance_state($db,booking_detail($db,$booking));
    if (!empty($advance['remaining'])) {
        corporate_verify_payment($db,$fixture,$booking,pricing_money((int)$advance['remaining']),false,true,['purpose'=>'advance','corporate_payment'=>'0']);
    }
    trip_manage($db,$booking,'confirm',[],$actor,false);
    $record=booking_detail($db,$booking);
    $startInput=crm_local($record['starts_at'],'Y-m-d\\TH:i');
    $endTimestamp=strtotime($record['starts_at'].' UTC')+7200;
    trip_manage($db,$booking,'assign',['vehicle_id'=>(string)$fixture['vehicle'],'driver_id'=>(string)$fixture['driver'],
        'starts_at'=>$startInput,'ends_at'=>crm_local(gmdate('Y-m-d H:i:s',$endTimestamp),'Y-m-d\\TH:i')],$actor,false);
    $pastStart=floor(time()/60)*60-600;$futureEnd=$pastStart+3600;
    $db->prepare('UPDATE bookings SET starts_at=?,quoted_end_at=? WHERE id=?')->execute([gmdate('Y-m-d H:i:s',$pastStart),gmdate('Y-m-d H:i:s',$futureEnd),$booking]);
    $db->prepare('UPDATE trip_assignments SET starts_at=?,ends_at=? WHERE booking_id=? AND active_slot=1')
        ->execute([gmdate('Y-m-d H:i:s',$pastStart),gmdate('Y-m-d H:i:s',$futureEnd),$booking]);
    trip_manage($db,$booking,'start',['started_at'=>crm_local(gmdate('Y-m-d H:i:s',$pastStart),'Y-m-d\\TH:i'),'odometer_start'=>'100'],$actor,false);
    trip_manage($db,$booking,'complete',['ended_at'=>crm_local(gmdate('Y-m-d H:i:s',floor(time()/60)*60),'Y-m-d\\TH:i'),
        'odometer_end'=>'101','actual_km'=>'1','waiting_minutes'=>'0'],$actor,false);
    $actual=trip_actual_record($db,$booking);
    $active=(int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$booking.' AND active_slot=1')->fetchColumn();
    if ($actual['completed_by']===null || $actual['final_payable']===null || booking_detail($db,$booking)['status']!=='completed'
        || $active!==($expectInvoice?1:0)) {
        throw new RuntimeException('Actual trip lifecycle did not produce its expected completed fare and invoice state.');
    }
    return $booking;
}

function automatic_invoice_resource_documents(PDO $db,array $fixture): void
{
    foreach ([['driver',$fixture['driver'],'licence'],['vehicle',$fixture['vehicle'],'rc'],['vehicle',$fixture['vehicle'],'insurance']] as $doc) {
        [$owner,$ownerId,$type]=$doc;
        $table=$owner==='driver'?'driver_documents':'vehicle_documents';
        $column=$owner==='driver'?'driver_id':'vehicle_id';
        $query=$db->prepare("SELECT id FROM {$table} WHERE {$column}=? AND document_type=? LIMIT 1");
        $query->execute([$ownerId,$type]);
        if ($query->fetchColumn()) {continue;}
        $storage=bin2hex(random_bytes(16));
        $db->prepare("INSERT INTO b2_files(storage_name,original_name,mime_type,size_bytes,file_data) VALUES(?,?,'application/pdf',1,'x')")
            ->execute([$storage,'verification-'.$type.'.pdf']);
        $db->prepare("INSERT INTO {$table}({$column},file_id,document_type,document_number,issued_on,expires_on) VALUES(?,?,?,?,'2020-01-01','2035-12-31')")
            ->execute([$ownerId,(int)$db->lastInsertId(),$type,'VERIFY-'.strtoupper($type)]);
    }
}

$personal=crm_save($db,'customers',null,['name'=>'Invoice Personal','mobile'=>'+919900000020','source'=>'phone','customer_type'=>'individual'],'create',$actor);
$pending=corporate_verify_booking($db,$f,$personal);
$result=invoice_auto_issue($db,$pending,$actor);
corporate_verify_check($result['status']==='skipped' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$pending)->fetchColumn()===0,
    'automatic invoice is skipped before trip completion and final fare approval');
$db->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([$pending]);
$result=invoice_auto_issue($db,$pending,$actor);
corporate_verify_check($result['status']==='skipped' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$pending)->fetchColumn()===0,
    'completed booking without an approved final fare receives no invoice');

$perTrip=corporate_verify_account($db,$actor);
$db->prepare("UPDATE customers SET billing_period='per-trip' WHERE id=?")->execute([$perTrip]);
$unpaid=corporate_verify_booking($db,$f,$perTrip,'100.00','credit');
corporate_verify_complete($db,$f,$unpaid);
$result=invoice_auto_issue($db,$unpaid,$actor);
$invoiceId=(int)($result['invoice_id'] ?? 0);
corporate_verify_check($result['status']==='issued' && $invoiceId>0 && (int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.$unpaid)->fetchColumn()===0,
    'per-trip corporate invoice issues after approved fare without full payment');
$queueCount=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".$invoiceId)->fetchColumn();
$again=invoice_auto_issue($db,$unpaid,$actor);
$invoiceCount=(int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$unpaid)->fetchColumn();
$queueAgain=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".$invoiceId)->fetchColumn();
corporate_verify_check($again['status']==='issued' && (int)$again['invoice_id']===$invoiceId && $invoiceCount===1 && $queueAgain===$queueCount,
    'repeated automatic issue returns the same invoice without duplicate invoice notification');
corporate_verify_check($queueCount>0,'invoice generation creates its configured notification queue item without sending it');

$identityRow=$db->query("SELECT details FROM company_settings WHERE code='identity'")->fetchColumn();
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([json_encode(['legal_name'=>'','billing_address'=>''])]);
$failedBooking=corporate_verify_booking($db,$f,$perTrip,'100.00','credit');corporate_verify_complete($db,$f,$failedBooking);
$failed=invoice_auto_issue($db,$failedBooking,$actor);
$failedState=booking_detail($db,$failedBooking);
corporate_verify_check($failed['status']==='failed' && $failedState['auto_invoice_status']==='failed'
    && $failedState['status']==='completed' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$failedBooking)->fetchColumn()===0,
    'invoice failure is recorded without rolling back valid trip completion');
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([$identityRow]);
$retry=invoice_auto_issue($db,$failedBooking,$actor);
corporate_verify_check($retry['status']==='issued' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$failedBooking)->fetchColumn()===1,
    'automatic invoice retry succeeds after correcting invoice prerequisites');

foreach (['immediate','partial','credit'] as $mode) {
    $customer=corporate_verify_account($db,$actor);
    $db->prepare("UPDATE customers SET billing_period='per-trip' WHERE id=?")->execute([$customer]);
    $booking=corporate_verify_booking($db,$f,$customer,'100.00',$mode);
    corporate_verify_complete($db,$f,$booking);
    $automatic=invoice_auto_issue($db,$booking,$actor);
    corporate_verify_check($automatic['status']==='issued','per-trip corporate '.$mode.' payment arrangement permits automatic invoice');
}

$consolidated=corporate_verify_account($db,$actor);
$booking=corporate_verify_booking($db,$f,$consolidated,'100.00','credit');
corporate_verify_complete($db,$f,$booking);
$skip=invoice_auto_issue($db,$booking,$actor);
corporate_verify_check($skip['status']==='skipped' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$booking)->fetchColumn()===0,
    'consolidated corporate billing does not auto-issue an individual invoice');

$personalLifecycleCustomer=crm_save($db,'customers',null,['name'=>'Lifecycle Personal','mobile'=>'+919900000021','source'=>'phone','customer_type'=>'individual'],'create',$actor);
automatic_invoice_resource_documents($db,$f);
$personalLifecycle=automatic_invoice_lifecycle($db,$f,$actor,$personalLifecycleCustomer,true);
corporate_verify_check(booking_detail($db,$personalLifecycle)['status']==='completed'
    && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$personalLifecycle.' AND active_slot=1')->fetchColumn()===1,
    'personal booking confirmation, assignment, start and completion trigger one automatic invoice');
$personalActual=trip_actual_record($db,$personalLifecycle);
$personalSummary=billing_summary($db,booking_detail($db,$personalLifecycle));
$finalDue=max(0,billing_minor($personalActual['final_payable'])-(int)$personalSummary['net']);
$personalPayment=null;
if ($finalDue>0) {$personalPayment=corporate_verify_payment($db,$f,$personalLifecycle,pricing_money($finalDue),false,true,['purpose'=>'final','corporate_payment'=>'0']);}
corporate_verify_check($finalDue===0 || ($personalPayment && billing_row($db,'payment',$personalPayment)['status']==='successful'
    && empty(billing_row($db,'payment',$personalPayment)['reversed_at'])),
    'personal lifecycle records and verifies any remaining final payment for its receipt');
$corporateLifecycleCustomer=corporate_verify_account($db,$actor);
$db->prepare("UPDATE customers SET billing_period='per-trip' WHERE id=?")->execute([$corporateLifecycleCustomer]);
$corporateLifecycle=automatic_invoice_lifecycle($db,$f,$actor,$corporateLifecycleCustomer,true);
corporate_verify_check(booking_detail($db,$corporateLifecycle)['status']==='completed'
    && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$corporateLifecycle.' AND active_slot=1')->fetchColumn()===1,
    'corporate per-trip booking lifecycle triggers one automatic invoice');
$corporateInvoiceId=(int)$db->query('SELECT id FROM invoices WHERE booking_id='.$corporateLifecycle.' AND active_slot=1')->fetchColumn();
corporate_verify_check(corporate_invoice_outstanding($db,billing_row($db,'invoice',$corporateInvoiceId))>0,
    'corporate credit lifecycle retains the invoice as an outstanding account balance');

$failingLifecycleCustomer=corporate_verify_account($db,$actor);
$db->prepare("UPDATE customers SET billing_period='per-trip' WHERE id=?")->execute([$failingLifecycleCustomer]);
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([json_encode(['legal_name'=>'','billing_address'=>''])]);
$failingLifecycle=automatic_invoice_lifecycle($db,$f,$actor,$failingLifecycleCustomer,false);
$failedCompletion=booking_detail($db,$failingLifecycle);
corporate_verify_check($failedCompletion['status']==='completed' && $failedCompletion['auto_invoice_status']==='failed'
    && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$failingLifecycle.' AND active_slot=1')->fetchColumn()===0,
    'actual trip completion commits even when automatic invoice prerequisites fail');
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([$identityRow]);
$completedRetry=invoice_auto_issue($db,$failingLifecycle,$actor);
corporate_verify_check($completedRetry['status']==='issued' && (int)$db->query('SELECT COUNT(*) FROM invoices WHERE booking_id='.$failingLifecycle.' AND active_slot=1')->fetchColumn()===1,
    'failed invoice from actual completion can be retried successfully');

foreach (['per-trip'=>true,'monthly'=>false] as $period=>$shouldIssue) {
    $groupCustomer=corporate_verify_account($db,$actor);
    $db->prepare('UPDATE customers SET billing_period=? WHERE id=?')->execute([$period,$groupCustomer]);
    $groupBooking=corporate_verify_booking($db,$f,$groupCustomer,'100.00','credit');
    $db->prepare('UPDATE bookings SET group_code=? WHERE id=?')->execute(['VERIFY-GROUP-'.$period,$groupBooking]);
    corporate_verify_complete($db,$f,$groupBooking);
    $groupResult=invoice_auto_issue($db,$groupBooking,$actor);
    corporate_verify_check(($groupResult['status']==='issued')===$shouldIssue,
        'grouped '.$period.' booking completion follows corporate invoice eligibility');
}

// Race jobs use independent PHP processes and the verifier's existing observed InnoDB lock barrier.
$raceCustomer=corporate_verify_account($db,$actor);
$db->prepare("UPDATE customers SET billing_period='per-trip' WHERE id=?")->execute([$raceCustomer]);
$raceBooking=corporate_verify_booking($db,$f,$raceCustomer);corporate_verify_complete($db,$f,$raceBooking);
$paymentsBefore=(int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.$raceBooking)->fetchColumn();
$autoJob=['action'=>'auto-invoice','booking'=>$raceBooking,'actor'=>$actor];
$race=corporate_verify_race($db,$database,$raceCustomer,$autoJob,$autoJob,'automatic invoice versus automatic invoice');
$ids=array_column(array_column($race,'result'),'invoice_id');
$invoiceRows=$db->prepare('SELECT COUNT(*),COUNT(DISTINCT number) FROM invoices WHERE booking_id=? AND active_slot=1');
$invoiceRows->execute([$raceBooking]);$invoiceNumbers=$invoiceRows->fetch(PDO::FETCH_NUM);
$noticeCount=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".(int)$ids[0])->fetchColumn();
$autoAgain=invoice_auto_issue($db,$raceBooking,$actor);
$noticeAgain=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".(int)$ids[0])->fetchColumn();
corporate_verify_check($ids[0]===$ids[1] && (int)$invoiceNumbers[0]===1 && (int)$invoiceNumbers[1]===1
    && (int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.$raceBooking)->fetchColumn()===$paymentsBefore
    && $autoAgain['invoice_id']===$ids[0] && $noticeAgain===$noticeCount,
    'automatic invoice race preserves one invoice number, no payments and no duplicate notification');

$manualBooking=corporate_verify_booking($db,$f,$raceCustomer);corporate_verify_complete($db,$f,$manualBooking);
$manualPaymentsBefore=(int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.$manualBooking)->fetchColumn();
$auto=['action'=>'auto-invoice','booking'=>$manualBooking,'actor'=>$actor];
$manual=['action'=>'invoice','booking'=>$manualBooking,'input'=>corporate_verify_invoice_input(),'actor'=>$actor];
$race=corporate_verify_race($db,$database,$raceCustomer,$auto,$manual,'automatic invoice versus manual invoice');
$mixedInvoiceId=(int)$race[0]['result']['invoice_id'];
$mixedNoticeCount=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".$mixedInvoiceId)->fetchColumn();
$mixedManualRetry=invoice_issue($db,$manualBooking,corporate_verify_invoice_input(),$actor);
$mixedNoticeAgain=(int)$db->query("SELECT COUNT(*) FROM notification_queue WHERE reference_type='invoice' AND reference_id=".$mixedInvoiceId)->fetchColumn();
corporate_verify_check($race[0]['status']==='ok' && $race[1]['status']==='ok'
    && $mixedInvoiceId===(int)$race[1]['result'] && count(invoices_for_booking($db,$manualBooking))===1
    && (int)$db->query('SELECT COUNT(*) FROM payments WHERE booking_id='.$manualBooking)->fetchColumn()===$manualPaymentsBefore
    && $mixedManualRetry===$mixedInvoiceId && $mixedNoticeAgain===$mixedNoticeCount,
    'automatic and manual invoice race keeps one invoice, payment count and deduplicated notification');

$retryBooking=corporate_verify_booking($db,$f,$raceCustomer);corporate_verify_complete($db,$f,$retryBooking);
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([json_encode(['legal_name'=>'','billing_address'=>''])]);
$firstFailure=invoice_auto_issue($db,$retryBooking,$actor);
$db->prepare("UPDATE company_settings SET details=? WHERE code='identity'")->execute([$identityRow]);
$retryJob=['action'=>'auto-invoice','booking'=>$retryBooking,'actor'=>$actor];
$race=corporate_verify_race($db,$database,$raceCustomer,$retryJob,$retryJob,'concurrent retry after automatic invoice failure');
corporate_verify_check($firstFailure['status']==='failed' && $race[0]['status']==='ok' && $race[1]['status']==='ok'
    && (int)$race[0]['result']['invoice_id']===(int)$race[1]['result']['invoice_id' ] && count(invoices_for_booking($db,$retryBooking))===1,
    'concurrent automatic retries after failure create one invoice');

function invoices_for_booking(PDO $db,int $booking): array
{
    $query=$db->prepare('SELECT id,number,active_slot FROM invoices WHERE booking_id=? AND active_slot=1');
    $query->execute([$booking]);
    return $query->fetchAll();
}
