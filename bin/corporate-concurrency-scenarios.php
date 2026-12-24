<?php
// Each race starts two real processes and observes both blocked in InnoDB before release.
if ($suite!=='invoice-concurrency') {
$customer=corporate_verify_account($db,$actor,'100.00');$a=corporate_verify_booking($db,$f,$customer,'60.00');$b=corporate_verify_booking($db,$f,$customer,'60.00');
$r=corporate_verify_race($db,$database,$customer,['action'=>'confirm','booking'=>$a,'actor'=>$actor],['action'=>'confirm','booking'=>$b,'actor'=>$actor],'competing 60 + 60 bookings against 100 credit');
corporate_verify_check(array_column($r,'status')===['ok','rejected'] && corporate_summary($db,$customer)['used']===6000,'only one competing credit booking confirms');
}
foreach ([false,true] as $consolidatedFirst) {
    $customer=corporate_verify_account($db,$actor);$a=corporate_verify_booking($db,$f,$customer);$b=corporate_verify_booking($db,$f,$customer,'200.00');
    corporate_verify_complete($db,$f,$a);corporate_verify_complete($db,$f,$b);
    $individual=['action'=>'invoice','booking'=>$b,'input'=>corporate_verify_invoice_input(),'actor'=>$actor];
    $consolidated=['action'=>'invoice','booking'=>$a,'input'=>corporate_verify_invoice_input([$a,$b]),'actor'=>$actor];
    $r=corporate_verify_race($db,$database,$customer,$consolidatedFirst?$consolidated:$individual,$consolidatedFirst?$individual:$consolidated,'individual versus consolidated, '.($consolidatedFirst?'consolidated first':'individual first'));
    $q=$db->prepare('SELECT COUNT(*),COUNT(DISTINCT t.booking_id) FROM corporate_invoice_trips t JOIN invoices i ON i.id=t.invoice_id WHERE i.corporate_customer_id=? AND t.active_slot=1');$q->execute([$customer]);$links=$q->fetch(PDO::FETCH_NUM);
    corporate_verify_check((int)$links[0]===(int)$links[1] && count(corporate_invoices($db,$customer))===1 && $r[0]['status']==='ok' && $r[1]['status']===($consolidatedFirst?'ok':'rejected'),'individual/consolidated race bills each supply once ('.($consolidatedFirst?'consolidated':'individual').' wins)');
}
$customer=corporate_verify_account($db,$actor);$a=corporate_verify_booking($db,$f,$customer);$b=corporate_verify_booking($db,$f,$customer);
corporate_verify_complete($db,$f,$a);corporate_verify_complete($db,$f,$b);$sameInput=corporate_verify_invoice_input([$a,$b]);
$sameJob=['action'=>'invoice','booking'=>$a,'input'=>$sameInput,'actor'=>$actor];
$r=corporate_verify_race($db,$database,$customer,$sameJob,$sameJob,'simultaneous replay of one consolidated invoice request');
corporate_verify_check(array_column($r,'status')===['ok','ok'] && $r[0]['result']===$r[1]['result'] && count(corporate_invoices($db,$customer))===1,'concurrent replay returns one consolidated invoice and number');
if ($suite!=='invoice-concurrency') {
$customer=corporate_verify_account($db,$actor);$a=corporate_verify_booking($db,$f,$customer);$b=corporate_verify_booking($db,$f,$customer);
corporate_verify_complete($db,$f,$a);corporate_verify_complete($db,$f,$b);$ia=invoice_issue($db,$a,corporate_verify_invoice_input(),$actor);$ib=invoice_issue($db,$b,corporate_verify_invoice_input(),$actor);
$p=corporate_verify_payment($db,$f,$a,'100.00');
$r=corporate_verify_race($db,$database,$customer,['action'=>'allocate','customer'=>$customer,'payment'=>$p,'amounts'=>[$ia=>'60.00'],'actor'=>$actor],['action'=>'allocate','customer'=>$customer,'payment'=>$p,'amounts'=>[$ib=>'60.00'],'actor'=>$actor],'same payment, competing 60 + 60 allocations from 100');
corporate_verify_check(array_column($r,'status')===['ok','rejected'] && corporate_payment_available($db,billing_row($db,'payment',$p))===4000,'concurrent allocations cannot overspend one verified payment');
$customer=corporate_verify_account($db,$actor);$a=corporate_verify_booking($db,$f,$customer);corporate_verify_complete($db,$f,$a);$i=invoice_issue($db,$a,corporate_verify_invoice_input(),$actor);
$p=corporate_verify_payment($db,$f,$a,'100.00');$p2=corporate_verify_payment($db,$f,$a,'100.00');
$r=corporate_verify_race($db,$database,$customer,['action'=>'allocate','customer'=>$customer,'payment'=>$p,'amounts'=>[$i=>'100.00'],'actor'=>$actor],['action'=>'allocate','customer'=>$customer,'payment'=>$p2,'amounts'=>[$i=>'100.00'],'actor'=>$actor],'two payments compete for one invoice');
corporate_verify_check(array_column($r,'status')===['ok','rejected'] && corporate_invoice_outstanding($db,billing_row($db,'invoice',$i))===0 && corporate_payment_available($db,billing_row($db,'payment',$p2))===10000,'concurrent allocations cannot overpay one invoice');
foreach ([false,true] as $reversalFirst) {
    $customer=corporate_verify_account($db,$actor);$a=corporate_verify_booking($db,$f,$customer);corporate_verify_complete($db,$f,$a);$i=invoice_issue($db,$a,corporate_verify_invoice_input(),$actor);$p=corporate_verify_payment($db,$f,$a,'100.00');
    $reverse=['action'=>'payment','booking'=>$a,'payment'=>$p,'transition'=>'reverse','input'=>['reason'=>'Concurrent reversal'],'actor'=>$actor];
    $allocate=['action'=>'allocate','customer'=>$customer,'payment'=>$p,'amounts'=>[$i=>'100.00'],'actor'=>$actor];
    $r=corporate_verify_race($db,$database,$customer,$reversalFirst?$reverse:$allocate,$reversalFirst?$allocate:$reverse,'payment reversal versus allocation, '.($reversalFirst?'reversal first':'allocation first'));
    corporate_verify_check($r[0]['status']==='ok' && $r[1]['status']===($reversalFirst?'rejected':'ok') && corporate_summary($db,$customer)['used']===10000 && billing_summary($db,booking_detail($db,$a))['net']===0,'reversal/allocation serialization restores credit ('.($reversalFirst?'reversal':'allocation').' wins lock)');
}
foreach ([false,true] as $changeFirst) {
    $customer=corporate_verify_account($db,$actor,'1000.00');$existing=corporate_verify_booking($db,$f,$customer,'900.00');trip_manage($db,$existing,'confirm',[],$actor,false);
    $p=corporate_verify_payment($db,$f,$existing,'300.00');$new=corporate_verify_booking($db,$f,$customer,'200.00');
    $change=['action'=>'payment','booking'=>$existing,'payment'=>$p,'transition'=>'reverse','input'=>['reason'=>'Credit restored by reversal'],'actor'=>$actor];$confirm=['action'=>'confirm','booking'=>$new,'actor'=>$actor];
    $r=corporate_verify_race($db,$database,$customer,$changeFirst?$change:$confirm,$changeFirst?$confirm:$change,'exposure reversal versus confirmation, '.($changeFirst?'reversal first':'confirmation first'));
    corporate_verify_check($r[0]['status']==='ok' && $r[1]['status']===($changeFirst?'rejected':'ok') && corporate_summary($db,$customer)['used']===($changeFirst?90000:110000),'confirmation uses serialized credit; a later reversal truthfully restores over-limit exposure');
}
foreach ([false,true] as $verifyFirst) {
    $customer=corporate_verify_account($db,$actor,'1000.00');$existing=corporate_verify_booking($db,$f,$customer,'900.00');trip_manage($db,$existing,'confirm',[],$actor,false);
    $p=corporate_verify_payment($db,$f,$existing,'300.00',true,false);$new=corporate_verify_booking($db,$f,$customer,'200.00');
    $verify=['action'=>'payment','booking'=>$existing,'payment'=>$p,'transition'=>'successful','actor'=>$verifier];$confirm=['action'=>'confirm','booking'=>$new,'actor'=>$actor];
    $r=corporate_verify_race($db,$database,$customer,$verifyFirst?$verify:$confirm,$verifyFirst?$confirm:$verify,'verification versus confirmation, '.($verifyFirst?'verification first':'confirmation first'));
    corporate_verify_check($r[0]['status']===($verifyFirst?'ok':'rejected') && $r[1]['status']==='ok' && corporate_summary($db,$customer)['used']===($verifyFirst?80000:60000),'pending funds release credit only when verification commits before confirmation');
}

}
