<?php

require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';

cab_private_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the admin sign-out control.');
}

try {
    cab_start_admin_session();
    if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Your form expired. Reload the page and try again.');
    }
    $actor = $_SESSION['admin']['id'] ?? null;
    cab_clear_admin_session();
    if ($actor !== null) {
        cab_record_activity(cab_pdo(), (int) $actor, 'auth.logout', 'success');
    }
    header('Location: ' . admin_page_url('login.php'), true, 303);
} catch (Throwable $failure) {
    cab_auth_unavailable();
}
