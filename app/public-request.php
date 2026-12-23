<?php
require_once __DIR__ . '/auth.php';

function cab_guest_session(): void
{
    cab_private_headers();
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
        && in_array($_SERVER['SERVER_ADDR'] ?? ($_SERVER['SERVER_NAME'] ?? ''), ['127.0.0.1','::1','localhost'], true)
        && empty($_SERVER['HTTP_FORWARDED']) && empty($_SERVER['HTTP_X_FORWARDED_FOR'])
        && !empty(cab_database_config()['allow_local_http']);
    if (!$secure && !$local) {
        http_response_code(403);
        exit('HTTPS is required for customer forms.');
    }
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    ini_set('session.use_trans_sid','0');
    session_name('velocab_customer');
    session_cache_limiter('');
    session_set_cookie_params(['lifetime'=>0,'path'=>base_path().'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    if (!session_start()) {
        throw new RuntimeException('Customer session unavailable.');
    }
}

function cab_guest_allowed(PDO $db, string $action, int $maximum): bool
{
    return cab_rate_attempt($db,$action,$_SERVER['REMOTE_ADDR'] ?? 'unknown',900) <= $maximum;
}
