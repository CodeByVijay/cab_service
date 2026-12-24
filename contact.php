<?php
require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/app/public-request.php';
require_once __DIR__ . '/app/data/b2-masters.php';
require_once __DIR__ . '/app/data/crm.php';
require_once __DIR__.'/app/special-trips.php';

cab_guest_session();
$feedback = $_SESSION['contact_feedback'] ?? '';
unset($_SESSION['contact_feedback']);
$entered = [];
$topics = ['booking'=>'Cab Booking Inquiry','quote'=>'Custom Route / Group Quote','corporate'=>'Corporate Travel','support'=>'General Support'];
$special = company_settings(cab_pdo(),'special-trips');
foreach (array_intersect_key(special_trip_types(),array_flip($special['enabled'] ?? [])) as $key=>$label) {
    $topics['special-'.$key] = 'Special trip · '.$label;
}
$requested = $_GET['service'] ?? '';
if (is_string($requested) && isset($topics['special-'.$requested])) {$entered['subject']='special-'.$requested;}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        foreach (['name','phone','email','subject','message','stops','train','flight'] as $field) {
            $entered[$field] = pricing_text($_POST[$field] ?? null);
        }
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            throw new DomainException('Your form expired. Reload the page and try again.');
        }
        $db = cab_pdo();
        if (!cab_guest_allowed($db,'contact-submit',12)) {
            http_response_code(429);
            throw new DomainException('Too many enquiries were submitted. Please try again later.');
        }
        $contact = crm_fields(['name'=>['Name','text',true,120],'mobile'=>['Mobile','mobile',true,16],
            'email'=>['Email','email',false,254]], ['name'=>$entered['name'],'mobile'=>$entered['phone'],'email'=>$entered['email']]);
        if (!isset($topics[$entered['subject']]) || $entered['message']==='' || mb_strlen($entered['message'],'UTF-8')>4000) {
            throw new DomainException('Select a topic and enter a message of up to 4,000 characters.');
        }
        $message=$entered['message'];
        if (strpos($entered['subject'],'special-')===0) {
            $kind=substr($entered['subject'],8);
            foreach (['stops'=>'Itinerary stops','train'=>'Train details','flight'=>'Flight details'] as $key=>$label) {
                if ($key==='train' && $kind!=='railway' || $key==='flight' && $kind!=='airport') {continue;}
                $value=billing_text($entered[$key],500,$key==='train' && $kind==='railway');
                if ($value!=='') {$message.="\n".$label.': '.$value;}
            }
        }
        if (mb_strlen($message,'UTF-8')>4000) {throw new DomainException('Keep the enquiry and itinerary within 4,000 characters.');}
        crm_public_enquiry($db,$contact,$topics[$entered['subject']],$message);
        $_SESSION['contact_feedback']='Thank you. Your enquiry was received.';
        header('Location: '.page_url('contact.php'),true,303);
        exit;
    } catch (DomainException $problem) {
        if (http_response_code() < 400) { http_response_code(422); }
        $feedback=$problem->getMessage();
    } catch (Throwable $failure) {
        cab_auth_unavailable();
    }
}
$page_title       = 'Contact Us — ' . $site['business_name'];
$page_description = 'Reach customer support by phone, WhatsApp, email, or the enquiry form.';
$active_nav       = 'contact';
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero text-white py-12 lg:py-16">
  <div class="site-shell relative z-10">
    <nav class="text-xs text-slate-300 mb-3 flex items-center gap-1.5" aria-label="Breadcrumb">
      <a href="<?php echo e(page_url('index.php')); ?>" class="hover:text-amber-400">Home</a>
      <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
      <span class="text-white">Contact Us</span>
    </nav>
    <h1 class="text-3xl sm:text-4xl font-extrabold"><?php echo e(($pageContent['title'] ?? '') ?: 'Contact Support'); ?></h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl"><?php echo e(($pageContent['description'] ?? '') ?: 'Have a question about routes, group travel, or custom cab quotes? Reach out using the options below.'); ?></p>
  </div>
</section>
<?php if (!empty($pageContent['body'])): ?><section class="site-shell py-10 cms-rich"><?php echo cms_rich_text($pageContent['body']); ?></section><?php endif; ?>


