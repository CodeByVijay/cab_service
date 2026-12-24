<?php
/**
 * VeloCab: Email SMTP, WhatsApp HTTP, Event Queueing & Worker Delivery.
 *
 * Uses local PHP 7.3-compatible PHPMailer (app/vendor/phpmailer) for SMTP delivery
 * and PHP cURL with strict SSRF protection for WhatsApp Cloud API / compatible HTTP APIs.
 * Never contacts real external services on dedicated demo installations.
 * PHP 7.3+ compatible.
 */

require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/data/notifications.php';
require_once __DIR__ . '/data/system-settings.php';

/**
 * Dedicated demo installations MUST block all external email/WhatsApp/test delivery,
 * regardless of the visible Demo Mode toggle state.
 */
function notif_demo_blocked(): bool
{
    return settings_demo_installation();
}

/**
 * Strip CR/LF/NUL characters to prevent email header injection.
 */
function notif_clean_header_value(string $value, int $max = 200): string
{
    $clean = str_replace(["\r", "\n", "\0"], ' ', $value);
    $clean = preg_replace('/\s+/', ' ', $clean);
    return mb_substr(trim((string) $clean), 0, $max, 'UTF-8');
}

/**
 * Validate and normalize an email address for SMTP headers.
 */
function notif_clean_email(string $email): string
{
    $clean = strtolower(trim(str_replace(["\r", "\n", "\0"], '', $email)));
    if ($clean === '' || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    return $clean;
}

/**
 * Normalize a mobile number to digits with leading country code (no '+') for WhatsApp APIs.
 */
function notif_normalize_whatsapp_mobile(string $mobile, string $defaultCallingCode = '+91'): string
{
    $trimmed = trim($mobile);
    $hasPlus = strpos($trimmed, '+') === 0;
    $digits = preg_replace('/\D+/', '', $trimmed);
    if ($digits === '' || strlen($digits) < 7 || strlen($digits) > 15) {
        return '';
    }
    if (!$hasPlus && strlen($digits) === 10) {
        $cc = preg_replace('/\D+/', '', $defaultCallingCode);
        if ($cc !== '') {
            $digits = $cc . $digits;
        }
    }
    return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : '';
}

/**
 * Resolve public base URL for links inside queued emails/WhatsApp messages (works in CLI cron too).
 */
function notif_app_base_url(?array $site = null): string
{
    try {
        $cfg = cab_database_config();
        if (!empty($cfg['app_base_url']) && is_string($cfg['app_base_url'])) {
            $url = rtrim(trim($cfg['app_base_url']), '/');
            if (preg_match('/\Ahttps?:\/\/[^\s]+\z/i', $url)) {
                return $url;
            }
        }
    } catch (Throwable $e) {
        // Fall through to site config
    }
    if (is_array($site) && !empty($site['url']) && is_string($site['url'])) {
        return rtrim(trim($site['url']), '/');
    }
    return '';
}

/**
 * Load site config safely for CLI or web context.
 */
function notif_load_site(): array
{
    global $site;
    if (is_array($site) && !empty($site['business_name'])) {
        return $site;
    }
    $path = __DIR__ . '/../config/site.php';
    if (is_file($path)) {
        require $path;
        if (isset($site) && is_array($site)) {
            return $site;
        }
    }
    return ['business_name' => 'VeloCab', 'email' => '', 'phone' => '', 'currency_code' => 'INR', 'colors' => []];
}

/**
 * Validate an outbound webhook/API URL against SSRF, non-HTTPS, credentials, and private/internal IPs.
 * Returns normalized URL string on success or throws DomainException on invalid/unsafe URL.
 */
function notif_validate_outbound_url(string $url, ?array &$resolvedIps = null): string
{
    $resolvedIps = [];
    $url = trim($url);
    if ($url === '' || preg_match('/[\r\n\0\s]/', $url)) {
        throw new DomainException('Enter a valid HTTPS API endpoint URL.');
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        throw new DomainException('Enter a valid HTTPS API endpoint URL.');
    }
    if (strtolower((string) $parts['scheme']) !== 'https') {
        throw new DomainException('Only HTTPS API endpoints are permitted for WhatsApp delivery.');
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        throw new DomainException('Do not embed credentials inside the API URL.');
    }

    $host = strtolower(trim((string) $parts['host'], '[]'));
    if ($host === '' || $host === 'localhost' || substr($host, -6) === '.local' || substr($host, -9) === '.internal') {
        throw new DomainException('Private or internal API hosts are not permitted.');
    }

    $port = isset($parts['port']) ? (int) $parts['port'] : 443;
    if ($port !== 443) {
        throw new DomainException('Only standard HTTPS port 443 is permitted for WhatsApp API endpoints.');
    }

    // Direct IP literal check
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new DomainException('Private, loopback, or reserved IP addresses are not permitted.');
        }
        $resolvedIps = [$host];
        return $url;
    }

    // Resolve DNS and verify all resolved IPs are public (prevents SSRF to internal networks).
    $ips = [];
    if (function_exists('dns_get_record')) {
        $recordsA = @dns_get_record($host, DNS_A);
        if (is_array($recordsA)) {
            foreach ($recordsA as $rec) {
                if (!empty($rec['ip'])) {
                    $ips[] = (string) $rec['ip'];
                }
            }
        }
        $recordsAAAA = @dns_get_record($host, DNS_AAAA);
        if (is_array($recordsAAAA)) {
            foreach ($recordsAAAA as $rec) {
                if (!empty($rec['ipv6'])) {
                    $ips[] = (string) $rec['ipv6'];
                }
            }
        }
    }
    if (!$ips) {
        $resolved = @gethostbynamel($host);
        if (is_array($resolved)) {
            $ips = $resolved;
        }
    }
    if (!$ips) {
        throw new DomainException('Unable to resolve API hostname.');
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new DomainException('API hostname resolves to a private or reserved network address and is blocked.');
        }
    }

    $resolvedIps = array_values(array_unique($ips));
    return $url;
}

/**
 * Build CURLOPT_RESOLVE entries to pin the validated public IP and prevent DNS rebinding.
 */
function notif_curl_resolve_entries(string $url, array $resolvedIps): array
{
    if (!$resolvedIps) {
        return [];
    }
    $parts = parse_url($url);
    $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
        return [];
    }
    $port = isset($parts['port']) ? (int) $parts['port'] : 443;
    $formatted = [];
    foreach ($resolvedIps as $ip) {
        $formatted[] = strpos($ip, ':') !== false ? ('[' . $ip . ']') : $ip;
    }
    return [$host . ':' . $port . ':' . implode(',', $formatted)];
}

/**
 * Load local PHPMailer classes (PHP 7.3+ compatible).
 */
function notif_load_phpmailer(): void
{
    $base = __DIR__ . '/vendor/phpmailer/src';
    require_once $base . '/Exception.php';
    require_once $base . '/SMTP.php';
    require_once $base . '/PHPMailer.php';
}

/**
 * Configure a PHPMailer instance from saved company email settings.
 */
