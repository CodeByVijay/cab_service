<?php

require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/setup.php';

$error = '';
$name = '';
$username = '';
$email = '';

try {
    cab_start_admin_session();
    $db = cab_pdo();
    if (cab_installation_complete($db)) {
        header('Location: ' . admin_page_url('login.php'), true, 303);
        exit;
    }

    $config = cab_database_config();
    $setupKey = $config['setup_key'] ?? '';
    $setupEnabled = ($config['setup_enabled'] ?? false) === true
        && is_string($setupKey) && trim($setupKey) !== '';

    if (!$setupEnabled) {
        http_response_code(403);
    } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $username = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';
        $submittedKey = $_POST['setup_key'] ?? null;

        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $error = 'Your form expired. Reload the page and try again.';
        } else {
            $sourceAttempts = cab_rate_attempt($db, 'owner-setup-source', $_SERVER['REMOTE_ADDR'] ?? 'unknown', 900);
            $totalAttempts = cab_rate_attempt($db, 'owner-setup-installation', 'installation', 900);

            if ($sourceAttempts > 10 || $totalAttempts > 60) {
                http_response_code(429);
                header('Retry-After: 900');
                $error = 'Too many setup attempts. Try again later.';
            } elseif (!is_string($submittedKey) || !hash_equals($setupKey, $submittedKey)) {
                http_response_code(403);
                $error = 'The setup key could not be verified.';
            } elseif ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 120) {
                http_response_code(400);
                $error = 'Enter a full name of up to 120 characters.';
            } elseif (!preg_match('/\A[a-z0-9][a-z0-9_.-]{2,79}\z/D', $username)) {
                http_response_code(400);
                $error = 'Use a username of 3 to 80 characters. Start with a letter or number and use letters, numbers, periods, underscores or hyphens.';
            } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                $error = 'Enter a valid email address.';
            } elseif ($password !== $confirmation || !cab_valid_new_password($password)) {
                http_response_code(400);
                $error = CAB_ADMIN_PASSWORD_RULE_MESSAGE;
            } else {
                if (cab_install_owner($db, $username, $email, $name, cab_hash_password($password))) {
                    $_SESSION['owner_created'] = true;
                }
                header('Location: ' . admin_page_url('login.php'), true, 303);
                exit;
            }
        }
    }
} catch (Throwable $failure) {
    cab_auth_unavailable();
}

$page_title = 'Administrator Setup — ' . $admin_brand['company_name'];
$page_description = 'Create the initial administrator for this installation.';
$auth_body_class = 'adm-page-login';
require __DIR__ . '/includes/auth-header.php';
?>

