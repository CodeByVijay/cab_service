<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';

cab_guest_session();
$error='';
$quote=null;
$values=[];
$token='';
$bookingSettings = settings_booking_defaults();
try {
    $bookingSettings = settings_load(cab_pdo(), 'booking-settings', settings_booking_defaults());
} catch (Throwable $ignore) {
    // Keep defaults if database is unavailable.
}
$cf = $bookingSettings['customer_fields'] ?? [];
$cfReq = static function (string $key, bool $default) use ($cf): bool {
    return isset($cf[$key]) ? ($cf[$key] === 'required') : $default;
};
try {
    $token=pricing_text($_GET['quote'] ?? $_POST['quote'] ?? null);
    $quote=booking_session_quote($token,false);
    $values=$quote['hint'] ?? [];
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        foreach (['name','mobile','email','pickup_address','drop_address','passengers','luggage','flight','requirements','terms'] as $field) {
            $values[$field]=pricing_text($_POST[$field] ?? null);
        }
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('The form expired. Reload and try again.');
        }
        $db=cab_pdo();
        if (!cab_guest_allowed($db,'public-booking-submit',20)) {
            http_response_code(429);
            throw new DomainException('Too many requests. Please try again later.');
        }
        $result=booking_submit_quote($db,$token,pricing_text($_POST['accepted'] ?? null),$values,$site['currency_code'],null);
        if (!empty($result['changed'])) {
            $quote['estimate']=$result['estimate'];
            http_response_code(409);
            $error='The estimate changed. Review the updated fare below and submit again to confirm it.';
        } else {
            header('Location: '.page_url('booking-confirmation.php'),true,303);
            exit;
        }
    }
} catch (DomainException $failure) {
    $error=$failure->getMessage();
    if (http_response_code()<400) {http_response_code(422);}
} catch (PDOException $failure) {
    if (in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {
        http_response_code(409);
        $error='Another request affected this booking. Try again or contact support if you already submitted it.';
    } else {
        http_response_code(503);
        $error='Booking is temporarily unavailable. Please contact support.';
    }
} catch (Throwable $failure) {
    http_response_code(503);
    $error='Booking is temporarily unavailable. Please contact support.';
}
$page_title='Booking Details — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<section class="page-hero text-white py-8"><div class="site-shell relative z-10"><h1 class="text-2xl sm:text-3xl font-extrabold">Complete Your Booking Details</h1></div></section>
<main class="site-shell py-8">
  <?php if ($error): ?><div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if (!$quote): ?><a class="btn-accent inline-flex" href="<?php echo e(page_url('index.php#booking-widget')); ?>">Find a fare</a>
  <?php else: $estimate=$quote['estimate']; $service=$quote['input']['service']; ?>
  <div class="grid lg:grid-cols-3 gap-5">
    <form class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 sm:p-7 space-y-5" method="post" action="<?php echo e(page_url('booking.php')); ?>">
      <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><input type="hidden" name="quote" value="<?php echo e($token); ?>">
      <input type="hidden" name="accepted" value="<?php echo e(booking_fare_fingerprint($estimate)); ?>">
      <h2 class="text-lg font-bold">Passenger Details</h2>
      <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach (['name'=>['Full name','text',true],'mobile'=>['Mobile number','tel',true],'email'=>['Email','email',$cfReq('email',false)],
          'passengers'=>['Passengers','number',$cfReq('passengers',true)],'luggage'=>['Bags','number',$cfReq('luggage',false)]] as $key=>[$label,$type,$required]): ?>
        <label class="field-label"><?php echo e($label); ?><?php echo $required ? ' *' : ''; ?><input class="form-input" name="<?php echo e($key); ?>" type="<?php echo e($type); ?>" value="<?php echo e($values[$key] ?? ($key==='passengers'?'1':'')); ?>" <?php echo $required?'required':''; ?> min="<?php echo $key==='passengers'?'1':'0'; ?>"></label>
      <?php endforeach; ?>
      </div>
      <?php $dropRequired = $service==='hourly' ? false : $cfReq('drop_address',true); $reqNotes = $cfReq('special_instructions',false); ?>
      <label class="field-label">Pickup Address *<textarea class="form-input" name="pickup_address" required><?php echo e($values['pickup_address'] ?? ''); ?></textarea></label>
      <label class="field-label">Drop Address<?php echo $dropRequired ? ' *' : ''; ?><textarea class="form-input" name="drop_address" <?php echo $dropRequired?'required':''; ?>><?php echo e($values['drop_address'] ?? ''); ?></textarea></label>
      <?php if ($service==='airport'): ?><label class="field-label">Flight Number<input class="form-input" name="flight" value="<?php echo e($values['flight'] ?? ''); ?>"></label><?php endif; ?>
      <label class="field-label">Special Requirements<?php echo $reqNotes ? ' *' : ''; ?><textarea class="form-input" name="requirements" <?php echo $reqNotes?'required':''; ?>><?php echo e($values['requirements'] ?? ''); ?></textarea></label>
      <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" required <?php echo ($values['terms'] ?? '')==='1'?'checked':''; ?>> <span>I accept the <a class="underline" href="<?php echo e(page_url('terms.php')); ?>" target="_blank" rel="noopener">booking terms</a>.</span></label>
      <button class="btn-accent w-full" type="submit">Send Booking Request</button>
    </form>
    <aside class="bg-white rounded-2xl border border-slate-200 p-5 self-start space-y-3">
      <h2 class="text-lg font-bold">Fare Estimate</h2><p><?php echo e(booking_modes()[$service]); ?> · <?php echo e($quote['input']['pickup_at']); ?></p>
      <?php include __DIR__.'/includes/booking-estimate.php'; ?>
      <p class="font-extrabold"><?php echo e($estimate['currency'].' '.$estimate['payable']); ?> estimated payable</p>
      <p class="text-xs text-slate-600">Your request will be reviewed before confirmation.</p>
    </aside>
  </div>
  <?php endif; ?>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