function notif_configure_phpmailer(array $config): \PHPMailer\PHPMailer\PHPMailer
{
    notif_load_phpmailer();

    $host = notif_clean_header_value((string) ($config['host'] ?? ''), 190);
    $port = (int) ($config['port'] ?? 587);
    $encryption = (string) ($config['encryption'] ?? 'tls');
    $authEnabled = !empty($config['auth_enabled']);
    $username = notif_clean_header_value((string) ($config['username'] ?? ''), 190);
    $password = cab_secret_decrypt((string) ($config['password'] ?? ''));
    $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));

    if ($host === '' || $port < 1 || $port > 65535) {
        throw new DomainException('Configure a valid SMTP host and port before sending.');
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = $port;
    $mail->Timeout = $timeout;
    $mail->CharSet = 'UTF-8';
    $mail->SMTPAutoTLS = ($encryption === 'tls');
    $mail->SMTPDebug = 0;

    if ($encryption === 'ssl') {
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($encryption === 'tls') {
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mail->SMTPSecure = '';
    }

    $mail->SMTPAuth = $authEnabled;
    if ($authEnabled) {
        $mail->Username = $username;
        $mail->Password = $password;
    }

    return $mail;
}

/**
 * Test SMTP connection (connect, EHLO, TLS, AUTH, QUIT) without sending an email.
 * Returns ['ok' => bool, 'status' => string, 'message' => string].
 */
function notif_smtp_test_connection(array $config, ?callable $transport = null): array
{
    if (notif_demo_blocked()) {
        return ['ok' => false, 'status' => 'skipped', 'message' => 'External SMTP test blocked on dedicated demo installation.'];
    }
    $secret = cab_secret_decrypt((string) ($config['password'] ?? ''));
    if ($transport !== null) {
        return $transport('smtp_connect', $config, []);
    }

    try {
        $mail = notif_configure_phpmailer($config);
        $connected = $mail->smtpConnect();
        if (!$connected) {
            return ['ok' => false, 'status' => 'failed', 'message' => 'SMTP connection failed.'];
        }
        $mail->smtpClose();
        return ['ok' => true, 'status' => 'accepted', 'message' => 'SMTP connection and authentication succeeded.'];
    } catch (Throwable $e) {
        return [
            'ok' => false,
            'status' => 'failed',
            'message' => cab_secret_redact($e->getMessage(), [$secret]),
        ];
    }
}

/**
 * Send a single email via SMTP (supports HTML body, plain-text fallback, and PDF attachments).
 * $attachments: array of ['content' => binaryString, 'filename' => 'file.pdf', 'mime' => 'application/pdf']
 * Returns ['ok' => bool, 'status' => 'accepted'|'failed'|'skipped', 'message_id' => string, 'summary' => string, 'error' => string].
 */
function notif_send_email(
    array $config,
    string $toEmail,
    string $toName,
    string $subject,
    string $body,
    bool $isHtml = true,
    array $attachments = [],
    ?callable $transport = null
): array {
    if (notif_demo_blocked()) {
        return [
            'ok' => false,
            'status' => 'skipped',
            'message_id' => '',
            'summary' => 'Blocked on dedicated demo installation.',
            'error' => 'External email delivery is blocked on dedicated demo installations.',
        ];
    }

    $to = notif_clean_email($toEmail);
    if ($to === '') {
        return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Invalid recipient email address.'];
    }
    $fromEmail = notif_clean_email((string) ($config['sender_email'] ?? ''));
    if ($fromEmail === '') {
        return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Configure a valid sender email address.'];
    }

    $safeToName = notif_clean_header_value($toName, 120);
    $safeFromName = notif_clean_header_value((string) ($config['sender_name'] ?? ''), 120);
    $safeSubject = notif_clean_header_value($subject, 200);
    if ($safeSubject === '') {
        $safeSubject = 'Notification';
    }

    $replyEmail = notif_clean_email((string) ($config['reply_to_email'] ?? ''));
    $replyName = notif_clean_header_value((string) ($config['reply_to_name'] ?? ''), 120);
    $secret = cab_secret_decrypt((string) ($config['password'] ?? ''));

    if ($transport !== null) {
        return $transport('email', $config, [
            'to' => $to,
            'to_name' => $safeToName,
            'from' => $fromEmail,
            'from_name' => $safeFromName,
            'reply_to' => $replyEmail,
            'subject' => $safeSubject,
            'body' => $body,
            'is_html' => $isHtml,
            'attachments_count' => count($attachments),
        ]);
    }

    try {
        $mail = notif_configure_phpmailer($config);
        $mail->setFrom($fromEmail, $safeFromName);
        if ($replyEmail !== '') {
            $mail->addReplyTo($replyEmail, $replyName);
        }
        $mail->addAddress($to, $safeToName);
        $mail->Subject = $safeSubject;

        if ($isHtml) {
            $mail->isHTML(true);
            $mail->Body = $body;
            $mail->AltBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</tr>'], "\n", $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        } else {
            $mail->isHTML(false);
            $mail->Body = $body;
        }

        foreach ($attachments as $att) {
            if (!empty($att['content']) && is_string($att['content'])) {
                $fname = notif_clean_header_value((string) ($att['filename'] ?? 'document.pdf'), 120);
                $fname = preg_replace('/[^A-Za-z0-9._-]/', '_', $fname);
                $mime = (string) ($att['mime'] ?? 'application/pdf');
                $mail->addStringAttachment($att['content'], $fname, 'base64', $mime);
            }
        }

        $mail->send();
        $msgId = notif_clean_header_value((string) $mail->getLastMessageID(), 120);
        return [
            'ok' => true,
            'status' => 'accepted',
            'message_id' => $msgId,
            'summary' => 'Accepted by SMTP server' . ($msgId !== '' ? ' (' . $msgId . ')' : ''),
            'error' => '',
        ];
    } catch (Throwable $e) {
        return [
            'ok' => false,
            'status' => 'failed',
            'message_id' => '',
            'summary' => '',
            'error' => cab_secret_redact($e->getMessage(), [$secret]),
        ];
    }
}

/**
 * Look up a dot-separated path inside a decoded JSON array.
 */
function notif_array_get_path(array $data, string $path)
{
    $current = $data;
    foreach (explode('.', $path) as $segment) {
        if (!is_array($current) || !array_key_exists($segment, $current)) {
            return null;
        }
        $current = $current[$segment];
    }
    return $current;
}

/**
 * Execute a hardened HTTPS POST request with SSRF validation and no redirects.
 */
function notif_http_post_json(string $url, array $headers, string $jsonBody, int $timeout, ?callable $transport = null): array
{
    if ($transport !== null) {
        return $transport('http_post', ['url' => $url, 'headers' => $headers, 'body' => $jsonBody, 'timeout' => $timeout], []);
    }

    $resolvedIps = [];
    $safeUrl = notif_validate_outbound_url($url, $resolvedIps);
    $ch = curl_init($safeUrl);
    if ($ch === false) {
        return ['http_code' => 0, 'body' => '', 'error' => 'Unable to initialize HTTP client.'];
    }

    $curlOpts = [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonBody,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ];
    $resolveEntries = notif_curl_resolve_entries($safeUrl, $resolvedIps);
    if ($resolveEntries) {
        $curlOpts[CURLOPT_RESOLVE] = $resolveEntries;
    }
    curl_setopt_array($ch, $curlOpts);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['http_code' => 0, 'body' => '', 'error' => $curlErr !== '' ? $curlErr : 'HTTP request failed.'];
    }

    return ['http_code' => $httpCode, 'body' => (string) $response, 'error' => ''];
}

/**
 * Execute a hardened HTTPS GET request for Meta Cloud API connection test.
 */
