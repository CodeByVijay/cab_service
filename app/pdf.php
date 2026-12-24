<?php

if (!defined('K_PATH_CACHE')) {
    define('K_PATH_CACHE',__DIR__.'/storage/pdf-cache/');
}
if (!defined('K_PATH_IMAGES')) {
    define('K_PATH_IMAGES',__DIR__.'/vendor/tcpdf/');
}
require_once __DIR__.'/vendor/tcpdf/tcpdf.php';
