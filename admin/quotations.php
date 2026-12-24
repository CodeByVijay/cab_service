<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/quotations.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu = 'bookings';
$active_submenu = 'quotations';
$page_heading = 'Quotations & Offers';
$staff = cab_require_admin('bookings.quotations.view');
$actor = (int)$staff['id'];
$db = cab_pdo();
$can = static function (string $action) use ($db,$actor): bool {
    return cab_admin_can($db,$actor,'bookings.quotations.'.$action);
};
$breadcrumbs = ['Bookings',$page_heading];
$extra_css = ['assets/css/modules.css','assets/css/billing.css'];
$extra_js = ['assets/js/modules.js','assets/js/crm-booking.js','assets/js/billing.js','assets/js/quotation-share.js'];
$pageUrl = admin_page_url('quotations.php');

try {
    $id = pricing_id($_GET['id'] ?? null);
    $sourceBooking = pricing_id($_GET['booking'] ?? null);
    $enquiry = pricing_id($_GET['enquiry'] ?? null);
    $customer = pricing_id($_GET['customer'] ?? null);
} catch (DomainException $failure) {
    http_response_code(400);
    exit('Invalid quotation or source identifier.');
}
$mode = $_GET['action'] ?? ($id ? 'view' : 'list');
$row = $id ? quotation_row($db,$id) : null;
if (!in_array($mode,['list','add','edit','view'],true) || ($id && !$row) ||
    (in_array($mode,['view','edit'],true) && !$row) || (in_array($mode,['list','add'],true) && $id)) {
    http_response_code(404);
    exit('Quotation not found.');
}
if (($mode==='add' && !$can('create')) || ($mode==='edit' && (!$can('edit') || $row['status']!=='draft'))) {
    http_response_code(403);
    exit('Access denied.');
}
$details = $row ? json_decode($row['details'],true,512,JSON_THROW_ON_ERROR) : [];
$input = $row ? $details['quote']+$details['contact']+[
    'customer_id'=>$row['customer_id'],'source_booking_id'=>$row['source_booking_id'],'enquiry_id'=>$row['enquiry_id'],
    'valid_until'=>crm_local($row['valid_until'],'Y-m-d\TH:i'),'terms_text'=>$details['terms'],
    'stops'=>implode("\n",$details['stops']),'offered_fare'=>$row['offered_fare'],'advance'=>$details['advance_input'] ?? $row['advance'],'cancellation_fee'=>$details['cancellation_fee'] ?? '',
    'internal_reason'=>$row['internal_reason'],
    'special_type'=>$details['special']['type'] ?? '', 'special_requirements'=>$details['special']['requirements'] ?? '',
    'vehicle_count'=>$details['special']['vehicle_count'] ?? 1,'repeat_until'=>$details['special']['repeat_until'] ?? '',
    'repeat_every'=>$details['special']['repeat_every'] ?? '', 'repeat_exceptions'=>implode(', ',$details['special']['exceptions'] ?? []),
    'train_reference'=>$details['special']['train'] ?? '', 'school_reviewed'=>!empty($details['special']['school_requirements']) ? '1' : '',

] : [];
if ($mode==='add' && $sourceBooking) {
    if (!cab_admin_can($db,$actor,'bookings.all-bookings.view')) {http_response_code(403);exit('Access denied.');}
    $booking = booking_detail($db,$sourceBooking);
    if (!$booking || !in_array($booking['status'],['new','confirmed'],true)) {http_response_code(404);exit('Open booking not found.');}
    $snapshot = booking_snapshot_latest($db,$sourceBooking);
    $input = json_decode($snapshot['quote_input'],true,512,JSON_THROW_ON_ERROR)+[
        'customer_id'=>$booking['customer_id'],'source_booking_id'=>$booking['id'],'pickup_address'=>$booking['pickup_address'],
        'drop_address'=>$booking['drop_address'],'passengers'=>$booking['passengers'],'luggage'=>$booking['luggage'],'flight'=>$booking['flight'],
    ];
} elseif ($mode==='add' && $enquiry) {
    if (!cab_admin_can($db,$actor,'crm.enquiries-leads.view')) {http_response_code(403);exit('Access denied.');}
    $lead = booking_enquiry($db,$enquiry);
    if (!$lead || in_array($lead['status'],['lost','converted'],true)) {http_response_code(404);exit('Open enquiry not found.');}
    $label=array_search(substr((string)$lead['subject'],strlen('Special trip · ')),special_trip_types(),true);
    $input = ['special_type'=>$label ?: '', 'special_requirements'=>$label ? $lead['requirements'] : '',
        'customer_id'=>$lead['customer_id'],'enquiry_id'=>$enquiry,'service'=>$lead['service'],'pickup_id'=>$lead['pickup_id'],
        'drop_id'=>$lead['drop_id'],'category_id'=>$lead['category_id'],'requirements'=>$lead['requirements'],
        'pickup_at'=>$lead['pickup_at'] ? crm_local($lead['pickup_at'],'Y-m-d\TH:i') : '',
        'return_at'=>$lead['return_at'] ? crm_local($lead['return_at'],'Y-m-d\TH:i') : ''];
} elseif ($mode==='add' && $customer) {
    $input['customer_id'] = $customer;
}
if ($row) {$input += ['passenger_name'=>$details['contact']['name'],'passenger_mobile'=>$details['contact']['mobile'],'passenger_email'=>$details['contact']['email']];}
if ($mode==='add' && $sourceBooking && isset($booking)) {$input += ['passenger_name'=>$booking['customer_name'],'passenger_mobile'=>$booking['customer_mobile'],'passenger_email'=>$booking['customer_email']];}
$input += ['passengers'=>'1','luggage'=>'0'];
$error = '';
$notice = $_SESSION['quotation_notice'] ?? '';
unset($_SESSION['quotation_notice']);
$issuedLink = $_SESSION['quotation_share'][$id ?? 0] ?? null;
unset($_SESSION['quotation_share'][$id ?? 0]);