function notif_http_get_json(string $url, array $headers, int $timeout, ?callable $transport = null): array
{
    if ($transport !== null) {
        return $transport('http_get', ['url' => $url, 'headers' => $headers, 'timeout' => $timeout], []);
    }

    $resolvedIps = [];
    $safeUrl = notif_validate_outbound_url($url, $resolvedIps);
    $ch = curl_init($safeUrl);
    if ($ch === false) {
        return ['http_code' => 0, 'body' => '', 'error' => 'Unable to initialize HTTP client.'];
    }

    $curlOpts = [
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ];
    $resolveEntries = notif_curl_resolve_entries($safeUrl, $resolvedIps);
    if ($resolveEntries) {
        $curlOpts[CURLOPT_RESOLVE] = $resolveEntries;
    }
    curl_setopt_array($ch, $curlOpts);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['http_code' => 0, 'body' => '', 'error' => $curlErr !== '' ? $curlErr : 'HTTP request failed.'];
    }

    return ['http_code' => $httpCode, 'body' => (string) $response, 'error' => ''];
}

/**
 * Test WhatsApp API connection (Meta Cloud API supports read-only phone number check).
 * Generic compatible_api validates endpoint & headers without guessing an unsupported GET endpoint.
 */
function notif_whatsapp_test_connection(array $config, ?callable $transport = null): array
{
    if (notif_demo_blocked()) {
        return ['ok' => false, 'status' => 'skipped', 'message' => 'External WhatsApp test blocked on dedicated demo installation.'];
    }

    $provider = (string) ($config['provider'] ?? 'meta_cloud');
    $baseUrl = rtrim((string) ($config['api_base_url'] ?? ''), '/');
    $path = trim((string) ($config['endpoint_path'] ?? ''), '/');
    $secret = cab_secret_decrypt((string) ($config['credential'] ?? ''));
    $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));

    try {
        notif_validate_outbound_url($baseUrl);
    } catch (DomainException $e) {
        return ['ok' => false, 'status' => 'failed', 'message' => $e->getMessage()];
    }

    if ($provider === 'meta_cloud') {
        $phoneId = preg_replace('/[^0-9A-Za-z_-]/', '', (string) ($config['phone_number_id'] ?? ''));
        if ($phoneId === '') {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Phone Number ID is required for Meta WhatsApp Cloud API.'];
        }
        if ($secret === '') {
            return ['ok' => false, 'status' => 'failed', 'message' => 'API access token is required for Meta WhatsApp Cloud API.'];
        }
        $url = $baseUrl . ($path !== '' ? '/' . $path : '') . '/' . $phoneId . '?fields=display_phone_number,verified_name';
        $headers = ['Authorization: Bearer ' . $secret, 'Accept: application/json'];
        $res = notif_http_get_json($url, $headers, $timeout, $transport);
        if ($res['http_code'] >= 200 && $res['http_code'] < 300) {
            $decoded = json_decode($res['body'], true);
            $name = is_array($decoded) ? (string) ($decoded['verified_name'] ?? $decoded['display_phone_number'] ?? '') : '';
            return ['ok' => true, 'status' => 'accepted', 'message' => 'Meta Cloud API connection succeeded' . ($name !== '' ? ' (' . $name . ')' : '') . '.'];
        }
        $err = $res['error'] !== '' ? $res['error'] : ('HTTP ' . $res['http_code'] . ': ' . mb_substr($res['body'], 0, 200, 'UTF-8'));
        return ['ok' => false, 'status' => 'failed', 'message' => cab_secret_redact($err, [$secret])];
    }

    if ($provider === 'compatible_api') {
        $tplJson = trim((string) ($config['payload_template_json'] ?? ''));
        if ($tplJson === '' || !is_array(json_decode($tplJson, true))) {
            return ['ok' => false, 'status' => 'failed', 'message' => 'Generic API requires a valid JSON payload template. Endpoint format check failed.'];
        }
        return ['ok' => true, 'status' => 'accepted', 'message' => 'Endpoint passed HTTPS/SSRF validation and JSON payload template is valid. Use Send Test Message to verify provider acceptance.'];
    }

    return ['ok' => false, 'status' => 'failed', 'message' => 'Unsupported WhatsApp provider format: ' . $provider];
}

/**
 * Send a WhatsApp message via Meta Cloud API or generic configurable HTTP API.
 * Returns ['ok' => bool, 'status' => 'accepted'|'failed'|'skipped', 'message_id' => string, 'summary' => string, 'error' => string].
 */
