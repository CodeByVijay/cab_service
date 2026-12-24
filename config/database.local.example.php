<?php

return [
    'host' => 'YOUR_DATABASE_HOST',
    'port' => 3306,
    'name' => 'YOUR_DATABASE_NAME',
    'user' => 'YOUR_DATABASE_USER',
    'password' => 'YOUR_DATABASE_PASSWORD',
    'charset' => 'utf8mb4',
    'company_timezone' => 'Asia/Kolkata',
    'customer_calling_code' => '+91',
    'booking_require_permit' => false,
    'allow_local_http' => false,
    'setup_enabled' => false,
    'setup_key' => '',
    'demo_installation' => false,
    // Optional restricted demo account credentials shown on admin/login.php ONLY when
    // 'demo_installation' is strictly true and both values are non-empty. Never use Owner credentials.
    'demo_login_email' => '',
    'demo_login_password' => '',
    // Installation-specific secret key (32+ random chars, or 64 hex chars, or "base64:<44-char>")
    // used for authenticated AES-256-GCM encryption of SMTP/WhatsApp credentials and queued tracking tokens.
    // Generate with: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    'app_secret_key' => '',
    // Optional public base URL used by the CLI notification worker when generating customer links
    // (e.g. 'https://bookings.example.com' or 'https://example.com/cab'). Leave empty to fall back to config/site.php.
    'app_base_url' => '',
];
