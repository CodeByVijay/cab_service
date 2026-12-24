<?php
/**
 * Data/Model functions for Notification Overview, Notification Settings,
 * Message Templates, Email Configuration, and WhatsApp Configuration.
 * No external SMTP/API delivery is executed here.
 */

function notif_channels(): array
{
    return [
        'in_app'   => 'In-App',
        'email'    => 'Email',
        'whatsapp' => 'WhatsApp',
        'sms'      => 'SMS',
    ];
}

function notif_recipients(): array
{
    return [
        'customer' => 'Customer',
        'staff'    => 'Staff',
        'driver'   => 'Driver',
    ];
}

function notif_statuses(): array
{
    return [
        'pending'   => 'Pending',
        'sent'      => 'Sent',
        'failed'    => 'Failed',
        'skipped'   => 'Skipped',
        'cancelled' => 'Cancelled',
    ];
}

function notif_languages(): array
{
    return [
        'en' => 'English (en)',
        'hi' => 'Hindi (hi)',
    ];
}

function notif_template_variables(): array
{
    return [
        'recipient_name'          => 'Recipient name',
        'customer_name'           => 'Customer name',
        'company_name'            => 'Company name',
        'company_logo_url'        => 'Company logo URL',
        'brand_primary_color'     => 'Brand primary color',
        'brand_accent_color'      => 'Brand accent color',
        'booking_number'          => 'Booking number',
        'quotation_number'        => 'Quotation number',
        'pickup_location'         => 'Pickup location',
        'destination'             => 'Destination',
        'travel_datetime'         => 'Travel date & time',
        'vehicle_category'        => 'Vehicle category',
        'driver_name'             => 'Driver name',
        'driver_phone'            => 'Driver contact number',
        'agreed_fare'             => 'Agreed fare',
        'required_advance'        => 'Required advance',
        'verified_payment_amount' => 'Verified payment amount',
        'outstanding_balance'     => 'Outstanding balance',
        'cancellation_charge'     => 'Cancellation charge',
        'cancellation_reason'     => 'Cancellation reason',
        'invoice_number'          => 'Invoice number',
        'refund_amount'           => 'Refund amount',
        'tracking_url'            => 'Secure booking tracking URL',
        'quotation_url'           => 'Secure quotation link',
        'invoice_url'             => 'Secure invoice link',
        'support_phone'           => 'Company support number',
        'support_email'           => 'Company support email',
    ];
}

function notif_sample_values(array $site): array
{
    $base = rtrim((string) ($site['url'] ?? ''), '/');
    $logo = !empty($site['logo_dark']) ? ($base . '/' . ltrim((string) $site['logo_dark'], '/')) : '';
    return [
        'recipient_name'          => 'Sample Customer',
        'customer_name'           => 'Sample Customer',
        'company_name'            => $site['business_name'] ?? 'Company',
        'company_logo_url'        => $logo,
        'brand_primary_color'     => $site['colors']['primary'] ?? '#0F3D3E',
        'brand_accent_color'      => $site['colors']['accent'] ?? '#C85A17',
        'booking_number'          => 'BK-SAMPLE-001',
        'quotation_number'        => 'QT-SAMPLE-001',
        'pickup_location'         => 'Airport Terminal 1',
        'destination'             => 'City Center',
        'travel_datetime'         => '25 Dec 2026, 10:00 AM',
        'vehicle_category'        => 'Sedan',
        'driver_name'             => 'Sample Driver',
        'driver_phone'            => $site['phone'] ?? '+91 90000 00000',
        'agreed_fare'             => ($site['currency_code'] ?? 'INR') . ' 2,500.00',
        'required_advance'        => ($site['currency_code'] ?? 'INR') . ' 500.00',
        'verified_payment_amount' => ($site['currency_code'] ?? 'INR') . ' 500.00',
        'outstanding_balance'     => ($site['currency_code'] ?? 'INR') . ' 2,000.00',
        'cancellation_charge'     => ($site['currency_code'] ?? 'INR') . ' 250.00',
        'cancellation_reason'     => 'Schedule change requested',
        'invoice_number'          => 'INV-SAMPLE-001',
        'refund_amount'           => ($site['currency_code'] ?? 'INR') . ' 250.00',
        'tracking_url'            => $base . '/track-booking.php',
        'quotation_url'           => $base . '/quotation.php',
        'invoice_url'             => $base . '/track-booking.php',
        'support_phone'           => $site['phone'] ?? '+91 90000 00000',
        'support_email'           => $site['email'] ?? 'support@example.com',
    ];
}

