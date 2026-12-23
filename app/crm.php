<?php

require_once __DIR__ . '/business-time.php';
require_once __DIR__ . '/pricing.php';

function crm_mobile(string $value): string
{
    $value = trim($value);
    if (!preg_match('/\A\+?[0-9 ().-]+\z/', $value)) {
        throw new DomainException('Enter a valid mobile number.');
    }
    $digits = preg_replace('/[^0-9]/','', $value);
    if (strpos($value, '+') !== 0) {
        if (strpos($digits, '00') === 0) {
            $digits = substr($digits, 2);
        } else {
            $default = cab_database_config()['customer_calling_code'] ?? '';
            if (!is_string($default) || !preg_match('/\A\+[1-9][0-9]{0,2}\z/', $default)) {
                throw new DomainException('Include the international calling code, starting with +.');
            }
            $digits = substr($default, 1) . ltrim($digits, '0');
        }
    }
    if (!preg_match('/\A[1-9][0-9]{6,14}\z/', $digits)) {
        throw new DomainException('Enter a phone number with a valid international calling code.');
    }
    return '+' . $digits;
}

function crm_utc(string $local): string
{
    return cab_business_datetime($local, cab_business_timezone())->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function crm_local(string $utc, string $format = 'd M Y, H:i'): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(cab_business_timezone())->format($format);
}

function crm_day_window(int $days = 1): array
{
    $today = new DateTimeImmutable('today', cab_business_timezone());
    $utc = new DateTimeZone('UTC');
    return [
        $today->modify('-' . ($days - 1) . ' days')->setTimezone($utc)->format('Y-m-d H:i:s'),
        $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
    ];
}

function crm_fields(array $fields, array $input): array
{
    $clean = [];
    foreach ($fields as $key => [$label, $type, $required, $limit]) {
        $value = pricing_text($input[$key] ?? null);
        if ($value === '') {
            if ($required) {
                throw new DomainException($label . ' is required.');
            }
            $clean[$key] = null;
            continue;
        }
        if ($type === 'ref') {
            $value = pricing_id($value);
        } elseif ($type === 'mobile') {
            $value = crm_mobile($value);
        } elseif ($type === 'datetime-local') {
            $value = crm_utc($value);
        } elseif ($type === 'select' && !array_key_exists($value, $limit)) {
            throw new DomainException('Select a valid ' . strtolower($label) . '.');
        } elseif ($type === 'decimal') {
            $value = pricing_money(pricing_decimal($value));
        } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        } elseif (is_int($limit) && mb_strlen($value, 'UTF-8') > $limit) {
            throw new DomainException($label . ' is too long.');
        }
        $clean[$key] = $value;
    }
    return $clean;
}
