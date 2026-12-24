<?php

require_once __DIR__.'/app/data/connection.php';
require_once __DIR__.'/app/data/website-catalog.php';

$type = $_GET['type'] ?? '';
try {
    $id = pricing_id($_GET['id'] ?? null);
    $image = $id && in_array($type,['route','destination','vehicle'],true) ? website_catalog_image(cab_pdo(),$type,$id) : null;
} catch (DomainException $failure) {
    $image = null;
}
if (!$image || !in_array($image['mime_type'],['image/jpeg','image/png','image/webp'],true)) {
    http_response_code(404);
    exit;
}
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Content-Type: '.$image['mime_type']);
header('Content-Length: '.$image['size_bytes']);
header('Cache-Control: public, max-age=300');
echo $image['file_data'];
