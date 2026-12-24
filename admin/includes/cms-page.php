<?php

require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/cms-media.php';
require_once __DIR__.'/../../app/cms-validation.php';
require_once __DIR__.'/billing-fields.php';

$active_menu = 'website';
$isMedia = $cmsKind==='media';
[$active_submenu,$listPage,$page_heading,$allowCreate,$fields] = $isMedia
    ? ['media-library','media-library.php','Media Library',true,['alt'=>'Alternative text','caption'=>'Caption']]
    : cms_catalog()[$cmsKind];
$permission = 'website.'.$active_submenu.'.';
$actor = (int)cab_require_admin($permission.'view')['id'];
$db = cab_pdo();
$can = static function (string $verb) use ($db,$actor,$permission): bool {return cab_admin_can($db,$actor,$permission.$verb);};
try {$id = pricing_id($_GET['id'] ?? null);} catch (DomainException $failure) {http_response_code(400);exit('Invalid CMS identifier.');}
$mode = $_GET['action'] ?? ($id ? 'view' : 'list');
$record = $id ? ($isMedia ? cms_media_row($db,$id) : cms_row($db,$cmsKind,$id)) : null;
if (!in_array($mode,['list','view','edit','add','preview'],true) ||
    in_array($mode,['view','edit','preview'],true) && !$record || $mode==='add' && (!$allowCreate || $id)) {
    http_response_code(404);
    exit('Content record not found.');
}
$newPermission = $isMedia ? 'upload' : (in_array($cmsKind,['hero'],true) ? 'edit' : 'create');
$editPermission = $cmsKind==='review' ? 'moderate' : 'edit';
$input = $record ? ($isMedia ? $record : json_decode($record['draft'],true,512,JSON_THROW_ON_ERROR)) : ['order'=>10];
$current = $input;
if ($mode==='add' && !$can($newPermission) || $mode==='edit' && !$can($editPermission) || $mode==='preview' && !$can($editPermission)) {
    http_response_code(403);
    exit('Access denied.');
}
$notice = $_SESSION['cms_notice'] ?? '';
unset($_SESSION['cms_notice']);
$error = '';
$protected = $record && !$isMedia && cms_protected($cmsKind,$record['code']);
if ($cmsKind==='hero') {
    foreach (['starts','ends'] as $key) {
        if (!empty($input[$key])) {$input[$key]=crm_local($input[$key],'Y-m-d\TH:i');}
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    $operation = $_POST['operation'] ?? '';
    $actions = $isMedia ? ['upload'=>'upload','edit'=>'edit','replace'=>'upload','delete'=>'archive']
        : ['save'=>$id ? $editPermission : $newPermission,'publish'=>'publish','hide'=>'publish','archive'=>'archive'];
    if (!is_string($operation) || !isset($actions[$operation]) || !$can($actions[$operation]) || !cab_csrf_valid($_POST['csrf'] ?? null)
        || !$id && !in_array($operation,['upload','save'],true) || $id && $operation==='upload'
        || !$id && !$allowCreate || $operation==='publish' && !$can($editPermission)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        $submitted = array_filter($_POST,'is_string');
        if ($isMedia) {
            cms_media_save($db,$id,$operation,$submitted,$_FILES['image'] ?? null,$actor);
        } else {
            if (in_array($operation,['save','publish'],true)) {
                $input = $submitted;
                if ($protected && $cmsKind==='menu') {
                    foreach (['placement','link_type','route','url','parent_id','new_tab'] as $key) {
                        $input[$key] = (string)($current[$key] ?? '');
                    }
                }
                if ($cmsKind==='review' && !$can('moderate')) {$input['approved']='pending';}
                if ($record && in_array($cmsKind,['section','menu'],true) && !$can('reorder')) {
                    $input['order']=(string)($current['order'] ?? $record['sort_order']);
                }
                $data = cms_input($cmsKind,$input,$current);
                if ($cmsKind==='page' && $operation==='publish' && in_array($record['code'],['terms.php','privacy-policy.php','cancellation-policy.php'],true)
                    && !isset($submitted['policy_approved'])) {
                    throw new DomainException('Confirm the policy text is approved before publishing it.');
                }
            } else {
                $data = [];
            }
            $id = cms_save($db,$cmsKind,$id,$operation,$data,$actor,(int)($submitted['revision'] ?? 0));
        }
        if ($isMedia && $operation==='upload') {$id = null;}
        $_SESSION['cms_notice'] = 'Changes saved.';
        header('Location: '.admin_page_url($listPage.($id && $operation!=='delete' ? '?id='.$id : '')),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
        $input = $isMedia ? $submitted+$input : $input;
    }
}
$breadcrumbs = ['Website Management',$page_heading];
$extra_css = ['assets/css/modules.css','assets/css/billing.css','assets/css/cms.css'];
$extra_js = ['assets/js/modules.js','assets/js/billing.js','assets/js/cms.js'];
if ($mode==='list') {
    $q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'],0,100)) : '';
    $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
    $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';
    $size = (int)($_GET['size'] ?? 25);
    $size = in_array($size,[10,25,50,100],true) ? $size : 25;
    $page = max(1,(int)($_GET['page'] ?? 1));
    $list = $isMedia ? cms_media_list($db,$q,$status,$page,$size) : cms_rows($db,$cmsKind,$q,$status,$sort,$page,$size);
}
$mediaOptions = [];
if (!$isMedia && in_array($mode,['edit','add'],true) && array_intersect(array_keys($fields),['image_id','mobile_id','social_id'])) {
    foreach (cms_media_options($db) as $media) {$mediaOptions[$media['id']]=$media;}
}
require __DIR__.'/app-header.php';
require __DIR__.'/cms-view.php';
require __DIR__.'/app-footer.php';
