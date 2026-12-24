<?php
require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/cash-collections.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='payments';
$active_submenu='cash-collections';
$page_heading='Cash Collections & Settlements';
$breadcrumbs=['Payments & Billing',$page_heading];
$staff=cab_require_admin('payments.cash-collections.view');
$actor=(int)$staff['id'];
$db=cab_pdo();
$can=static function(string $verb) use ($db,$actor): bool {return cab_admin_can($db,$actor,'payments.cash-collections.'.$verb);};
$options=cash_options($db);
$error='';
$input=[];
try {
    $id=pricing_id($_GET['id'] ?? null);
    $row=$id ? cash_deposit_row($db,$id) : null;
    if ($id && !$row) {http_response_code(404);exit('Deposit not found.');}
    if (isset($_GET['proof'])) {
        if (!$row || !$row['proof_path']) {http_response_code(404);exit('Proof not found.');}
        payment_send_private_image($row,'cash-deposit-proof');
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Form expired.');}
        $input=array_filter($_POST,'is_string');
        $action=pricing_text($input['operation'] ?? null);
        if (($action==='record')!==($id===null)) {http_response_code(403);exit('Access denied.');}
        $id=cash_deposit($db,$id,$action,$input,$actor,$_FILES['proof'] ?? null);
        header('Location: '.admin_page_url('cash-collections.php?id='.$id),true,303);exit;
    }
} catch (DomainException $failure) {
    http_response_code(422);$error=$failure->getMessage();
} catch (PDOException $failure) {
    if (!in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {cab_auth_unavailable();}
    http_response_code(409);$error='This deposit reference or request is already recorded, or a concurrent update occurred.';
}
$filters=array_intersect_key(array_filter($_GET,'is_string'),array_flip(['from','to','booking','status','deposit_status','type','collector','deposit_page']));
try {$list=cash_overview($db,$filters,max(1,(int)($_GET['page'] ?? 1)));}
catch (DomainException $failure) {http_response_code(422);$error=$failure->getMessage();$filters=[];$list=cash_overview($db,[],1);}
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/billing.js','assets/js/cash-collections.js'];
$input+=['request_key'=>bin2hex(random_bytes(32)),'deposited_at'=>crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i'),
    'received_by'=>(string)$actor,'collector_type'=>'staff'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
    <?php if (cab_admin_can($db,$actor,'payments.payment-transactions.record') && cab_admin_can($db,$actor,'payments.payment-transactions.cash-record')): ?>
      <a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('payments.php?action=add')); ?>">Record Cash Collection</a>
    <?php endif; ?>
  </div>
  <?php if ($error): ?><p class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></p><?php endif; ?>
  <?php if ($row): ?>
  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Deposit #<?php echo (int)$id; ?> <?php billing_status($row['status']); ?></h2>
    <dl class="mod-form-grid mod-form-grid--3">
      <?php foreach (['Collector'=>$row['staff_name'] ?? $row['driver_name'],'Amount'=>$row['currency'].' '.$row['amount'],
        'Method'=>ucfirst($row['method']),'Reference'=>$row['reference'],'Deposited'=>crm_local($row['deposited_at']),
        'Received by'=>$row['recipient'],'Recorded by'=>$row['recorder'],'Verified by'=>$row['verifier'],
        'Decision reason'=>$row['decision_reason'],'Reversal reason'=>$row['reversal_reason'],'Remarks'=>$row['remarks']] as $label=>$value):
        if ($value===null || $value==='') {continue;} ?><div><dt class="adm-label"><?php echo e($label); ?></dt><dd><?php echo e($value); ?></dd></div><?php endforeach; ?>
    </dl>
    <?php if ($row['proof_path']): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('cash-collections.php?id='.$id.'&proof=1')); ?>">Download proof</a><?php endif; ?>
    <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('cash-collections.php')); ?>">All collections</a>
  </div></section>
  <?php if (($row['status']==='pending' && $can('deposit-verify')) || ($row['status']==='verified' && $can('reverse'))): ?>
    <form method="post" class="adm-card"><div class="adm-card__body mod-stack">
      <?php billing_hidden(); billing_field('reason','Reason for rejection or reversal',$input,'textarea'); ?>
      <div class="mod-form-actions">
      <?php if ($row['status']==='pending'): ?>
        <button class="adm-btn adm-btn--primary" name="operation" value="verify">Verify Deposit</button>
        <button class="adm-btn adm-btn--ghost" name="operation" value="reject">Reject Deposit</button>
      <?php else: ?><button class="adm-btn adm-btn--ghost" name="operation" value="reverse">Reverse Deposit</button><?php endif; ?>
      </div>
    </div></form>
  <?php endif; ?>
  <?php else: ?>
  <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Collector cash totals</h2>
    <?php if (!$list['totals']): ?><p>No verified cash collections.</p><?php endif; ?>
    <?php foreach ($list['totals'] as $total): ?><div class="mod-form-grid mod-form-grid--3">
      <?php foreach (['Verified collected'=>(int)$total['collected'],'Verified deposited'=>(int)$total['deposited'],
        'Outstanding'=>(int)$total['collected']-(int)$total['deposited'],'Pending deposits'=>(int)$total['pending'],'Pending collections'=>(int)$total['pending_collections']] as $label=>$amount): ?>
        <div><span class="adm-label"><?php echo e($label); ?></span><p><?php echo e(billing_amount($amount,$total['currency'])); ?></p></div>
      <?php endforeach; ?></div><?php endforeach; ?>
    <p>Totals include all collectors and dates.</p>
    <?php foreach ($list['collectors'] as $collector): ?>
      <p><?php echo e($collector['name'].' · '.ucfirst($collector['type']).' · Collected '.
        billing_amount((int)$collector['collected'],$collector['currency']).' · Deposited '.
        billing_amount((int)$collector['deposited'],$collector['currency']).' · Outstanding '.
        billing_amount((int)$collector['collected']-(int)$collector['deposited'],$collector['currency']).' · Pending '.
        billing_amount((int)$collector['pending'],$collector['currency'])); ?></p>
    <?php endforeach; ?>
  </div></section>
  <form method="get" class="adm-card" data-cash-filter><div class="adm-card__body mod-form-grid mod-form-grid--3">
    <?php billing_field('from','From date',$filters,'date'); billing_field('to','Through date',$filters,'date');
      billing_field('booking','Booking reference',$filters);
      billing_field('type','Collector type',$filters,'select',false,[''=>'All collectors','staff'=>'Staff / admin','driver'=>'Driver']);
      $filterChoices=[''=>'All collectors'];
      if (($filters['type'] ?? '')==='staff') {$filterChoices+=array_column($options['staff'],'name','id');}
      if (($filters['type'] ?? '')==='driver') {$filterChoices+=array_column($options['driver'],'name','id');}
      billing_field('collector','Collector',$filters,'select',false,$filterChoices);
      billing_field('status','Collection status',$filters,'select',false,[''=>'All','pending'=>'Pending','successful'=>'Verified','failed'=>'Rejected','cancelled'=>'Cancelled']);
      billing_field('deposit_status','Deposit status',$filters,'select',false,[''=>'All','pending'=>'Pending','verified'=>'Verified','rejected'=>'Rejected','reversed'=>'Reversed']); ?>
    <div class="mod-filters__actions">
      <button class="adm-btn adm-btn--primary">Apply Filters</button>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('cash-collections.php')); ?>">Clear</a>
    </div>
  </div></form>
  <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Cash collections</h2>
    <?php if (!$list['collections']): ?><p>No matching collections.</p><?php endif; ?>
    <?php foreach ($list['collections'] as $item): ?><article class="mod-form-grid mod-form-grid--3">
      <div><?php echo e($item['reference'].' · '.$item['customer_name']); ?><br><?php echo e($item['collector'] ?? 'Collector not recorded'); ?></div>
      <div><?php echo e($item['currency'].' '.$item['amount'].' · '.crm_local($item['paid_at'])); ?></div>
      <div><?php billing_status($item['reversed_at']?'reversed':$item['status']); ?>
        <?php if (cab_admin_can($db,$actor,'payments.payment-transactions.view')): ?><a href="<?php echo e(admin_page_url('payments.php?id='.$item['id'])); ?>">Payment and receipt</a><?php endif; ?></div>
    </article><?php endforeach; ?>
    <div class="mod-form-actions"><?php foreach (['Previous'=>$list['page']-1,'Next'=>$list['page']+1] as $label=>$page):
      if ($page<1 || $page>$list['pages']) {continue;} ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('cash-collections.php?'.http_build_query(array_merge($filters,['page'=>$page])))); ?>"><?php echo e($label); ?></a><?php endforeach; ?></div>
  </div></section>
  <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Deposits</h2>
    <?php if (!$list['deposits']): ?><p>No matching deposits.</p><?php endif; ?>
    <?php foreach ($list['deposits'] as $item): ?><article class="mod-form-grid mod-form-grid--3">
      <a href="<?php echo e(admin_page_url('cash-collections.php?id='.$item['id'])); ?>"><?php echo e(($item['collector'] ?? '').' · '.$item['currency'].' '.$item['amount']); ?></a>
      <span><?php echo e(ucfirst($item['method']).' · '.crm_local($item['deposited_at'])); ?></span><span><?php billing_status($item['status']); ?></span>
    </article><?php endforeach; ?>
    <div class="mod-form-actions"><?php foreach (['Previous'=>$list['depositPage']-1,'Next'=>$list['depositPage']+1] as $label=>$page):
      if ($page<1 || $page>$list['depositPages']) {continue;} ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('cash-collections.php?'.http_build_query(array_merge($filters,['deposit_page'=>$page])))); ?>"><?php echo e($label); ?></a><?php endforeach; ?></div>
  </div></section>
  <?php if ($can('deposit')): ?>
  <form method="post" enctype="multipart/form-data" class="adm-card" data-cash-deposit><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Record deposit</h2><?php billing_hidden(); ?>
    <input type="hidden" name="operation" value="record"><input type="hidden" name="request_key" value="<?php echo e($input['request_key']); ?>">
    <div class="mod-form-grid mod-form-grid--3">
      <?php billing_field('collector_type','Collector type',$input,'select',true,['staff'=>'Staff / admin','driver'=>'Driver']); ?>
      <div data-cash-collector="staff"><?php billing_field('collector_staff','Staff collector',$input,'select',false,[''=>'Select staff']+array_column($options['staff'],'name','id')); ?></div>
      <div data-cash-collector="driver"><?php billing_field('collector_driver','Driver collector',$input,'select',false,[''=>'Select driver']+array_column($options['driver'],'name','id')); ?></div>
      <?php billing_field('currency','Currency',$input,'select',true,[''=>'Select currency']+array_combine($options['currencies'],$options['currencies']));
        billing_field('amount','Deposit amount',$input,'number',true);
        billing_field('method','Deposit method',$input,'select',true,['handover'=>'Cash handover','bank'=>'Bank deposit']);
        billing_field('reference','Deposit reference',$input);
        billing_field('deposited_at','Deposit date and time',$input,'datetime-local',true);
        billing_field('received_by','Received by',$input,'select',true,[''=>'Select staff']+array_column($options['staff'],'name','id'));
        billing_field('remarks','Remarks',$input,'textarea'); ?>
      <div class="adm-field mod-span-full">
        <label class="adm-label" for="cash-proof-upload">Supporting image</label>
        <div class="mod-upload-zone">
          <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
          <span class="mod-upload-zone__title">Upload deposit slip or receipt (optional)</span>
          <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB</p>
          <input id="cash-proof-upload" type="file" name="proof" accept="image/jpeg,image/png,image/webp" data-image-preview="#cash-proof-preview">
          <span class="mod-upload-zone__selected" data-file-meta hidden></span>
          <div class="mod-upload-previews" id="cash-proof-preview"></div>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
        </div>
      </div>
    </div>
    <div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Submit Deposit</button></div>
  </div></form>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
