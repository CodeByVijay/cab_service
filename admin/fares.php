<?php

require_once __DIR__ . '/../app/data/pricing-catalog.php';

$type = $_GET['type'] ?? 'one-way';
if (!is_string($type) || !isset(pricing_modes()[$type])) {
    http_response_code(404);
    exit('Fare type not found.');
}

$pricingKey = $type;
require __DIR__ . '/includes/pricing/page.php';
