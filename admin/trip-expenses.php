<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/trip-expenses.php';
require_once __DIR__.'/includes/b2/validation.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='bookings';
$active_submenu='all-bookings';
$staff=cab_require_admin('bookings.trip-expenses.view');
cab_require_admin('bookings.all-bookings.view');
$db=cab_pdo();
$actor=(int)$staff['id'];
$recordExpense=cab_admin_can($db,$actor,'bookings.trip-expenses.record');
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
        in_array($operation,['approved','rejected'],true) && $reviewExpense)) {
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
            trip_expense_review($db,$id,$expense,$operation,$actor);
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
    if (in_array($expense['treatment'],['direct','actual'],true)) {$types[$code]=$expense['name'].' · '.expense_treatments()[$expense['treatment']];}
}
$page_heading='Trip Expenses';
$breadcrumbs=['Bookings',$booking['reference'],$page_heading];
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/billing.js'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Trip Expenses</h1>
  <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$id)); ?>">Back to Booking</a>
</div>
<?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<?php if (!$rows): ?><p>No trip expenses have been recorded.</p><?php endif; ?>
<?php foreach ($rows as $row): ?><article class="adm-card"><div class="adm-card__body mod-stack">
  <div><strong><?php echo e($row['expense_label'].' · '.$estimate['currency'].' '.$row['amount']); ?></strong> <?php billing_status($row['status']); ?></div>
  <p><?php echo e(ucfirst($row['payer']).' paid · '.$row['remarks']); ?></p>
  <?php if ($row['receipt_file_id']): ?><a class="adm-btn adm-btn--soft" href="<?php echo e($path.'&proof='.$row['id']); ?>">Download Proof</a><?php endif; ?>
  <?php if ($reviewExpense && $row['status']==='pending' && $booking['status']==='ongoing'): ?>
    <form method="post" class="mod-form-actions"><?php billing_hidden(); ?><input type="hidden" name="expense" value="<?php echo (int)$row['id']; ?>">
      <button class="adm-btn adm-btn--primary" name="operation" value="approved">Approve Expense</button>
      <button class="adm-btn adm-btn--ghost" name="operation" value="rejected">Reject Expense</button>
    </form>
  <?php endif; ?>
</div></article><?php endforeach; ?>
<?php if ($recordExpense && $booking['status']==='ongoing' && count($types)>1): ?>
  <form method="post" enctype="multipart/form-data" class="adm-card" data-billing-transaction><div class="adm-card__body mod-stack">
    <?php billing_hidden(); ?><input type="hidden" name="operation" value="record">
    <input type="hidden" name="request_key" value="<?php echo e($input['request_key'] ?? bin2hex(random_bytes(32))); ?>">
    <div class="mod-form-grid mod-form-grid--3">
      <?php billing_field('code','Expense',$input,'select',true,$types);
      billing_field('amount','Amount in '.$estimate['currency'],$input,'number',true);
      billing_field('remarks','Remarks',$input,'textarea',true); ?>
      <label class="adm-field"><span class="adm-label">Receipt or proof</span><input class="adm-input" type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
    </div>
    <div><button class="adm-btn adm-btn--primary">Record Expense</button></div>
  </div></form>
<?php endif; ?></div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
