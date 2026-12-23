<?php
/**
 * Admin Forgot Password Page (UI Only)
 * No email delivery, OTP, reset tokens, or backend recovery logic in this phase.
 */
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';

$reset_notice = '';
try {
    cab_start_admin_session();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $reset_notice = 'Your form expired. Reload the page and try again.';
        } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            $reset_notice = 'Enter a valid email address.';
        } else {
            $db = cab_pdo();
            if (cab_reset_rate_limited($db, 'reset-request', $email)) {
                cab_record_activity($db, null, 'auth.reset.request', 'throttled');
                http_response_code(429);
                header('Retry-After: 900');
                $reset_notice = 'Too many requests. Try again later.';
            } else {
                cab_issue_reset($db, $email);
                cab_record_activity($db, null, 'auth.reset.request', 'received');
                $reset_notice = 'Email delivery is pending configuration. Contact support for help regaining access.';
            }
        }
    }
} catch (Throwable $failure) {
    cab_auth_unavailable();
}


$page_title       = 'Forgot Password — ' . $admin_brand['portal_label'] . ' | ' . $admin_brand['company_name'];
$page_description = 'Request password recovery for your ' . $admin_brand['company_name'] . ' operations console.';
$auth_body_class  = 'adm-page-forgot';

require __DIR__ . '/includes/auth-header.php';
?>

