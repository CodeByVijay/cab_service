<?php
// Synthetic fixtures only. Each group has its own corporate account.
$customer=corporate_verify_account($db,$actor);$unbilled=corporate_verify_booking($db,$f,$customer,'400.00');
trip_manage($db,$unbilled,'confirm',[],$actor,false);
$b=corporate_verify_booking($db,$f,$customer,'200.00');$c=corporate_verify_booking($db,$f,$customer,'300.00');
corporate_verify_complete($db,$f,$b);corporate_verify_complete($db,$f,$c);
$invoice=invoice_issue($db,$b,corporate_verify_invoice_input([$b,$c]),$actor);
corporate_verify_payment($db,$f,$unbilled,'100.00',false);
$payment=corporate_verify_payment($db,$f,$b,'250.00');$before=corporate_summary($db,$customer);
corporate_verify_check($before['unbilled']===30000 && $before['outstanding']===50000 && $before['unallocated']===25000 && $before['used']===55000,'mixed unbilled, consolidated invoice, trip advance and account advance reconcile');
corporate_allocate($db,$customer,$payment,[$invoice=>'250.00'],false,$actor);$after=corporate_summary($db,$customer);
corporate_verify_check($after['used']===$before['used'] && $after['outstanding']===25000 && $after['unallocated']===0,'moving an advance into allocations changes no credit exposure');
$extra=corporate_verify_payment($db,$f,$b,'500.00');corporate_allocate($db,$customer,$extra,[$invoice=>'100.00'],false,$actor);$s=corporate_summary($db,$customer);
corporate_verify_check($s['used']===5000 && $s['unallocated']===40000 && $s['outstanding']===15000,'partially allocated advance offsets exposure exactly once');
corporate_verify_reject(static function () use ($db,$customer,$payment,$invoice,$viewer) {corporate_allocate($db,$customer,$payment,[$invoice=>'1.00'],false,$viewer);},'viewer cannot allocate verified payments');
$allocations=corporate_allocations($db,$customer);$allocation=(int)$allocations[0]['id'];
corporate_verify_reject(static function () use ($db,$customer,$allocation,$viewer) {corporate_allocation_reverse($db,$customer,$allocation,'Unauthorized',$viewer);},'viewer cannot reverse allocations');
corporate_verify_reject(static function () use ($db,$customer,$allocation,$actor) {corporate_allocation_reverse($db,$customer,$allocation,'',$actor);},'allocation reversal requires a reason');
corporate_verify_reject(static function () use ($db,$b,$viewer) {invoice_issue($db,$b,corporate_verify_invoice_input(),$viewer);},'viewer cannot issue corporate invoices');
$wrongCustomer=corporate_verify_account($db,$actor);
corporate_verify_reject(static function () use ($db,$wrongCustomer,$extra,$invoice,$actor) {corporate_allocate($db,$wrongCustomer,$extra,[$invoice=>'1.00'],false,$actor);},'payment cannot be allocated from another corporate account');
$wrongBooking=corporate_verify_booking($db,$f,$wrongCustomer);corporate_verify_complete($db,$f,$wrongBooking);
corporate_verify_reject(static function () use ($db,$wrongBooking,$b,$actor) {invoice_issue($db,$wrongBooking,corporate_verify_invoice_input([$wrongBooking,$b]),$actor);},'consolidation rejects trips from a different corporate account');

$partialCustomer=corporate_verify_account($db,$actor,'100.00');$partial=corporate_verify_booking($db,$f,$partialCustomer,'100.00','partial');
$pending=corporate_verify_payment($db,$f,$partial,'25.00',false,false);
corporate_verify_reject(static function () use ($db,$partial,$actor) {trip_manage($db,$partial,'confirm',[],$actor,false);},'pending advance cannot satisfy partial credit terms');
billing_payment($db,$partial,$pending,'successful',[],$verifier);trip_manage($db,$partial,'confirm',[],$actor,false);
corporate_verify_check(corporate_summary($db,$partialCustomer)['used']===7500,'verified partial advance leaves only the remaining fare in credit');
$exception=corporate_verify_booking($db,$f,$partialCustomer,'50.00');
corporate_verify_reject(static function () use ($db,$exception,$viewer) {trip_manage($db,$exception,'confirm',['credit_exception_reason'=>'Forged approval'],$viewer,false);},'credit exception requires its own authorization');
corporate_verify_reject(static function () use ($db,$exception,$actor) {trip_manage($db,$exception,'confirm',[],$actor,false);},'authorized exception approver still must provide a reason');
$reason=str_repeat('a',400);trip_manage($db,$exception,'confirm',['credit_exception_reason'=>$reason],$actor,false);
$exceptionRow=json_decode(booking_detail($db,$exception)['credit_exception'],true);
corporate_verify_check($exceptionRow['reason']===$reason && $exceptionRow['actor']===$actor && corporate_summary($db,$partialCustomer)['used']===12500,'over-limit exception preserves full reason, approver and exposure');
$history=booking_history_list($db,$exception);corporate_verify_check(count($history)>=3,'exception and confirmation retain booking audit history');

