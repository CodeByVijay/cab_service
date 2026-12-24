<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/payment-proofs.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='payments';
$active_submenu='payment-proofs';
$page_heading='Payment Proofs';
$breadcrumbs=['Payments & Billing',$page_heading];
$staff=cab_require_admin('payments.payment-proofs.view');
$actor=(int)$staff['id'];
$db=cab_pdo();
$canSubmit=cab_admin_can($db,$actor,'payments.payment-proofs.submit');
$canVerify=cab_admin_can($db,$actor,'payments.payment-proofs.verify');
$canReject=cab_admin_can($db,$actor,'payments.payment-proofs.reject');
$canExcess=cab_admin_can($db,$actor,'payments.payment-transactions.excess');
$error='';
try {
    $id=pricing_id($_GET['id'] ?? null);
    $bookingId=pricing_id($_GET['booking'] ?? null);
    $row=$id ? payment_proof_row($db,$id) : null;
    if ($id && !$row) {http_response_code(404);exit('Proof unavailable.');}
    if (($_GET['document'] ?? '')==='proof') {
        $file=$row ? payment_proof_file($db,$id) : null;
        if (!$file) {http_response_code(404);exit('Proof file unavailable.');}
        payment_send_private_image($file,'payment-proof');
        exit;
    }
    $settings=company_settings($db,'payments');
    $methods=payment_proof_methods($settings,false);
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Access denied.');}
        $operation=pricing_text($_POST['operation'] ?? null);
        if ($operation==='submit' && !$row && $bookingId && $canSubmit) {
            $id=payment_proof_submit($db,$bookingId,$_POST,$_FILES['proof'] ?? null,$actor);
        } elseif ($row && (($operation==='approve' && $canVerify) || (in_array($operation,['reject','correct'],true) && $canReject))) {
            $decision=$_POST;
            if ($operation!=='approve') {$decision['reason']=$_POST['reject_reason'] ?? null;}
            $id=payment_proof_resolve($db,$id,$operation,$decision,$actor);
        } else {
            http_response_code(403);exit('Access denied.');
        }
        header('Location: '.admin_page_url('payment-proofs.php?id='.$id),true,303);
        exit;
    }
} catch (DomainException $failure) {
    http_response_code(422);
    $error=$failure->getMessage();
} catch (PDOException $failure) {
    if (!in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {cab_auth_unavailable();}
    http_response_code(409);
    $error='A duplicate or concurrent update affected this proof. Review the latest status before retrying.';
}
$filters=array_intersect_key(array_filter($_GET,'is_string'),array_flip(['query','method','date','status','min','max']));
$list=['rows'=>[],'page'=>1,'pages'=>1];
if (empty($row)) {
    try {
        $list=payment_proof_list($db,$filters,(int)pricing_text($_GET['page'] ?? null),$bookingId ?? null);
    } catch (DomainException $failure) {
        http_response_code(422);
        $error=$failure->getMessage();
    }
}
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/billing.js'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
    <?php if (!empty($row)): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php?booking='.$row['booking_id'])); ?>">Booking proofs</a><?php endif; ?>
  </div>
  <?php if ($error): ?><p class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></p><?php endif; ?>
  <?php if (!empty($row)): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <?php billing_status($row['status']); ?>
      <dl class="mod-form-grid mod-form-grid--3">
        <?php foreach (['Booking'=>$row['booking_reference'],'Customer'=>$row['customer_name'],
            'Submitted amount'=>$row['currency'].' '.$row['amount'],'Method'=>billing_methods()[$row['method']] ?? $row['method'],
            'Purpose'=>ucfirst($row['purpose']),'Submitted reference'=>$row['reference'],'Reported payment date'=>crm_local($row['paid_at']),
            'Payer'=>$row['payer'],'Third-party payer details'=>$row['third_party'],'Remarks'=>$row['remarks'],
            'Submitted by'=>$row['recorder'] ?? 'Customer','Submitted at'=>crm_local($row['submitted_at']),
            'Reviewed by'=>$row['reviewer'],'Reviewed at'=>$row['resolved_at'] ? crm_local($row['resolved_at']) : null,
            'Decision remarks'=>$row['decision_reason'],'Verified amount'=>$row['verified_amount'],'Verified reference'=>$row['verified_reference'],
            'Bank credit or clearance date'=>$row['credited_at'] ? crm_local($row['credited_at']) : null] as $label=>$value):
            if ($value===null || $value==='') {continue;} ?>
          <div><dt class="adm-label"><?php echo e($label); ?></dt><dd><?php echo e($value); ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php $destination=json_decode($row['destination'] ?? '{}',true,512,JSON_THROW_ON_ERROR); ?>
      <?php if (!empty($destination['account']) || !empty($destination['id'])): ?>
        <p><?php echo e('Payment destination · '.($destination['holder'] ?? '').' · '.($destination['account'] ?? $destination['id'])); ?></p>
      <?php endif; ?>
      <?php if ($row['reference'] && !$row['payment_id'] && billing_reference_used($db,$row['method'],$row['reference'])): ?>
        <p class="adm-alert adm-alert--warning">This reference is already associated with a verified payment.</p>
      <?php endif; ?>
      <?php if ($row['proof_mime']): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php?id='.$id.'&document=proof')); ?>">Download private proof</a><?php endif; ?>
      <?php if ($row['payment_id'] && cab_admin_can($db,$actor,'payments.payment-transactions.view')): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payments.php?id='.$row['payment_id'])); ?>">View payment</a><?php endif; ?>
    </div></section>
    <?php if ($row['status']==='pending' && $canVerify): ?>
    <form class="adm-card" method="post"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title">Verify receipt</h2>
      <p>Check the credited funds or cleared cheque before approving.</p>
      <?php billing_hidden(); ?>
      <input type="hidden" name="operation" value="approve">
      <div class="mod-form-grid mod-form-grid--3"><?php
          billing_field('amount','Verified amount',['amount'=>$row['amount']],'number',true);
          billing_field('reference','Verified reference',['reference'=>$row['reference']]);
          billing_field('credit_at','Credit or clearance date',['credit_at'=>$row['method']==='cheque' ? '' : crm_local($row['paid_at'],'Y-m-d\TH:i')],'datetime-local',true);
          billing_field('reason','Verification remarks',$input ?? [],'textarea');
      ?></div>
      <?php if ($canExcess): ?><label class="adm-checkbox-label"><input type="checkbox" name="excess" value="1"> Record verified excess with the reason above</label><?php endif; ?>
      <button class="adm-btn adm-btn--primary">Verify and post payment</button>
    </div></form>
    <?php endif; ?>
    <?php if ($row['status']==='pending' && $canReject): ?>
    <form class="adm-card" method="post"><div class="adm-card__body mod-stack">
      <?php billing_hidden(); billing_field('reject_reason','Reason shown to customer',[],'textarea',true); ?>
      <div class="mod-form-actions">
        <button class="adm-btn adm-btn--ghost" name="operation" value="correct">Request corrected proof</button>
        <button class="adm-btn adm-btn--ghost" name="operation" value="reject">Reject proof</button>
      </div>
    </div></form>
    <?php endif; ?>
  <?php else: ?>
    <form method="get" class="adm-card"><div class="adm-card__body mod-form-grid mod-form-grid--3">
      <?php if (!empty($bookingId)): ?><input type="hidden" name="booking" value="<?php echo (int)$bookingId; ?>"><?php endif; ?>
      <?php billing_field('query','Booking, customer or reference',$filters);
      billing_field('method','Payment method',$filters,'select',false,[''=>'All methods']+billing_methods());
      billing_field('status','Review status',$filters,'select',false,[''=>'All statuses','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','correction'=>'Correction requested']);
      billing_field('date','Submission date',$filters,'date'); billing_field('min','Minimum amount',$filters,'number'); billing_field('max','Maximum amount',$filters,'number'); ?>
      <div class="mod-filters__actions">
        <button class="adm-btn adm-btn--primary">Filter</button>
        <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php'.(!empty($bookingId) ? '?booking='.(int)$bookingId : ''))); ?>">Clear</a>
      </div>
    </div></form>
    <?php if (!$list['rows']): ?>
      <div class="adm-card mod-empty">
        <span class="mod-empty__icon" aria-hidden="true"><i data-lucide="inbox"></i></span>
        <strong>No payment proofs match</strong>
        <p class="mod-empty__hint">Try adjusting or clearing your filter criteria.</p>
      </div>
    <?php else: ?>
      <div class="adm-card adm-table-wrap mod-desktop-view">
        <table class="adm-table">
          <thead><tr><th>Booking</th><th>Customer</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
          <tbody><?php foreach ($list['rows'] as $proof): ?><tr>
            <td><a class="adm-table-link" href="<?php echo e(admin_page_url('payment-proofs.php?id='.$proof['id'])); ?>"><?php echo e($proof['booking_reference']); ?></a></td>
            <td><?php echo e($proof['customer_name']); ?></td>
            <td><?php echo e($proof['currency'].' '.$proof['amount']); ?></td>
            <td><?php echo e(billing_methods()[$proof['method']] ?? $proof['method']); ?></td>
            <td><?php echo e($proof['reference'] ?: '—'); ?></td>
            <td><?php billing_status($proof['status']); ?></td>
            <td><?php echo e(crm_local($proof['submitted_at'])); ?></td>
            <td><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('payment-proofs.php?id='.$proof['id'])); ?>">View</a></td>
          </tr><?php endforeach; ?></tbody>
        </table>
      </div>
      <div class="mod-mobile-view mod-stack"><?php foreach ($list['rows'] as $proof): ?>
        <article class="adm-card"><div class="adm-card__body mod-stack">
          <strong><?php echo e($proof['booking_reference'].' · '.$proof['customer_name']); ?></strong>
          <p><?php echo e($proof['currency'].' '.$proof['amount'].' · '.(billing_methods()[$proof['method']] ?? $proof['method']).($proof['reference']?' · '.$proof['reference']:'')); ?></p>
          <p><?php billing_status($proof['status']); ?> <?php echo e(crm_local($proof['submitted_at'])); ?></p>
          <div><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('payment-proofs.php?id='.$proof['id'])); ?>">View</a></div>
        </div></article>
      <?php endforeach; ?></div>
    <?php endif; ?>
    <nav class="mod-form-actions" aria-label="Payment proof pages">
      <?php foreach (['Previous'=>$list['page']-1,'Next'=>$list['page']+1] as $label=>$page):
        if ($page<1 || $page>$list['pages']) {continue;}
        $link=$filters+['page'=>$page,'booking'=>$bookingId ?? null]; ?>
        <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php?'.http_build_query($link))); ?>"><?php echo e($label); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if (!empty($bookingId) && $canSubmit && !empty($methods) && ($booking=booking_detail($db,$bookingId))):
        $requirements=[];
        foreach ($methods as $code=>$label) {
            $destination=payment_proof_destination($settings,$code);
            $requirements[$code]=array_intersect_key($destination,array_flip(['reference_required','screenshot_required']));
        } ?>
    <form method="post" enctype="multipart/form-data" class="adm-card" data-proof-requirements="<?php echo e(json_encode($requirements,JSON_THROW_ON_ERROR)); ?>"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title">Record offline proof for <?php echo e($booking['reference']); ?></h2>
      <?php billing_hidden(); ?>
      <input type="hidden" name="operation" value="submit">
      <input type="hidden" name="request_key" value="<?php echo e(bin2hex(random_bytes(32))); ?>">
      <div class="mod-form-grid mod-form-grid--3"><?php
          billing_field('method','Payment method',[],'select',true,$methods);
          billing_field('purpose','Purpose',['purpose'=>'partial'],'select',true,['advance'=>'Advance','partial'=>'Partial','full'=>'Full','final'=>'Final balance']);
          billing_field('amount','Reported amount',[],'number',true);
          billing_field('paid_at','Reported payment date',[],'datetime-local',true);
          billing_field('reference','Transaction, UTR or cheque reference');
          billing_field('payer','Payer name',[],'text',true);
          billing_field('third_party','Third-party payer details');
          billing_field('remarks','Offline evidence notes',[],'textarea');
      ?><div class="adm-field mod-span-full">
        <label class="adm-label" for="proof-image-upload">Supporting image<span data-required-mark aria-hidden="true" hidden> <span class="mod-req">*</span></span></label>
        <div class="mod-upload-zone">
          <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="image-plus"></i></span>
          <span class="mod-upload-zone__title">Upload payment screenshot or receipt</span>
          <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP · Max size: 2 MB</p>
          <input id="proof-image-upload" type="file" name="proof" accept="image/jpeg,image/png,image/webp" data-image-preview="#proof-image-preview">
          <span class="mod-upload-zone__selected" data-file-meta hidden></span>
          <div class="mod-upload-previews" id="proof-image-preview"></div>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
        </div>
      </div></div>
      <div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Submit for verification</button></div>
    </div></form>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
