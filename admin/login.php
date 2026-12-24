<?php
/**
 * Admin Login Page
 */
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/setup.php';

$login_error = '';
$identifier = '';
$demo_login_email = '';
$demo_login_password = '';
$show_demo_credentials = false;
try {
    cab_start_admin_session();
    cab_redirect_to_setup_if_needed();
    $owner_created = !empty($_SESSION['owner_created']);
    unset($_SESSION['owner_created']);

    $db_config = cab_database_config();
    if (($db_config['demo_installation'] ?? false) === true) {
        $cfg_demo_email = is_string($db_config['demo_login_email'] ?? null) ? trim($db_config['demo_login_email']) : '';
        $cfg_demo_pass = is_string($db_config['demo_login_password'] ?? null) ? $db_config['demo_login_password'] : '';
        if ($cfg_demo_email !== '' && $cfg_demo_pass !== '') {
            $demo_login_email = $cfg_demo_email;
            $demo_login_password = $cfg_demo_pass;
            $show_demo_credentials = true;
        }
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $identifier = is_string($_POST['identifier'] ?? null) ? trim($_POST['identifier']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $login_error = 'Your form expired. Reload the page and try again.';
        } elseif ($identifier === '' || strlen($identifier) > 254 || $password === ''
            || strlen($password) > 72 || strpos($password, "\0") !== false) {
            http_response_code(400);
            $login_error = 'Enter a valid username or email and password.';
        } else {
            $result = cab_login(cab_pdo(), $identifier, $password);
            if ($result === 'success') {
                header('Location: ' . admin_page_url('index.php'), true, 303);
                exit;
            }
            if ($result === 'throttled') {
                http_response_code(429);
                header('Retry-After: 900');
                $login_error = 'Too many sign-in attempts. Try again later.';
            } else {
                http_response_code(401);
                $login_error = 'The sign-in details could not be verified.';
            }
        }
    }
} catch (Throwable $failure) {
    cab_auth_unavailable();
}


$page_title       = 'Sign In — ' . $admin_brand['portal_label'] . ' | ' . $admin_brand['company_name'];
$page_description = 'Sign in to the ' . $admin_brand['company_name'] . ' operations console.';
$auth_body_class  = 'adm-page-login';

require __DIR__ . '/includes/auth-header.php';
?>