$refundCustomer=corporate_verify_account($db,$actor);$refundBooking=corporate_verify_booking($db,$f,$refundCustomer);
corporate_verify_complete($db,$f,$refundBooking);$refundInvoice=invoice_issue($db,$refundBooking,corporate_verify_invoice_input(),$actor);
$refundPayment=corporate_verify_payment($db,$f,$refundBooking,'500.00');corporate_allocate($db,$refundCustomer,$refundPayment,[$refundInvoice=>'100.00'],false,$actor);
$refund=billing_refund($db,$refundPayment,null,'request',['request_key'=>bin2hex(random_bytes(32)),'kind'=>'other','amount'=>'300.00','reason'=>'Synthetic return of unallocated funds'],$actor);
corporate_verify_check(corporate_payment_available($db,billing_row($db,'payment',$refundPayment))===10000,'pending refund reserves unallocated funds against concurrent allocation');
billing_refund($db,$refundPayment,$refund,'approved',[],$verifier);
billing_refund($db,$refundPayment,$refund,'processed',['method'=>'bank','reference'=>'REFUND-'.bin2hex(random_bytes(4))],$verifier);
$s=corporate_summary($db,$refundCustomer);
corporate_verify_check($s['payments']===20000 && $s['unallocated']===10000 && $s['outstanding']===0,'processed refund reduces verified net funds without changing allocated trip credit');
corporate_verify_reject(static function () use ($db,$refundPayment,$refundBooking,$actor) {billing_payment($db,$refundBooking,$refundPayment,'reverse',['reason'=>'Would double reverse'],$actor);},'processed refund prevents reversing its source payment');

// Refund to the booking payer after an independent account payment has paid the same trip.
$excessCustomer=corporate_verify_account($db,$actor);$excessBooking=corporate_verify_booking($db,$f,$excessCustomer);
corporate_verify_complete($db,$f,$excessBooking);$excessInvoice=invoice_issue($db,$excessBooking,corporate_verify_invoice_input(),$actor);
$direct=corporate_verify_payment($db,$f,$excessBooking,'100.00',false);
$accountPay=corporate_verify_payment($db,$f,$excessBooking,'100.00');
$directRefund=billing_refund($db,$direct,null,'request',['request_key'=>bin2hex(random_bytes(32)),'kind'=>'other','amount'=>'50.00','reason'=>'Partial trip refund'],$actor);
billing_refund($db,$direct,$directRefund,'approved',[],$verifier);billing_refund($db,$direct,$directRefund,'processed',['method'=>'bank','reference'=>'DIRECT-REFUND-'.bin2hex(random_bytes(4))],$verifier);
corporate_allocate($db,$excessCustomer,$accountPay,[$excessInvoice=>'50.00'],false,$actor);
corporate_verify_check(billing_summary($db,booking_detail($db,$excessBooking))['net']===10000 && corporate_summary($db,$excessCustomer)['unallocated']===5000,'trip refund restores invoice balance and an existing advance can settle it once');

// Historical dates are synthetic fixture dates, never edits to operational records.
$historyCustomer=corporate_verify_account($db,$actor);$historyBooking=corporate_verify_booking($db,$f,$historyCustomer,'1000.00');
corporate_verify_complete($db,$f,$historyBooking);$historyInvoice=invoice_issue($db,$historyBooking,corporate_verify_invoice_input(),$actor);
$db->prepare("UPDATE invoices SET issued_at=?,due_date='2025-02-01' WHERE id=?")->execute([crm_utc('2025-01-01T09:00'),$historyInvoice]);
$historyPayment=corporate_verify_payment($db,$f,$historyBooking,'250.00');
corporate_allocate($db,$historyCustomer,$historyPayment,[$historyInvoice=>'250.00'],false,$actor);
$rows=corporate_allocations($db,$historyCustomer);corporate_allocation_reverse($db,$historyCustomer,(int)$rows[0]['id'],'Historical allocation correction',$actor);
billing_payment($db,$historyBooking,$historyPayment,'reverse',['reason'=>'Historical payment correction'],$actor);
$db->prepare('UPDATE payments SET paid_at=?,credited_at=?,verified_at=?,reversed_at=? WHERE id=?')->execute([
    crm_utc('2025-01-02T09:00'),crm_utc('2025-01-02T09:00'),crm_utc('2025-01-10T00:00'),crm_utc('2025-01-25T09:00'),$historyPayment]);
