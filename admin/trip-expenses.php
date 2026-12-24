<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/trip-expenses.php';
require_once __DIR__.'/includes/masters/validation.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='bookings';
$active_submenu='all-bookings';
$staff=cab_require_admin('bookings.trip-expenses.view');
cab_require_admin('bookings.all-bookings.view');
$db=cab_pdo();
$actor=(int)$staff['id'];
$recordExpense=cab_admin_can($db,$actor,'bookings.trip-expenses.record');
$vendorApprove=cab_admin_can($db,$actor,'vendors.trips.approve');
$vendorReverse=cab_admin_can($db,$actor,'vendors.settlements.reverse');
$reverseExpense=cab_admin_can($db,$actor,'payments.driver-settlements.reverse');
$reviewExpense=cab_admin_can($db,$actor,'bookings.trip-expenses.approve');
try {
    $id=pricing_id($_GET['booking'] ?? null);
    $proof=pricing_id($_GET['proof'] ?? null);
} catch (DomainException $failure) {http_response_code(400);exit('Invalid trip or receipt.');}
$booking=$id ? booking_detail($db,$id) : null;
if (!$booking) {http_response_code(404);exit('Booking not found.');}
$rows=array_column(trip_expense_rows($db,$id),null,'id');
if ($proof) {
    $file=isset($rows[$proof]) ? trip_expense_proof($db,$proof) : null;
    if (!$file) {http_response_code(404);exit('Receipt not found.');}
    cab_private_headers();
    header('Content-Type: '.$file['mime_type']);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Disposition: attachment; filename="trip-expense-'.$proof.'"');
    echo $file['file_data'];
    exit;
}
$path=admin_page_url('trip-expenses.php?booking='.$id);
$input=[];
$error='';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    $input=array_filter($_POST,'is_string');
    $operation=$input['operation'] ?? '';
    if (!cab_csrf_valid($_POST['csrf'] ?? null) || !($operation==='record' && $recordExpense ||
        in_array($operation,['approved','rejected'],true) && ($reviewExpense || $vendorApprove) || $operation==='reversed' && ($reverseExpense || $vendorReverse))) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        if ($operation==='record') {
            $upload=$_FILES['receipt'] ?? null;
            $file=$upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE ? b2_read_upload($upload,true) : null;
            trip_expense_record($db,$id,$input,$file,$actor);
        } else {
            $expense=pricing_id($input['expense'] ?? null);
            if (!$expense) {throw new DomainException('Select an expense.');}
            trip_expense_review($db,$id,$expense,$operation,$actor,$input);
        }
        header('Location: '.$path,true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error=$failure->getMessage();
    }
}
$estimate=json_decode(booking_snapshot_latest($db,$id)['breakdown'],true,512,JSON_THROW_ON_ERROR);
$types=[''=>'Select an expense'];
foreach ($estimate['expense_responsibility'] ?? [] as $code=>$expense) {
    if (in_array($expense['treatment'],['direct','actual','included','fixed'],true)) {$types[$code]=$expense['name'].' · '.expense_treatments()[$expense['treatment']];}
}
$page_heading='Trip Expenses';
$breadcrumbs=['Bookings',$booking['reference'],$page_heading];
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/billing.js','assets/js/driver-finance.js'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Trip Expenses</h1>
  <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$id)); ?>">Back to Booking</a>