function notif_text($value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    return mb_substr(trim($value), 0, $max, 'UTF-8');
}

function notif_render_preview(string $template, array $values): string
{
    return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static function (array $m) use ($values): string {
        $key = strtolower($m[1]);
        return array_key_exists($key, $values) ? (string) $values[$key] : $m[0];
    }, $template);
}

function notif_unknown_variables(string $text): array
{
    $allowed = notif_template_variables();
    preg_match_all('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', $text, $matches);
    $unknown = [];
    foreach ($matches[1] ?? [] as $var) {
        $key = strtolower($var);
        if (!isset($allowed[$key])) {
            $unknown[$key] = $key;
        }
    }
    return array_values($unknown);
}

function notif_sanitize_html_email(string $html): string
{
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><img><h1><h2><h3><h4><table><thead><tbody><tr><th><td><div><span><hr>';
    $clean = strip_tags($html, $allowed);
    // Remove inline event handlers and javascript:/data: URLs
    $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data):[^"\']*\2/i', '$1=$2#$2', $clean);
    return $clean;
}

function notif_company_config(PDO $db, string $code, array $defaults): array
{
    try {
        $stmt = $db->prepare('SELECT details FROM company_settings WHERE code = ?');
        $stmt->execute([$code]);
        $raw = $stmt->fetchColumn();
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    } catch (PDOException $e) {
        return $defaults;
    }
}

function notif_save_company_config(PDO $db, string $code, array $data, int $actorId, string $activityAction): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = $db->prepare('INSERT INTO company_settings (code, details) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE details = VALUES(details)');
    $stmt->execute([$code, $json]);
    cab_record_activity($db, $actorId, $activityAction, 'success');
}

function notif_settings_defaults(): array
{
    return [
        'global_enabled'   => false,
        'in_app_enabled'   => true,
        'email_enabled'    => false,
        'whatsapp_enabled' => false,
        'sms_enabled'      => false,
    ];
}

function notif_email_defaults(array $site): array
{
    return [
        'enabled'             => false,
        'host'                => '',
        'port'                => 587,
        'encryption'          => 'tls',
        'auth_enabled'        => true,
        'username'            => '',
        'password'            => '',
        'sender_name'         => (string) ($site['business_name'] ?? ''),
        'sender_email'        => (string) ($site['email'] ?? ''),
        'reply_to_name'       => (string) ($site['business_name'] ?? ''),
        'reply_to_email'      => (string) ($site['email'] ?? ''),
        'timeout'             => 15,
        'internal_recipients' => '',
    ];
}

function notif_whatsapp_defaults(array $site): array
{
    return [
        'enabled'               => false,
        'provider'              => 'meta_cloud',
        'provider_name'         => 'Meta WhatsApp Cloud API',
        'api_base_url'          => 'https://graph.facebook.com',
        'endpoint_path'         => '/v21.0',
        'auth_type'             => 'bearer_token',
        'credential'            => '',
        'verify_token'          => '',
        'sender_number'         => (string) ($site['whatsapp_number'] ?? ''),
        'phone_number_id'       => '',
        'business_account_id'   => '',
        'default_calling_code'  => '+91',
        'default_template_name' => '',
        'default_template_lang' => 'en',
        'timeout'               => 15,
    ];
}