$db->prepare('UPDATE corporate_payment_allocations SET allocated_at=?,reversed_at=? WHERE payment_id=?')->execute([crm_utc('2025-01-12T09:00'),crm_utc('2025-01-20T09:00'),$historyPayment]);
$h=corporate_statement($db,$historyCustomer,'2025-01-01','2025-01-09');corporate_verify_check($h['opening']===0 && $h['closing']===100000,'history does not backdate credit to payment or clearance date');
$h=corporate_statement($db,$historyCustomer,'2025-01-10','2025-01-19');corporate_verify_check($h['opening']===100000 && $h['closing']===75000 && count($h['transactions'])===1,'historical payment appears at company-local midnight on verification date');
$h=corporate_statement($db,$historyCustomer,'2025-01-20','2025-01-24');corporate_verify_check($h['opening']===75000 && $h['closing']===75000 && !$h['transactions'],'allocation reversal creates no duplicate account transaction');
$h=corporate_statement($db,$historyCustomer,'2025-01-25','2025-01-25');corporate_verify_check($h['opening']===75000 && $h['closing']===100000,'payment reversal restores historical account balance on its reversal date');

$ageCustomer=corporate_verify_account($db,$actor);$ageInvoices=[];$today=new DateTimeImmutable('today',cab_business_timezone());
foreach ([0,-1,-30,-31,-60,-61,-90,-91,1] as $days) {
    $id=corporate_verify_booking($db,$f,$ageCustomer);corporate_verify_complete($db,$f,$id);$i=invoice_issue($db,$id,corporate_verify_invoice_input(),$actor);$ageInvoices[]=$i;
    $db->prepare('UPDATE invoices SET due_date=? WHERE id=?')->execute([$today->modify(($days>=0?'+':'').$days.' days')->format('Y-m-d'),$i]);
}
$agePay=corporate_verify_payment($db,$f,corporate_invoice_bookings($db,$ageInvoices[0])[0]['id'],'250.00');
corporate_allocate($db,$ageCustomer,$agePay,[$ageInvoices[0]=>'100.00',$ageInvoices[1]=>'100.00',$ageInvoices[2]=>'50.00'],false,$actor);
$age=corporate_summary($db,$ageCustomer);
foreach (['Not yet due'=>10000,'1–30 days'=>5000,'31–60 days'=>20000,'61–90 days'=>20000,'More than 90 days'=>10000] as $bucket=>$expected) {corporate_verify_check($age['ageing'][$bucket]===$expected,'ageing boundary and partial outstanding: '.$bucket);}
corporate_verify_check($age['outstanding']===65000 && $age['overdue']===55000,'ageing totals use unpaid amounts and actual due dates');

// Nonzero driver and vendor baselines ensure independence is not a zero-versus-zero assertion.
$db->exec("INSERT INTO vendors(name,vendor_type,mobile) VALUES('Synthetic Vendor','operator','+919900000007')");$vendor=(int)$db->lastInsertId();
$db->prepare("INSERT INTO vendor_trip_agreements(vendor_id,booking_id,assignment_id,currency,terms,agreed_amount,status,approved_amount,recorded_by,approved_by,approved_at) SELECT ?,booking_id,assignment_id,'INR','{}','80.00','approved','80.00',?,?,UTC_TIMESTAMP() FROM trip_actuals WHERE booking_id=?")->execute([$vendor,$actor,$actor,$excessBooking]);
$db->prepare("INSERT INTO driver_advances(request_key,driver_id,currency,amount,method,reference,advance_at,purpose,status,recorded_by,reviewed_by,reviewed_at) VALUES(?,?,'INR','70.00','bank','SYNTHETIC-DRIVER',UTC_TIMESTAMP(),'Synthetic advance','verified',?,?,UTC_TIMESTAMP())")->execute([random_bytes(32),$driver,$actor,$verifier]);
$driverBefore=driver_finance_balance($db,$driver,'INR');$vendorBefore=vendor_finance_balance($db,$vendor,'INR');
$settleCustomer=corporate_verify_account($db,$actor);$settleBooking=corporate_verify_booking($db,$f,$settleCustomer);corporate_verify_complete($db,$f,$settleBooking);invoice_issue($db,$settleBooking,corporate_verify_invoice_input(),$actor);
$mutate=corporate_verify_payment($db,$f,$settleBooking,'100.00');corporate_allocate($db,$settleCustomer,$mutate,[],true,$actor);
billing_payment($db,$settleBooking,$mutate,'reverse',['reason'=>'Settlement independence check'],$actor);
corporate_verify_check($driverBefore['advance']===7000 && driver_finance_balance($db,$driver,'INR')===$driverBefore,'corporate bank payment, allocation and reversal preserve nonzero driver settlement');
corporate_verify_check($vendorBefore['payout']===8000 && vendor_finance_balance($db,$vendor,'INR')===$vendorBefore,'corporate billing preserves approved vendor payout and settlement');

