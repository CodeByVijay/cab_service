<?php
/**
 * Authenticated encryption helper for installation-local secrets (SMTP password,
 * WhatsApp API credentials, and temporary encrypted tracking tokens in queued payloads).
 *
 * Uses AES-256-GCM with an installation-specific key from config/database.local.php
 * ('app_secret_key'). Never hardcodes keys and never reuses the database password.
 * PHP 7.3+ compatible.
 */

define('CAB_SECRET_PREFIX', 'enc:v1:');

/**
 * Derive a raw 32-byte key from config/database.local.php['app_secret_key'].
 * Returns null if no valid secret key is configured.
 */
function cab_secret_key(): ?string
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    try {
        $config = cab_database_config();
    } catch (Throwable $e) {
        $cached = null;
        return null;
    }

    $raw = isset($config['app_secret_key']) && is_string($config['app_secret_key'])
        ? trim($config['app_secret_key'])
        : '';

    if ($raw === '' || strlen($raw) < 32) {
        $cached = null;
        return null;
    }

    // Accept base64-encoded 32-byte key, 64-char hex key, or arbitrary 32+ char secret (hashed via SHA-256).
    if (preg_match('/\A[0-9a-f]{64}\z/i', $raw)) {
        $cached = hex2bin($raw);
        return $cached;
    }
    if (strpos($raw, 'base64:') === 0) {
        $decoded = base64_decode(substr($raw, 7), true);
        if (is_string($decoded) && strlen($decoded) === 32) {
            $cached = $decoded;
            return $cached;
        }
    }

    $cached = hash('sha256', $raw, true);
    return $cached;
}

function cab_secret_key_configured(): bool
{
    return cab_secret_key() !== null;
}

function cab_secret_is_encrypted(string $value): bool
{
    return strpos($value, CAB_SECRET_PREFIX) === 0;
}

/**
 * Encrypt a secret string with AES-256-GCM.
 * Returns empty string for empty input.
 * Throws RuntimeException if app_secret_key is not configured.
 */
function cab_secret_encrypt(string $plaintext): string
{
    if ($plaintext === '') {
        return '';
    }
    if (cab_secret_is_encrypted($plaintext)) {
        return $plaintext;
    }

    $key = cab_secret_key();
    if ($key === null) {
        throw new RuntimeException('Installation secret key (app_secret_key) is not configured in config/database.local.php.');
    }

    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new RuntimeException('Unable to encrypt secret value.');
    }

    return CAB_SECRET_PREFIX . base64_encode($iv . $tag . $ciphertext);
}

/**
 * Decrypt a secret string encrypted with cab_secret_encrypt().
 * Safely returns legacy plaintext values as-is so existing configurations keep working.
 * Returns '' if decryption fails (wrong/missing key or corrupted value).
 */
function cab_secret_decrypt(string $stored): string
{
    if ($stored === '') {
        return '';
    }
    if (!cab_secret_is_encrypted($stored)) {
        // Legacy plaintext credential: preserve availability without throwing.
        return $stored;
    }

    $key = cab_secret_key();
    if ($key === null) {
        return '';
    }

    $blob = base64_decode(substr($stored, strlen(CAB_SECRET_PREFIX)), true);
    if (!is_string($blob) || strlen($blob) < 28) {
        return '';
    }

    $iv = substr($blob, 0, 12);
    $tag = substr($blob, 12, 16);
    $ciphertext = substr($blob, 28);

    $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return is_string($plaintext) ? $plaintext : '';
}

/**
 * Redact known secret values from any error/response message before storing or displaying.
 */
function cab_secret_redact(string $message, array $secrets = []): string
{
    foreach ($secrets as $secret) {
        if (is_string($secret) && strlen($secret) >= 4) {
            $message = str_replace($secret, '[REDACTED]', $message);
        }
    }
    // Redact common bearer/token patterns
    $message = preg_replace('/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i', 'Bearer [REDACTED]', $message);
    $message = preg_replace('/enc:v1:[A-Za-z0-9+\/=]+/', '[REDACTED]', $message);
    return mb_substr(trim($message), 0, 500, 'UTF-8');
}
