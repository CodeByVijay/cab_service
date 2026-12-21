<?php
require_once __DIR__ . '/config/site.php';
$page_title       = 'Contact Us — ' . $site['business_name'];
$page_description = 'Reach customer support by phone, WhatsApp, email, or the demonstration inquiry form.';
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
    <h1 class="text-3xl sm:text-4xl font-extrabold">Contact Support</h1>
    <p class="text-sm sm:text-base text-slate-300 mt-2 max-w-2xl">Have a question about routes, group travel, or custom cab quotes? Reach out using the options below.</p>
  </div>
</section>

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

      <!-- Demo Inquiry Form -->
      <div class="lg:col-span-7">
        <form id="contact-demo-form" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8 space-y-4" novalidate>
          <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <h2 class="text-xl font-bold text-slate-900">Send an Inquiry</h2>
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold">Demo Form</span>
          </div>

          <div id="contact-form-alert" class="hidden p-3.5 rounded-xl border text-xs sm:text-sm font-medium" role="alert"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="ct-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name *</label>
              <input type="text" id="ct-name" name="name" required placeholder="Your name" class="form-input">
            </div>
            <div>
              <label for="ct-phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Phone Number *</label>
              <input type="tel" id="ct-phone" name="phone" required placeholder="+91 98000 00000" class="form-input">
            </div>
          </div>

          <div>
            <label for="ct-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input type="email" id="ct-email" name="email" placeholder="you@example.com" class="form-input">
          </div>

          <div>
            <label for="ct-subject" class="block text-xs font-semibold text-slate-700 mb-1.5">Topic</label>
            <select id="ct-subject" name="subject" class="form-input">
              <option value="booking">Cab Booking Inquiry</option>
              <option value="quote">Custom Route / Group Quote</option>
              <option value="corporate">Corporate Travel</option>
              <option value="support">General Support</option>
            </select>
          </div>

          <div>
            <label for="ct-msg" class="block text-xs font-semibold text-slate-700 mb-1.5">Message *</label>
            <textarea id="ct-msg" name="message" rows="4" required placeholder="Share your route, travel date, or question..." class="form-input"></textarea>
          </div>

          <button type="submit" class="inline-flex items-center justify-center gap-2 btn-accent px-7 py-3.5 rounded-xl text-sm font-bold cursor-pointer">
            <span>Send Demo Message</span>
            <i data-lucide="send" class="w-4 h-4"></i>
          </button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