function notif_send_whatsapp(
    array $config,
    string $recipientMobile,
    string $messageBody,
    array $options = [],
    ?callable $transport = null
): array {
    if (notif_demo_blocked()) {
        return [
            'ok' => false,
            'status' => 'skipped',
            'message_id' => '',
            'summary' => 'Blocked on dedicated demo installation.',
            'error' => 'External WhatsApp delivery is blocked on dedicated demo installations.',
        ];
    }

    $to = notif_normalize_whatsapp_mobile($recipientMobile, (string) ($config['default_calling_code'] ?? '+91'));
    if ($to === '') {
        return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Invalid WhatsApp recipient mobile number.'];
    }

    $provider = (string) ($config['provider'] ?? 'meta_cloud');
    $baseUrl = rtrim((string) ($config['api_base_url'] ?? ''), '/');
    $path = trim((string) ($config['endpoint_path'] ?? ''), '/');
    $authType = (string) ($config['auth_type'] ?? 'bearer_token');
    $secret = cab_secret_decrypt((string) ($config['credential'] ?? ''));
    $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));
    $tplName = trim((string) ($options['template_name'] ?? $config['default_template_name'] ?? ''));
    $tplLang = trim((string) ($options['template_lang'] ?? $config['default_template_lang'] ?? 'en'));
    $tplParams = is_array($options['template_params'] ?? null) ? array_values($options['template_params']) : [];

    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($authType === 'bearer_token' && $secret !== '') {
        $headers[] = 'Authorization: Bearer ' . $secret;
    } elseif ($authType === 'api_key' && $secret !== '') {
        $headers[] = 'X-API-Key: ' . $secret;
    }

    if ($provider === 'meta_cloud') {
        $phoneId = preg_replace('/[^0-9A-Za-z_-]/', '', (string) ($config['phone_number_id'] ?? ''));
        if ($phoneId === '' || $secret === '') {
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Meta WhatsApp Cloud API requires Phone Number ID and access token.'];
        }
        $url = $baseUrl . ($path !== '' ? '/' . $path : '') . '/' . $phoneId . '/messages';

        if ($tplName !== '') {
            $components = [];
            if ($tplParams) {
                $bodyParams = [];
                foreach ($tplParams as $val) {
                    $bodyParams[] = ['type' => 'text', 'text' => mb_substr((string) $val, 0, 1024, 'UTF-8')];
                }
                $components[] = ['type' => 'body', 'parameters' => $bodyParams];
            }
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $tplName,
                    'language' => ['code' => $tplLang !== '' ? $tplLang : 'en'],
                    'components' => $components,
                ],
            ];
        } else {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => ['preview_url' => true, 'body' => mb_substr($messageBody, 0, 4096, 'UTF-8')],
            ];
        }

        try {
            $res = notif_http_post_json($url, $headers, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $timeout, $transport);
        } catch (DomainException $e) {
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => $e->getMessage()];
        }

        $decoded = json_decode($res['body'], true);
        if ($res['http_code'] >= 200 && $res['http_code'] < 300 && is_array($decoded) && !empty($decoded['messages'][0]['id'])) {
            $msgId = mb_substr((string) $decoded['messages'][0]['id'], 0, 120, 'UTF-8');
            return [
                'ok' => true,
                'status' => 'accepted',
                'message_id' => $msgId,
                'summary' => 'Accepted by Meta Cloud API (' . $msgId . ')',
                'error' => '',
            ];
        }
        $err = $res['error'] !== ''
            ? $res['error']
            : (is_array($decoded) && isset($decoded['error']['message'])
                ? (string) $decoded['error']['message']
                : ('HTTP ' . $res['http_code'] . ': ' . mb_substr($res['body'], 0, 200, 'UTF-8')));
        return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => cab_secret_redact($err, [$secret])];
    }

    if ($provider === 'compatible_api') {
        $url = $baseUrl . ($path !== '' ? '/' . $path : '');

        // Merge optional extra headers JSON
        $extraHeadersRaw = trim((string) ($config['request_headers_json'] ?? ''));
        if ($extraHeadersRaw !== '') {
            $extraHeaders = json_decode($extraHeadersRaw, true);
            if (!is_array($extraHeaders)) {
                return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Invalid JSON in custom request headers.'];
            }
            foreach ($extraHeaders as $hk => $hv) {
                $cleanKey = preg_replace('/[^A-Za-z0-9-]/', '', (string) $hk);
                $cleanVal = notif_clean_header_value(str_replace('{{credential}}', $secret, (string) $hv), 500);
                if ($cleanKey !== '') {
                    $headers[] = $cleanKey . ': ' . $cleanVal;
                }
            }
        }

        $tplJsonRaw = trim((string) ($config['payload_template_json'] ?? ''));
        if ($tplJsonRaw === '') {
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Unsupported provider configuration: generic compatible API requires a JSON payload template.'];
        }
        $decodedTpl = json_decode($tplJsonRaw, true);
        if (!is_array($decodedTpl)) {
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Generic compatible API payload template must be valid JSON.'];
        }

        // Recursively replace safe placeholders inside JSON values.
        $replaceTokens = [
            '{{to}}' => $to,
            '{{message}}' => $messageBody,
            '{{template_name}}' => $tplName,
            '{{template_lang}}' => $tplLang !== '' ? $tplLang : 'en',
            '{{sender_number}}' => (string) ($config['sender_number'] ?? ''),
        ];
        $substitute = null;
        $substitute = function ($node) use (&$substitute, $replaceTokens, $tplParams) {
            if (is_array($node)) {
                $out = [];
                foreach ($node as $k => $v) {
                    $out[$k] = $substitute($v);
                }
                return $out;
            }
            if (is_string($node)) {
                if ($node === '{{params_json}}') {
                    return $tplParams;
                }
                return strtr($node, $replaceTokens);
            }
            return $node;
        };
        $payload = $substitute($decodedTpl);

        try {
            $res = notif_http_post_json($url, $headers, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $timeout, $transport);
        } catch (DomainException $e) {
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => $e->getMessage()];
        }

        if ($res['error'] !== '' || $res['http_code'] < 200 || $res['http_code'] >= 300) {
            $err = $res['error'] !== '' ? $res['error'] : ('HTTP ' . $res['http_code'] . ': ' . mb_substr($res['body'], 0, 200, 'UTF-8'));
            return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => cab_secret_redact($err, [$secret])];
        }

        $decoded = json_decode($res['body'], true);
        $successKey = trim((string) ($config['success_response_key'] ?? ''));
        $successVal = trim((string) ($config['success_response_value'] ?? ''));
        if ($successKey !== '') {
            if (!is_array($decoded)) {
                return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Provider returned non-JSON response; could not verify success key "' . $successKey . '".'];
            }
            $actual = notif_array_get_path($decoded, $successKey);
            $actualStr = is_bool($actual) ? ($actual ? 'true' : 'false') : (string) $actual;
            if ($successVal !== '' ? strcasecmp($actualStr, $successVal) !== 0 : empty($actual)) {
                return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => cab_secret_redact('Provider response did not match success mapping (' . $successKey . '=' . $actualStr . ').', [$secret])];
            }
        }

        $msgId = '';
        if (is_array($decoded)) {
            foreach (['message_id', 'id', 'data.id', 'messages.0.id'] as $idPath) {
                $candidate = notif_array_get_path($decoded, $idPath);
                if (is_scalar($candidate) && (string) $candidate !== '') {
                    $msgId = mb_substr((string) $candidate, 0, 120, 'UTF-8');
                    break;
                }
            }
        }
        return [
            'ok' => true,
            'status' => 'accepted',
            'message_id' => $msgId,
            'summary' => 'Accepted by provider HTTP ' . $res['http_code'] . ($msgId !== '' ? ' (' . $msgId . ')' : ''),
            'error' => '',
        ];
    }

    return ['ok' => false, 'status' => 'failed', 'message_id' => '', 'summary' => '', 'error' => 'Unsupported WhatsApp provider format: ' . $provider];
}

/**
 * Resolve the best active template for an event/channel/recipient/language.
 * Falls back to English ('en') if recipient language template is missing.
 */
