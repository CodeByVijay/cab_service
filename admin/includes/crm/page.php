<?php

require_once __DIR__ . '/../admin-config.php';
require_once __DIR__ . '/../../../app/auth.php';
require_once __DIR__ . '/../../../app/data/masters.php';
require_once __DIR__ . '/../../../app/data/crm.php';
require_once __DIR__ . '/../../../app/data/bookings.php';
require_once __DIR__ . '/../masters/view-helpers.php';

$module=crm_catalog()[$crmKey];
[$active_menu,$active_submenu]=explode('.',$module['permission'],2);
$staff=cab_require_admin($module['permission'].'.view');
$db=cab_pdo();
$actor=(int)$staff['id'];
$allowed=[];
foreach (['create','edit','archive','complete','convert'] as $verb) {
    $allowed[$verb]=cab_admin_can($db,$actor,$module['permission'].'.'.$verb);
}
$invalidId=false;
try {
    $id=pricing_id($_GET['id'] ?? null);
} catch (DomainException $failure) {
    $id=null;
    $invalidId=true;
}
$mode=$_GET['action'] ?? ($id ? 'view' : 'list');
$record=(!$invalidId && $id) ? crm_record($db,$crmKey,$id) : null;
if ($invalidId || !in_array($mode,['list','view','add','edit'],true) || (in_array($mode,['view','edit'],true) && (!$id || !$record))
    || (in_array($mode,['list','add'],true) && $id)) {
    http_response_code(404);
    $page_heading='Record Not Found';
    $breadcrumbs=['Customers & CRM',$module['title'],'Record Not Found'];
    $extra_css=['assets/css/modules.css'];
    require __DIR__.'/../app-header.php';
    ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($module['page'])); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested record does not exist or the identifier is invalid.</p></div></section></div><?php
    require __DIR__.'/../app-footer.php';
    exit;
}
if (($mode === 'add' && !$allowed['create']) || ($mode === 'edit' && (!$allowed['edit'] || $crmKey === 'communications'))) {
    http_response_code(403); exit('Access denied.');
}
$fields=$module['fields'];
$canSeeBookings=cab_admin_can($db,$actor,'bookings.all-bookings.view');
if (!$canSeeBookings) {unset($fields['booking_id']);}
$choices=[];
$input=[];
foreach ($fields as $field=>[$label,$type,$required,$limit]) {
    $input[$field]=(string)($record[$field] ?? '');
    if ($crmKey==='customers' && $mode==='add') {
        $defaults=['customer_type'=>($_GET['customer_type'] ?? '')==='corporate'?'corporate':'individual','payment_terms_days'=>'30','credit_limit'=>'0.00','credit_status'=>'disabled','billing_period'=>'monthly'];
        if (isset($defaults[$field])) {$input[$field]=$defaults[$field];}
    }
    if ($mode === 'add' && $field === 'status') { $input[$field]=$crmKey === 'enquiries'?'new':'open'; }
    if ($type === 'datetime-local' && $input[$field] !== '') { $input[$field]=crm_local($input[$field],'Y-m-d\TH:i'); }
    if ($type === 'ref' && in_array($mode,['add','edit'],true) && $field !== 'recorded_by') {
        if ($field === 'enquiry_id' || $field === 'booking_id') {
            $choices[$field]=crm_related_choices($db,$field==='enquiry_id'?'enquiries':'bookings');
        } else {
            $ref=$limit;
            if ($field === 'city_id') { $ref[2]='city'; }
            if ($field === 'customer_id') { $ref[3]='mobile'; }
            $choices[$field]=b2_choices($db,$ref);
        }
    }
}
$error='';
$duplicate=null;
$notice=$_SESSION['crm_notice'][$crmKey] ?? '';
unset($_SESSION['crm_notice'][$crmKey]);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $op=$_POST['operation'] ?? '';
    $save=$op === 'save' && in_array($mode,['add','edit'],true);
    $statusChange=$mode === 'view' && (($crmKey === 'customers' && $allowed['archive'] && in_array($op,['activate','deactivate','delete'],true))
        || ($crmKey === 'follow-ups' && (($op === 'complete' && $allowed['complete']) || ($op === 'cancel' && $allowed['edit']))));
    if (!$save && !$statusChange) { http_response_code(403); exit('Access denied.'); }
    if ($save) {
        foreach ($fields as $field=>$definition) {
            $input[$field]=is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
    }
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403); $error='Your form expired. Reload the page and try again.';
    } else {
        try {
            $data=$save ? $input : ['completion_remarks'=>$_POST['completion_remarks'] ?? ''];
            if ($crmKey === 'enquiries' && $mode === 'edit' && ($record['status'] !== $input['status'])
                && $input['status'] === 'lost' && !$allowed['archive']) {
                http_response_code(403); exit('Access denied.');
            }
            $saved=crm_save($db,$crmKey,$id,$data,$save ? ($id ? 'edit' : 'create') : $op,$actor);
            $_SESSION['crm_notice'][$crmKey]=$op === 'delete' ? 'Customer deleted.' : 'Changes saved.';
            header('Location: '.admin_page_url($module['page'].($op === 'delete' ? '' : '?id='.$saved)),true,303);
            exit;
        } catch (DomainException $failure) {
            http_response_code(422); $error=$failure->getMessage();
        } catch (PDOException $failure) {
            $code=(int)($failure->errorInfo[1] ?? 0);
            if ($code === 1062 && $crmKey === 'customers') {
                $duplicate=crm_phone_customer($db,crm_mobile($input['mobile']));
                http_response_code(409); $error='This mobile number belongs to an existing customer. Open that record to confirm or edit the details.';
            } elseif (in_array($code,[1451,1452],true)) {
                http_response_code(409); $error='A related record prevents this change.';
            } else { cab_auth_unavailable(); }
        }
    }
}
$search=is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'],'UTF-8') ? mb_substr(trim($_GET['q']),0,120,'UTF-8') : '';
$filterValues=[];
foreach ($module['filters'] as $field) {
    $value=$_GET[$field] ?? '';
    $filterValues[$field]=is_string($value) && array_key_exists($value,$fields[$field][3])?$value:'';
}
$bucket=$crmKey === 'follow-ups' && in_array($_GET['bucket'] ?? '',['today','upcoming','overdue','completed'],true)?$_GET['bucket']:'';
$sort=in_array($_GET['sort'] ?? '',$module['columns'],true)?$_GET['sort']:$module['sort'];
$direction=($_GET['dir'] ?? '')==='asc'?'asc':'desc';
$size=pricing_id($_GET['size'] ?? null) ?? 10;
$size=in_array($size,[10,25,50,100],true)?$size:10;
if ($mode === 'list') {
    $result=crm_list($db,$module,$search,$filterValues,$sort,$direction,pricing_id($_GET['page'] ?? null) ?? 1,$size,$bucket);
}
$page_heading=$module['title'];
$breadcrumbs=['Customers & CRM',$page_heading];
$extra_css=['assets/css/modules.css'];
$extra_js=['assets/js/crm-booking.js','assets/js/corporate-billing.js'];
require __DIR__ . '/../app-header.php';
require __DIR__ . '/view.php';
require __DIR__ . '/../app-footer.php';
