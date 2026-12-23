<?php

require_once __DIR__ . '/pricing.php';

function pricing_validate_fields(array $fields, array $input): array
{
    $values = [];
    foreach ($fields as $key => $field) {
        [$label, $type, $required] = $field;
        $value = pricing_text($input[$key] ?? null);
        if ($value === '') {
            if ($required) {
                throw new DomainException($label . ' is required.');
            }
            $values[$key] = null;
            continue;
        }
        if ($type === 'ref') {
            $value = pricing_id($value);
        } elseif ($type === 'select' && !array_key_exists($value, $field[3])) {
            throw new DomainException('Select a valid ' . strtolower($label) . '.');
        } elseif ($type === 'decimal') {
            $minor = pricing_decimal($value);
            if ($minor > (int) round($field[3][1] * 100)) {
                throw new DomainException($label . ' is outside the supported range.');
            }
            $value = pricing_money($minor);
        } elseif ($type === 'int') {
            $value = pricing_id($value);
            if ($value < $field[3][0] || $value > $field[3][1]) {
                throw new DomainException($label . ' is outside the supported range.');
            }
        } elseif ($type === 'date') {
            $date = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC')) : false;
            if (!$date || $date->format('Y-m-d') !== $value || $value < '1000-01-01') {
                throw new DomainException($label . ' must be a valid calendar date.');
            }
        } elseif ($type === 'time' && !preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $value)) {
            throw new DomainException($label . ' must use a valid 24-hour time.');
        } elseif ($type === 'text' && mb_strlen($value, 'UTF-8') > $field[3]) {
            throw new DomainException($label . ' is too long.');
        }
        $values[$key] = $value;
    }
    if ($values['ends_on'] !== null && $values['ends_on'] < $values['starts_on']) {
        throw new DomainException('The end date cannot precede the start date.');
    }
    return $values;
}

function pricing_validate_config(PDO $db, string $key, array $input, array $previous): array
{
    $values = pricing_validate_fields(pricing_catalog($key)['fields'], $input);
    if (isset(pricing_modes()[$key])) {
        $values['service'] = $key;
        if (in_array($key, ['one-way','round-trip'], true) && $values['pickup_id'] === $values['drop_id']) {
            throw new DomainException('Select different pickup and destination locations.');
        }
        if (in_array($key, ['in-city','hourly'], true)
            && (($values['location_id'] === null) === ($values['area_id'] === null))) {
            throw new DomainException('Select either a location or a service area.');
        }
        $method = $key === 'hourly' ? 'fixed' : $values['method'];
        $values['method'] = $method;
        if ($method === 'fixed') {
            if (!isset($values['base_amount']) || !pricing_decimal($values['base_amount']) || isset($values['km_rate'])) {
                throw new DomainException('Set a positive fixed fare and leave the distance-method rate blank.');
            }
            if ((isset($values['min_km']) || isset($values['min_daily_km'])) && !isset($values['extra_km_rate'])) {
                throw new DomainException('A fixed fare with a distance minimum needs an explicit extra kilometre rate.');
            }
        } elseif (!isset($values['km_rate']) || pricing_decimal($values['km_rate']) <= 0 || isset($values['extra_km_rate'])) {
            throw new DomainException('Use a positive distance rate and leave the fixed-fare extra kilometre rate blank.');
        }
    } else {
        $scope = (int) isset($values['location_id']) + (int) isset($values['route_id']) + (int) isset($values['fare_rule_id']);
        if ($scope > 1) {
            throw new DomainException('Select at most one location, route or fare rule scope.');
        }
        if ($values['kind'] === 'percent' && pricing_decimal($values['amount'] ?? '0') > 10000) {
            throw new DomainException('A percentage cannot exceed 100.');
        }
        if ($key === 'charges') {
            $values['code'] = strtolower($values['code']);
            if (!preg_match('/\A[a-z0-9][a-z0-9_-]{0,39}\z/', $values['code'])) {
                throw new DomainException('Use letters, digits, hyphens or underscores for the charge code.');
            }
            if (($values['night_from'] === null) !== ($values['night_to'] === null)
                || ($values['code'] === 'night' && $values['night_from'] === null)
                || ($values['night_from'] !== null && $values['night_from'] === $values['night_to'])) {
                throw new DomainException('Provide two distinct times for a night pickup window.');
            }
            if ($values['kind'] === 'actual') {
                if (!in_array($values['billing'], ['separate','after-trip'], true) || $values['amount'] !== null) {
                    throw new DomainException('An actual charge must be separate or after-trip, with no configured amount.');
                }
            } elseif ($values['amount'] === null) {
                throw new DomainException('Enter a charge rate.');
            }
        } elseif ($values['coupon'] !== null) {
            $values['coupon'] = strtoupper($values['coupon']);
            if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{0,39}\z/', $values['coupon'])) {
                throw new DomainException('Use letters, digits, hyphens or underscores for the coupon code.');
            }
        }
    }
    pricing_validate_references($db, $key, $values, $previous);
    return $values;
}
