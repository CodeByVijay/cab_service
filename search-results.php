<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-booking.php';

if (($_SERVER['REQUEST_METHOD'] ?? '')==='GET' && isset($_GET['service']) && empty($_GET['pickup_time'])) {
    $prefill=[];
    foreach (['service','from','to','city'] as $field) {
        $value=pricing_text($_GET[$field] ?? null);
        if ($value!=='') {$prefill[$field]=$value;}
    }
    header('Location: '.page_url('index.php?'.http_build_query($prefill).'#booking-widget'),true,303);
    exit;
}
cab_guest_session();
$results=[];
$error='';
$serviceLabel='Cab search';
try {
    $db=cab_pdo();
    if (!cab_guest_allowed($db,'public-fare-search',80)) {
        http_response_code(429);
        throw new DomainException('Too many searches. Please try again later.');
    }
    $masters=booking_options($db);
    $params=($_SERVER['REQUEST_METHOD'] ?? '')==='POST' ? $_POST : $_GET;
    $input=booking_public_search($params,$masters,$site['enabled_services']);
    $serviceLabel=booking_modes()[$input['service']];
    $now=time();
    $previousQuotes=array_filter($_SESSION['booking_quotes'] ?? [], static function (array $quote) use ($now) {
        return $quote['expires']>=$now;
    });
    $_SESSION['booking_quotes']=array_slice($previousQuotes,-25,null,true);
    $reason='';
    foreach ($masters['categories'] as $category) {
        if ($input['service']==='hourly' && !array_filter($masters['packages'],static function ($package) use ($input,$category) {
            return (string)$package['id']===$input['package_id'] && (int)$package['category_id']===(int)$category['id'];
        })) {continue;}
        try {
            $quote=booking_issue_quote($db,$input+['category_id'=>(string)$category['id']],$site['currency_code'],false);
            $_SESSION['booking_quotes'][$quote['token']]['hint']=booking_public_hint($params,$input['service']);
            $results[]=['quote'=>$quote,'category'=>$category,'photo'=>booking_category_has_photo($db,(int)$category['id'])];
        } catch (DomainException $failure) {
            $reason=$failure->getMessage();
        }
    }
    if (!$results) {$error=$reason ?: 'No published category has a fare for this trip.';}
} catch (DomainException $failure) {
    $error=$failure->getMessage();
} catch (Throwable $failure) {
    http_response_code(503);
    $error='Fare search is temporarily unavailable.';
}
$page_title='Cab Search Results — '.$site['business_name'];
include __DIR__.'/includes/header.php';
?>
<section class="page-hero text-white py-8"><div class="site-shell relative z-10 flex flex-wrap items-center justify-between gap-4">
  <div><span class="text-xs font-semibold text-amber-300"><?php echo e($serviceLabel); ?></span><h1 class="text-2xl sm:text-3xl font-extrabold">Available fare estimates</h1></div>
  <a class="inline-flex px-5 py-2.5 rounded-xl bg-white/15 text-white" href="<?php echo e(page_url('index.php#booking-widget')); ?>">Modify Search</a>
</div></section>
<main class="site-shell py-8">
  <?php if ($error): ?><div class="bg-white p-6 rounded-2xl border border-slate-200" role="status"><h2 class="text-xl font-bold">Fare unavailable</h2><p class="mt-2"><?php echo e($error); ?></p><a class="btn-accent inline-flex mt-4" href="<?php echo e(page_url('contact.php')); ?>">Request a Quote</a></div><?php endif; ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
  <?php foreach ($results as $result): $quote=$result['quote']; $estimate=$quote['estimate']; $category=$result['category']; ?>
    <article class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
      <?php if ($result['photo']): ?><img class="w-full h-40 object-cover rounded-xl" src="<?php echo e(page_url('category-photo.php?category='.$category['id'])); ?>" alt="<?php echo e($category['name']); ?>" loading="lazy"><?php endif; ?>
      <h2 class="text-xl font-extrabold"><?php echo e($category['name']); ?></h2>
      <p class="text-sm text-slate-600"><?php echo (int)$category['seats']; ?> seats · <?php echo (int)$category['luggage']; ?> bags</p>
      <?php include __DIR__.'/includes/booking-estimate.php'; ?>
      <p class="font-extrabold"><?php echo e($estimate['currency'].' '.$estimate['payable']); ?> estimated payable</p>
      <a class="btn-accent inline-flex" href="<?php echo e(page_url('booking.php?quote='.$quote['token'])); ?>">Select Cab</a>
    </article>
  <?php endforeach; ?>
  </div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