<div class="adm-auth-shell" data-auth-shell>

  <!-- Left / Top Brand Showcase Canvas -->
  <aside class="adm-auth-brand" aria-label="<?php echo e($admin_brand['company_name']); ?> account recovery overview">
    <div class="adm-auth-brand__media" style="background-image: url('<?php echo e(admin_shared_asset_url($admin_brand['login_hero_image'])); ?>');" aria-hidden="true"></div>
    <div class="adm-auth-brand__overlay" aria-hidden="true"></div>
    <div class="adm-auth-brand__pattern" aria-hidden="true"></div>

    <div class="adm-auth-brand__top adm-animate-in">
      <a href="<?php echo e(admin_page_url('login.php')); ?>" class="adm-auth-logo" aria-label="<?php echo e($admin_brand['company_name']); ?> Admin" data-auth-nav>
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_light'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </a>
      <span class="adm-badge adm-badge--dark">
        <i data-lucide="key-round" aria-hidden="true"></i>
        Account Recovery
      </span>
    </div>

    <div class="adm-auth-brand__body">
      <p class="adm-auth-eyebrow adm-animate-in adm-animate-delay-1">Secure Access Assistance</p>
      <h2 class="adm-auth-hero-title adm-animate-in adm-animate-delay-1">Get back into your workspace without disrupting dispatch.</h2>
      <p class="adm-auth-hero-copy adm-animate-in adm-animate-delay-2">Verify your registered administrator email to initiate account recovery once backend mail services are enabled.</p>

      <!-- Subtle 2.5D Operations Workspace Preview (Desktop only) -->
      <div class="adm-auth-showcase adm-animate-in adm-animate-delay-3" aria-hidden="true">
        <div class="adm-showcase-header">
          <span>Recovery Workflow</span>
          <span class="adm-showcase-pill">
            <span class="adm-showcase-dot"></span>
            Protected
          </span>
        </div>

        <div class="adm-route-graphic">
          <svg class="adm-route-svg" viewBox="0 0 360 28" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 18C76 4 134 26 196 14C254 3 302 20 348 12" stroke="rgba(255,255,255,0.22)" stroke-width="2" stroke-linecap="round"/>
            <path class="adm-route-dash" d="M12 18C76 4 134 26 196 14C254 3 302 20 348 12" stroke="#E88446" stroke-width="2" stroke-linecap="round"/>
            <circle cx="12" cy="18" r="4.5" fill="#FFFFFF"/>
            <circle cx="196" cy="14" r="3.5" fill="#E88446"/>
            <circle class="adm-route-dot" cx="348" cy="12" r="5" fill="#E88446"/>
            <circle cx="348" cy="12" r="2.2" fill="#FFFFFF"/>
          </svg>
        </div>

        <div class="adm-showcase-grid">
          <div class="adm-showcase-item">
            <span class="adm-showcase-item__label">Step 1</span>
            <span class="adm-showcase-item__value">Verify Email</span>
          </div>
          <div class="adm-showcase-item">
            <span class="adm-showcase-item__label">Step 2</span>
            <span class="adm-showcase-item__value">Reset Link</span>
          </div>
          <div class="adm-showcase-item">
            <span class="adm-showcase-item__label">Step 3</span>
            <span class="adm-showcase-item__value">New Password</span>
          </div>
        </div>
      </div>
    </div>

    <div class="adm-auth-brand__footer adm-animate-in adm-animate-delay-3">
      <span>
        <i data-lucide="shield-check" aria-hidden="true"></i>
        <?php echo e($admin_brand['footer_note']); ?>
      </span>
      <span><?php echo e($admin_brand['workspace_name']); ?></span>
    </div>
  </aside>

  <!-- Right / Bottom Recovery Form Surface -->
  <main class="adm-auth-main" id="main-content">
    <div class="adm-auth-card adm-animate-in adm-animate-delay-1">

      <div class="adm-auth-card__meta">
        <a href="<?php echo e(admin_page_url('login.php')); ?>" class="adm-auth-back" data-auth-nav>
          <i data-lucide="arrow-left" aria-hidden="true"></i>
          <span>Back to Sign In</span>
        </a>
      </div>

      <header class="adm-auth-header">
        <h1 class="adm-auth-title"><?php echo e($admin_brand['forgot_heading']); ?></h1>
        <p class="adm-auth-subtitle"><?php echo e($admin_brand['forgot_subheading']); ?></p>
      </header>

      <form id="adm-forgot-form" class="adm-auth-form" method="post" action="" novalidate data-auth-mode="forgot">
        <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <!-- Registered Email -->
        <div class="adm-field" data-field="email">
          <div class="adm-label-row">
            <label for="forgot-email" class="adm-label">Registered Email Address</label>
          </div>
          <div class="adm-input-group">
            <i data-lucide="mail" class="adm-input-icon" aria-hidden="true"></i>
            <input
              type="email"
              id="forgot-email"
              name="email"
              class="adm-input adm-input--with-icon"
              placeholder="admin@company.com"
              autocomplete="email"
              inputmode="email"
              autocapitalize="none"
              spellcheck="false"
              required
              aria-describedby="forgot-email-error"
            >
          </div>
          <p id="forgot-email-error" class="adm-field-error" role="alert" aria-live="polite"></p>
        </div>

        <!-- Primary Submit -->
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">
          <span>Request Password Reset</span>
          <i data-lucide="arrow-right" class="adm-btn__arrow" aria-hidden="true"></i>
        </button>
      </form>

      <!-- Recovery delivery status -->
      <div class="adm-alert adm-alert--warning adm-auth-notice" role="note">
        <i data-lucide="info" aria-hidden="true"></i>
        <div>
          <span class="adm-alert__title">Email Delivery Pending</span>
          <span>Reset email delivery will be available after email configuration.</span>
        </div>
      </div>

      <?php if ($reset_notice !== ''): ?>
      <div id="adm-form-feedback" class="adm-alert adm-alert--info adm-auth-notice" role="status">
        <i data-lucide="info" aria-hidden="true"></i>
        <div><span><?php echo e($reset_notice); ?></span></div>
      </div>
      <?php endif; ?>

      <!-- Configurable Support Info -->
      <div class="adm-auth-support">
        <span class="adm-auth-support__label">Need immediate manual assistance?</span>
        <div class="adm-auth-support__links">
          <?php if (!empty($admin_brand['support_phone_display'])): ?>
          <a href="tel:<?php echo e($admin_brand['support_phone_raw']); ?>" class="adm-auth-support__item">
            <i data-lucide="phone" aria-hidden="true"></i>
            <span><?php echo e($admin_brand['support_phone_display']); ?></span>
          </a>
          <?php endif; ?>
          <?php if (!empty($admin_brand['support_email'])): ?>
          <a href="mailto:<?php echo e($admin_brand['support_email']); ?>" class="adm-auth-support__item">
            <i data-lucide="mail" aria-hidden="true"></i>
            <span><?php echo e($admin_brand['support_email']); ?></span>
          </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Minimal Footer -->
      <footer class="adm-auth-footer">
        <span>&copy; <?php echo date('Y'); ?> <?php echo e($admin_brand['copyright_owner']); ?></span>
        <a href="<?php echo e(admin_app_base_path() !== '' ? admin_app_base_path() . '/' : '/'); ?>" class="adm-auth-footer__site">
          <span>Customer site</span>
          <i data-lucide="arrow-up-right" style="width:14px;height:14px;" aria-hidden="true"></i>
        </a>
      </footer>

    </div>
  </main>

</div>

<!-- Local Vendor Scripts (Zero CDN) -->
<script src="<?php echo e(admin_shared_asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
<script src="<?php echo e(admin_shared_asset_url('assets/vendor/lucide/lucide.min.js')); ?>"></script>
<script src="<?php echo e(admin_asset_url('assets/js/auth.js')); ?>"></script>
</body>
</html>
