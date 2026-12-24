<?php
require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/driver-finance.php';
require_once __DIR__.'/billing-fields.php';

$active_menu='payments';
$active_submenu=$driverKind==='advance'?'driver-advances':'driver-settlements';
$page_heading=$driverKind==='advance'?'Driver Advances & Expenses':'Driver Settlements';
$breadcrumbs=['Payments & Billing',$page_heading];
$actor=(int)cab_require_admin('payments.'.$active_submenu.'.view')['id'];
$db=cab_pdo();
$can=static function(string $verb) use($db,$actor,$active_submenu): bool {
    return cab_admin_can($db,$actor,'payments.'.$active_submenu.'.'.$verb);
};
$page=$active_submenu.'.php';
$error='';$input=[];$id=null;$driver=null;$row=null;$list=['rows'=>[],'page'=>1,'pages'=>1];
try {
    $id=pricing_id($_GET['id'] ?? null);
    $driver=pricing_id($_GET['driver'] ?? null);
    $row=$id ? driver_finance_row($db,$driverKind,$id) : null;
    if ($id && !$row) {http_response_code(404);exit('Record not found.');}
    if (isset($_GET['available']) && $driverKind==='settlement') {
        $currency=strtoupper(billing_text($_GET['currency'] ?? null,3,true));
        if (!$driver || !preg_match('/\A[A-Z]{3}\z/',$currency)) {http_response_code(400);exit;}
        $balance=driver_finance_balance($db,$driver,$currency);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'to-driver'=>pricing_money(max(0,-$balance['balance']-$balance['pending_paid'])),
            'to-company'=>pricing_money(max(0,$balance['balance']-$balance['pending_received']-$balance['cash']['pending'])),
        ],JSON_THROW_ON_ERROR);
        exit;
    }
    if (isset($_GET['proof'])) {
        if (!$row || !$row['proof_path']) {http_response_code(404);exit('Proof not found.');}
        payment_send_private_image($row,'driver-finance-proof');exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Form expired.');}
        $input=array_filter($_POST,'is_string');
        $action=pricing_text($input['operation'] ?? null);
        if (($action==='record')!==($id===null)) {http_response_code(403);exit('Access denied.');}
        $id=driver_finance_record($db,$driverKind,$id,$action,$input,$actor,$_FILES['proof'] ?? null);
        header('Location: '.admin_page_url($page.'?id='.$id),true,303);exit;
    }
} catch (DomainException $failure) {http_response_code(422);$error=$failure->getMessage();}
catch (PDOException $failure) {
    if (!in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {cab_auth_unavailable();}
    http_response_code(409);$error='A concurrent update occurred. Review the record and try again.';
}
$options=driver_finance_options($db);
$currency=strtoupper(pricing_text($_GET['currency'] ?? $site['currency_code']));
$from=pricing_text($_GET['from'] ?? null);$to=pricing_text($_GET['to'] ?? null);
$status=pricing_text($_GET['status'] ?? null);
$bookingFilter=pricing_text($_GET['booking_ref'] ?? null);
$eventFilter=pricing_text($_GET['transaction'] ?? null);
try {
    $list=driver_finance_list($db,$driverKind,$driver,$status,max(1,(int)($_GET['page'] ?? 1)));
    $history=$driver ? driver_finance_history($db,$driver,$currency,$from,$to) : null;
    $balance=$driver && $history ? driver_finance_balance($db,$driver,$currency) : null;
} catch (DomainException $failure) {http_response_code(422);$error=$failure->getMessage();$history=null;$balance=null;}
$input+=['request_key'=>bin2hex(random_bytes(32)),'driver_id'=>(string)$driver,'currency'=>$currency,
    'date'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')];
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/driver-finance.js'];
require __DIR__.'/app-header.php';
?>
<div class="mod-stack">
<div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
<?php if ($error): ?><p class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></p><?php endif; ?>
<?php if ($row): ?>
<section class="adm-card"><div class="adm-card__body mod-stack">
  <h2 class="adm-card__title"><?php echo e($row['driver'].' · '.$row['currency'].' '.$row['amount']); ?> <?php billing_status($row['status']); ?></h2>
  <p><?php echo e(ucfirst($row['method']).' · '.($row['reference'] ?? '').' · '.($row['remarks'] ?? '')); ?></p>
  <p><?php echo e('Recorded by '.$row['recorder'].($row['reviewer'] ? ' · Reviewed by '.$row['reviewer'] : '').($row['reverser'] ? ' · Reversed by '.$row['reverser'] : '')); ?></p>
  <?php if ($row['booking_reference'] && cab_admin_can($db,$actor,'bookings.all-bookings.view')): ?>
    <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$row['booking_id'])); ?>"><?php echo e($row['booking_reference']); ?></a>
  <?php endif; ?>
  <?php if ($row['proof_path']): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($page.'?id='.$id.'&proof=1')); ?>">Download proof</a><?php endif; ?>
  <p><?php echo e(($row['reason'] ?? '').' '.($row['reversal_reason'] ?? '')); ?></p>
  <a href="<?php echo e(admin_page_url($page.'?driver='.$row['driver_id'].'&currency='.$row['currency'])); ?>">Driver history</a>