</div>
<?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<?php if (!$rows): ?><p>No trip expenses have been recorded.</p><?php endif; ?>
<?php foreach ($rows as $row): ?><article class="adm-card"><div class="adm-card__body mod-stack">
  <div><strong><?php echo e($row['expense_label'].' · '.$estimate['currency'].' '.$row['amount']); ?></strong> <?php billing_status($row['reversed_at'] ? 'reversed' : ($row['status']==='approved' && $row['approved_amount']!==null && billing_minor($row['approved_amount'])<billing_minor($row['amount']) ? 'partially approved' : $row['status'])); ?></div>
  <p><?php echo e(ucfirst($row['funding'] ?? $row['payer']).' paid · '.$row['remarks']); ?></p>
  <?php if ($row['approved_amount']!==null): ?><p>Approved <?php echo e($estimate['currency'].' '.$row['approved_amount']); ?></p><?php endif; ?>
  <?php if ($row['review_reason']): ?><p><?php echo e($row['review_reason']); ?></p><?php endif; ?>
  <?php if ($row['reversal_reason']): ?><p><?php echo e($row['reversal_reason']); ?></p><?php endif; ?>
  <?php if ($row['receipt_file_id']): ?><a class="adm-btn adm-btn--soft" href="<?php echo e($path.'&proof='.$row['id']); ?>">Download Proof</a><?php endif; ?>
  <?php if (($row['vendor_agreement_id'] ? $vendorApprove : $reviewExpense) && $row['status']==='pending' && $booking['status']==='ongoing'): ?>
    <form method="post" class="mod-stack" data-expense-review="<?php echo (int)billing_minor($row['amount']); ?>"><?php billing_hidden(); ?><input type="hidden" name="expense" value="<?php echo (int)$row['id']; ?>">
      <?php billing_field('approved_amount','Approved amount (blank means full)',[],'number');
      billing_field('review_reason','Reason for partial approval or rejection',[],'textarea'); ?>
      <button class="adm-btn adm-btn--primary" name="operation" value="approved">Approve Expense</button>
      <button class="adm-btn adm-btn--ghost" name="operation" value="rejected">Reject Expense</button>
    </form>
  <?php endif; ?>
  <?php if ((($row['vendor_agreement_id'] && $vendorReverse) || ($row['driver_id'] && $reverseExpense)) && $row['status']==='approved' && !$row['reversed_at']): ?>
    <form method="post" class="mod-stack"><?php billing_hidden(); ?>
      <input type="hidden" name="expense" value="<?php echo (int)$row['id']; ?>">
      <label class="adm-field"><span class="adm-label">Reversal reason <span class="mod-req">*</span></span><textarea class="mod-textarea" name="review_reason" placeholder="Enter reason for reversing this expense" required maxlength="400"></textarea></label>
      <button class="adm-btn adm-btn--ghost" name="operation" value="reversed">Reverse Driver Expense</button>
    </form>
  <?php endif; ?>
</div></article><?php endforeach; ?>
<?php if ($recordExpense && $booking['status']==='ongoing' && count($types)>1): ?>
  <form method="post" enctype="multipart/form-data" class="adm-card" data-billing-transaction data-expense-funding="<?php echo e(json_encode(array_map(static function ($expense) {return $expense['treatment'];},$estimate['expense_responsibility'] ?? []))); ?>"><div class="adm-card__body mod-stack">
    <?php billing_hidden(); ?><input type="hidden" name="operation" value="record">
    <input type="hidden" name="request_key" value="<?php echo e($input['request_key'] ?? bin2hex(random_bytes(32))); ?>">
    <div class="mod-form-grid mod-form-grid--3">
      <?php billing_field('code','Expense',$input,'select',true,$types);
      billing_field('amount','Amount in '.$estimate['currency'],$input,'number',true);
      billing_field('funding','Paid by',$input,'select',true,['company'=>'Company','driver'=>'Driver','advance'=>'Company advance','vendor'=>'Vendor','customer'=>'Customer']);
      require_once __DIR__.'/../app/data/vendor-finance.php';
      $agreements=vendor_booking_agreements($db,$id);
      billing_field('vendor_agreement_id','Vendor trip agreement',$input,'select',false,[''=>'Select agreement']+$agreements);
      $drivers=trip_assignment_history($db,$id);
      billing_field('driver_id','Assigned driver when driver-paid',$input,'select',false,
          [''=>'Select driver']+array_column($drivers,'driver','driver_id'));
      billing_field('expense_at','Expense date',$input,'datetime-local');
      billing_field('remarks','Remarks',$input,'textarea',true,[],'Enter expense remarks'); ?>
      <div class="adm-field mod-span-full">
        <label class="adm-label" for="expense-receipt-upload">Receipt or proof</label>
        <div class="mod-upload-zone">
          <span class="mod-upload-zone__icon" aria-hidden="true"><i data-lucide="file-text"></i></span>
          <span class="mod-upload-zone__title">Upload expense receipt or proof (optional)</span>
          <p class="mod-upload-zone__meta">Supported formats: JPEG, PNG, WebP, or PDF · Max size: 2 MB</p>
          <input id="expense-receipt-upload" type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" data-image-preview="#expense-receipt-preview">
          <span class="mod-upload-zone__selected" data-file-meta hidden></span>
          <div class="mod-upload-previews" id="expense-receipt-preview"></div>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm mod-upload-zone__clear" data-file-clear hidden>Remove selection</button>
        </div>
      </div>
    </div>
    <div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Record Expense</button></div>
  </div></form>
<?php endif; ?></div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
