<?php
require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/vendor-finance.php';
require_once __DIR__.'/billing-fields.php';
$active_menu='vendors';$active_submenu=$vendorTrips?'vendor-trips':'vendor-settlements';
$permission=$vendorTrips?'vendors.trips':'vendors.settlements';
$actor=(int)cab_require_admin($permission.'.view')['id'];$db=cab_pdo();
$page=$vendorTrips?'vendor-trips.php':'vendor-settlements.php';
$page_heading=$vendorTrips?'Vendor Trips & Payables':'Vendor Settlements';$breadcrumbs=['Vendors',$page_heading];
$error='';$row=null;$id=null;$vendor=null;$input=[];
try {
    $id=pricing_id($_GET['id'] ?? null);$vendor=pricing_id($_GET['vendor'] ?? null);
    $row=$id?vendor_finance_detail($db,$vendorTrips,$id):null;
    if ($id && !$row) {http_response_code(404);exit('Record not found.');}
    if (isset($_GET['proof'])) {
        if ($vendorTrips || !$row || !$row['proof_path']) {http_response_code(404);exit;}
        payment_send_private_image($row,'vendor-proof');exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Form expired.');}
        $input=array_filter($_POST,'is_string');$action=pricing_text($input['operation'] ?? null);
        if ($vendorTrips) {if (!$id) {throw new DomainException('Select an agreement.');}vendor_payout_review($db,$id,$action,$input,$actor);}
        else {if (($action==='record')!==($id===null)) {throw new DomainException('Invalid action.');}$id=vendor_transaction($db,$id,$action,$input,$actor,$_FILES['proof'] ?? null);}
        header('Location: '.admin_page_url($page.'?id='.$id),true,303);exit;
    }
} catch(DomainException $e) {http_response_code(422);$error=$e->getMessage();}
catch(PDOException $e) {if(!in_array((int)($e->errorInfo[1]??0),[1062,1205,1213],true)){cab_auth_unavailable();}http_response_code(409);$error='A duplicate or concurrent update occurred. Review the latest record.';}
$list=vendor_finance_rows($db,$vendorTrips,$vendor,max(1,(int)($_GET['page']??1)));
$vendors=vendor_finance_options($db);
$currency=strtoupper(pricing_text($_GET['currency']??$site['currency_code']));
$from=pricing_text($_GET['from']??null);$to=pricing_text($_GET['to']??null);
$balance=null;$history=null;
try {if($vendor){$balance=vendor_finance_balance($db,$vendor,$currency);$history=vendor_finance_history($db,$vendor,$currency,$from,$to);}}
catch(DomainException $e){$error=$e->getMessage();}
$extra_css=['assets/css/modules.css','assets/css/billing.css'];$extra_js=['assets/js/modules.js','assets/js/vendor-finance.js'];
require __DIR__.'/app-header.php';
?>
<div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
<?php if($error):?><p class="adm-alert adm-alert--warning" role="alert"><?php echo e($error);?></p><?php endif;?>
<?php if($row):?>
<section class="adm-card"><div class="adm-card__body mod-stack">
<p><?php echo e($row['vendor'].' · '.$row['currency'].' '.($row['agreed_amount']??$row['amount']));?> <?php billing_status($row['reversed_at']?'reversed':$row['status']);?></p>
<?php if($vendorTrips):?><p><?php echo e($row['approval_reason']??'');?></p><?php else:?><p><?php echo e($row['transaction_type'].' · '.($row['reference']??'').' · '.($row['remarks']??''));?></p><?php endif;?>
<p><?php echo e($row['reason']??$row['reversal_reason']??'');?></p>
<?php if(!$vendorTrips && $row['proof_path']):?><a href="<?php echo e(admin_page_url($page.'?id='.$id.'&proof=1'));?>">Private proof</a><?php endif;?>
<a href="<?php echo e(admin_page_url($page.'?vendor='.$row['vendor_id'].'&currency='.$row['currency']));?>">Vendor history</a>
</div></section>
<?php $canReview=cab_admin_can($db,$actor,$permission.($vendorTrips?'.approve':'.verify'));
$canReverse=cab_admin_can($db,$actor,'vendors.settlements.reverse');
if($canReview && in_array($row['status'],['pending','estimated'],true) || $canReverse && in_array($row['status'],['verified','approved'],true) && !$row['reversed_at']):?>
<form method="post" class="adm-card"><div class="adm-card__body mod-stack"><?php billing_hidden();
if($vendorTrips && $row['status']==='estimated'){billing_field('amount','Approved payout',['amount'=>$row['agreed_amount']],'text',true);}
billing_field('reason','Decision reason',$input,'textarea',true);?>
<?php if(in_array($row['status'],['pending','estimated'],true)):?><button class="adm-btn adm-btn--primary" name="operation" value="<?php echo $vendorTrips?'approve':'verify';?>">Approve</button>
<?php if(!$vendorTrips):?><button class="adm-btn adm-btn--ghost" name="operation" value="reject">Reject</button><?php endif;?>
<?php else:?><button class="adm-btn adm-btn--ghost" name="operation" value="reverse">Reverse</button><?php endif;?>
</div></form><?php endif;?>
<?php else:?>
<form method="get" class="adm-card"><div class="adm-card__body mod-form-grid mod-form-grid--3"><?php
billing_field('vendor','Vendor',['vendor'=>$vendor],'select',false,[''=>'All vendors']+array_column($vendors,'name','id'));
billing_field('currency','Currency',['currency'=>$currency]);billing_field('from','From',['from'=>$from],'date');billing_field('to','Through',['to'=>$to],'date');?>
<div class="mod-filters__actions">
  <button class="adm-btn adm-btn--primary">Filter</button>
  <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($page)); ?>">Clear</a>