</div></section>
<?php if ($row['status']==='pending' && $can('verify') || $row['status']==='verified' && cab_admin_can($db,$actor,'payments.driver-settlements.reverse')): ?>
<form method="post" class="adm-card" data-finance-review><div class="adm-card__body mod-stack"><?php billing_hidden(); billing_field('reason','Reason for rejection or reversal',$input,'textarea',$row['status']==='verified'); ?>
<?php if ($row['status']==='pending'): ?><button class="adm-btn adm-btn--primary" name="operation" value="verify">Verify</button>
<button class="adm-btn adm-btn--ghost" name="operation" value="reject">Reject</button>
<?php else: ?><button class="adm-btn adm-btn--ghost" name="operation" value="reverse">Reverse</button><?php endif; ?>
</div></form><?php endif; ?>
<?php else: ?>
<form method="get" class="adm-card"><div class="adm-card__body mod-form-grid mod-form-grid--3">
<?php billing_field('driver','Driver',['driver'=>$driver],'select',false,[''=>'All drivers']+array_column($options['drivers'],'name','id'));
billing_field('currency','Currency',['currency'=>$currency]);billing_field('from','From date',['from'=>$from],'date');billing_field('to','Through date',['to'=>$to],'date');
billing_field('booking_ref','Booking reference',['booking_ref'=>$bookingFilter]);
billing_field('transaction','History transaction',['transaction'=>$eventFilter],'select',false,
    [''=>'All','Advance'=>'Advance','Expense'=>'Expense','Deposit'=>'Deposit','Cash collection'=>'Cash collection',
     'Paid to driver'=>'Paid to driver','Paid to company'=>'Paid to company']);
billing_field('status','Status',['status'=>$status],'select',false,[''=>'All','pending'=>'Pending','verified'=>'Verified','rejected'=>'Rejected','reversed'=>'Reversed']); ?>
<div class="mod-filters__actions">
  <button class="adm-btn adm-btn--primary">Apply</button>
  <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url($page)); ?>">Clear</a>
</div></div></form>
<?php if ($balance): ?><section class="adm-card"><div class="adm-card__body mod-stack">
<h2 class="adm-card__title">Driver balance</h2>
<?php foreach (['Verified advances'=>$balance['advance'],'Customer cash'=>$balance['cash']['collected'],'Approved expenses'=>$balance['expenses'],
'Deposits'=>$balance['cash']['deposited'],'Paid to driver'=>$balance['paid'],'Paid to company'=>$balance['received'],
'Pending expenses'=>$balance['expenses_pending'],'Pending advances'=>$balance['advance_pending'],'Pending payments to driver'=>$balance['pending_paid'],'Pending payments to company'=>$balance['pending_received'],
'Opening balance'=>$history['opening'],'Period movement'=>$history['period'],'Closing balance'=>$history['closing'],'Current balance'=>$balance['balance'],
'Available to reimburse'=>max(0,-$balance['balance']-$balance['pending_paid']),
'Available to receive'=>max(0,$balance['balance']-$balance['pending_received']-$balance['cash']['pending'])] as $label=>$amount): ?>
<p><?php echo e($label.' · '.billing_amount($amount,$currency)); ?></p><?php endforeach; ?>
<p>Positive balance means the driver owes the company. Negative balance means the company owes the driver.</p>
<?php foreach ($history['rows'] as $event):
    if ($bookingFilter!=='' && stripos($event['booking_reference'] ?? '',$bookingFilter)===false
        || $eventFilter!=='' && $event['kind']!==$eventFilter || $status!=='' && $event['status']!==$status) {continue;}
    $source=['Advance'=>'driver-advances.php?id=','Cash collection'=>'payments.php?id=','Deposit'=>'cash-collections.php?id=',
        'Paid to driver'=>'driver-settlements.php?id=','Paid to company'=>'driver-settlements.php?id='][$event['kind']] ?? null; ?>
  <p><?php echo e(crm_local($event['occurred']).' · '.$event['kind'].' #'.$event['id'].' · '.$event['status'].' · '.billing_amount((int)$event['amount'],$currency)); ?>
  <?php if ($event['reference']): ?> · <?php echo e($event['reference']); ?><?php endif; ?>
  <?php if ($source): ?><a href="<?php echo e(admin_page_url($source.$event['id'])); ?>">Source record</a><?php endif; ?>
  <?php if ($event['booking_id']): ?><a href="<?php echo e(admin_page_url('trip-expenses.php?booking='.$event['booking_id'])); ?>"><?php echo e($event['booking_reference']); ?></a><?php endif; ?></p>
