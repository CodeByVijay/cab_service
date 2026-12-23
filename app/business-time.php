<?php

require_once __DIR__ . '/../config/database.php';

function cab_business_timezone(): DateTimeZone
{
    $name = cab_database_config()['company_timezone'] ?? 'Asia/Kolkata';
    return new DateTimeZone($name);
}

function cab_business_datetime(string $value, DateTimeZone $zone): DateTimeImmutable
{
    $value = str_replace('T', ' ', $value);
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}\z/', $value)) {
        throw new DomainException('Enter a valid date and time in the company timezone.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, $zone);
    if (!$date || $date->format('Y-m-d H:i') !== $value) {
        throw new DomainException('Enter a valid date and time in the company timezone.');
    }
    return $date;
}
