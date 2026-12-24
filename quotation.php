<?php

require_once __DIR__.'/config/site.php';
require_once __DIR__.'/app/public-booking.php';
require_once __DIR__.'/app/data/quotations.php';
require_once __DIR__.'/admin/includes/billing-fields.php';

cab_guest_session();
if (($_GET['open'] ?? '')==='new') {unset($_SESSION['quotation_guest'],$_SESSION['quotation_result']);}
$db=cab_pdo();
$error='';
$result=$_SESSION['quotation_result'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    try {
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('Reload the quotation form before continuing.');
        }
        if (!cab_guest_allowed($db,'quotation-response',25)) {
            http_response_code(429);
            throw new DomainException('Too many attempts. Try again later.');
        }
        $action=pricing_text($_POST['operation'] ?? null);
        if ($action==='verify') {
            unset($_SESSION['quotation_guest'],$_SESSION['quotation_result']);
            $result=null;
            $token=pricing_text($_POST['token'] ?? null);
            $code=pricing_text($_POST['code'] ?? null);
            if (!preg_match('/\A[a-f0-9]{64}\z/',$token) || cab_rate_attempt($db,'quotation-token',$token,900)>12
                || !($id=quotation_guest_verify($db,$token,$code))) {
                throw new DomainException('The link or verification code is invalid or the quotation has expired.');
            }
            session_regenerate_id(true);
            $_SESSION['quotation_guest']=['id'=>$id,'expires'=>time()+1800];
        } elseif (in_array($action,['accept','reject'],true) && ($_SESSION['quotation_guest']['expires'] ?? 0)>time()) {
            if ($action==='accept' && ($_POST['terms'] ?? '')!=='1') {
                throw new DomainException('Confirm that you accept the offered trip and terms.');
            }
            $response=quotation_respond($db,(int)$_SESSION['quotation_guest']['id'],$action,'online',null);
            $_SESSION['quotation_result']=['decision'=>$action,'reference'=>$response['reference'] ?? null];
            if (isset($response['tracking'])) {$_SESSION['booking_confirmation']=$response;}
            if ($action==='accept') {
                foreach ($response['booking_ids'] ?? [$response['id']] as $bookingId) {booking_guest_grant((int)$bookingId);}
                booking_guest_grant((int)$response['id']);
                $_SESSION['quotation_result']['bookings']=array_combine($response['booking_ids'] ?? [$response['id']],
                    $response['group_references'] ?? [$response['reference']]);
            }
            unset($_SESSION['quotation_guest']);
        } else {
            throw new DomainException('Verify the quotation link again before continuing.');
        }
        header('Location: '.page_url('quotation.php'),true,303);
        exit;
    } catch (DomainException $failure) {
        if (http_response_code()<400) {http_response_code(422);}
        $error=$failure->getMessage();
    }
}
$row=($_SESSION['quotation_guest']['expires'] ?? 0)>time() ? quotation_row($db,(int)$_SESSION['quotation_guest']['id']) : null;
if ($row && ($row['status']!=='issued' || $row['valid_until']<=gmdate('Y-m-d H:i:s'))) {
    unset($_SESSION['quotation_guest']);
    $error='This quotation is no longer available.';
    $row=null;
}
$page_title='Cab Quotation — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<section class="page-hero text-white py-10"><div class="site-shell">
  <h1 class="text-3xl font-extrabold">Cab Quotation</h1>
</div></section>
<section class="site-shell py-10"><div class="max-w-2xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
  <?php if ($error): ?><p class="text-red-700" role="alert"><?php echo e($error); ?></p><?php endif; ?>
  <?php if ($row): $details=json_decode($row['details'],true,512,JSON_THROW_ON_ERROR); ?>
    <div class="cms-rich"><?php require __DIR__.'/admin/includes/quotation-content.php'; ?></div>
    <form method="post" class="space-y-4"><?php billing_hidden(); ?>
      <label class="inline-flex gap-2"><input type="checkbox" name="terms" value="1" required> I accept the trip details, fare and terms shown above.</label>
      <div class="flex flex-wrap gap-3">
        <button class="btn-accent" type="submit" name="operation" value="accept">Accept Quotation</button>
        <button class="btn-primary" type="submit" name="operation" value="reject" formnovalidate>Decline Quotation</button>
      </div>
    </form>
  <?php elseif ($result): ?>
    <p><?php echo $result['decision']==='accept' ? 'Quotation accepted. Your booking is awaiting confirmation.' : 'Quotation declined.'; ?></p>
    <?php foreach ($result['bookings'] ?? [] as $bookingId=>$reference): ?>
      <p><a class="underline" href="<?php echo e(page_url('track-booking.php?booking='.$bookingId)); ?>"><?php echo e($reference.' · View booking and payment options'); ?></a></p>
    <?php endforeach; ?>
    <?php if ($result['decision']==='accept' && !empty($_SESSION['booking_confirmation']['tracking'])
        && $_SESSION['booking_confirmation']['reference']===$result['reference']): ?>
      <a class="btn-accent" href="<?php echo e(page_url('booking-confirmation.php')); ?>">View Booking Request</a>
    <?php endif; ?>
  <?php else: ?>
    <form method="post" class="space-y-4" data-quotation-access><?php billing_hidden(); ?>
      <p>Open the quotation link and enter the verification code shared with you.</p>
      <label class="field-label">Quotation link code<input class="form-input" type="text" name="token" maxlength="64" autocomplete="off" required></label>
      <label class="field-label">Verification code<input class="form-input" type="password" name="code" inputmode="numeric" maxlength="8" required></label>
      <button class="btn-accent" name="operation" value="verify">View Quotation</button>
    </form>
  <?php endif; ?>
</div></section>
<script defer src="<?php echo e(asset_url('assets/js/quotation-access.js')); ?>"></script>
<?php include __DIR__.'/includes/footer.php'; ?>
