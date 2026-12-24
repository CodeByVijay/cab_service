<?php
require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/invoices.php';
require_once __DIR__.'/../../app/data/corporate.php';
require_once __DIR__.'/billing-fields.php';
$modules=['accounts'=>['crm','corporate-accounts','Corporate Accounts'],'billing'=>['payments','corporate-billing','Corporate Billing'],
    'statements'=>['payments','corporate-statements','Corporate Statements & Outstanding']];
[$active_menu,$active_submenu,$page_heading]=$modules[$corporatePage];
$staff=cab_require_admin($active_menu.'.'.$active_submenu.'.view');$actor=(int)$staff['id'];$db=cab_pdo();
$can=static function (string $permission) use ($db,$actor): bool {return cab_admin_can($db,$actor,$permission);};
$error='';$notice=$_SESSION['corporate_notice'] ?? '';unset($_SESSION['corporate_notice']);
$account=null;$accounts=corporate_accounts($db);$statement=null;$eligible=[];
$today=new DateTimeImmutable('today',cab_business_timezone());
$from=$today->modify('first day of this month')->format('Y-m-d');$to=$today->format('Y-m-d');$customer=null;
try {
    $customer=pricing_id($_GET['customer'] ?? null);
    if ($customer) {
        $account=corporate_account($db,$customer);
        if ($account['billing_period']==='weekly') {$from=$today->modify('monday this week')->format('Y-m-d');}
    }
    $from=billing_text($_GET['from'] ?? $from,10,true);$to=billing_text($_GET['to'] ?? $to,10,true);corporate_dates($from,$to);
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!$customer) {throw new DomainException('Select a corporate account.');}
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('The form expired. Reload and try again.');}
        $op=$_POST['operation'] ?? '';
        if ($corporatePage==='accounts' && $op==='contact') {
            corporate_contact_save($db,$customer,$_POST,$actor);
        } elseif ($corporatePage==='billing' && $op==='issue') {
            corporate_require($db,$actor,'payments.corporate-billing.issue');
            corporate_require($db,$actor,'payments.invoices.issue');
            $ids=$_POST['booking_ids'] ?? [];
            if (!is_array($ids) || !$ids || count($ids)>100) {throw new DomainException('Select between 1 and 100 eligible trips.');}
            $invoice=invoice_issue($db,pricing_id(reset($ids)),['request_key'=>$_POST['request_key'] ?? '',
                'corporate_booking_ids'=>$ids,'period_start'=>$from,'period_end'=>$to,'place'=>$_POST['place'] ?? ''],$actor);
            $_SESSION['billing_notice']='Corporate invoice issued.';header('Location: '.admin_page_url('invoice-view.php?id='.$invoice),true,303);exit;
        } elseif ($corporatePage==='billing' && $op==='allocate') {
            $amounts=$_POST['amounts'] ?? [];
            if (!is_array($amounts) || count($amounts)>1000) {throw new DomainException('Check allocation amounts.');}
            $mode=$_POST['allocation_mode'] ?? '';
            if (!in_array($mode,['manual','oldest'],true)) {throw new DomainException('Select an allocation method.');}
            corporate_allocate($db,$customer,pricing_id($_POST['payment_id'] ?? null) ?? 0,$amounts,$mode==='oldest',$actor);
        } elseif ($corporatePage==='billing' && $op==='reverse-allocation') {
            corporate_allocation_reverse($db,$customer,pricing_id($_POST['allocation_id'] ?? null) ?? 0,billing_text($_POST['reason'] ?? null,400,true),$actor);
        } else {http_response_code(403);exit('Access denied.');}
        $_SESSION['corporate_notice']='Changes saved.';header('Location: '.admin_page_url('corporate-'.$corporatePage.'.php?'.http_build_query(['customer'=>$customer,'from'=>$from,'to'=>$to])),true,303);exit;
    }
    if ($account && $corporatePage==='statements') {$statement=corporate_statement($db,$customer,$from,$to);}
    if ($account && $corporatePage==='billing') {$eligible=corporate_eligible($db,$customer,$from,$to);}
} catch (DomainException $e) {http_response_code(422);$error=$e->getMessage();}
catch (PDOException $e) {
    if (!in_array((int)($e->errorInfo[1] ?? 0),[1062,1205,1213],true)) {cab_auth_unavailable();}
    http_response_code(409);$error='Another update affected these records. Reload and review current balances.';
}
if ($corporatePage==='statements' && $account && $statement && ($_GET['document'] ?? '')==='pdf') {
    ob_start();require __DIR__.'/corporate-statement.php';$content=ob_get_clean();
    require_once __DIR__.'/../../app/pdf.php';$pdf=new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->SetTitle('Corporate account statement');$pdf->setPrintHeader(false);$pdf->SetMargins(13,14,13);$pdf->SetAutoPageBreak(true,17);
    $pdf->SetFont('dejavusans','',9);$pdf->AddPage();$pdf->writeHTML($content,true,false,true,false,'');
    cab_private_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="corporate-statement.pdf"');echo $pdf->Output('','S');exit;
}
$breadcrumbs=[$active_menu==='crm'?'Customers & CRM':'Payments & Billing',$page_heading];
$extra_css=['assets/css/modules.css','assets/css/billing.css'];$extra_js=['assets/js/corporate-billing.js'];
require __DIR__.'/app-header.php';require __DIR__.'/corporate-view.php';require __DIR__.'/app-footer.php';