<section class="py-10 lg:py-14">
  <div class="site-shell">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <!-- Contact Cards -->
      <div class="lg:col-span-5 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-start gap-4">
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
            <i data-lucide="phone" class="w-5 h-5"></i>
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-900">Phone Support</h2>
            <a href="tel:<?php echo e($site['phone_raw']); ?>" class="text-sm font-semibold text-amber-700 hover:underline block mt-1"><?php echo e($site['phone_display']); ?></a>
            <p class="text-xs text-slate-500 mt-1"><?php echo e($site['support_hours']); ?></p>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-start gap-4">
          <div class="w-11 h-11 rounded-xl bg-emerald-50 flex items-center justify-center shrink-0">
            <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-7 h-7">
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-900">WhatsApp Chat</h2>
            <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-emerald-700 hover:underline block mt-1">Start a WhatsApp Conversation</a>
            <p class="text-xs text-slate-500 mt-1">Quick route inquiries and quote requests.</p>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-start gap-4">
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
            <i data-lucide="mail" class="w-5 h-5"></i>
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-900">Email</h2>
            <a href="mailto:<?php echo e($site['email']); ?>" class="text-sm font-semibold text-slate-800 hover:text-amber-700 block mt-1"><?php echo e($site['email']); ?></a>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex items-start gap-4">
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
            <i data-lucide="map-pin" class="w-5 h-5"></i>
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-900">Office Address</h2>
            <p class="text-sm text-slate-600 mt-1"><?php echo e($site['address']); ?></p>
          </div>
        </div>
      </div>

      <!-- Enquiry form -->
      <div class="lg:col-span-7">
        <form id="contact-form" method="post" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8 space-y-4" novalidate>
          <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <h2 class="text-xl font-bold text-slate-900">Send an Inquiry</h2>
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">Enquiry</span>
          </div>

          <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
          <?php if ($feedback !== ''): ?><div class="p-3.5 rounded-xl border text-xs sm:text-sm" role="status"><?php echo e($feedback); ?></div><?php endif; ?>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="ct-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name *</label>
              <input type="text" id="ct-name" name="name" value="<?php echo e($entered['name'] ?? ''); ?>" required placeholder="Your name" class="form-input">
            </div>
            <div>
              <label for="ct-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone Number *</label>
              <input type="tel" id="ct-phone" name="phone" value="<?php echo e($entered['phone'] ?? ''); ?>" required placeholder="+91 98000 00000" class="form-input">
            </div>
          </div>

          <div>
            <label for="ct-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input type="email" id="ct-email" name="email" value="<?php echo e($entered['email'] ?? ''); ?>" placeholder="you@example.com" class="form-input">
          </div>

          <div>
            <label for="ct-subject" class="block text-xs font-semibold text-slate-700 mb-1.5">Topic</label>
            <select id="ct-subject" name="subject" class="form-input">
              <?php foreach ($topics as $key=>$title): ?><option value="<?php echo e($key); ?>" <?php echo ($entered['subject'] ?? '')===$key?'selected':''; ?>><?php echo e($title); ?></option><?php endforeach; ?>
            </select>
          </div>

          <?php if (!empty($special['enabled'])): ?>
            <label class="field-label" data-special-request="stops" hidden>Itinerary stops
              <textarea class="form-input" name="stops" maxlength="500"><?php echo e($entered['stops'] ?? ''); ?></textarea>
            </label>
            <label class="field-label" data-special-request="train" hidden>Train number and expected arrival *
              <input class="form-input" name="train" maxlength="500" value="<?php echo e($entered['train'] ?? ''); ?>">
            </label>
            <label class="field-label" data-special-request="flight" hidden>Flight number and expected arrival
              <input class="form-input" name="flight" maxlength="500" value="<?php echo e($entered['flight'] ?? ''); ?>">
            </label>
            <script defer src="<?php echo e(asset_url('assets/js/special-request.js')); ?>"></script>
          <?php endif; ?>
          <div>
            <label for="ct-msg" class="block text-xs font-semibold text-slate-700 mb-1.5">Message *</label>
            <textarea id="ct-msg" name="message" rows="4" required placeholder="Share your route, travel date, or question..." class="form-input"><?php echo e($entered['message'] ?? ''); ?></textarea>
          </div>

          <button type="submit" class="inline-flex items-center justify-center gap-2 btn-accent px-7 py-3.5 rounded-xl text-sm font-bold cursor-pointer">
            <span>Send Message</span>
            <i data-lucide="send" class="w-4 h-4"></i>
          </button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