<?php endforeach; ?>
</div></section><?php endif; ?>
<section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Records</h2>
<?php if (empty($list['rows'])): ?><p>No matching records.</p><?php endif; ?>
<?php foreach ($list['rows'] as $item): ?><p><a href="<?php echo e(admin_page_url($page.'?id='.$item['id'])); ?>"><?php echo e($item['driver'].' · '.$item['currency'].' '.$item['amount'].' · '.ucfirst($item['status'])); ?></a></p><?php endforeach; ?>
<?php foreach (['Previous'=>$list['page']-1,'Next'=>$list['page']+1] as $label=>$number): if ($number<1 || $number>$list['pages']) {continue;} ?>
<a href="<?php echo e(admin_page_url($page.'?'.http_build_query(['page'=>$number,'driver'=>$driver,'currency'=>$currency,'from'=>$from,'to'=>$to,'status'=>$status,'booking_ref'=>$bookingFilter,'transaction'=>$eventFilter]))); ?>"><?php echo e($label); ?></a><?php endforeach; ?>
</div></section>
<?php if ($can('record')): ?>
<form method="post" enctype="multipart/form-data" class="adm-card" data-driver-finance data-balance-url="<?php echo $driverKind==='settlement' ? e(admin_page_url($page.'?available=1')) : ''; ?>"><div class="adm-card__body mod-stack">
<h2 class="adm-card__title"><?php echo $driverKind==='advance'?'Record driver advance':'Record settlement'; ?></h2>
<?php billing_hidden(); ?><input type="hidden" name="operation" value="record"><input type="hidden" name="request_key" value="<?php echo e($input['request_key']); ?>">
<div class="mod-form-grid mod-form-grid--3">
<?php billing_field('driver_id','Driver',$input,'select',true,[''=>'Select driver']+array_column($options['drivers'],'name','id'));
if ($driverKind==='advance'): ?>
<div class="adm-field"><label class="adm-label" for="driver-booking">Assigned booking (optional)</label><select class="adm-input" name="booking_id" id="driver-booking">
<option value="">General advance</option><?php foreach ($options['bookings'] as $booking): ?><option value="<?php echo (int)$booking['id']; ?>" data-driver="<?php echo (int)$booking['driver_id']; ?>" <?php echo (string)($input['booking_id'] ?? '')===(string)$booking['id']?'selected':''; ?>><?php echo e($booking['reference']); ?></option><?php endforeach; ?></select></div>
<?php billing_field('purpose','Purpose',$input,'text',true);
else: billing_field('direction','Direction',$input,'select',true,['to-driver'=>'Company pays driver','to-company'=>'Driver pays company']);endif;
billing_field('currency','Currency',$input,'text',true);billing_field('amount','Amount',$input,'number',true);
billing_field('date','Payment date',$input,'datetime-local',true);
billing_field('method','Payment method',$input,'select',true,['cash'=>'Cash','upi'=>'UPI','bank'=>'Bank transfer','other'=>'Other']);
billing_field('reference','Reference',$input);billing_field('remarks','Remarks',$input,'textarea'); ?>
<div class="adm-field mod-span-full">
  <label class="adm-label" for="driver-proof-upload">Supporting image</label>
  <div class="mod-upload-zone">
    <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
    <span class="mod-upload-zone__title">Upload payment proof or receipt (optional)</span>
    <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB</p>
    <input id="driver-proof-upload" type="file" name="proof" accept="image/jpeg,image/png,image/webp" data-image-preview="#driver-proof-preview">
    <span class="mod-upload-zone__selected" data-file-meta hidden></span>
    <div class="mod-upload-previews" id="driver-proof-preview"></div>
    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
  </div>
</div>
</div><p data-driver-available role="status" hidden></p><div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Submit for review</button></div></div></form>
<?php endif; endif; ?>
</div>
<?php require __DIR__.'/app-footer.php'; ?>
