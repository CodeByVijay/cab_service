<?php

require_once __DIR__.'/config/site.php';
$slug = $_GET['slug'] ?? '';
if (is_string($slug) && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$slug)) {
    foreach (cms_public(cab_pdo(),['page'])['page'] ?? [] as $code=>$page) {
        if (($page['slug'] ?? '')===$slug && isset(cms_internal_pages()[$code])) {
            header('Location: '.page_url($code),true,302);
            exit;
        }
    }
}
require __DIR__.'/404.php';