function notif_queue_summary(PDO $db): array
{
    $summary = ['total' => 0, 'pending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'cancelled' => 0];
    try {
        $rows = $db->query('SELECT status, COUNT(*) AS cnt FROM notification_queue GROUP BY status')->fetchAll();
        foreach ($rows as $row) {
            $status = $row['status'];
            if (isset($summary[$status])) {
                $summary[$status] = (int) $row['cnt'];
                $summary['total'] += (int) $row['cnt'];
            }
        }
    } catch (PDOException $e) {
        // Migration pending
    }
    return $summary;
}

function notif_queue_list(PDO $db, array $filters = [], int $page = 1, int $size = 25): array
{
    $page = max(1, $page);
    $size = in_array($size, [10, 25, 50, 100], true) ? $size : 25;
    $where = [];
    $params = [];

    if (!empty($filters['event_key'])) {
        $where[] = 'q.event_key = ?';
        $params[] = (string) $filters['event_key'];
    }
    if (isset(notif_channels()[$filters['channel'] ?? ''])) {
        $where[] = 'q.channel = ?';
        $params[] = $filters['channel'];
    }
    if (isset(notif_recipients()[$filters['recipient_type'] ?? ''])) {
        $where[] = 'q.recipient_type = ?';
        $params[] = $filters['recipient_type'];
    }
    if (isset(notif_statuses()[$filters['status'] ?? ''])) {
        $where[] = 'q.status = ?';
        $params[] = $filters['status'];
    }
    $dateFrom = notif_text($filters['date_from'] ?? '', 10);
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFrom)) {
        $where[] = 'q.created_at >= ?';
        $params[] = $dateFrom . ' 00:00:00';
    }
    $dateTo = notif_text($filters['date_to'] ?? '', 10);
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateTo)) {
        $where[] = 'q.created_at <= ?';
        $params[] = $dateTo . ' 23:59:59.999999';
    }
    $q = notif_text($filters['q'] ?? '', 100);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(q.recipient_name LIKE ? OR q.recipient_contact LIKE ? OR q.event_key LIKE ? OR q.subject LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }

    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    try {
        $countStmt = $db->prepare('SELECT COUNT(*) FROM notification_queue q' . $sqlWhere);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $size));
        $page = min($page, $pages);
        $offset = ($page - 1) * $size;

        $stmt = $db->prepare('SELECT q.* FROM notification_queue q' . $sqlWhere
            . ' ORDER BY q.created_at DESC, q.id DESC LIMIT ' . (int) $size . ' OFFSET ' . (int) $offset);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages, 'size' => $size];
    } catch (PDOException $e) {
        return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'size' => $size, 'migration_missing' => true];
    }
}

function notif_queue_find(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM notification_queue WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $attempts = $db->prepare('SELECT * FROM notification_attempts WHERE notification_id = ? ORDER BY attempt_number ASC');
    $attempts->execute([$id]);
    $row['attempts'] = $attempts->fetchAll();
    return $row;
}

