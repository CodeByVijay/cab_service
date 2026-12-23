  </main>

  <!-- Site Footer -->
  <footer class="site-footer">
    <div class="site-shell footer-inner">
      <div class="footer-grid">
        <div class="footer-brand">
          <a href="<?php echo e(page_url('index.php')); ?>" class="inline-block">
            <img src="<?php echo e(asset_url($site['logo_light'])); ?>" alt="<?php echo e($site['business_name']); ?>">
          </a>
          <p>
            <?php echo e($site['tagline']); ?>. Explore local, airport, hourly rental, and outstation travel options with clear illustrative fares and simple booking steps.
          </p>
          <div class="footer-social">
            <?php foreach ($site['social'] as $platform => $link): ?>
              <?php if (!empty($link) && $link !== '#'): ?>
              <a href="<?php echo e($link); ?>" aria-label="<?php echo e(ucfirst($platform)); ?>">
                <i data-lucide="<?php echo e($platform === 'twitter' ? 'globe' : $platform); ?>" class="w-4 h-4" aria-hidden="true"></i>
              </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="footer-group">
          <h3 class="footer-col-title">Services</h3>
          <button type="button" class="footer-toggle" hidden aria-controls="footer-services">
            Services <i data-lucide="chevron-down" aria-hidden="true"></i>
          </button>
          <ul id="footer-services" class="footer-links">
            <?php foreach ($services as $srv): ?>
              <?php if (in_array($srv['key'], $site['enabled_services'], true)): ?>
              <li><a href="<?php echo e(page_url($srv['url'])); ?>"><?php echo e($srv['title']); ?></a></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="footer-group">
          <h3 class="footer-col-title">Quick Links</h3>
          <button type="button" class="footer-toggle" hidden aria-controls="footer-quick-links">
            Quick Links <i data-lucide="chevron-down" aria-hidden="true"></i>
          </button>
          <ul id="footer-quick-links" class="footer-links">
            <li><a href="<?php echo e(page_url('fleet.php')); ?>">Our Fleet</a></li>
            <li><a href="<?php echo e(page_url('routes.php')); ?>">Popular Routes</a></li>
            <li><a href="<?php echo e(page_url('track-booking.php')); ?>">Track Booking</a></li>
            <li><a href="<?php echo e(page_url('about.php')); ?>">About Us</a></li>
            <li><a href="<?php echo e(page_url('faq.php')); ?>">FAQ</a></li>
            <li><a href="<?php echo e(page_url('contact.php')); ?>">Contact Us</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-col-title">Contact Support</h3>
          <ul class="footer-contact-list">
            <li>
              <i data-lucide="phone" aria-hidden="true"></i>
              <a href="tel:<?php echo e($site['phone_raw']); ?>"><?php echo e($site['phone_display']); ?></a>
            </li>
            <li>
              <i data-lucide="mail" aria-hidden="true"></i>
              <a href="mailto:<?php echo e($site['email']); ?>"><?php echo e($site['email']); ?></a>
            </li>
            <li>
              <i data-lucide="map-pin" aria-hidden="true"></i>
              <span><?php echo e($site['address']); ?></span>
            </li>
            <li>
              <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-5 h-5 shrink-0">
              <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener" class="footer-wa-link">Chat on WhatsApp</a>
            </li>
          </ul>
        </div>
      </div>

      <div class="footer-legal">
        <p>&copy; <?php echo date('Y'); ?> <?php echo e($site['copyright_owner']); ?>. Phase 1 frontend demonstration build.</p>
        <div class="footer-legal-links">
          <a href="<?php echo e(page_url('privacy-policy.php')); ?>">Privacy Policy</a>
          <a href="<?php echo e(page_url('terms.php')); ?>">Terms &amp; Conditions</a>
          <a href="<?php echo e(page_url('cancellation-policy.php')); ?>">Cancellation Policy</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Mobile Bottom Quick Navigation -->
  <?php $is_booking_flow = in_array($current_script, ['search-results.php', 'booking.php', 'booking-confirmation.php'], true); ?>
  <nav class="mobile-quick-nav" aria-label="Mobile quick actions">
    <div>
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
        Track
      </a>
      <a href="<?php echo e(page_url('contact.php')); ?>" <?php if ($active_nav === 'contact'): ?>aria-current="page"<?php endif; ?>>
        <i data-lucide="headphones" aria-hidden="true"></i>
        Support
      </a>
    </div>
  </nav>

  <!-- Official Floating WhatsApp Button (Preserved) -->
  <div class="wa-float-wrap fixed z-30 items-center gap-2.5">
    <span class="wa-tooltip hidden lg:inline-flex items-center px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg whitespace-nowrap">
      Chat with us
    </span>
    <a href="<?php echo e(whatsapp_url()); ?>" target="_blank" rel="noopener"
       class="wa-float-btn w-[52px] h-[52px] lg:w-[58px] lg:h-[58px] rounded-full flex items-center justify-center focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-300"
       aria-label="Chat with us on WhatsApp">
      <img src="<?php echo e(asset_url('assets/images/icons/whatsapp.svg')); ?>" alt="WhatsApp" class="w-full h-full rounded-full">
    </a>
  </div>

  <!-- Local Vendor & App Scripts (Zero CDN) -->
  <script defer src="<?php echo e(asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
  <?php if (!empty($is_homepage)): ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/gsap/gsap.min.js')); ?>"></script>
  <script defer src="<?php echo e(asset_url('assets/vendor/gsap/ScrollTrigger.min.js')); ?>"></script>
  <?php endif; ?>
  <?php if (!empty($load_swiper)): ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/swiper/swiper-bundle.min.js')); ?>"></script>
  <?php endif; ?>
  <script defer src="<?php echo e(asset_url('assets/vendor/lucide/lucide.min.js')); ?>"></script>
  <script defer src="<?php echo e(asset_url('assets/js/main.js')); ?>"></script>
  <script defer src="<?php echo e(asset_url('assets/js/booking.js')); ?>"></script>
  <?php if (!empty($is_homepage)): ?>
  <script defer src="<?php echo e(asset_url('assets/js/motion.js')); ?>"></script>
  <?php endif; ?>
  <script defer src="<?php echo e(asset_url('assets/js/gallery.js')); ?>"></script>
</body>
</html>
