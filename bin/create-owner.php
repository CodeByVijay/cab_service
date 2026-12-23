<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/installation.php';

if ($argc !== 4 || !function_exists('posix_isatty') || !posix_isatty(STDIN)) {
    fwrite(STDERR, "Run in an interactive terminal: php bin/create-owner.php USERNAME EMAIL 'Display Name'\n");
    exit(1);
}

$username = strtolower(trim($argv[1]));
$email = strtolower(trim($argv[2]));
$name = trim($argv[3]);
if (!preg_match('/\A[a-z0-9][a-z0-9_.-]{2,79}\z/D', $username)
    || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || $name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 120) {
    fwrite(STDERR, "Enter a valid username, email and display name.\n");
    exit(1);
}

exec('stty -g', $terminal, $status);
if ($status !== 0 || empty($terminal)) {
    fwrite(STDERR, "Cannot access the terminal settings.\n");
    exit(1);
}
exec('stty -echo', $unused, $status);
if ($status !== 0) {
    fwrite(STDERR, "Cannot disable password echo.\n");
    exit(1);
}
$restoreTerminal = static function () use ($terminal): void {
    exec('stty ' . escapeshellarg($terminal[0]));
};
register_shutdown_function($restoreTerminal);

try {
    fwrite(STDERR, 'Password: ');
    $password = fgets(STDIN);
    fwrite(STDERR, "\nConfirm password: ");
    $confirmation = fgets(STDIN);
} finally {
    $restoreTerminal();
    fwrite(STDERR, "\n");
}

if (!is_string($password) || !is_string($confirmation)) {
    fwrite(STDERR, "Password entry was interrupted.\n");
    exit(1);
}
$password = rtrim($password, "\r\n");
$confirmation = rtrim($confirmation, "\r\n");
if ($password !== $confirmation || !cab_valid_new_password($password)) {
    fwrite(STDERR, CAB_ADMIN_PASSWORD_RULE_MESSAGE . PHP_EOL);
    exit(1);
}

try {
    $hash = cab_hash_password($password);
    if (!cab_install_owner(cab_pdo(), $username, $email, $name, $hash)) {
        fwrite(STDERR, "Initial administrator setup is already complete.\n");
        exit(1);
    }
    fwrite(STDOUT, "Owner administrator created.\n");
} catch (Throwable $failure) {
    $message = $failure instanceof PDOException && $failure->getCode() === '23000'
        ? "An owner administrator, username or email already exists.\n"
        : "Owner creation failed. Check the database configuration and B1 schema.\n";
    fwrite(STDERR, $message);
    exit(1);
}
