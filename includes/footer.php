  </main>

  <!-- Site Footer (Phase 1.1 Enhanced Readability) -->
  <footer class="site-footer text-slate-300">
    <div class="site-shell pt-14 pb-10">
      <div class="footer-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/10">
        <!-- Brand Intro -->
        <div class="footer-brand lg:col-span-4 space-y-4">
          <a href="<?php echo e(page_url('index.php')); ?>" class="inline-block">
            <img src="<?php echo e(asset_url($site['logo_light'])); ?>" alt="<?php echo e($site['business_name']); ?>" class="h-10 sm:h-11 w-auto">
          </a>
          <p class="text-sm text-slate-300/90 leading-relaxed max-w-sm">
            <?php echo e($site['tagline']); ?>.<span class="desktop-copy"> Explore local, airport, hourly rental, and outstation travel options with clear illustrative fares and simple booking steps.</span>
          </p>
          <div class="flex items-center gap-2.5 pt-1">
            <?php foreach ($site['social'] as $platform => $link): ?>
              <?php if (!empty($link) && $link !== '#'): ?>
              <a href="<?php echo e($link); ?>" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-amber-500 hover:text-slate-950 flex items-center justify-center transition-colors" aria-label="<?php echo e(ucfirst($platform)); ?>">
                <i data-lucide="<?php echo e($platform === 'twitter' ? 'globe' : $platform); ?>" class="w-4 h-4"></i>
              </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Services -->
        <div class="footer-group lg:col-span-2">
          <h3 class="text-sm font-bold text-white tracking-wide uppercase mb-4">Services</h3>
          <button type="button" class="footer-toggle" hidden aria-controls="footer-services">Services <i data-lucide="chevron-down" aria-hidden="true"></i></button>
          <ul id="footer-services" class="space-y-2.5 text-sm">
            <?php foreach ($services as $srv): ?>
              <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
              <li>
                <a href="<?php echo e(page_url($srv['url'])); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">
                  <?php echo e($srv['title']); ?>
                </a>
              </li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Quick Links -->
        <div class="footer-group lg:col-span-2">
          <h3 class="text-sm font-bold text-white tracking-wide uppercase mb-4">Quick Links</h3>
          <button type="button" class="footer-toggle" hidden aria-controls="footer-quick-links">Quick Links <i data-lucide="chevron-down" aria-hidden="true"></i></button>
          <ul id="footer-quick-links" class="space-y-2.5 text-sm">
            <li><a href="<?php echo e(page_url('fleet.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">Our Fleet</a></li>
            <li><a href="<?php echo e(page_url('routes.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">Popular Routes</a></li>
            <li><a href="<?php echo e(page_url('track-booking.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">Track Booking</a></li>
            <li><a href="<?php echo e(page_url('about.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">About Us</a></li>
            <li><a href="<?php echo e(page_url('faq.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">FAQ</a></li>
            <li><a href="<?php echo e(page_url('contact.php')); ?>" class="text-slate-300 hover:text-amber-400 transition-colors">Contact Us</a></li>
          </ul>
        </div>

        <!-- Contact Details -->
        <div class="footer-contact lg:col-span-4">
          <h3 class="text-sm font-bold text-white tracking-wide uppercase mb-4">Contact Support</h3>
          <ul class="space-y-3.5 text-sm text-slate-300">
            <li class="flex items-start gap-3">
              <i data-lucide="phone" class="w-4 h-4 text-amber-400 mt-1 shrink-0"></i>
              <a href="tel:<?php echo e($site['phone_raw']); ?>" class="hover:text-white transition-colors font-medium"><?php echo e($site['phone_display']); ?></a>
            </li>
            <li class="flex items-start gap-3">
              <i data-lucide="mail" class="w-4 h-4 text-amber-400 mt-1 shrink-0"></i>
              <a href="mailto:<?php echo e($site['email']); ?>" class="hover:text-white transition-colors"><?php echo e($site['email']); ?></a>
            </li>
            <li class="flex items-start gap-3">
              <i data-lucide="map-pin" class="w-4 h-4 text-amber-400 mt-1 shrink-0"></i>
              <span><?php echo e($site['address']); ?></span>
            </li>
            <li class="flex items-center gap-3 pt-1">
              <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-5 h-5 shrink-0">
              <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="text-emerald-300 hover:text-emerald-200 font-semibold transition-colors">Chat on WhatsApp</a>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom Legal Bar -->
      <div class="footer-legal pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs sm:text-sm text-slate-400">
        <p>&copy; <?php echo date('Y'); ?> <?php echo e($site['copyright_owner']); ?>. Phase 1 frontend demonstration build.</p>
        <div class="flex flex-wrap items-center justify-center gap-5">
          <a href="<?php echo e(page_url('privacy-policy.php')); ?>" class="hover:text-amber-400 transition-colors">Privacy Policy</a>
          <a href="<?php echo e(page_url('terms.php')); ?>" class="hover:text-amber-400 transition-colors">Terms &amp; Conditions</a>
          <a href="<?php echo e(page_url('cancellation-policy.php')); ?>" class="hover:text-amber-400 transition-colors">Cancellation Policy</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Mobile quick actions -->
  <?php $is_booking_flow = in_array($current_script, ['search-results.php', 'booking.php', 'booking-confirmation.php'], true); ?>
  <nav class="mobile-quick-nav" aria-label="Mobile quick actions">
    <div class="grid mx-auto">
      <a href="<?php echo e(page_url('index.php')); ?>" class="quick-home" <?php if ($is_homepage): ?>aria-current="page"<?php endif; ?>>
        <i data-lucide="home" aria-hidden="true"></i>
        Home
      </a>
      <a href="<?php echo $is_homepage ? '#booking-widget' : e(page_url('index.php#booking-widget')); ?>" class="quick-book" <?php if ($is_booking_flow): ?>aria-current="step"<?php endif; ?>>
        <i data-lucide="car" aria-hidden="true"></i>
        Book Cab
      </a>
      <a href="<?php echo e(page_url('track-booking.php')); ?>" <?php if ($active_nav === 'track'): ?>aria-current="page"<?php endif; ?>>
        <i data-lucide="route" aria-hidden="true"></i>
        Track Booking
      </a>
      <a href="<?php echo e(page_url('contact.php')); ?>" <?php if ($active_nav === 'contact'): ?>aria-current="page"<?php endif; ?>>
        <i data-lucide="headphones" aria-hidden="true"></i>
        Support
      </a>
    </div>
  </nav>

  <!-- Official Floating WhatsApp Button (Desktop + Safe Mobile Position above Bottom Nav) -->
  <div class="wa-float-wrap fixed z-30 items-center gap-2.5">
    <span class="wa-tooltip hidden lg:inline-flex items-center px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg whitespace-nowrap">
      Chat with us
    </span>
    <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener"
       class="wa-float-btn w-13 h-13 w-[52px] h-[52px] lg:w-[58px] lg:h-[58px] rounded-full flex items-center justify-center focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-300"
       aria-label="Chat with us on WhatsApp">
      <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-full h-full rounded-full">
    </a>
  </div>

  <script defer src="<?php echo e(asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
  <?php if (!empty($is_homepage)): ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/gsap/gsap.min.js')); ?>"></script>
  <?php endif; ?>
  <?php if (!empty($load_swiper)): ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/swiper/swiper-bundle.min.js')); ?>"></script>
  <?php endif; ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/lucide/lucide.min.js')); ?>"></script>
  <script defer src="<?php echo e(asset_url('assets/js/main.js')); ?>"></script>
  <script defer src="<?php echo e(asset_url('assets/js/booking.js')); ?>"></script>
  <?php if (!empty($is_homepage)): ?>
  <script defer src="<?php echo e(asset_url('assets/js/animations.js')); ?>"></script>
  <?php endif; ?>
  <?php if (!empty($load_phase18)): ?>
  <script defer src="<?php echo e(asset_url('assets/js/phase18-25d.js')); ?>"></script>
  <?php endif; ?>
</body>
</html>
