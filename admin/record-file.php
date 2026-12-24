<?php

require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/masters.php';
require_once __DIR__ . '/includes/masters/validation.php';

$key = $_GET['module'] ?? '';
$allowed = ['routes', 'destinations', 'vehicles', 'drivers', 'vehicle-documents', 'driver-documents'];
$id = b2_id($_GET['id'] ?? null);
if (!is_string($key) || !in_array($key, $allowed, true) || $id === null) {
    http_response_code(404);
    exit;
}
$module = b2_catalog()[$key];
$admin = cab_require_admin($module['permission'] . '.view');

try {
    $db = cab_pdo();
    $document = !empty($module['documents']);
    if ($document && !cab_admin_can($db, (int) $admin['id'], $module['permission'] . '.download')) {
        http_response_code(403);
        exit('Access denied.');
    }
    $file = b2_record_file($db, $module, $id, b2_id($_GET['image'] ?? null));
    if ($file === null) {
        http_response_code(404);
        exit('File not found.');
    }
    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = $file['mime_type'];
    if (!isset($extensions[$mime]) || (!$document && $mime === 'application/pdf')) {
        http_response_code(404);
        exit('File not found.');
    }
    if ($document) {
        cab_record_activity($db, (int) $admin['id'], $module['permission'] . '.download', 'success');
    }
    cab_private_headers();
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . $file['size_bytes']);
    $disposition = $document ? 'attachment' : 'inline';
    header('Content-Disposition: ' . $disposition . '; filename="' . $file['storage_name'] . '.' . $extensions[$mime] . '"');
    echo $file['file_data'];
} catch (Throwable $failure) {
    cab_auth_unavailable();
}
