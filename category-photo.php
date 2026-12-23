<?php
require_once __DIR__ . '/app/public-booking.php';

try {
    $id=pricing_id($_GET['category'] ?? null);
    $image=$id===null ? null : booking_category_photo(cab_pdo(),$id);
} catch (DomainException $failure) {
    $image=null;
} catch (Throwable $failure) {
    cab_auth_unavailable();
}
if (!$image) {http_response_code(404); exit;}
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Content-Type: '.$image['mime_type']);
header('Content-Length: '.$image['size_bytes']);
header('Cache-Control: public, max-age=300');
echo $image['file_data'];