function notif_resolve_template(PDO $db, array $event, string $channel, string $recipientType, string $language = 'en'): ?array
{
    $tplIds = json_decode((string) ($event['template_ids_json'] ?? '{}'), true);
    if (is_array($tplIds) && !empty($tplIds[$channel])) {
        $chosen = notif_template_find($db, (int) $tplIds[$channel]);
        if ($chosen && !empty($chosen['is_active'])) {
            return $chosen;
        }
    }

    $eventKey = (string) $event['event_key'];
    $langs = [$language];
    if ($language !== 'en') {
        $langs[] = 'en';
    }
    foreach ($langs as $lang) {
        $stmt = $db->prepare('SELECT * FROM message_templates
            WHERE event_key = ? AND channel = ? AND recipient_type = ? AND language = ? AND is_active = 1
            ORDER BY id ASC LIMIT 1');
        $stmt->execute([$eventKey, $channel, $recipientType, $lang]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }
    }
    return null;
}

/**
 * Render template with HTML-escaped values for HTML emails to prevent XSS/injection.
 */
function notif_render_template(string $template, array $values, bool $escapeValues = false): string
{
    return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static function (array $m) use ($values, $escapeValues): string {
        $key = strtolower($m[1]);
        if (!array_key_exists($key, $values)) {
            return '';
        }
        $val = (string) $values[$key];
        return $escapeValues ? htmlspecialchars($val, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $val;
    }, $template);
}

/**
 * Queue notifications for a business event.
 * Respects event enabled flag, global/channel toggles, active templates, recipient types,
 * language preference, and deduplication.
 *
 * $context keys:
 *  - reference_type (string), reference_id (int)
 *  - booking_id (int|null)
 *  - variables (array): template variable overrides
 *  - recipients (array): keyed by 'customer'|'staff'|'driver' -> list of ['id'=>int,'name'=>string,'email'=>string,'mobile'=>string,'language'=>'en']
 *  - dedupe_suffix (string): optional discriminator (e.g. proof id, revision number)
 *  - direct_tracking_token (string): optional raw token, stored encrypted in payload_json if provided
 *  - document (array): optional ['type'=>'invoice|payment|quotation|confirmation|refund','id'=>int,'booking_id'=>int]
 */
function notif_queue_event(PDO $db, string $eventKey, array $context): int
{
    $stmt = $db->prepare('SELECT * FROM notification_events WHERE event_key = ? LIMIT 1');
    $stmt->execute([$eventKey]);
    $event = $stmt->fetch();
    if (!$event || empty($event['is_enabled'])) {
        return 0;
    }

    // Skip deferred scheduled reminders until a scheduler is enabled.
    if (($event['delivery_timing'] ?? 'immediate') === 'scheduled') {
        return 0;
    }

    $global = notif_company_config($db, 'notifications', notif_settings_defaults());
    $allowedRecipients = json_decode((string) ($event['recipients_json'] ?? '[]'), true) ?: [];
    $allowedChannels = json_decode((string) ($event['channels_json'] ?? '[]'), true) ?: [];
    if (!$allowedRecipients || !$allowedChannels) {
        return 0;
    }

    $site = notif_load_site();
    $baseUrl = notif_app_base_url($site);
    $logo = !empty($site['logo_dark']) && $baseUrl !== '' ? ($baseUrl . '/' . ltrim((string) $site['logo_dark'], '/')) : '';
    $baseVars = [
        'company_name'        => (string) ($site['business_name'] ?? 'Company'),
        'company_logo_url'    => $logo,
        'brand_primary_color' => (string) ($site['colors']['primary'] ?? '#0F3D3E'),
        'brand_accent_color'  => (string) ($site['colors']['accent'] ?? '#C85A17'),
        'support_phone'       => (string) ($site['phone'] ?? ''),
        'support_email'       => (string) ($site['email'] ?? ''),
        'tracking_url'        => $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '',
        'quotation_url'       => $baseUrl !== '' ? ($baseUrl . '/quotation.php') : '',
        'invoice_url'         => $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '',
    ];
    $vars = array_merge($baseVars, is_array($context['variables'] ?? null) ? $context['variables'] : []);

    $refType = mb_substr((string) ($context['reference_type'] ?? 'event'), 0, 40, 'UTF-8');
    $refId = (int) ($context['reference_id'] ?? 0);
    $dedupeSuffix = mb_substr((string) ($context['dedupe_suffix'] ?? ''), 0, 40, 'UTF-8');
    $recipientsMap = is_array($context['recipients'] ?? null) ? $context['recipients'] : [];

    // If staff recipients weren't explicitly provided, pull from email.internal_recipients
    if (in_array('staff', $allowedRecipients, true) && empty($recipientsMap['staff'])) {
        $emailCfg = notif_company_config($db, 'email', notif_email_defaults($site));
        $staffEmails = array_filter(array_map('trim', explode(',', (string) ($emailCfg['internal_recipients'] ?? ''))));
        $recipientsMap['staff'] = [];
        foreach ($staffEmails as $se) {
            if (notif_clean_email($se) !== '') {
                $recipientsMap['staff'][] = ['id' => null, 'name' => 'Operations Team', 'email' => $se, 'mobile' => '', 'language' => 'en'];
            }
        }
        if (empty($recipientsMap['staff']) && in_array('in_app', $allowedChannels, true)) {
            $recipientsMap['staff'][] = ['id' => null, 'name' => 'Operations Team', 'email' => '', 'mobile' => '', 'language' => 'en'];
        }
    }

    $demoBlocked = notif_demo_blocked();
    $queued = 0;

    // Optional encrypted direct tracking token (removed automatically once worker finishes).
    $encToken = '';
    if (!empty($context['direct_tracking_token']) && is_string($context['direct_tracking_token']) && cab_secret_key_configured()) {
        try {
            $encToken = cab_secret_encrypt($context['direct_tracking_token']);
        } catch (Throwable $e) {
            $encToken = '';
        }
    }

    foreach ($allowedRecipients as $rType) {
        $rList = $recipientsMap[$rType] ?? [];
        if (!is_array($rList) || !$rList) {
            continue;
        }
        foreach ($rList as $recipient) {
            if (!is_array($recipient)) {
                continue;
            }
            $rId = isset($recipient['id']) && (int) $recipient['id'] > 0 ? (int) $recipient['id'] : null;
            $rName = mb_substr(trim((string) ($recipient['name'] ?? '')), 0, 120, 'UTF-8');
            $rLang = in_array($recipient['language'] ?? 'en', ['en', 'hi'], true) ? (string) $recipient['language'] : 'en';
            $rVars = array_merge($vars, ['recipient_name' => $rName !== '' ? $rName : ($vars['customer_name'] ?? 'Customer')]);

            foreach ($allowedChannels as $channel) {
                // Skip SMS (no SMS provider adapter configured).
                if ($channel === 'sms') {
                    continue;
                }
                if ($channel === 'in_app') {
                    if (empty($global['in_app_enabled'])) {
                        continue;
                    }
                    $contact = 'admin-panel';
                } elseif ($channel === 'email') {
                    if (empty($global['global_enabled']) || empty($global['email_enabled'])) {
                        continue;
                    }
                    $contact = notif_clean_email((string) ($recipient['email'] ?? ''));
                    if ($contact === '') {
                        continue;
                    }
                } elseif ($channel === 'whatsapp') {
                    if (empty($global['global_enabled']) || empty($global['whatsapp_enabled'])) {
                        continue;
                    }
                    $contact = notif_normalize_whatsapp_mobile((string) ($recipient['mobile'] ?? ''));
                    if ($contact === '') {
                        continue;
                    }
                } else {
                    continue;
                }

                $tpl = notif_resolve_template($db, $event, $channel, $rType, $rLang);
                if (!$tpl) {
                    continue;
                }

                $isHtml = ($channel === 'email' && ($tpl['body_format'] ?? 'text') === 'html');
                $subject = $channel === 'email' ? notif_clean_header_value(notif_render_template((string) $tpl['subject'], $rVars, false), 200) : '';
                $renderedBody = notif_render_template((string) $tpl['body'], $rVars, $isHtml);
                if ($isHtml) {
                    $renderedBody = notif_sanitize_html_email($renderedBody);
                }

                $dedupeBase = $eventKey . '|' . $channel . '|' . $rType . '|' . $refType . ':' . $refId . '|' . $contact . ($dedupeSuffix !== '' ? '|' . $dedupeSuffix : '');
                $dedupeKey = sha1($dedupeBase);

                $payload = [];
                if ($channel === 'whatsapp' && !empty($tpl['provider_template_name'])) {
                    $payload['template_name'] = (string) $tpl['provider_template_name'];
                    $payload['template_lang'] = (string) ($tpl['provider_template_lang'] ?: $rLang);
                }
                if (!empty($context['document']) && is_array($context['document'])) {
                    $payload['document'] = $context['document'];
                }
                if ($encToken !== '') {
                    $payload['enc_tracking_token'] = $encToken;
                }

                $status = 'pending';
                $failureReason = '';
                if ($channel === 'in_app') {
                    $status = 'sent';
                } elseif ($demoBlocked) {
                    $status = 'skipped';
                    $failureReason = 'Blocked on dedicated demo installation.';
                }

                $inserted = notif_queue_insert($db, [
                    'dedupe_key'        => $dedupeKey,
                    'event_key'         => $eventKey,
                    'channel'           => $channel,
                    'recipient_type'    => $rType,
                    'recipient_id'      => $rId,
                    'recipient_name'    => $rName,
                    'recipient_contact' => $contact,
                    'template_id'       => (int) $tpl['id'],
                    'subject'           => $subject,
                    'rendered_body'     => $renderedBody,
                    'status'            => $status,
                    'failure_reason'    => $failureReason,
                    'payload_json'      => $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    'reference_type'    => $refType,
                    'reference_id'      => $refId > 0 ? $refId : null,
                ]);
                if ($inserted) {
                    $queued++;
                }
            }
        }
    }

    return $queued;
}

/**
 * Build a ready-to-queue notification context array from a booking ID.
 * Preserves corporate billing email when configured on the customer profile.
 */
function notif_booking_context(PDO $db, int $bookingId, array $overrides = []): array
{
    $row = notif_fetch_booking_recipient_data($db, $bookingId);
    if (!$row) {
        return $overrides;
    }

    $site = notif_load_site();
    $baseUrl = notif_app_base_url($site);
    $currency = (string) ($row['currency'] ?? $site['currency_code'] ?? 'INR');
    $fare = isset($row['fare_total']) && $row['fare_total'] !== '' ? ($currency . ' ' . number_format((float) $row['fare_total'], 2)) : '';
    $trackingUrl = $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '';
    if (!empty($overrides['direct_tracking_token']) && is_string($overrides['direct_tracking_token']) && $baseUrl !== '') {
        // Never embed the raw direct tracking token in queued rendered_body;
        // store it encrypted in payload_json and inject it only in memory at send time.
        if (cab_secret_key_configured()) {
            $trackingUrl = '{{__DIRECT_TRACKING_URL__}}';
        }
    }

    // Select corporate billing email when configured on booking/corporate account.
    $customerEmail = (string) ($row['customer_email'] ?? '');
    $corpDetails = !empty($row['corporate_details']) ? json_decode((string) $row['corporate_details'], true) : null;
    $corpSnapshot = !empty($row['corporate_snapshot']) ? json_decode((string) $row['corporate_snapshot'], true) : null;
    if (is_array($corpDetails) && !empty($corpDetails['corp_billing_email']) && notif_clean_email((string) $corpDetails['corp_billing_email']) !== '') {
        $customerEmail = (string) $corpDetails['corp_billing_email'];
    } elseif (is_array($corpSnapshot) && !empty($corpSnapshot['accounts_email']) && notif_clean_email((string) $corpSnapshot['accounts_email']) !== '') {
        $customerEmail = (string) $corpSnapshot['accounts_email'];
    } elseif (($row['customer_type'] ?? '') === 'corporate' && !empty($row['accounts_email']) && notif_clean_email((string) $row['accounts_email']) !== '') {
        $customerEmail = (string) $row['accounts_email'];
    }

    $vars = [
        'customer_name'    => (string) ($row['customer_name'] ?? 'Customer'),
        'booking_number'   => (string) ($row['reference'] ?? ''),
        'pickup_location'  => (string) ($row['pickup_address'] ?? ''),
        'destination'      => (string) ($row['drop_address'] ?? ''),
        'travel_datetime'  => (string) ($row['starts_at'] ?? ''),
        'vehicle_category' => (string) ($row['category_name'] ?? 'Cab'),
        'driver_name'      => (string) ($row['driver_name'] ?? ''),
        'driver_phone'     => (string) ($row['driver_mobile'] ?? ''),
        'agreed_fare'      => $fare,
        'tracking_url'     => $trackingUrl,
        'invoice_url'      => $trackingUrl,
    ];
    if (!empty($overrides['variables']) && is_array($overrides['variables'])) {
        $vars = array_merge($vars, $overrides['variables']);
    }

    $recipients = [
        'customer' => [[
            'id'       => isset($row['customer_id']) ? (int) $row['customer_id'] : null,
            'name'     => (string) ($row['customer_name'] ?? 'Customer'),
            'email'    => $customerEmail,
            'mobile'   => (string) ($row['customer_mobile'] ?? ''),
            'language' => 'en',
        ]],
    ];
    if (!empty($row['driver_id']) || !empty($row['driver_mobile'])) {
        $recipients['driver'] = [[
            'id'       => isset($row['driver_id']) ? (int) $row['driver_id'] : null,
            'name'     => (string) ($row['driver_name'] ?? 'Driver'),
            'email'    => '',
            'mobile'   => (string) ($row['driver_mobile'] ?? ''),
            'language' => 'en',
        ]];
    }
    if (!empty($overrides['recipients']) && is_array($overrides['recipients'])) {
        $recipients = array_merge($recipients, $overrides['recipients']);
    }

    return array_merge([
        'reference_type' => 'booking',
        'reference_id'   => $bookingId,
        'booking_id'     => $bookingId,
    ], $overrides, [
        'variables'  => $vars,
        'recipients' => $recipients,
    ]);
}

/**
 * Safe wrapper for business transactions: never throws, so notification issues
 * can never roll back a valid booking, payment, invoice, or settlement.
 */
function notif_queue_event_safe(PDO $db, string $eventKey, array $context): int
{
    try {
        return notif_queue_event($db, $eventKey, $context);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Queue a billing/booking document for email or WhatsApp delivery (manual Send/Resend).
 * Never creates duplicate financial documents or ledger records.
 */
function notif_queue_document(
    PDO $db,
    string $docType,
    int $docId,
    int $bookingId,
    string $channel,
    string $recipientEmailOrMobile,
    string $recipientName,
    int $actorId,
    array $options = []
): int {
    $allowedTypes = [
        'confirmation' => 'booking.confirmed',
        'quotation'    => 'quotation.issued',
        'payment'      => 'payment.receipt_generated',
        'invoice'      => 'invoice.generated',
        'refund'       => 'refund.processed',
    ];
    if (!isset($allowedTypes[$docType])) {
        throw new DomainException('Unsupported document type.');
    }
    if (!in_array($channel, ['email', 'whatsapp'], true)) {
        throw new DomainException('Select Email or WhatsApp.');
    }

    if ($channel === 'email') {
        $contact = notif_clean_email($recipientEmailOrMobile);
        if ($contact === '') {
            throw new DomainException('Enter a valid recipient email address.');
        }
    } else {
        $contact = notif_normalize_whatsapp_mobile($recipientEmailOrMobile);
        if ($contact === '') {
            throw new DomainException('Enter a valid recipient mobile number.');
        }
    }

    $eventKey = $allowedTypes[$docType];
    $site = notif_load_site();
    $baseUrl = notif_app_base_url($site);
    $vars = array_merge([
        'recipient_name'      => $recipientName !== '' ? $recipientName : 'Customer',
        'customer_name'       => $recipientName !== '' ? $recipientName : 'Customer',
        'company_name'        => (string) ($site['business_name'] ?? 'Company'),
        'brand_primary_color' => (string) ($site['colors']['primary'] ?? '#0F3D3E'),
        'brand_accent_color'  => (string) ($site['colors']['accent'] ?? '#C85A17'),
        'support_phone'       => (string) ($site['phone'] ?? ''),
        'support_email'       => (string) ($site['email'] ?? ''),
        'tracking_url'        => $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '',
        'invoice_url'         => $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '',
        'quotation_url'       => $baseUrl !== '' ? ($baseUrl . '/quotation.php') : '',
    ], is_array($options['variables'] ?? null) ? $options['variables'] : []);

    $stmt = $db->prepare('SELECT * FROM notification_events WHERE event_key = ? LIMIT 1');
    $stmt->execute([$eventKey]);
    $event = $stmt->fetch() ?: ['event_key' => $eventKey, 'template_ids_json' => '{}'];

    $tpl = notif_resolve_template($db, $event, $channel, 'customer', (string) ($options['language'] ?? 'en'));
    if ($tpl) {
        $isHtml = ($channel === 'email' && ($tpl['body_format'] ?? 'text') === 'html');
        $subject = $channel === 'email' ? notif_clean_header_value(notif_render_template((string) $tpl['subject'], $vars, false), 200) : '';
        $body = notif_render_template((string) $tpl['body'], $vars, $isHtml);
        if ($isHtml) {
            $body = notif_sanitize_html_email($body);
        }
    } else {
        $subject = $channel === 'email' ? ucfirst($docType) . ' Document — ' . ($vars['company_name'] ?? 'Company') : '';
        $body = 'Hello ' . ($vars['customer_name'] ?? 'Customer') . ', your ' . $docType . ' document is ready.';
    }

    $demoBlocked = notif_demo_blocked();
    $payload = ['document' => ['type' => $docType, 'id' => $docId, 'booking_id' => $bookingId]];
    if ($channel === 'whatsapp' && $tpl && !empty($tpl['provider_template_name'])) {
        $payload['template_name'] = (string) $tpl['provider_template_name'];
        $payload['template_lang'] = (string) ($tpl['provider_template_lang'] ?: 'en');
    }

    $id = notif_queue_insert_return_id($db, [
        'dedupe_key'        => null, // Manual Send/Resend allows intentional resends
        'event_key'         => $eventKey,
        'channel'           => $channel,
        'recipient_type'    => 'customer',
        'recipient_id'      => null,
        'recipient_name'    => mb_substr($recipientName, 0, 120, 'UTF-8'),
        'recipient_contact' => $contact,
        'template_id'       => $tpl ? (int) $tpl['id'] : null,
        'subject'           => $subject,
        'rendered_body'     => $body,
        'status'            => $demoBlocked ? 'skipped' : 'pending',
        'failure_reason'    => $demoBlocked ? 'Blocked on dedicated demo installation.' : '',
        'payload_json'      => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'reference_type'    => 'doc_' . $docType,
        'reference_id'      => $docId > 0 ? $docId : $bookingId,
    ]);

    cab_record_activity($db, $actorId, 'notifications.document.send.' . $docType . '.' . ($docId ?: $bookingId), $demoBlocked ? 'blocked' : 'success');
    return $id;
}

/**
 * Process a batch of pending notifications from notification_queue.
 * Uses atomic row claiming + stale lock recovery so concurrent workers stay safe.
 * Accepts optional $transport callback for isolated testing without external delivery.
 */
function notif_worker_process(PDO $db, int $batchSize = 20, ?callable $transport = null, ?callable $attachmentBuilder = null): array
{
    $batchSize = max(1, min(100, $batchSize));
    $workerId = substr(bin2hex(random_bytes(8)), 0, 16);
    $stats = ['claimed' => 0, 'accepted' => 0, 'failed' => 0, 'skipped' => 0, 'requeued' => 0];

    // Recover interrupted workers whose lock is older than 5 minutes.
    notif_queue_recover_stale($db, 300);

    $rows = notif_queue_claim($db, $batchSize, $workerId);
    $stats['claimed'] = count($rows);
    if (!$rows) {
        return $stats;
    }

    $site = notif_load_site();
    $global = notif_company_config($db, 'notifications', notif_settings_defaults());
    $emailCfg = notif_company_config($db, 'email', notif_email_defaults($site));
    $waCfg = notif_company_config($db, 'whatsapp', notif_whatsapp_defaults($site));
    $demoBlocked = notif_demo_blocked();

    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $channel = (string) $row['channel'];
        $attemptNo = ((int) ($row['retry_count'] ?? 0)) + 1;
        $maxRetries = max(1, (int) ($row['max_retries'] ?? 3));
        $payload = json_decode((string) ($row['payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            $payload = [];
        }

        // 1. Mandatory Demo Installation Block
        if ($demoBlocked) {
            notif_queue_finish($db, $id, 'skipped', '', 'Blocked on dedicated demo installation.', $attemptNo, null, $payload, $workerId);
            $stats['skipped']++;
            continue;
        }

        // 2. Check channel enable flags
        if ($channel === 'email' && (empty($global['global_enabled']) || empty($global['email_enabled']) || empty($emailCfg['enabled']))) {
            notif_queue_finish($db, $id, 'skipped', 'Email delivery disabled in settings.', '', $attemptNo, null, $payload, $workerId);
            $stats['skipped']++;
            continue;
        }
        if ($channel === 'whatsapp' && (empty($global['global_enabled']) || empty($global['whatsapp_enabled']) || empty($waCfg['enabled']))) {
            notif_queue_finish($db, $id, 'skipped', 'WhatsApp delivery disabled in settings.', '', $attemptNo, null, $payload, $workerId);
            $stats['skipped']++;
            continue;
        }
        if ($channel === 'in_app') {
            notif_queue_finish($db, $id, 'sent', 'In-app notification recorded.', '', $attemptNo, null, $payload, $workerId);
            $stats['accepted']++;
            continue;
        }

        // 3. Inject decrypted direct tracking token only in memory right before sending.
        $baseUrl = notif_app_base_url($site);
        $fallbackTrackingUrl = $baseUrl !== '' ? ($baseUrl . '/track-booking.php') : '';
        $outboundBody = (string) ($row['rendered_body'] ?? '');
        if (strpos($outboundBody, '{{__DIRECT_TRACKING_URL__}}') !== false) {
            $resolvedTrackingUrl = $fallbackTrackingUrl;
            if (!empty($payload['enc_tracking_token']) && is_string($payload['enc_tracking_token']) && $baseUrl !== '') {
                $rawToken = cab_secret_decrypt($payload['enc_tracking_token']);
                if ($rawToken !== '' && preg_match('/\A[0-9a-f]{64}\z/i', $rawToken)) {
                    $resolvedTrackingUrl = $baseUrl . '/track-booking.php?token=' . urlencode($rawToken);
                }
            }
            $outboundBody = str_replace('{{__DIRECT_TRACKING_URL__}}', $resolvedTrackingUrl, $outboundBody);
        }

        // 4. Revalidate document eligibility before delivery & attach PDF for emails
        $hasDocumentRef = !empty($payload['document']) && is_array($payload['document']);
        $attachments = [];
        if ($hasDocumentRef) {
            if ($channel === 'email' && $attachmentBuilder !== null) {
                $built = null;
                try {
                    $built = $attachmentBuilder($db, $payload['document']);
                } catch (Throwable $e) {
                    $built = null;
                }
                if (!is_array($built) || empty($built['content'])) {
                    notif_queue_finish($db, $id, 'skipped', '', 'Document is no longer eligible for delivery.', $attemptNo, null, $payload, $workerId);
                    $stats['skipped']++;
                    continue;
                }
                $attachments[] = $built;
            } elseif ($attachmentBuilder === null && in_array($payload['document']['type'] ?? '', ['payment', 'refund', 'invoice'], true)) {
                $docRow = notif_doc_is_eligible($db, $payload['document']);
                if (!$docRow) {
                    notif_queue_finish($db, $id, 'skipped', '', 'Document is no longer eligible for delivery.', $attemptNo, null, $payload, $workerId);
                    $stats['skipped']++;
                    continue;
                }
            } elseif ($channel === 'whatsapp' && in_array($payload['document']['type'] ?? '', ['payment', 'refund', 'invoice'], true)) {
                if (!notif_doc_is_eligible($db, $payload['document'])) {
                    notif_queue_finish($db, $id, 'skipped', '', 'Document is no longer eligible for delivery.', $attemptNo, null, $payload, $workerId);
                    $stats['skipped']++;
                    continue;
                }
            }
        }

        // 5. Deliver via channel adapter
        if ($channel === 'email') {
            $body = $outboundBody;
            $isHtml = (strpos($body, '<table') !== false || strpos($body, '<p') !== false || strpos($body, '<div') !== false);
            $result = notif_send_email(
                $emailCfg,
                (string) $row['recipient_contact'],
                (string) $row['recipient_name'],
                (string) $row['subject'],
                $body,
                $isHtml,
                $attachments,
                $transport
            );
        } elseif ($channel === 'whatsapp') {
            $waOptions = [
                'template_name' => (string) ($payload['template_name'] ?? ''),
                'template_lang' => (string) ($payload['template_lang'] ?? ''),
                'template_params' => is_array($payload['template_params'] ?? null) ? $payload['template_params'] : [],
            ];
            $result = notif_send_whatsapp(
                $waCfg,
                (string) $row['recipient_contact'],
                $outboundBody,
                $waOptions,
                $transport
            );
        } else {
            $result = ['ok' => false, 'status' => 'skipped', 'message_id' => '', 'summary' => 'Unsupported channel.', 'error' => ''];
        }

        // 4. Record honest outcome + bounded retries with delay
        if ($result['status'] === 'accepted') {
            notif_queue_finish($db, $id, 'accepted', (string) $result['summary'], '', $attemptNo, (string) $result['message_id'], $payload, $workerId);
            $stats['accepted']++;
        } elseif ($result['status'] === 'skipped') {
            notif_queue_finish($db, $id, 'skipped', (string) $result['summary'], (string) $result['error'], $attemptNo, null, $payload, $workerId);
            $stats['skipped']++;
        } else {
            $errorMsg = cab_secret_redact((string) ($result['error'] ?? 'Delivery failed.'));
            if ($attemptNo < $maxRetries) {
                $delays = [60, 300, 900];
                $delaySec = $delays[min($attemptNo - 1, count($delays) - 1)];
                notif_queue_requeue($db, $id, $attemptNo, $delaySec, $errorMsg, $workerId);
                $stats['requeued']++;
            } else {
                notif_queue_finish($db, $id, 'failed', '', $errorMsg, $attemptNo, null, $payload, $workerId);
                $stats['failed']++;
            }
        }
    }

    return $stats;
}

/**
 * Lightweight eligibility check for document notifications before delivery.
 */
function notif_doc_is_eligible(PDO $db, array $document): bool
{
    $docType = (string) ($document['type'] ?? '');
    $docId = (int) ($document['id'] ?? 0);
    if ($docId <= 0 || !in_array($docType, ['payment', 'refund', 'invoice'], true)) {
        return true;
    }
    require_once __DIR__ . '/data/billing.php';
    $row = billing_row($db, $docType, $docId);
    if (!$row) {
        return false;
    }
    if ($docType === 'payment') {
        return ($row['status'] ?? '') === 'successful' && empty($row['reversed_at']);
    }
    if ($docType === 'refund') {
        return ($row['status'] ?? '') === 'processed';
    }
    if ($docType === 'invoice') {
        return !empty($row['active_slot']);
    }
    return true;
}

/**
 * Render an eligible PDF document in memory by reusing the existing TCPDF document templates.
 * Returns ['content' => binary, 'filename' => '...', 'mime' => 'application/pdf'] or null.
 */
function notif_build_document_attachment(PDO $db, array $document): ?array
{
    $docType = (string) ($document['type'] ?? '');
    $docId = (int) ($document['id'] ?? 0);
    $bookingId = (int) ($document['booking_id'] ?? 0);
    if (!in_array($docType, ['confirmation', 'quotation', 'payment', 'invoice', 'refund'], true)) {
        return null;
    }

    require_once __DIR__ . '/data/billing.php';
    require_once __DIR__ . '/data/quotations.php';
    require_once __DIR__ . '/../admin/includes/billing-fields.php';

    $site = notif_load_site();
    $pdfReturnBytes = true;

    if ($docType === 'confirmation') {
        $targetBookingId = $bookingId > 0 ? $bookingId : $docId;
        if ($targetBookingId <= 0) {
            return null;
        }
        $booking = booking_detail($db, $targetBookingId);
        if (!$booking) {
            return null;
        }
        $docKind = 'confirmation';
        $result = require __DIR__ . '/../admin/includes/booking-document.php';
        return is_array($result) && !empty($result['content']) ? $result : null;
    }

    if ($docType === 'quotation') {
        if ($docId <= 0) {
            return null;
        }
        $quotationRow = quotation_row($db, $docId);
        if (!$quotationRow) {
            return null;
        }
        $targetBookingId = $bookingId > 0 ? $bookingId : (int) ($quotationRow['booking_id'] ?: $quotationRow['source_booking_id']);
        if ($targetBookingId > 0) {
            $booking = booking_detail($db, $targetBookingId);
            if ($booking) {
                $docKind = 'quotation';
                $result = require __DIR__ . '/../admin/includes/booking-document.php';
                return is_array($result) && !empty($result['content']) ? $result : null;
            }
        }
        // Standalone quotation without a linked booking: render quotation-content.php with TCPDF.
        require_once __DIR__ . '/pdf.php';
        $row = $quotationRow;
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator((string) ($site['business_name'] ?? 'VeloCab'));
        $pdf->SetTitle((string) $row['reference']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->SetFooterMargin(10);
        $pdf->SetMargins(13, 14, 13);
        $pdf->SetAutoPageBreak(true, 17);
        $pdf->SetFont('dejavusans', '', 9.5);
        $pdf->AddPage();
        ob_start();
        $brandColor = (string) ($site['colors']['primary'] ?? '#0F3D3E');
        echo '<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid ' . htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') . ';padding-bottom:8px;margin-bottom:10px;"><tr><td><div style="font-size:17px;font-weight:bold;color:' . htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') . ';">' . htmlspecialchars((string) ($site['business_name'] ?? 'VeloCab'), ENT_QUOTES, 'UTF-8') . '</div></td><td align="right"><div style="font-size:13px;font-weight:bold;">QUOTATION</div></td></tr></table>';
        require __DIR__ . '/../admin/includes/quotation-content.php';
        $pdf->writeHTML(ob_get_clean(), true, false, true, false, '');
        $fname = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $row['reference']) . '.pdf';
        return ['content' => $pdf->Output('', 'S'), 'filename' => $fname, 'mime' => 'application/pdf'];
    }

    if ($docId <= 0) {
        return null;
    }
    $row = billing_row($db, $docType, $docId);
    if (!$row) {
        return null;
    }
    // Enforce eligibility: never attach pending/rejected/reversed payment receipts or cancelled invoices.
    if ($docType === 'payment' && (($row['status'] ?? '') !== 'successful' || !empty($row['reversed_at']))) {
        return null;
    }
    if ($docType === 'refund' && ($row['status'] ?? '') !== 'processed') {
        return null;
    }
    if ($docType === 'invoice' && empty($row['active_slot'])) {
        return null;
    }

    $billingKind = $docType;
    $document = 'pdf';
    $result = require __DIR__ . '/../admin/includes/billing-document.php';
    return is_array($result) && !empty($result['content']) ? $result : null;
}