<div class="adm-auth-shell" data-auth-shell>

  <!-- Left / Top Brand Showcase Canvas -->
  <aside class="adm-auth-brand" aria-label="<?php echo e($admin_brand['company_name']); ?> brand overview">
    <div class="adm-auth-brand__media" style="background-image: url('<?php echo e(admin_shared_asset_url($admin_brand['login_hero_image'])); ?>');" aria-hidden="true"></div>
    <div class="adm-auth-brand__overlay" aria-hidden="true"></div>
    <div class="adm-auth-brand__pattern" aria-hidden="true"></div>

    <div class="adm-auth-brand__top adm-animate-in">
      <a href="<?php echo e(admin_page_url('login.php')); ?>" class="adm-auth-logo" aria-label="<?php echo e($admin_brand['company_name']); ?> Admin">
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_light'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </a>
      <span class="adm-badge adm-badge--dark">
        <i data-lucide="shield-check" aria-hidden="true"></i>
        <?php echo e($admin_brand['portal_label']); ?>
      </span>
    </div>

    <div class="adm-auth-brand__body">
      <p class="adm-auth-eyebrow adm-animate-in adm-animate-delay-1"><?php echo e($admin_brand['login_eyebrow']); ?></p>
      <h2 class="adm-auth-hero-title adm-animate-in adm-animate-delay-1"><?php echo e($admin_brand['login_hero_title']); ?></h2>
      <p class="adm-auth-hero-copy adm-animate-in adm-animate-delay-2"><?php echo e($admin_brand['login_hero_subtitle']); ?></p>

      <!-- Subtle 2.5D Operations Workspace Preview (Desktop only) -->
      <div class="adm-auth-showcase adm-animate-in adm-animate-delay-3" aria-hidden="true">
        <div class="adm-showcase-header">
          <span><?php echo e($admin_brand['workspace_name']); ?></span>
          <span class="adm-showcase-pill">
            <span class="adm-showcase-dot"></span>
            Ready for Dispatch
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
            <span class="adm-showcase-item__label">Modules</span>
            <span class="adm-showcase-item__value">14 Core</span>
          </div>
          <div class="adm-showcase-item">
            <span class="adm-showcase-item__label">Experience</span>
            <span class="adm-showcase-item__value">Mobile-First</span>
          </div>
          <div class="adm-showcase-item">
            <span class="adm-showcase-item__label">Branding</span>
            <span class="adm-showcase-item__value">White-Label</span>
          </div>
        </div>
      </div>
    </div>

    <div class="adm-auth-brand__footer adm-animate-in adm-animate-delay-3">
      <span>
        <i data-lucide="lock" aria-hidden="true"></i>
        <?php echo e($admin_brand['footer_note']); ?>
      </span>
      <span><?php echo e($admin_brand['workspace_name']); ?></span>
    </div>
  </aside>

  <!-- Right / Bottom Authentication Form Surface -->
  <main class="adm-auth-main" id="main-content">
    <div class="adm-auth-card adm-animate-in adm-animate-delay-1">

      <div class="adm-auth-desktop-logo">
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </div>

      <header class="adm-auth-header">
        <h1 class="adm-auth-title"><?php echo e($admin_brand['login_heading']); ?></h1>
        <p class="adm-auth-subtitle"><?php echo e($admin_brand['login_subheading']); ?></p>
      </header>

      <?php if ($owner_created || $login_error !== ''): ?>
      <?php
      $flash_variant = 'success';
      $flash_icon = 'check-circle-2';
      $flash_message = 'Administrator created. Sign in with your new account.';
      if ($login_error !== '') {
          $flash_variant = http_response_code() === 429 ? 'warning' : 'danger';
          $flash_icon = $flash_variant === 'warning' ? 'alert-triangle' : 'alert-circle';
          $flash_message = $login_error;
      }
      ?>
      <div class="adm-alert adm-alert--<?php echo e($flash_variant); ?> adm-auth-flash" data-auth-flash>
        <i data-lucide="<?php echo e($flash_icon); ?>" aria-hidden="true"></i>
        <span class="adm-auth-flash__message" role="<?php echo $flash_variant === 'success' ? 'status' : 'alert'; ?>"><?php echo e($flash_message); ?></span>
        <button type="button" class="adm-input-action adm-auth-flash__dismiss" data-dismiss-auth-flash aria-label="Dismiss message">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>
      <?php endif; ?>

      <form id="adm-login-form" class="adm-auth-form" method="post" action="" novalidate data-auth-mode="login">
        <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <!-- Username or Email -->
        <div class="adm-field" data-field="identifier">
          <div class="adm-label-row">
            <label for="login-identifier" class="adm-label">Username or Email</label>
          </div>
          <div class="adm-input-group">
            <i data-lucide="user" class="adm-input-icon" aria-hidden="true"></i>
            <input
              type="text"
              id="login-identifier"
              name="identifier"
              value="<?php echo e($identifier); ?>"
              class="adm-input adm-input--with-icon"
              placeholder="name@company.com or username"
              autocomplete="username"
              autocapitalize="none"
              spellcheck="false"
              required
              aria-describedby="login-identifier-error"
            >
          </div>
          <p id="login-identifier-error" class="adm-field-error" role="alert" aria-live="polite"></p>
        </div>

        <!-- Password -->
        <div class="adm-field" data-field="password">
          <div class="adm-label-row">
            <label for="login-password" class="adm-label">Password</label>
          </div>
          <div class="adm-input-group">
            <i data-lucide="lock" class="adm-input-icon" aria-hidden="true"></i>
            <input
              type="password"
              id="login-password"
              name="password"
              class="adm-input adm-input--with-icon adm-input--with-action"
              placeholder="Enter your password"
              autocomplete="current-password"
              required
              aria-describedby="login-password-error"
            >
            <button
              type="button"
              class="adm-input-action"
              data-toggle-password="#login-password"
              aria-label="Show password"
              aria-pressed="false"
            >
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
          <p id="login-password-error" class="adm-field-error" role="alert" aria-live="polite"></p>
        </div>

        <!-- Options Row -->
        <div class="adm-auth-options">
          <label for="login-remember" class="adm-checkbox-label">
            <input type="checkbox" id="login-remember" name="remember" class="adm-checkbox" value="1" disabled title="Sign-in uses a browser session.">
            <span>Remember me</span>
          </label>
          <a href="<?php echo e(admin_page_url('forgot-password.php')); ?>" class="adm-link" data-auth-nav>
            Forgot password?
          </a>
        </div>

        <!-- Primary Submit -->
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">
          <span>Sign In</span>
          <i data-lucide="arrow-right" class="adm-btn__arrow" aria-hidden="true"></i>
        </button>
      </form>

      <?php if ($show_demo_credentials): ?>
      <section class="adm-demo-creds" aria-label="Demo Login Credentials" style="margin-top:1.15rem;padding:0.95rem 1rem;border-radius:12px;border:1px solid #f5d38c;background:#fffbf0;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.65rem;">
          <h2 style="margin:0;font-size:0.875rem;font-weight:700;color:var(--adm-text);">Demo Login Credentials</h2>
          <span class="adm-badge adm-badge--warning">DEMO MODE</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:0.5rem;font-size:0.8125rem;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;background:#fff;border:1px solid #efe2c0;border-radius:8px;padding:0.4rem 0.6rem;">
            <div style="min-width:0;overflow:hidden;">
              <span style="display:block;font-size:0.6875rem;font-weight:600;color:var(--adm-muted);text-transform:uppercase;letter-spacing:0.03em;">Email</span>
              <code id="adm-demo-email-val" style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--adm-text);font-family:inherit;font-weight:600;"><?php echo e($demo_login_email); ?></code>
            </div>
            <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-copy="email" style="flex-shrink:0;padding:0.25rem 0.55rem;min-height:30px;">
              <i data-lucide="copy" style="width:13px;height:13px;" aria-hidden="true"></i>
              <span>Copy</span>
            </button>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;background:#fff;border:1px solid #efe2c0;border-radius:8px;padding:0.4rem 0.6rem;">
            <div style="min-width:0;overflow:hidden;">
              <span style="display:block;font-size:0.6875rem;font-weight:600;color:var(--adm-muted);text-transform:uppercase;letter-spacing:0.03em;">Password</span>
              <code id="adm-demo-password-val" style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--adm-text);font-family:inherit;font-weight:600;"><?php echo e($demo_login_password); ?></code>
            </div>
            <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-demo-copy="password" style="flex-shrink:0;padding:0.25rem 0.55rem;min-height:30px;">
              <i data-lucide="copy" style="width:13px;height:13px;" aria-hidden="true"></i>
              <span>Copy</span>
            </button>
          </div>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-top:0.7rem;">
          <button type="button" class="adm-btn adm-btn--soft adm-btn--sm" id="adm-use-demo-creds" style="flex:1;justify-content:center;">
            <i data-lucide="log-in" style="width:14px;height:14px;" aria-hidden="true"></i>
            <span>Use Demo Credentials</span>
          </button>
        </div>
        <p id="adm-demo-feedback" role="status" aria-live="polite" style="margin:0.45rem 0 0;min-height:1rem;font-size:0.75rem;font-weight:600;color:#166534;"></p>
      </section>
      <?php endif; ?>

      <!-- Configurable Support Info -->
      <div class="adm-auth-support">
        <span class="adm-auth-support__label">Need help accessing your account?</span>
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
<?php if ($show_demo_credentials): ?>
<script>
(function () {
  var demoEmail = <?php echo json_encode($demo_login_email, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var demoPass = <?php echo json_encode($demo_login_password, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var feedback = document.getElementById('adm-demo-feedback');
  var timer = null;

  function showFeedback(text) {
    if (!feedback) { return; }
    feedback.textContent = text;
    if (timer) { clearTimeout(timer); }
    timer = setTimeout(function () { feedback.textContent = ''; }, 2200);
  }

  function copyText(text, label) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function () {
        showFeedback(label + ' copied.');
      }, function () {
        fallbackCopy(text, label);
      });
    } else {
      fallbackCopy(text, label);
    }
  }

  function fallbackCopy(text, label) {
    var area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', 'readonly');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    try {
      document.execCommand('copy');
      showFeedback(label + ' copied.');
    } catch (e) {
      showFeedback('Unable to copy ' + label.toLowerCase() + '.');
    }
    document.body.removeChild(area);
  }

  var copyButtons = document.querySelectorAll('[data-demo-copy]');
  for (var i = 0; i < copyButtons.length; i++) {
    copyButtons[i].addEventListener('click', function () {
      var kind = this.getAttribute('data-demo-copy');
      if (kind === 'email') {
        copyText(demoEmail, 'Email');
      } else if (kind === 'password') {
        copyText(demoPass, 'Password');
      }
    });
  }

  var useBtn = document.getElementById('adm-use-demo-creds');
  if (useBtn) {
    useBtn.addEventListener('click', function () {
      var idInput = document.getElementById('login-identifier');
      var pwInput = document.getElementById('login-password');
      var idErr = document.getElementById('login-identifier-error');
      var pwErr = document.getElementById('login-password-error');
      if (idInput) { idInput.value = demoEmail; }
      if (pwInput) { pwInput.value = demoPass; }
      if (idErr) { idErr.textContent = ''; }
      if (pwErr) { pwErr.textContent = ''; }
      showFeedback('Demo credentials filled. Click Sign In to continue.');
    });
  }
})();
</script>
<?php endif; ?>
</body>
</html>
