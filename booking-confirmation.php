<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';

cab_guest_session();
$receipt=$_SESSION['booking_confirmation'] ?? [];
$record=null;
if ($receipt) {
    try {
        $record=booking_tracking(cab_pdo(),$receipt['reference'],$receipt['tracking']);
        if ($record) {booking_guest_grant((int)$record['id']);}
    }
    catch (Throwable $failure) {http_response_code(503);}
}
if (!$record && http_response_code()<400) {http_response_code(404);}
$page_title='Booking Request — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<main class="site-shell py-12">
  <section class="max-w-2xl mx-auto space-y-5">
  <?php if ($record): ?>
    <h1 class="text-2xl font-extrabold">Booking Request Received</h1>
    <?php include __DIR__.'/includes/public-booking-details.php'; ?>
    <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl break-all">
      <p class="font-bold">Private tracking code</p><p><code><?php echo e($receipt['tracking']); ?></code></p>
      <p class="text-sm mt-1">Save this code and your booking reference to track the request. Share it only with people who should see your trip.</p>
    </div>
    <a class="btn-accent inline-flex" href="<?php echo e(page_url('track-booking.php')); ?>">View Booking and Payment Options</a>
  <?php else: ?><h1 class="text-2xl font-extrabold">No booking receipt is available</h1><a href="<?php echo e(page_url('track-booking.php')); ?>">Track a booking with its private code</a><?php endif; ?>
  </section>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
