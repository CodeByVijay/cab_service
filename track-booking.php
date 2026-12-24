<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';

require_once __DIR__.'/app/data/payment-proofs.php';
require_once __DIR__.'/admin/includes/admin-config.php';

cab_guest_session();
$record=null;
$booking=null;
$error='';
$notice=$_SESSION['booking_payment_notice'] ?? '';
unset($_SESSION['booking_payment_notice']);
try {
    $bookingId=pricing_id($_GET['booking'] ?? null);
    $action=pricing_text($_POST['operation'] ?? null);
    $db=cab_pdo();
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('Reload the tracking form and try again.');
        }
        if ($action==='') {
            if (!cab_guest_allowed($db,'booking-tracking',25)) {
                http_response_code(429);
                throw new DomainException('Too many attempts. Please try again later.');
            }
            $record=booking_tracking($db,strtoupper(pricing_text($_POST['reference'] ?? null)),
                strtolower(pricing_text($_POST['tracking'] ?? null)));
            if (!$record) {
                http_response_code(404);
                throw new DomainException('The reference and tracking code could not be verified.');
            }
            session_regenerate_id(true);
            $bookingId=(int)$record['id'];
            booking_guest_grant($bookingId);
        } else {
            $booking=booking_guest_current($db,$bookingId);
            if (!$booking || !$bookingId) {http_response_code(403);throw new DomainException('Verify this booking before continuing.');}
            if (!cab_guest_allowed($db,'booking-payment',20)) {
                http_response_code(429);
                throw new DomainException('Too many requests. Try again later.');
            }
            if ($action==='submit-proof') {
                payment_proof_submit($db,$bookingId,$_POST,$_FILES['proof'] ?? null,null);
                $_SESSION['booking_payment_notice']='Your evidence was submitted for review.';
            } elseif ($action==='request-cancellation') {
                booking_request_cancellation($db,$bookingId,$_POST);
                $_SESSION['booking_payment_notice']='Your cancellation request was sent for review.';
            } else {
                http_response_code(400);throw new DomainException('Unknown booking action.');
            }
            header('Location: '.page_url('track-booking.php?booking='.$bookingId),true,303);
            exit;
        }
    }
    $booking=booking_guest_current($db,$bookingId);
    if (isset($_GET['document'])) {
        $document='pdf';
        $billingKind=pricing_text($_GET['document']);
        $id=pricing_id($_GET['id'] ?? null);
        if (!$booking || !$bookingId || !$id || !in_array($billingKind,['payment','refund','invoice','proof'],true)) {
            http_response_code(404);exit('Document unavailable.');
        }
        $row=$billingKind==='proof' ? payment_proof_row($db,$id) : billing_row($db,$billingKind,$id);
        if (!$row || (int)$row['booking_id']!==$bookingId
            || $billingKind==='payment' && ($row['status']!=='successful' || $row['reversed_at'])
            || $billingKind==='refund' && $row['status']!=='processed'
            || $billingKind==='invoice' && !$row['active_slot']
            || $billingKind==='proof' && $row['submitted_by']!==null) {
            http_response_code(404);exit('Document unavailable.');
        }
        if ($billingKind==='proof') {
            $file=payment_proof_file($db,$id);
            if (!$file) {http_response_code(404);exit('Document unavailable.');}
            payment_send_private_image($file,'payment-proof');
            exit;
        }
        require __DIR__.'/admin/includes/billing-document.php';
        exit;
    }
    if (!$record && $booking) {$record=booking_tracking_record($db,'',null,(int)$booking['id']);}
} catch (DomainException $failure) {
    if (http_response_code()<400) {http_response_code(422);}
    $error=$failure->getMessage();
} catch (PDOException $failure) {
    $collision=in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true);
    http_response_code($collision ? 409 : 503);
    $error=$collision ? 'The booking was updated. Check the latest status before resubmitting.' : 'Tracking is temporarily unavailable.';
} catch (Throwable $failure) {
    http_response_code(503);
    $error='Tracking is temporarily unavailable.';
}
$page_title='Track Booking — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<section class="page-hero text-white py-10"><div class="site-shell relative z-10">
  <h1 class="text-3xl font-extrabold">Track Your Booking</h1>
  <p class="mt-2 text-sm text-white/85">Check your booking status, trip updates and available documents.</p>
</div></section>
<main class="site-shell py-8"><div class="max-w-2xl mx-auto space-y-4">
  <form method="post" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <?php if ($error): ?><p class="text-red-700 text-sm" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <label class="field-label">Booking Reference <span aria-hidden="true">*</span>
      <input class="form-input" name="reference" maxlength="27" placeholder="e.g. VC-2026-00452" autocomplete="off" required>
      <span class="block text-xs text-slate-500 mt-1">Available in your booking confirmation message.</span>
    </label>
    <label class="field-label">Private Tracking Code <span aria-hidden="true">*</span>
      <input class="form-input" name="tracking" type="password" maxlength="48" placeholder="Enter your tracking code" autocomplete="off" required>
      <span class="block text-xs text-slate-500 mt-1">Simplified mobile number + reference lookup and direct tracking links are pending backend activation (E4).</span>
    </label>
    <div class="flex flex-wrap items-center gap-3">
      <button class="btn-accent" type="submit">Track Booking</button>
      <a class="text-sm underline text-slate-600" href="<?php echo e(page_url('contact.php')); ?>">Can't find your booking? Contact Support</a>
    </div>
  </form>
  <?php if ($record): include __DIR__.'/includes/public-booking-details.php'; endif; ?>
  <?php if ($booking): include __DIR__.'/includes/booking-payments.php'; endif; ?>
</div></main>
<?php include __DIR__.'/includes/footer.php'; ?>
