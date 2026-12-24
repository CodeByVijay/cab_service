<?php

require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';

$reset_error = '';
$can_reset = false;
try {
    cab_start_admin_session();
    $is_post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

    if (!$is_post && array_key_exists('token', $_GET)) {
        $token = $_GET['token'];
        unset($_SESSION['reset_digest']);
        if (is_string($token) && preg_match('/\A[0-9a-f]{64}\z/D', $token)) {
            $_SESSION['reset_digest'] = hash('sha256', $token);
        }
        header('Location: ' . admin_page_url('reset-password.php'), true, 303);
        exit;
    }

    $session_digest = $_SESSION['reset_digest'] ?? '';
    $can_reset = $session_digest !== '';
    if (!$is_post && $can_reset && cab_reset_candidate(cab_pdo(), hex2bin($session_digest)) === null) {
        unset($_SESSION['reset_digest']);
        $can_reset = false;
    }
    if ($is_post && !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $reset_error = 'Your form expired. Reload the page and try again.';
    } elseif ($is_post && $can_reset) {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';
        $db = cab_pdo();
        if (cab_reset_rate_limited($db, 'reset-use', $session_digest)) {
            http_response_code(429);
            header('Retry-After: 900');
            $reset_error = 'Too many reset attempts. Try again later.';
        } elseif (!cab_valid_new_password($password) || $password !== $confirmation) {
            http_response_code(400);
            $reset_error = CAB_ADMIN_PASSWORD_RULE_MESSAGE;
        } else {
            $hash = cab_hash_password($password);
            $db->beginTransaction();
            try {
                $user_id = cab_consume_reset($db, hex2bin($session_digest), $hash);
                cab_record_activity($db, $user_id, 'auth.reset.consume', $user_id === null ? 'denied' : 'success');
                $db->commit();
            } catch (Throwable $failure) {
                $db->rollBack();
                throw $failure;
            }
            if ($user_id !== null) {
                cab_clear_admin_session();
                header('Location: ' . admin_page_url('login.php'), true, 303);
                exit;
            }
            unset($_SESSION['reset_digest']);
            $can_reset = false;
            http_response_code(400);
        }
    }
} catch (Throwable $failure) {
    cab_auth_unavailable();
}

$page_title = 'Choose a New Password';
$auth_body_class = 'adm-page-forgot';
require __DIR__ . '/includes/auth-header.php';
?>
<main class="adm-auth-main">
  <div class="adm-auth-card">
    <header class="adm-auth-header">
      <h1 class="adm-auth-title">Choose a new password</h1>
    </header>
    <?php if ($reset_error !== ''): ?>
      <p class="adm-alert adm-alert--warning" role="alert"><?php echo e($reset_error); ?></p>
    <?php endif; ?>
    <?php if ($can_reset): ?>
      <form class="adm-auth-form" method="post">
        <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <div class="adm-field">
          <label class="adm-label" for="new-password">New password</label>
          <input id="new-password" class="adm-input" type="password" name="password" placeholder="Enter new password" autocomplete="new-password" minlength="<?php echo CAB_ADMIN_PASSWORD_MIN_CHARACTERS; ?>" required>
        </div>
        <div class="adm-field">
          <label class="adm-label" for="confirm-password">Confirm password</label>
          <input id="confirm-password" class="adm-input" type="password" name="confirmation" placeholder="Re-enter new password" autocomplete="new-password" minlength="<?php echo CAB_ADMIN_PASSWORD_MIN_CHARACTERS; ?>" required>
        </div>
        <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Save Password</button>
      </form>
    <?php else: ?>
      <p class="adm-auth-subtitle">The reset link is missing, expired, or already used.</p>
    <?php endif; ?>
    <a class="adm-link" href="<?php echo e(admin_page_url('login.php')); ?>">Back to Sign In</a>
  </div>
</main>
</body>
</html>