function notif_events_list(PDO $db): array
{
    try {
        return $db->query('SELECT * FROM notification_events ORDER BY event_group ASC, id ASC')->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function notif_events_save(PDO $db, array $globalInput, array $eventsInput, int $actorId): void
{
    $global = [
        'global_enabled'   => !empty($globalInput['global_enabled']),
        'in_app_enabled'   => !empty($globalInput['in_app_enabled']),
        'email_enabled'    => !empty($globalInput['email_enabled']),
        'whatsapp_enabled' => !empty($globalInput['whatsapp_enabled']),
        'sms_enabled'      => !empty($globalInput['sms_enabled']),
    ];

    $db->beginTransaction();
    try {
        notif_save_company_config($db, 'notifications', $global, $actorId, 'notifications.notification-settings.edit');
        $allowedRecipients = array_keys(notif_recipients());
        $allowedChannels = array_keys(notif_channels());
        $stmt = $db->prepare('UPDATE notification_events
                              SET is_enabled = ?, recipients_json = ?, channels_json = ?, template_ids_json = ?,
                                  delivery_timing = ?, delay_minutes = ?, updated_by = ?
                              WHERE id = ?');
        foreach ($eventsInput as $eventId => $data) {
            $id = (int) $eventId;
            if ($id <= 0 || !is_array($data)) {
                continue;
            }
            $enabled = !empty($data['is_enabled']) ? 1 : 0;
            $recipients = array_values(array_intersect($allowedRecipients, is_array($data['recipients'] ?? null) ? $data['recipients'] : []));
            $channels = array_values(array_intersect($allowedChannels, is_array($data['channels'] ?? null) ? $data['channels'] : []));
            $templates = [];
            if (is_array($data['templates'] ?? null)) {
                foreach ($data['templates'] as $ch => $tid) {
                    if (in_array($ch, $allowedChannels, true) && (int) $tid > 0) {
                        $templates[$ch] = (int) $tid;
                    }
                }
            }
            $timing = ($data['delivery_timing'] ?? 'immediate') === 'scheduled' ? 'scheduled' : 'immediate';
            $delay = $timing === 'scheduled' ? max(0, min(10080, (int) ($data['delay_minutes'] ?? 0))) : 0;
            $stmt->execute([
                $enabled,
                json_encode($recipients),
                json_encode($channels),
                json_encode($templates ?: new stdClass()),
                $timing,
                $delay,
                $actorId,
                $id,
            ]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function notif_templates_list(PDO $db, array $filters = []): array
{
    $where = [];
    $params = [];
    if (!empty($filters['event_key'])) {
        $where[] = 'event_key = ?';
        $params[] = (string) $filters['event_key'];
    }
    if (isset(notif_channels()[$filters['channel'] ?? ''])) {
        $where[] = 'channel = ?';
        $params[] = $filters['channel'];
    }
    if (isset(notif_languages()[$filters['language'] ?? ''])) {
        $where[] = 'language = ?';
        $params[] = $filters['language'];
    }
    if (isset(notif_recipients()[$filters['recipient_type'] ?? ''])) {
        $where[] = 'recipient_type = ?';
        $params[] = $filters['recipient_type'];
    }
    if (($filters['status'] ?? '') === 'active') {
        $where[] = 'is_active = 1';
    } elseif (($filters['status'] ?? '') === 'inactive') {
        $where[] = 'is_active = 0';
    }
    $q = notif_text($filters['q'] ?? '', 100);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(name LIKE ? OR event_key LIKE ? OR subject LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    try {
        $stmt = $db->prepare('SELECT * FROM message_templates' . $sqlWhere . ' ORDER BY event_key ASC, channel ASC, recipient_type ASC, language ASC, id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function notif_template_find(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM message_templates WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function notif_template_save(PDO $db, ?int $id, array $input, int $actorId): int
{
    $name = notif_text($input['name'] ?? '', 120);
    $eventKey = notif_text($input['event_key'] ?? '', 64);
    $channel = $input['channel'] ?? '';
    $recipientType = isset(notif_recipients()[$input['recipient_type'] ?? 'customer']) ? ($input['recipient_type'] ?? 'customer') : 'customer';
    $language = $input['language'] ?? 'en';
    $subject = notif_text($input['subject'] ?? '', 200);
    $bodyFormat = ($input['body_format'] ?? 'text') === 'html' && $channel === 'email' ? 'html' : 'text';
    $body = is_string($input['body'] ?? null) ? trim($input['body']) : '';
    $providerName = $channel === 'whatsapp' ? notif_text($input['provider_template_name'] ?? '', 120) : '';
    $providerLang = $channel === 'whatsapp' ? notif_text($input['provider_template_lang'] ?? '', 20) : '';
    $isActive = !empty($input['is_active']) ? 1 : 0;

    if ($name === '') {
        throw new DomainException('Enter a template name.');
    }
    if ($eventKey === '') {
        throw new DomainException('Select a business event.');
    }
    if (!isset(notif_channels()[$channel])) {
        throw new DomainException('Select a valid notification channel.');
    }
    if (!isset(notif_languages()[$language])) {
        throw new DomainException('Select a supported language.');
    }
    if ($channel === 'email' && $subject === '') {
        throw new DomainException('Email subject is required for email templates.');
    }
    if ($body === '') {
        throw new DomainException('Enter a message body.');
    }
    $unknown = notif_unknown_variables($subject . ' ' . $body);
    if ($unknown) {
        throw new DomainException('Unsupported template variable(s): ' . implode(', ', array_map(static function (string $k): string {
            return '{{' . $k . '}}';
        }, $unknown)));
    }
    if ($bodyFormat === 'html') {
        $body = notif_sanitize_html_email($body);
    }

    if ($id === null) {
        $stmt = $db->prepare('INSERT INTO message_templates
            (name, event_key, channel, recipient_type, language, subject, body, body_format, provider_template_name, provider_template_lang, is_active, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $eventKey, $channel, $recipientType, $language, $channel === 'email' ? $subject : '', $body, $bodyFormat, $providerName, $providerLang, $isActive, $actorId, $actorId]);
        $savedId = (int) $db->lastInsertId();
        cab_record_activity($db, $actorId, 'notifications.message-templates.create', 'success');
        return $savedId;
    }

    $stmt = $db->prepare('UPDATE message_templates
        SET name = ?, event_key = ?, channel = ?, recipient_type = ?, language = ?, subject = ?, body = ?, body_format = ?,
            provider_template_name = ?, provider_template_lang = ?, is_active = ?, updated_by = ?
        WHERE id = ?');
    $stmt->execute([$name, $eventKey, $channel, $recipientType, $language, $channel === 'email' ? $subject : '', $body, $bodyFormat, $providerName, $providerLang, $isActive, $actorId, $id]);
    cab_record_activity($db, $actorId, 'notifications.message-templates.edit', 'success');
    return $id;
}

function notif_template_duplicate(PDO $db, int $id, int $actorId): int
{
    $row = notif_template_find($db, $id);
    if (!$row) {
        throw new DomainException('Template not found.');
    }
    $stmt = $db->prepare('INSERT INTO message_templates
        (name, event_key, channel, recipient_type, language, subject, body, body_format, provider_template_name, provider_template_lang, is_active, created_by, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)');
    $stmt->execute([
        mb_substr($row['name'] . ' (Copy)', 0, 120, 'UTF-8'),
        $row['event_key'], $row['channel'], $row['recipient_type'] ?? 'customer', $row['language'], $row['subject'], $row['body'],
        $row['body_format'], $row['provider_template_name'], $row['provider_template_lang'], $actorId, $actorId,
    ]);
    $newId = (int) $db->lastInsertId();
    cab_record_activity($db, $actorId, 'notifications.message-templates.create', 'success');
    return $newId;
}

function notif_template_toggle(PDO $db, int $id, int $active, int $actorId): void
{
    $db->prepare('UPDATE message_templates SET is_active = ?, updated_by = ? WHERE id = ?')->execute([$active ? 1 : 0, $actorId, $id]);
    cab_record_activity($db, $actorId, 'notifications.message-templates.publish', 'success');
}

function notif_email_save(PDO $db, array $input, array $existing, int $actorId): void
{
    $enabled = !empty($input['enabled']);
    $host = notif_text($input['host'] ?? '', 190);
    $port = (int) ($input['port'] ?? 587);
    $encryption = in_array($input['encryption'] ?? 'tls', ['none', 'ssl', 'tls'], true) ? $input['encryption'] : 'tls';
    $authEnabled = !empty($input['auth_enabled']);
    $username = $authEnabled ? notif_text($input['username'] ?? '', 190) : '';
    $senderName = notif_text($input['sender_name'] ?? '', 120);
    $senderEmail = strtolower(notif_text($input['sender_email'] ?? '', 254));
    $replyName = notif_text($input['reply_to_name'] ?? '', 120);
    $replyEmail = strtolower(notif_text($input['reply_to_email'] ?? '', 254));
    $timeout = max(5, min(60, (int) ($input['timeout'] ?? 15)));
    $internal = notif_text($input['internal_recipients'] ?? '', 500);

    if ($port < 1 || $port > 65535) {
        throw new DomainException('SMTP port must be between 1 and 65535.');
    }
    if ($enabled && $host === '') {
        throw new DomainException('SMTP host is required when email sending is enabled.');
    }
    if ($senderEmail !== '' && !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid sender email address.');
    }
    if ($replyEmail !== '' && !filter_var($replyEmail, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid reply-to email address.');
    }
    if ($enabled && $senderEmail === '') {
        throw new DomainException('Sender email is required when email sending is enabled.');
    }

    // Credential preservation / explicit replacement / explicit removal
    $password = (string) ($existing['password'] ?? '');
    if (!empty($input['remove_password'])) {
        $password = '';
    } elseif (isset($input['password']) && is_string($input['password']) && $input['password'] !== '') {
        $password = $input['password'];
    }
    if (!$authEnabled) {
        $password = '';
    }

    $data = [
        'enabled'             => $enabled,
        'host'                => $host,
        'port'                => $port,
        'encryption'          => $encryption,
        'auth_enabled'        => $authEnabled,
        'username'            => $username,
        'password'            => $password,
        'sender_name'         => $senderName,
        'sender_email'        => $senderEmail,
        'reply_to_name'       => $replyName,
        'reply_to_email'      => $replyEmail,
        'timeout'             => $timeout,
        'internal_recipients' => $internal,
    ];
    notif_save_company_config($db, 'email', $data, $actorId, 'settings.email-configuration.edit');
}

function notif_whatsapp_save(PDO $db, array $input, array $existing, int $actorId): void
{
    $enabled = !empty($input['enabled']);
    $provider = in_array($input['provider'] ?? 'meta_cloud', ['meta_cloud', 'compatible_api'], true) ? $input['provider'] : 'meta_cloud';
    $providerName = notif_text($input['provider_name'] ?? '', 120);
    $apiBaseUrl = notif_text($input['api_base_url'] ?? '', 255);
    $endpointPath = notif_text($input['endpoint_path'] ?? '', 120);
    $authType = in_array($input['auth_type'] ?? 'bearer_token', ['bearer_token', 'api_key', 'none'], true) ? $input['auth_type'] : 'bearer_token';
    $senderNumber = notif_text($input['sender_number'] ?? '', 25);
    $phoneNumberId = $provider === 'meta_cloud' ? notif_text($input['phone_number_id'] ?? '', 80) : '';
    $businessAccountId = $provider === 'meta_cloud' ? notif_text($input['business_account_id'] ?? '', 80) : '';
    $callingCode = notif_text($input['default_calling_code'] ?? '+91', 8);
    $tplName = notif_text($input['default_template_name'] ?? '', 120);
    $tplLang = notif_text($input['default_template_lang'] ?? 'en', 20);
    $timeout = max(5, min(60, (int) ($input['timeout'] ?? 15)));

    if ($apiBaseUrl !== '' && !preg_match('/\Ahttps:\/\/[^\s]+\z/i', $apiBaseUrl)) {
        throw new DomainException('API base URL must start with https://.');
    }
    if ($enabled && $apiBaseUrl === '') {
        throw new DomainException('API base URL is required when WhatsApp sending is enabled.');
    }
    if ($enabled && $provider === 'meta_cloud' && $phoneNumberId === '') {
        throw new DomainException('Phone Number ID is required for Meta WhatsApp Cloud API.');
    }

    $credential = (string) ($existing['credential'] ?? '');
    if (!empty($input['remove_credential'])) {
        $credential = '';
    } elseif (isset($input['credential']) && is_string($input['credential']) && $input['credential'] !== '') {
        $credential = $input['credential'];
    }
    if ($authType === 'none') {
        $credential = '';
    }

    $verifyToken = (string) ($existing['verify_token'] ?? '');
    if (!empty($input['remove_verify_token'])) {
        $verifyToken = '';
    } elseif (isset($input['verify_token']) && is_string($input['verify_token']) && $input['verify_token'] !== '') {
        $verifyToken = $input['verify_token'];
    }

    $data = [
        'enabled'               => $enabled,
        'provider'              => $provider,
        'provider_name'         => $providerName,
        'api_base_url'          => $apiBaseUrl,
        'endpoint_path'         => $endpointPath,
        'auth_type'             => $authType,
        'credential'            => $credential,
        'verify_token'          => $verifyToken,
        'sender_number'         => $senderNumber,
        'phone_number_id'       => $phoneNumberId,
        'business_account_id'   => $businessAccountId,
        'default_calling_code'  => $callingCode,
        'default_template_name' => $tplName,
        'default_template_lang' => $tplLang,
        'timeout'               => $timeout,
    ];
    notif_save_company_config($db, 'whatsapp', $data, $actorId, 'settings.whatsapp-configuration.edit');
}