<div class="adm-auth-shell" data-auth-shell>
  <aside class="adm-auth-brand" aria-label="<?php echo e($admin_brand['company_name']); ?> brand overview">
    <div class="adm-auth-brand__media" style="background-image: url('<?php echo e(admin_shared_asset_url($admin_brand['login_hero_image'])); ?>');" aria-hidden="true"></div>
    <div class="adm-auth-brand__overlay" aria-hidden="true"></div>
    <div class="adm-auth-brand__pattern" aria-hidden="true"></div>
    <div class="adm-auth-brand__top adm-animate-in">
      <a href="<?php echo e(admin_page_url('')); ?>" class="adm-auth-logo" aria-label="<?php echo e($admin_brand['company_name']); ?> Admin">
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
    </div>
    <div class="adm-auth-brand__footer adm-animate-in adm-animate-delay-3">
      <span><i data-lucide="lock" aria-hidden="true"></i> <?php echo e($admin_brand['footer_note']); ?></span>
      <span><?php echo e($admin_brand['workspace_name']); ?></span>
    </div>
  </aside>

  <main class="adm-auth-main" id="main-content">
    <div class="adm-auth-card adm-animate-in adm-animate-delay-1">
      <div class="adm-auth-desktop-logo">
        <img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="<?php echo e($admin_brand['company_name']); ?>">
      </div>
      <header class="adm-auth-header">
        <h1 class="adm-auth-title">Administrator setup</h1>
        <?php if ($setupEnabled): ?>
        <p class="adm-auth-subtitle">Create the owner account for this installation.</p>
        <?php endif; ?>
      </header>

      <?php if (!$setupEnabled): ?>
        <div class="adm-alert adm-alert--info adm-auth-notice" role="status">
          <i data-lucide="info" aria-hidden="true"></i>
          <span>Setup requires configuration. Enable setup and set a setup key in the local configuration.</span>
        </div>
      <?php else: ?>
        <?php if ($error !== ''): ?>
        <div class="adm-alert adm-alert--warning adm-auth-notice" role="alert">
          <i data-lucide="alert-circle" aria-hidden="true"></i>
          <span><?php echo e($error); ?></span>
        </div>
        <?php endif; ?>
        <form class="adm-auth-form" method="post" action="<?php echo e(admin_page_url('setup.php')); ?>">
          <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
          <span id="setup-toggle-visibility" class="sr-only">Toggle visibility for</span>
          <div class="adm-field">
            <label class="adm-label" for="setup-name">Full Name</label>
            <input id="setup-name" class="adm-input" type="text" name="name" value="<?php echo e($name); ?>" placeholder="Enter full name" autocomplete="name" maxlength="120" required>
          </div>
          <div class="adm-field">
            <label class="adm-label" for="setup-username">Username</label>
            <input id="setup-username" class="adm-input" type="text" name="username" value="<?php echo e($username); ?>" placeholder="Choose a username" autocomplete="username" autocapitalize="none" minlength="3" maxlength="80" required>
          </div>
          <div class="adm-field">
            <label class="adm-label" for="setup-email">Email Address</label>
            <input id="setup-email" class="adm-input" type="email" name="email" value="<?php echo e($email); ?>" placeholder="Enter email address" autocomplete="email" maxlength="254" required>
          </div>
          <div class="adm-field">
            <label id="setup-password-label" class="adm-label" for="setup-password">Password</label>
            <div class="adm-input-group">
              <input id="setup-password" class="adm-input adm-input--with-action" type="password" name="password" placeholder="Create a strong password" autocomplete="new-password" minlength="<?php echo CAB_ADMIN_PASSWORD_MIN_CHARACTERS; ?>" required>
              <button type="button" class="adm-input-action" data-toggle-password="#setup-password" aria-controls="setup-password" aria-labelledby="setup-toggle-visibility setup-password-label" aria-pressed="false">
                <i data-lucide="eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <div class="adm-field">
            <label id="setup-confirmation-label" class="adm-label" for="setup-confirmation">Confirm Password</label>
            <div class="adm-input-group">
              <input id="setup-confirmation" class="adm-input adm-input--with-action" type="password" name="confirmation" placeholder="Re-enter password" autocomplete="new-password" minlength="<?php echo CAB_ADMIN_PASSWORD_MIN_CHARACTERS; ?>" required>
              <button type="button" class="adm-input-action" data-toggle-password="#setup-confirmation" aria-controls="setup-confirmation" aria-labelledby="setup-toggle-visibility setup-confirmation-label" aria-pressed="false">
                <i data-lucide="eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <div class="adm-field">
            <label id="setup-key-label" class="adm-label" for="setup-key">Setup Key</label>
            <div class="adm-input-group">
              <input id="setup-key" class="adm-input adm-input--with-action" type="password" name="setup_key" placeholder="Enter installation setup key" autocomplete="off" required>
              <button type="button" class="adm-input-action" data-toggle-password="#setup-key" aria-controls="setup-key" aria-labelledby="setup-toggle-visibility setup-key-label" aria-pressed="false">
                <i data-lucide="eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Create Administrator</button>
        </form>
      <?php endif; ?>
    </div>
  </main>
</div>

<script src="<?php echo e(admin_shared_asset_url('assets/vendor/jquery/jquery-3.7.1.min.js')); ?>"></script>
<script src="<?php echo e(admin_shared_asset_url('assets/vendor/lucide/lucide.min.js')); ?>"></script>
<script src="<?php echo e(admin_asset_url('assets/js/auth.js')); ?>"></script>
</body>
</html>