if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    $operation = $_POST['operation'] ?? '';
    $revision = filter_var($_POST['revision'] ?? '0',FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    $allowed = $operation==='save' && in_array($mode,['add','edit'],true) ||
        $mode==='view' && ($operation==='withdraw' && $can('withdraw') || $operation==='revise' && $can('revise') || $operation==='issue' && $can('issue')
            || $operation==='offline' && $can('offline'));
    if (!$allowed || $revision===false || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        if ($operation==='save') {
            $input = array_filter($_POST,'is_string');
            $id = quotation_save($db,$id,$revision,$input,$row['currency'] ?? $site['currency_code'],$actor);
            $_SESSION['quotation_notice'] = 'Quotation draft saved.';
        } elseif ($operation==='withdraw') {
            quotation_withdraw($db,$id,$revision,$actor);
            $_SESSION['quotation_notice'] = 'Quotation withdrawn.';
        } elseif ($operation==='issue') {
            $_SESSION['quotation_share'][$id]=quotation_issue($db,$id,$revision,$actor);
            $_SESSION['quotation_notice']='Quotation issued.';
        } elseif ($operation==='offline') {
            $result=quotation_respond($db,$id,'accept',pricing_text($_POST['method'] ?? null),$actor,pricing_text($_POST['evidence'] ?? null),$revision);
            $_SESSION['quotation_notice']='Offline acceptance recorded for '.$result['reference'].'.';
        } else {
            $id = quotation_revise($db,$id,$revision,$actor);
            $_SESSION['quotation_notice'] = 'Revision saved as a new draft.';
        }
        header('Location: '.$pageUrl.'?id='.$id,true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    } catch (PDOException $failure) {
        if (!in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {cab_auth_unavailable();}
        http_response_code(409);
        $error = 'This quotation was updated in another request. Reload it before continuing.';
    }
}
if ($mode==='list') {
    $search = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'],0,100)) : '';
    $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
    $size = (int)($_GET['size'] ?? 25);
    if (!in_array($size,[10,25,50,100],true)) {$size=25;}
    $list = quotation_list($db,$search,$status,(int)($_GET['page'] ?? 1),$size);
} elseif ($mode==='view' && ($_GET['document'] ?? '')==='pdf') {
    require __DIR__.'/includes/quotation-pdf.php';
    exit;
} elseif (in_array($mode,['add','edit'],true)) {
    $options = booking_admin_options($db);
    $specialSettings=company_settings($db,'special-trips');
    $specialOptions=array_intersect_key(special_trip_types(),array_flip($specialSettings['enabled'] ?? []));
    $extra_js[]='assets/js/special-trips.js';
    if ($can('expense-override')) {
        require_once __DIR__.'/../app/data/expense-rules.php';
        $quoteExpenses=expense_types($db);
    }
}
require __DIR__.'/includes/app-header.php';
require __DIR__.'/includes/quotation-view.php';
require __DIR__.'/includes/app-footer.php';
