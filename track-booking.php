<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';

cab_guest_session();
$record=null;
$error='';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    try {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('Reload the tracking form and try again.');
        }
        $db=cab_pdo();
        if (!cab_guest_allowed($db,'booking-tracking',25)) {
            http_response_code(429);
            throw new DomainException('Too many attempts. Please try again later.');
        }
        $record=booking_tracking($db,strtoupper(pricing_text($_POST['reference'] ?? null)),strtolower(pricing_text($_POST['tracking'] ?? null)));
        if (!$record) {
            http_response_code(404);
            throw new DomainException('The reference and tracking code could not be verified.');
        }
    } catch (DomainException $failure) {
        $error=$failure->getMessage();
    } catch (Throwable $failure) {
        http_response_code(503);
        $error='Tracking is temporarily unavailable.';
    }
}
$page_title='Track Booking — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<section class="page-hero text-white py-10"><div class="site-shell relative z-10"><h1 class="text-3xl font-extrabold">Track Booking</h1></div></section>
<main class="site-shell py-8"><div class="max-w-2xl mx-auto space-y-4">
  <form method="post" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <?php if ($error): ?><p class="text-red-700" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <label class="field-label">Booking Reference<input class="form-input" name="reference" maxlength="27" autocomplete="off" required></label>
    <label class="field-label">Private Tracking Code<input class="form-input" name="tracking" type="password" maxlength="48" autocomplete="off" required></label>
    <button class="btn-accent" type="submit">Track Booking</button>
  </form>
  <?php if ($record): include __DIR__.'/includes/public-booking-details.php'; endif; ?>
</div></main>
<?php include __DIR__.'/includes/footer.php'; ?>
