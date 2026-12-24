<?php

require_once __DIR__ . '/data/connection.php';
require_once __DIR__ . '/data/auth.php';

const CAB_ADMIN_IDLE_SECONDS = 1800;
const CAB_ADMIN_MAX_SECONDS = 28800;
const CAB_ADMIN_PASSWORD_MIN_CHARACTERS = 8;
const CAB_ADMIN_PASSWORD_MAX_BYTES = 72;
const CAB_ADMIN_PASSWORD_RULE_MESSAGE = 'Use matching passwords with at least '
    . CAB_ADMIN_PASSWORD_MIN_CHARACTERS . ' characters and no more than '
    . CAB_ADMIN_PASSWORD_MAX_BYTES . ' bytes.';
// Publicly known dummy hash for password verification on missing accounts.
const CAB_DUMMY_PASSWORD_HASH = '$argon2id$v=19$m=65536,t=4,p=1$dm4xSnB2NmJpb0l6dWF2ZQ$uia8/H3YD6fU1Q3PLp+jcT9d+davvgzgJgz6Egy5YJ4';

function cab_private_headers(): void
{
    header('Cache-Control: no-store, private');
    header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');
}

function cab_auth_unavailable(): void
{
    // PDO exceptions and their arguments may include deployment credentials.
    error_log('VeloCab: authentication service unavailable.');
    cab_private_headers();
    http_response_code(503);
    exit('The admin service is temporarily unavailable.');
}

function cab_start_admin_session(): void
{
    header_register_callback('cab_private_headers');
    cab_private_headers();
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && in_array($_SERVER['SERVER_ADDR'] ?? ($_SERVER['SERVER_NAME'] ?? ''), ['127.0.0.1', '::1', 'localhost'], true)
        && empty($_SERVER['HTTP_FORWARDED']) && empty($_SERVER['HTTP_X_FORWARDED_FOR'])
        && !empty(cab_database_config()['allow_local_http']);
    if (PHP_SAPI !== 'cli' && !$https && !$local) {
        http_response_code(403);
        exit('HTTPS is required for admin access.');
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) CAB_ADMIN_MAX_SECONDS);
    session_name('velocab_admin');
    session_cache_limiter('');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => admin_page_url(''),
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        throw new RuntimeException('Admin session could not be started.');
    }
}

function cab_csrf_token(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function cab_csrf_valid($token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function cab_clear_admin_session(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'secure' => $cookie['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

function cab_session_is_current(array $state, int $now): bool
{
    return isset($state['id'], $state['started'], $state['seen'], $state['version'])
        && $now - $state['seen'] < CAB_ADMIN_IDLE_SECONDS
        && $now - $state['started'] < CAB_ADMIN_MAX_SECONDS;
}

function cab_current_admin(): ?array
{
    $state = $_SESSION['admin'] ?? null;
    if ($state === null) {
        return null;
    }

    $now = time();
    if (!cab_session_is_current($state, $now)) {
        cab_clear_admin_session();
        return null;
    }
    $user = cab_authenticated_admin(cab_pdo(), (int) $state['id']);
    if ($user === null || (int) $user['session_version'] !== $state['version']) {
        cab_clear_admin_session();
        return null;
    }

    $_SESSION['admin']['seen'] = $now;
    return $user;
}

function cab_require_admin(string $permission): array
{
    try {
        cab_start_admin_session();
        $user = cab_current_admin();
        if ($user === null) {
            header('Location: ' . admin_page_url('login.php'), true, 303);
            exit;
        }
        $scriptBase = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (!in_array($scriptBase, ['change-password.php', 'logout.php'], true)) {
            require_once __DIR__ . '/data/staff-accounts.php';
            if (staff_must_change_password(cab_pdo(), (int) $user['id'])) {
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                    cab_record_activity(cab_pdo(), (int) $user['id'], 'auth.password_change_required', 'denied');
                    http_response_code(403);
                    exit('Password change required before performing this action.');
                }
                header('Location: ' . admin_page_url('change-password.php'), true, 303);
                exit;
            }
        }
        if (!cab_admin_can(cab_pdo(), (int) $user['id'], $permission)) {
            cab_record_activity(cab_pdo(), (int) $user['id'], 'auth.authorization', 'denied');
            http_response_code(403);
            exit('Access denied.');
        }
        return $user;
    } catch (Throwable $failure) {
        cab_auth_unavailable();
    }
}

function cab_hash_password(string $password): string
{
    $hash = password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    if (!is_string($hash)) {
        throw new RuntimeException('Password hashing failed.');
    }
    return $hash;
}

function cab_valid_new_password(string $password): bool
{
    return strlen($password) <= CAB_ADMIN_PASSWORD_MAX_BYTES
        && mb_strlen($password, 'UTF-8') >= CAB_ADMIN_PASSWORD_MIN_CHARACTERS
        && strpos($password, "\0") === false && trim($password) !== '';
}

function cab_login(PDO $db, string $identifier, string $password): string
{
    $identifier = strtolower(trim($identifier));
    $source = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $sourceAttempts = cab_rate_attempt($db, 'login-source', $source, 900);
    $accountAttempts = cab_rate_attempt($db, 'login-account', $identifier, 900);
    if ($sourceAttempts > 30 || $accountAttempts > 8) {
        cab_record_activity($db, null, 'auth.login', 'throttled');
        return 'throttled';
    }

    $user = cab_find_admin($db, $identifier);
    $valid = password_verify($password, $user['password_hash'] ?? CAB_DUMMY_PASSWORD_HASH);
    if (!$valid || $user === null || $user['status'] !== 'active') {
        cab_record_activity($db, $user === null ? null : (int) $user['id'], 'auth.login', 'denied');
        return 'denied';
    }

    $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_needs_rehash($user['password_hash'], $algorithm)
        ? cab_hash_password($password) : $user['password_hash'];
    if (!cab_record_login($db, $user, $hash)) {
        cab_record_activity($db, (int) $user['id'], 'auth.login', 'denied');
        return 'denied';
    }

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Admin session could not be regenerated.');
    }
    $now = time();
    cab_record_activity($db, (int) $user['id'], 'auth.login', 'success');
    $_SESSION = ['admin' => [
        'id' => (int) $user['id'], 'started' => $now, 'seen' => $now, 'version' => (int) $user['session_version'],
    ]];
    return 'success';
}

function cab_issue_reset(PDO $db, string $email): ?string
{
    $user = cab_find_admin($db, strtolower($email));
    if ($user === null || $user['status'] !== 'active') {
        return null;
    }
    $token = bin2hex(random_bytes(32));
    cab_store_reset($db, (int) $user['id'], hash('sha256', $token, true));
    return $token;
}

function cab_reset_rate_limited(PDO $db, string $action, string $key): bool
{
    $source = cab_rate_attempt($db, $action . '-source', $_SERVER['REMOTE_ADDR'] ?? 'unknown', 900);
    $subject = cab_rate_attempt($db, $action . '-subject', $key, 900);
    return $source > 20 || $subject > 5;
}
