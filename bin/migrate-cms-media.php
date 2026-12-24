<?php

if (PHP_SAPI!=='cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../app/data/cms-media-migration.php';

$operation = $argv[1] ?? '';
if (!in_array($operation,['migrate','restore'],true) || ($argv[2] ?? '')!=='--cms-writes-paused') {
    fwrite(STDERR,"Usage: php bin/migrate-cms-media.php migrate|restore --cms-writes-paused\n");
    exit(1);
}
try {
    cms_media_file_path(str_repeat('0',32).'.png');
    $count = cms_media_migrate(cab_pdo(),$operation==='restore');
    fwrite(STDOUT,"Verified and converted ".$count." media records.\n");
} catch (Throwable $failure) {
    fwrite(STDERR,$failure->getMessage()."\n");
    exit(1);
}
