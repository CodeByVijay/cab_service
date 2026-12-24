#!/usr/bin/env php
<?php
/**
 * VeloCab E4.3 — Notification Queue CLI Worker (cPanel Cron Compatible).
 *
 * Example cPanel cron command (every 2 minutes):
 *   /usr/local/bin/php /home/YOUR_USER/public_html/bin/process-notifications.php --batch=20 >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI access only.\n");
}

require_once __DIR__ . '/../app/data/connection.php';
require_once __DIR__ . '/../app/notification-delivery.php';

$batch = 20;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/\A--batch=(\d+)\z/', $arg, $m)) {
        $batch = max(1, min(100, (int) $m[1]));
    }
}

try {
    $db = cab_pdo();
    if (!notif_queue_has_e43_columns($db)) {
        fwrite(STDERR, "E4.3 migration (database/e4_3_notification_delivery.sql) has not been executed yet.\n");
        exit(1);
    }

    if (notif_demo_blocked()) {
        $stats = notif_worker_process($db, $batch);
        echo json_encode(['demo_blocked' => true] + $stats) . PHP_EOL;
        exit(0);
    }

    $stats = notif_worker_process($db, $batch, null, 'notif_build_document_attachment');
    echo json_encode($stats) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Worker error: ' . cab_secret_redact($e->getMessage()) . PHP_EOL);
    exit(1);
}
