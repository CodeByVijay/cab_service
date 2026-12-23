<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data/installation.php';

function cab_redirect_to_setup_if_needed(): void
{
    cab_private_headers();
    try {
        if (!cab_installation_complete(cab_pdo())) {
            header('Location: ' . admin_page_url('setup.php'), true, 303);
            exit;
        }
    } catch (Throwable $failure) {
        cab_auth_unavailable();
    }
}
