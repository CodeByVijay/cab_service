<?php

require_once __DIR__.'/app/data/cms-media.php';

$key = $_GET['key'] ?? '';
$media = is_string($key) && preg_match('/\A[a-f0-9]{32}\z/',$key) ? cms_media_public(cab_pdo(),$key) : null;
if (!$media) {
    http_response_code(404);
    exit;
}
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Content-Type: '.$media['mime']);
header('Content-Length: '.$media['size_bytes']);
header('Cache-Control: public, max-age=86400');
echo $media['image_data'];
