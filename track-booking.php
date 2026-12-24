<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';
require_once __DIR__ . '/app/data/payment-proofs.php';
require_once __DIR__ . '/app/data/invoices.php';
require_once __DIR__ . '/app/data/quotations.php';
require_once __DIR__ . '/admin/includes/admin-config.php';

cab_guest_session();
$record = null;
$basicRecord = null;
$booking = null;
$accessMode = null;
$error = '';
$notice = $_SESSION['booking_payment_notice'] ?? '';
unset($_SESSION['booking_payment_notice']);
$trackingSettings = ['mobile_reference_enabled' => true, 'direct_link_enabled' => true, 'mobile_otp_enabled' => false];

try {
    $bookingId = pricing_id($_GET['booking'] ?? null);
    $action = pricing_text($_POST['operation'] ?? null);
    $db = cab_pdo();
    $trackingSettings = booking_tracking_settings($db);

    // Exchange secure direct tracking link token for a restricted booking-specific session and strip token from URL.
    if (isset($_GET['token']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        if (empty($trackingSettings['direct_link_enabled'])) {
            http_response_code(403);
            throw new DomainException('Direct tracking links are currently disabled.');
        }
        if (!cab_guest_allowed($db, 'booking-tracking', 25)) {
            http_response_code(429);
            throw new DomainException('Too many attempts. Please try again later.');
        }
        $directToken = is_string($_GET['token']) ? $_GET['token'] : '';
        $directRecord = booking_tracking_direct($db, $directToken);
        if (!$directRecord) {
            http_response_code(404);
            throw new DomainException('We could not verify your booking details. Please check your link or try another method.');
        }
        session_regenerate_id(true);
        $resolvedId = (int)$directRecord['id'];
        $directHashHex = hash('sha256', strtolower(trim($directToken)));
        booking_guest_grant($resolvedId, 'full', $directHashHex);
        header('Location: ' . page_url('track-booking.php?booking=' . $resolvedId), true, 303);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('Reload the tracking form and try again.');
        }
        if ($action === '') {
            if (!cab_guest_allowed($db, 'booking-tracking', 25)) {
                http_response_code(429);
                throw new DomainException('Too many attempts. Please try again later.');
            }
            $lookupMode = pricing_text($_POST['lookup_mode'] ?? 'basic');
            $reference = strtoupper(pricing_text($_POST['reference'] ?? null));
            if ($lookupMode === 'legacy') {
                $record = booking_tracking($db, $reference, strtolower(pricing_text($_POST['tracking'] ?? null)));
                if (!$record) {
                    http_response_code(404);
                    throw new DomainException('We could not verify your booking details. Please check your information and try again.');
                }
                session_regenerate_id(true);
                $bookingId = (int)$record['id'];
                booking_guest_grant($bookingId, 'full');
                header('Location: ' . page_url('track-booking.php?booking=' . $bookingId), true, 303);
                exit;
            }
            if (empty($trackingSettings['mobile_reference_enabled'])) {
                http_response_code(403);
                throw new DomainException('Mobile number and booking reference lookup is currently disabled.');
            }
            $basic = booking_tracking_basic($db, $reference, pricing_text($_POST['mobile'] ?? null));
            if (!$basic) {
                http_response_code(404);
                throw new DomainException('We could not verify your booking details. Please check your information and try again.');
            }
            session_regenerate_id(true);
            $bookingId = (int)$basic['id'];
            booking_guest_grant($bookingId, 'basic');
            header('Location: ' . page_url('track-booking.php?booking=' . $bookingId), true, 303);
            exit;
        } else {
            // Actions require full booking authorization (direct link or legacy private code).
            $booking = booking_guest_current($db, $bookingId, true);
            if (!$booking || !$bookingId) {
                http_response_code(403);
                throw new DomainException('Use your secure direct tracking link or private tracking code to perform this action.');
            }
            if (!cab_guest_allowed($db, 'booking-payment', 20)) {
                http_response_code(429);
                throw new DomainException('Too many requests. Try again later.');
            }
            if ($action === 'submit-proof') {
                payment_proof_submit($db, $bookingId, $_POST, $_FILES['proof'] ?? null, null);
                $_SESSION['booking_payment_notice'] = 'Your evidence was submitted for review.';
            } elseif ($action === 'request-cancellation') {
                booking_request_cancellation($db, $bookingId, $_POST);
                $_SESSION['booking_payment_notice'] = 'Your cancellation request was sent for review.';
            } else {
                http_response_code(400);
                throw new DomainException('Unknown booking action.');
            }
            header('Location: ' . page_url('track-booking.php?booking=' . $bookingId), true, 303);
            exit;
        }
    }

    $accessMode = booking_guest_access_mode($bookingId);
    $booking = $accessMode === 'full' ? booking_guest_current($db, $bookingId, true) : null;

    if (isset($_GET['document'])) {
        $document = 'pdf';
        $billingKind = pricing_text($_GET['document']);
        $id = pricing_id($_GET['id'] ?? null);
        // Strict ownership & full-access authorization on every document download.
        if (!$booking || !$bookingId || !in_array($billingKind, ['confirmation', 'quotation', 'payment', 'refund', 'invoice', 'proof'], true)) {
            http_response_code(404);
            exit('Document unavailable.');
        }
        if ($billingKind === 'confirmation') {
            $docKind = 'confirmation';
            require __DIR__ . '/admin/includes/booking-document.php';
            exit;
        }
        if (!$id) {
            http_response_code(404);
            exit('Document unavailable.');
        }
        if ($billingKind === 'quotation') {
            $quotationRow = quotation_row($db, $id);
            $snapshot = booking_snapshot_latest($db, $bookingId);
            $estimate = json_decode($snapshot['breakdown'], true, 512, JSON_THROW_ON_ERROR);
            $linkedQuotationId = (int)($estimate['quotation']['id'] ?? 0);
            if (!$quotationRow || (
                (int)$quotationRow['booking_id'] !== $bookingId
                && (int)$quotationRow['source_booking_id'] !== $bookingId
                && $linkedQuotationId !== $id
            ) || (int)$quotationRow['customer_id'] !== (int)$booking['customer_id']) {
                http_response_code(404);
                exit('Document unavailable.');
            }
            $docKind = 'quotation';
            require __DIR__ . '/admin/includes/booking-document.php';
            exit;
        }
        $row = $billingKind === 'proof' ? payment_proof_row($db, $id) : billing_row($db, $billingKind, $id);
        if (!$row || (int)$row['booking_id'] !== $bookingId
            || ($billingKind === 'payment' && ($row['status'] !== 'successful' || !empty($row['reversed_at']) || !empty($row['corporate_customer_id'])))
            || ($billingKind === 'refund' && $row['status'] !== 'processed')
            || ($billingKind === 'invoice' && (empty($row['active_slot']) || !invoice_tracking_document_allowed($db,$row,$bookingId)))
            || ($billingKind === 'proof' && $row['submitted_by'] !== null)) {
            http_response_code(404);
            exit('Document unavailable.');
        }
        if ($billingKind === 'proof') {
            $file = payment_proof_file($db, $id);
            if (!$file) {
                http_response_code(404);
                exit('Document unavailable.');
            }
            payment_send_private_image($file, 'payment-proof');
            exit;
        }
        require __DIR__ . '/admin/includes/billing-document.php';
        exit;
    }

    if ($accessMode === 'full' && $booking) {
        $record = booking_tracking_record($db, '', null, (int)$booking['id']);
    } elseif ($accessMode === 'basic' && $bookingId) {
        $basicRow = booking_detail($db, $bookingId);
        if ($basicRow) {
            $basicRecord = booking_tracking_basic($db, $basicRow['reference'], $basicRow['customer_mobile']);
        }
    }
} catch (DomainException $failure) {
    if (http_response_code() < 400) {
        http_response_code(422);
    }
    $error = $failure->getMessage();
} catch (PDOException $failure) {
    $collision = in_array((int)($failure->errorInfo[1] ?? 0), [1062, 1205, 1213], true);
    http_response_code($collision ? 409 : 503);
    $error = $collision ? 'The booking was updated. Check the latest status before resubmitting.' : 'Tracking is temporarily unavailable.';
} catch (Throwable $failure) {
    http_response_code(503);
    $error = 'Tracking is temporarily unavailable.';
}
$page_title = 'Track Booking — ' . $site['business_name'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero text-white py-10"><div class="site-shell relative z-10">
  <h1 class="text-3xl font-extrabold">Track Your Booking</h1>
  <p class="mt-2 text-sm text-white/85">Check your booking status, trip updates and available documents.</p>
</div></section>
<main class="site-shell py-8"><div class="max-w-2xl mx-auto space-y-4">
  <?php if ($error): ?><p class="bg-red-50 border border-red-200 rounded-xl p-4 text-red-700 text-sm" role="alert"><?php echo e($error); ?></p><?php endif; ?>

  <?php if (!empty($trackingSettings['mobile_reference_enabled'])): ?>
  <form method="post" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <input type="hidden" name="lookup_mode" value="basic">
    <div>
      <h2 class="text-lg font-bold">Quick Status Check</h2>
      <p class="text-xs text-slate-500 mt-1">Enter your booking reference and registered mobile number to check basic booking status.</p>
    </div>
    <label class="field-label">Booking Reference <span aria-hidden="true">*</span>
      <input class="form-input" name="reference" maxlength="27" placeholder="e.g. VC-..." autocomplete="off" required>
    </label>
    <label class="field-label">Registered Mobile Number <span aria-hidden="true">*</span>
      <input class="form-input" name="mobile" type="tel" maxlength="16" placeholder="Enter your mobile number" autocomplete="off" required>
    </label>
    <div class="flex flex-wrap items-center gap-3">
      <button class="btn-accent" type="submit">Check Status</button>
      <a class="text-sm underline text-slate-600" href="<?php echo e(page_url('contact.php')); ?>">Can't find your booking? Contact Support</a>
    </div>
  </form>
  <?php elseif (!empty($trackingSettings['direct_link_enabled'])): ?>
  <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-2 text-sm text-slate-700">
    <h2 class="text-lg font-bold">Secure Direct Tracking Link</h2>
    <p>Open the secure direct tracking link provided in your booking confirmation to view full booking details and documents.</p>
  </div>
  <?php endif; ?>

  <details class="bg-white border border-slate-200 rounded-2xl p-5">
    <summary class="text-sm font-semibold cursor-pointer text-slate-700">Have an older private tracking code?</summary>
    <form method="post" class="pt-4 space-y-4">
      <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
      <input type="hidden" name="lookup_mode" value="legacy">
      <label class="field-label">Booking Reference <span aria-hidden="true">*</span>
        <input class="form-input" name="reference" maxlength="27" placeholder="e.g. VC-..." autocomplete="off" required>
      </label>
      <label class="field-label">Private Tracking Code <span aria-hidden="true">*</span>
        <input class="form-input" name="tracking" type="password" maxlength="48" placeholder="Enter your private tracking code" autocomplete="off" required>
      </label>
      <button class="btn-primary text-sm" type="submit">View Full Details</button>
    </form>
  </details>

  <?php if ($basicRecord): ?>
    <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xl font-bold"><?php echo e($basicRecord['reference']); ?></h2>
        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">Basic Status</span>
      </div>
      <dl class="grid sm:grid-cols-2 gap-3 text-sm">
        <?php foreach ([
            'Service' => booking_modes(true)[$basicRecord['service']] ?? $basicRecord['service'],
            'Route' => trim(($basicRecord['pickup_label'] ?? '') . ($basicRecord['drop_label'] ? ' → ' . $basicRecord['drop_label'] : '')) ?: 'As arranged',
            'Scheduled Pickup' => crm_local($basicRecord['starts_at']),
            'Category' => $basicRecord['category'],
            'Status' => ['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'][$basicRecord['status']] ?? ucfirst($basicRecord['status']),
        ] as $label => $value): ?>
          <div><dt class="text-slate-600"><?php echo e($label); ?></dt><dd class="font-semibold"><?php echo e($value); ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <p class="text-xs text-slate-500">For your privacy, basic tracking shows booking status only. Use your secure direct tracking link to view full details, payment information and documents.</p>
      <a class="text-sm underline" href="tel:<?php echo e($site['phone_raw']); ?>">Contact booking support</a>
    </section>
  <?php endif; ?>

  <?php if ($record): include __DIR__ . '/includes/public-booking-details.php'; endif; ?>
  <?php if ($booking): include __DIR__ . '/includes/booking-payments.php'; endif; ?>
</div></main>
<?php include __DIR__ . '/includes/footer.php'; ?>