</div></div></form>
<?php if($balance):?><section class="adm-card"><div class="adm-card__body mod-stack"><?php
foreach(['Approved payouts'=>$balance['payout'],'Approved reimbursements'=>$balance['expenses'],'Outstanding payable'=>$balance['payable'],
'Recoverable advances'=>$balance['recoverable'],'Pending payments'=>$balance['pending_pay'],'Pending returns'=>$balance['pending_return'],
'Opening'=>$history['opening'],'Period'=>$history['period'],'Closing'=>$history['closing']] as $label=>$amount):?>
<p><?php echo e($label.' · '.billing_amount($amount,$currency));?></p><?php endforeach;?>
<?php foreach($history['rows'] as $event): $source=$event['kind']==='Payout'?'vendor-trips.php?id=':($event['kind']==='Expense'?'trip-expenses.php?booking=':'vendor-settlements.php?id='); $sourceId=$event['kind']==='Expense'?$event['booking_id']:$event['id'];?><p><?php echo e(crm_local($event['occurred']).' · '.$event['kind'].' #'.$event['id'].' · '.$event['status'].' · '.billing_amount((int)$event['amount'],$currency));?> <a href="<?php echo e(admin_page_url($source.$sourceId));?>">Source record</a></p><?php endforeach;?>
</div></section><?php endif;?>
<section class="adm-card"><div class="adm-card__body mod-stack"><?php if(!$list['rows']):?><p>No matching records.</p><?php endif;?>
<?php foreach($list['rows'] as $item):?><p><a href="<?php echo e(admin_page_url($page.'?id='.$item['id']));?>"><?php echo e($item['vendor'].' · '.($item['booking_reference']??'').' · '.$item['currency'].' '.($item['agreed_amount']??$item['amount']).' · '.$item['status']);?></a></p><?php endforeach;?>
<?php foreach(['Previous'=>$list['page']-1,'Next'=>$list['page']+1] as $label=>$number):if($number<1||$number>$list['pages'])continue;?>
<a href="<?php echo e(admin_page_url($page.'?'.http_build_query(['page'=>$number,'vendor'=>$vendor,'currency'=>$currency,'from'=>$from,'to'=>$to])));?>"><?php echo e($label);?></a><?php endforeach;?>
</div></section>
<?php if(!$vendorTrips && cab_admin_can($db,$actor,'vendors.settlements.record')):
$input+=['request_key'=>bin2hex(random_bytes(32)),'vendor_id'=>$vendor,'currency'=>$currency,'date'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')];?>
<form method="post" enctype="multipart/form-data" class="adm-card" data-vendor-finance><div class="adm-card__body mod-stack">
<?php billing_hidden();?><input type="hidden" name="operation" value="record"><input type="hidden" name="request_key" value="<?php echo e($input['request_key']);?>">
<div class="mod-form-grid mod-form-grid--3"><?php
billing_field('vendor_id','Vendor',$input,'select',true,[''=>'Select vendor']+array_column($vendors,'name','id'));
$types=['advance'=>'Advance','payment'=>'Settlement payment','return'=>'Vendor return'];
if(cab_admin_can($db,$actor,'vendors.trips.approve'))$types+=['increase'=>'Increase payout','decrease'=>'Reduce payout'];
billing_field('transaction_type','Transaction',$input,'select',true,$types);
billing_field('booking_id','Booking ID (optional except adjustments)',$input);
billing_field('currency','Currency',$input,'text',true);billing_field('amount','Amount',$input,'number',true);billing_field('date','Transaction date',$input,'datetime-local',true);
billing_field('method','Payment method',$input,'select',true,array_diff_key(billing_enabled_methods(company_settings($db,'payments')),['online'=>true]));
billing_field('reference','Transaction reference',$input);billing_field('remarks','Purpose or adjustment reason',$input,'textarea',true);?>
<div class="adm-field mod-span-full">
  <label class="adm-label" for="vendor-proof-upload">Supporting image</label>
  <div class="mod-upload-zone">
    <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
    <span class="mod-upload-zone__title">Upload payment proof or receipt (optional)</span>
    <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB</p>
    <input id="vendor-proof-upload" type="file" name="proof" accept="image/jpeg,image/png,image/webp" data-image-preview="#vendor-proof-preview">
    <span class="mod-upload-zone__selected" data-file-meta hidden></span>
    <div class="mod-upload-previews" id="vendor-proof-preview"></div>
    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
  </div>
</div>
</div><div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Submit for verification</button></div></div></form><?php endif;endif;?>
</div><?php require __DIR__.'/app-footer.php';?>
