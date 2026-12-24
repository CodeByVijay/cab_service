<?php

require_once __DIR__ . '/business-time.php';
require_once __DIR__ . '/data/pricing.php';

function pricing_id($value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    if ((!is_string($value) && !is_int($value)) || !preg_match('/\A[1-9][0-9]{0,17}\z/', (string) $value)) {
        throw new DomainException('Select a valid master record.');
    }
    return (int) $value;
}

function pricing_decimal($value): int
{
    if ((!is_string($value) && !is_int($value)) || !preg_match('/\A([0-9]{1,8})(?:\.([0-9]{1,2}))?\z/', (string) $value, $parts)) {
        throw new DomainException('Use a non-negative number with at most two decimal places.');
    }
    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}

function pricing_text($value): string
{
    if ($value === null) {
        return '';
    }
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new DomainException('Enter a valid text value.');
    }
    return trim($value);
}

function pricing_money(int $minor): string
{
    return intdiv($minor, 100) . '.' . str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
}

function pricing_round(int $amount, int $quantity, int $divisor): int
{
    $half = intdiv($divisor, 2);
    if ($quantity > intdiv(PHP_INT_MAX - $half, max(1, $amount))) {
        throw new DomainException('The estimate exceeds the supported monetary range.');
    }
    return intdiv($amount * $quantity + $half, $divisor);
}

function pricing_active_master(PDO $db, string $table, ?int $id): array
{
    $record = pricing_master($db, $table, $id);
    if ($record === null || $record['status'] !== 'active') {
        throw new DomainException('Select an active ' . str_replace('_', ' ', rtrim($table, 's')) . '.');
    }
    if ($table === 'locations' && $record['parent_city_id'] !== null) {
        $parent = pricing_master($db, 'locations', (int) $record['parent_city_id']);
        if ($parent === null || $parent['status'] !== 'active') {
            throw new DomainException('The parent city for this location is inactive.');
        }
    }
    return $record;
}

function pricing_area_mode(string $service): string
{
    return ['one-way'=>'one_way', 'round-trip'=>'round_trip', 'in-city'=>'local_cab', 'hourly'=>'hourly_rental', 'airport'=>'airport'][$service];
}

function pricing_context(PDO $db, array $input, DateTimeZone $zone): array
{
    $service = pricing_text($input['service'] ?? null);
    if ($service==='driver-only' && ($input['special_type'] ?? '')==='driver-only') {
        $start=cab_business_datetime(pricing_text($input['pickup_at'] ?? null),$zone);
        $duration=pricing_id($input['duration_minutes'] ?? null);
        if (!$duration || $duration>10080) {throw new DomainException('Set the driver booking duration in minutes, up to seven days.');}
        return array_fill_keys(['category_id','pickup_id','drop_id','location_id','area_id','airport_id','terminal_id','package_id'],null)
            + ['service'=>$service,'start'=>$start,'end'=>null,'date'=>$start->format('Y-m-d'),'minutes'=>$duration,
                'direction'=>'','coupon'=>'','waiting'=>null,'distance'=>null,'city_id'=>null,'route_id'=>null];
    }
    if (!isset(pricing_modes()[$service])) {
        throw new DomainException('Select a supported service.');
    }
    $category = pricing_id($input['category_id'] ?? null);
    pricing_active_master($db, 'vehicle_categories', $category);
    $start = cab_business_datetime(pricing_text($input['pickup_at'] ?? null), $zone);
    $returnTime = pricing_text($input['return_at'] ?? null);
    $end = $returnTime === '' ? null : cab_business_datetime($returnTime, $zone);
    if (($end !== null && $end <= $start) || ($service === 'round-trip' && $end === null && ($input['special_type'] ?? '')!=='open-return')) {
        throw new DomainException('Enter a return time after pickup.');
    }

    $ids = [];
    foreach (['pickup_id','drop_id','location_id','area_id','airport_id','terminal_id','package_id'] as $field) {
        $ids[$field] = pricing_id($input[$field] ?? null);
    }
    foreach (['pickup_id','drop_id','location_id'] as $field) {
        if ($ids[$field] !== null) {
            pricing_active_master($db, 'locations', $ids[$field]);
        }
    }
    if (in_array($service, ['one-way','round-trip'], true)
        && ($ids['pickup_id'] === null || $ids['drop_id'] === null || $ids['pickup_id'] === $ids['drop_id'])) {
        throw new DomainException('Select different pickup and destination locations.');
    }
    if (!in_array($service, ['in-city','hourly'], true) && $ids['area_id'] !== null) {
        throw new DomainException('A service area is only used for in-city and hourly pricing.');
    }
    if ($ids['area_id'] !== null) {
        $area = pricing_active_master($db, 'service_areas', $ids['area_id']);
        if (empty($area[pricing_area_mode($service)])) {
            throw new DomainException('The service area does not offer this service.');
        }
        $areaLocation = (int) $area['location_id'];
        if ($ids['location_id'] !== null && $ids['location_id'] !== $areaLocation) {
            throw new DomainException('The location does not match the service area.');
        }
        $ids['location_id'] = $areaLocation;
    }
    $direction = pricing_text($input['direction'] ?? null);
    if ($service === 'airport') {
        $airport = pricing_active_master($db, 'airports', $ids['airport_id']);
        pricing_active_master($db, 'locations', (int) $airport['city_id']);
        if (!in_array($direction, ['pickup','drop'], true)) {
            throw new DomainException('Select airport pickup or drop-off.');
        }
        if ($ids['terminal_id'] !== null) {
            $terminal = pricing_active_master($db, 'airport_terminals', $ids['terminal_id']);
            if ((int) $terminal['airport_id'] !== $ids['airport_id']
                || !in_array($terminal['transfers'], [$direction, 'both'], true)) {
                throw new DomainException('The terminal does not support this airport and direction.');
            }
        }
        $airportSide = $direction === 'pickup' ? $ids['pickup_id'] : $ids['drop_id'];
        if ($airportSide !== null) {
            $point = pricing_active_master($db, 'locations', $airportSide);
            if ((int) ($point['parent_city_id'] ?? $point['id']) !== (int) $airport['city_id']) {
                throw new DomainException('The airport-side location must be in the airport city.');
            }
        }
    } elseif ($ids['airport_id'] !== null || $ids['terminal_id'] !== null || $direction !== '') {
        throw new DomainException('Airport details are only used for airport transfers.');
    }
    if ($service === 'hourly' && $ids['package_id'] === null) {
        throw new DomainException('Select an hourly package.');
    }
    if ($service !== 'hourly' && $ids['package_id'] !== null) {
        throw new DomainException('Packages are only used for hourly rental.');
    }

    if (in_array($service, ['in-city','hourly','airport'], true)) {
        $landside = $service === 'airport' && $direction === 'pickup' ? $ids['drop_id'] : $ids['pickup_id'];
        if ($ids['location_id'] === null) {
            $ids['location_id'] = $landside;
        } elseif ($landside !== null && $landside !== $ids['location_id']) {
            $point = pricing_active_master($db, 'locations', $landside);
            if ((int) $point['parent_city_id'] !== $ids['location_id']) {
                throw new DomainException('The pickup or drop location is outside the selected pricing scope.');
            }
        }
    } elseif ($ids['location_id'] !== null && $ids['location_id'] !== $ids['pickup_id']) {
        throw new DomainException('Use the pickup location as the directed trip scope.');
    }
    $ids['location_id'] = $ids['location_id'] ?? $ids['pickup_id'];
    $location = pricing_active_master($db, 'locations', $ids['location_id']);
    $city = $location['parent_city_id'] === null ? (int) $location['id'] : (int) $location['parent_city_id'];
    if ($service === 'in-city' && $ids['drop_id'] !== null) {
        $destination = pricing_active_master($db, 'locations', $ids['drop_id']);
        if ((int) ($destination['parent_city_id'] ?? $destination['id']) !== $city) {
            throw new DomainException('The destination is outside the in-city pricing scope.');
        }
    }

    $distanceInput = $input['distance_km'] ?? '';
    $distance = $distanceInput === '' ? null : pricing_decimal($distanceInput);
    if ($distance !== null && ($distance === 0 || $distance > 10000000)) {
        throw new DomainException('Distance must be greater than zero and at most 100,000 km.');
    }
    $duration = pricing_id($input['duration_minutes'] ?? null);
    $waiting = pricing_id($input['waiting_minutes'] ?? null);
    if ($end !== null && $service === 'round-trip') {
        if ($duration !== null) {
            throw new DomainException('Round-trip duration comes from pickup and return times.');
        }
        $elapsed = $end->getTimestamp() - $start->getTimestamp();
        $duration = intdiv($elapsed + 59, 60);
    }
    if (($duration ?? 0) > 525600 || ($waiting ?? 0) > 525600) {
        throw new DomainException('Duration exceeds the supported estimate range.');
    }
    $route = pricing_directed_route($db, $ids['pickup_id'], $ids['drop_id']);
    $distanceSource = $distance === null ? 'unavailable' : 'supplied-estimate';
    if ($distance === null && $route !== null && in_array($service, ['one-way','in-city'], true)) {
        $distance = pricing_decimal($route['distance_km']);
        $distanceSource = 'configured-directed-route';
    }
    $coupon = strtoupper(pricing_text($input['coupon'] ?? null));
    if ($coupon !== '' && !preg_match('/\A[A-Z0-9][A-Z0-9_-]{0,39}\z/', $coupon)) {
        throw new DomainException('Enter a valid coupon code.');
    }
    return $ids + [
        'service'=>$service, 'category_id'=>$category, 'start'=>$start, 'end'=>$end,
        'date'=>$start->format('Y-m-d'), 'city_id'=>$city, 'direction'=>$direction,
        'distance'=>$distance, 'distance_source'=>$distanceSource, 'minutes'=>$duration, 'waiting'=>$waiting,
        'route_id'=>$route === null ? null : (int) $route['id'], 'coupon'=>$coupon,
        'fare_rule_id'=>pricing_id($input['fare_rule_id'] ?? null),'customer_id'=>pricing_id($input['customer_id'] ?? null),
        'expense_overrides'=>$input['expense_overrides'] ?? [],
    ];
}

function pricing_rule_choices(array $rows, array $trip): array
{
    $matched = [];
    $dayMask = 1 << ((int)$trip['start']->format('N')-1);
    foreach ($rows as $row) {
        if (!((int)($row['weekday_mask'] ?? 127) & $dayMask)) {continue;}
        $service = $trip['service'];
        $priority = 0;
        if (in_array($service, ['one-way','round-trip'], true)) {
            if ((int) $row['pickup_id'] !== $trip['pickup_id'] || (int) $row['drop_id'] !== $trip['drop_id']) {
                continue;
            }
        } else {
            if ($row['area_id'] !== null) {
                if ((int) $row['area_id'] !== $trip['area_id']) {
                    continue;
                }
                $priority = 3;
            } elseif ((int) $row['location_id'] === $trip['location_id']) {
                $priority = 2;
            } elseif ((int) $row['location_id'] === $trip['city_id']) {
                $priority = 1;
            } else {
                continue;
            }
            if ($service === 'hourly' && (int) $row['id'] !== $trip['package_id']) {
                continue;
            }
            if ($service === 'airport') {
                if ((int) $row['airport_id'] !== $trip['airport_id'] || $row['direction'] !== $trip['direction']) {
                    continue;
                }
                if ($row['terminal_id'] !== null) {
                    if ((int) $row['terminal_id'] !== $trip['terminal_id']) {
                        continue;
                    }
                    $priority += 10;
                }
            }
        }
        $seasonRank = ['standard'=>0,'weekend'=>1,'seasonal'=>2,'festival'=>3][$row['season'] ?? 'standard'] ?? 0;
        $family = $row['package_code'] ?? '';
        $matched[$family][$priority*10+$seasonRank][] = $row;
    }
    $choices = [];
    foreach ($matched as $family=>$ranks) {
        $best = $ranks[max(array_keys($ranks))];
        if (count($best)!==1) {
            throw new DomainException('Conflicting active fares match this package and pickup date.');
        }
        $choices[$family] = $best[0];
    }
    return $choices;
}

function pricing_match_rule(array $rows,array $trip): ?array
{
    $choices=pricing_rule_choices($rows,$trip);
    if (!empty($trip['fare_rule_id'])) {
        foreach ($choices as $row) {
            if ((int)$row['id']===$trip['fare_rule_id']) {return $row;}
        }
        return null;
    }
    return $choices[''] ?? (reset($choices) ?: null);
}

function pricing_scope_priority(array $row, array $trip, int $fare): ?int
{
    $rank = ($row['service'] === 'all' ? 0 : 1) + ($row['category_id'] === null ? 0 : 2);
    if (!empty($row['fare_rule_id'])) {
        return (int) $row['fare_rule_id'] === $fare ? $rank + 40 : null;
    }
    if ($row['route_id'] !== null) {
        return (int) $row['route_id'] === $trip['route_id'] ? $rank + 30 : null;
    }
    if ($row['location_id'] !== null) {
        if ((int) $row['location_id'] === $trip['location_id']) {
            return $rank + 20;
        }
        return (int) $row['location_id'] === $trip['city_id'] ? $rank + 10 : null;
    }
    return $rank;
}

function pricing_discount(array $offers, array $trip, int $fare, int $subtotal, array &$warnings): array
{
    $best = null;
    $discount = 0;
    foreach ($offers as $row) {
        $scope = pricing_scope_priority($row, $trip, $fare);
        if ($scope === null || !empty($row['customer_id']) && (int)$row['customer_id']!==($trip['customer_id'] ?? null)
            || ($row['coupon'] ?? '') !== $trip['coupon']
            || $subtotal < pricing_decimal($row['minimum_fare'] ?? '0')) {
            continue;
        }
        $amount = pricing_decimal($row['amount']);
        if ($row['kind'] === 'percent') {
            $amount = pricing_round($subtotal, $amount, 10000);
        }
        if ($row['maximum_discount'] !== null) {
            $amount = min($amount, pricing_decimal($row['maximum_discount']));
        }
        $amount = min($amount, $subtotal);
        if ($amount > $discount) {
            $discount = $amount;
            $best = $row;
        }
    }
    if ($best === null && $trip['coupon'] !== '') {
        $warnings[] = 'The coupon is unavailable or does not meet the fare and scope requirements.';
    } elseif ($best !== null && $best['usage_limit'] !== null) {
        $warnings[] = 'The offer has a usage limit. Availability must be checked when booking.';
    }
    return [$best, $discount];
}

function pricing_calculate(PDO $db, array $input, string $currency, ?DateTimeZone $zone = null): array
{
    if (PHP_INT_SIZE < 8 || !preg_match('/\A[A-Z]{3}\z/', $currency)) {
        throw new RuntimeException('Pricing requires 64-bit PHP and a valid currency code.');
    }
    try {
        $trip = pricing_context($db, $input, $zone ?? cab_business_timezone());
        $row = pricing_match_rule(pricing_fares($db, $trip['service'], $trip['category_id'], $trip['date']), $trip);
        if ($row === null) {
            throw new DomainException('No active fare matches this trip and pickup date.');
        }
        $result = pricing_calculate_rule($db, $trip, $row, $currency);
        return ['available'=>true, 'estimate'=>true] + $result;
    } catch (DomainException $problem) {
        return ['available'=>false, 'estimate'=>true, 'reason'=>$problem->getMessage(), 'currency'=>$currency];
    }
}

function pricing_calculate_rule(PDO $db, array $trip, array $row, string $currency): array
{
    $distance = $trip['distance'];
    $garageKm = ($row['distance_basis'] ?? '')==='garage'
        ? pricing_decimal($row['garage_out_km'])+pricing_decimal($row['garage_return_km']) : 0;
    $emptyKm = $trip['service']==='one-way' ? pricing_decimal($row['empty_return_km'] ?? '0') : 0;
    if (($garageKm || $emptyKm) && $distance===null) {
        throw new DomainException('This package needs the passenger trip distance before garage or return kilometres can be added.');
    }
    $freeWait=(int)($row['free_wait_minutes'] ?? 0);
    if ($trip['waiting']!==null) {$trip['waiting']=max(0,$trip['waiting']-$freeWait);}
    $expenses=[];
    if (array_key_exists('package_style',$row)) {
        require_once __DIR__.'/data/expense-rules.php';
        foreach (package_expense_rules($db,(int)$row['id']) as $expense) {
            if ($expense['active']) {$expenses[$expense['code']]=$expense;}
        }
        foreach ($trip['expense_overrides'] ?? [] as $code=>$expense) {$expenses[$code]=$expense;}
    }
    $aliases=['night-halt'=>'overnight','night-charge'=>'night'];
    $expenseCharges=[];
    foreach ($expenses as $code=>$expense) {
        $expenseCharges[$aliases[$code] ?? $code]=true;
    }
    $includedKm = pricing_decimal($row['included_km'] ?? '0');
    $includedMinutes = (int) ($row['included_minutes'] ?? 0);
    $days = 1;
    $nights = 0;
    if ($trip['end'] !== null) {
        $nights = $trip['start']->setTime(0, 0)->diff($trip['end']->setTime(0, 0))->days;
    }
    if ($trip['service'] === 'round-trip') {
        if ($row['day_basis'] === 'calendar') {
            $days = $nights + 1;
        } elseif ($row['day_basis'] === 'elapsed') {
            $days = intdiv($trip['end']->getTimestamp() - $trip['start']->getTimestamp() + 86399, 86400);
        } else {
            throw new DomainException('The round-trip fare has no billing-day basis.');
        }
    }

    $minimumKm = max(pricing_decimal($row['min_km'] ?? '0'), $days * pricing_decimal($row['min_daily_km'] ?? '0'));
    $extraKmRate = pricing_decimal($row['extra_km_rate'] ?? '0');
    $warnings = [];
    if ($distance === null && ($row['method'] === 'distance' || $minimumKm > 0
        || ($extraKmRate > 0 && $trip['service'] !== 'hourly'))) {
        throw new DomainException('This fare needs a supplied distance or an eligible directed route distance. Round trips need the total itinerary distance.');
    }
    if ($trip['service'] === 'hourly' && ($distance === null || $trip['minutes'] === null)) {
        $warnings[] = 'Package overages are estimated only for supplied usage. Final charges depend on actual usage.';
    }
    $billableKm = $distance === null ? null : max($distance+$garageKm+$emptyKm, $minimumKm);
    $excessKm = $billableKm === null ? null : max(0, $billableKm - $includedKm);
    $excessMinutes = $trip['minutes'] === null ? null : max(0, $trip['minutes'] - $includedMinutes);
    $transport = pricing_decimal($row['base_amount'] ?? '0');
    if ($row['method'] === 'distance') {
        $transport += pricing_round(pricing_decimal($row['km_rate']), $excessKm, 100);
    }
    $base = max($transport, pricing_decimal($row['min_fare'] ?? '0'));
    $subtotal = $base;
    $charges = [];
    $separate = [];
    $builtIn = [
        ['extra-km', 'Extra kilometres', $row['extra_km_rate'], $excessKm, 100],
        ['extra-hours', 'Extra hours', $row['extra_hour_rate'], $excessMinutes, 60],
        ['driver-allowance', 'Daily driver allowance', $row['daily_allowance'], $days, 1],
        ['overnight', 'Overnight allowance', $row['overnight_rate'], $nights, 1],
        ['waiting', 'Waiting time', $row['waiting_hour_rate'], $trip['waiting'], 60],
    ];
    $handled = [];
    foreach ($builtIn as [$code, $label, $rate, $quantity, $divisor]) {
        if ($rate === null || isset($expenseCharges[$code])) {
            continue;
        }
        $handled[$code] = true;
        if ($quantity === null && $code === 'waiting') {
            $warnings[] = 'Waiting time is not included without a supplied waiting duration.';
        }
        if ($quantity !== null && $quantity > 0) {
            $amount = pricing_round(pricing_decimal($rate), $quantity, $divisor);
            $subtotal += $amount;
            $charges[] = ['name'=>$label, 'code'=>$code, 'treatment'=>'estimate', 'amount'=>pricing_money($amount)];
        }
    }

    $adjustments = [];
    foreach (pricing_applicable_rows($db, 'pricing_charges', $trip['service'], $trip['category_id'], $trip['date']) as $charge) {
        $rank = pricing_scope_priority($charge, $trip, (int) $row['id']);
        $code = $charge['code'];
        if ($rank === null || isset($handled[$code]) || isset($expenseCharges[$code])) {
            continue;
        }
        if (!isset($adjustments[$code][$rank])) {
            $adjustments[$code][$rank] = [];
        }
        $adjustments[$code][$rank][] = $charge;
    }
    foreach ($adjustments as $code => $ranks) {
        $best = $ranks[max(array_keys($ranks))];
        if (count($best) !== 1) {
            throw new DomainException('Conflicting active additional charges match this trip.');
        }
        $charge = $best[0];
        if ($charge['night_from'] !== null) {
            $clock = $trip['start']->format('H:i:s');
            $from = $charge['night_from'];
            $to = $charge['night_to'];
            $applies = $from < $to ? $clock >= $from && $clock < $to : $clock >= $from || $clock < $to;
            if (!$applies) {
                continue;
            }
        }
        $kind = $charge['kind'];
        $treatment = $charge['billing'];
        if (($code === 'overnight' && $nights === 0)
            || ($code === 'waiting' && $trip['waiting'] === null && $treatment === 'estimate')) {
            if ($code === 'waiting') {
                $warnings[] = 'Waiting time is not included without a supplied waiting duration.';
            }
            continue;
        }
        $rate = pricing_decimal($charge['amount'] ?? '0');
        $amount = null;
        if ($treatment !== 'included' && $treatment !== 'after-trip' && $kind !== 'actual') {
            $hourMinutes = $code === 'waiting' ? $trip['waiting'] : ($code === 'extra-hours' ? $excessMinutes : $trip['minutes']);
            $quantities = [
                'fixed'=>[1,1], 'per-km'=>[$code === 'extra-km' ? $excessKm : $billableKm,100],
                'per-hour'=>[$hourMinutes,60], 'per-day'=>[$code === 'overnight' ? $nights : $days,1],
                'percent'=>[$base,10000],
            ];
            [$quantity, $divisor] = $quantities[$kind];
            if ($quantity === null && $treatment === 'estimate') {
                throw new DomainException('An estimated charge needs distance or duration that has not been supplied.');
            }
            if ($quantity !== null) {
                $amount = pricing_round($rate, $quantity, $divisor);
            }
        }
        $line = ['name'=>$charge['name'], 'code'=>$code, 'treatment'=>$treatment, 'calculation'=>$kind,
            'rate'=>$charge['amount'], 'amount'=>$amount === null ? null : pricing_money($amount)];
        if (in_array($treatment, ['separate','after-trip'], true)) {
            $separate[] = $line;
        } else {
            $charges[] = $line;
            $subtotal += $amount ?? 0;
        }
        if ($subtotal > 9999999999) {
            throw new DomainException('The estimate exceeds the supported monetary range.');
        }
    }
    foreach ($expenses as $code=>$expense) {
        $treatment=$expense['treatment'];
        $amount=$treatment==='fixed' ? pricing_decimal($expense['amount']) : null;
        $line=['name'=>$expense['name'],'code'=>$code,'calculation'=>$treatment==='actual' ? 'actual' : 'fixed',
            'treatment'=>['included'=>'included','fixed'=>'estimate','actual'=>'after-trip','direct'=>'separate','na'=>'na'][$treatment],
            'amount'=>$amount===null ? null : pricing_money($amount)];
        if ($treatment==='included' || $treatment==='fixed') {
            $charges[]=$line;
            $subtotal+=$amount ?? 0;
        } elseif ($treatment==='direct' || $treatment==='actual') {
            $separate[]=$line;
        }
    }
    if ($subtotal <= 0) {
        throw new DomainException('The matching rule did not produce a positive fare before discounts.');
    }
    if ($subtotal > 9999999999) {
        throw new DomainException('The estimate exceeds the supported monetary range.');
    }
    [$offer, $discount] = pricing_discount(pricing_applicable_rows($db, 'pricing_discounts', $trip['service'], $trip['category_id'], $trip['date']),
        $trip, (int) $row['id'], $subtotal, $warnings);

    return [
        'rule'=>['id'=>(int) $row['id'], 'name'=>$row['name'], 'service'=>$row['service'], 'method'=>$row['method']],
        'pickup_date'=>$trip['date'], 'timezone'=>$trip['start']->getTimezone()->getName(), 'currency'=>$currency,
        'base_fare'=>pricing_money($base), 'distance_km'=>$distance === null ? null : pricing_money($distance),
        'distance_source'=>$trip['distance_source'], 'billable_km'=>$billableKm === null ? null : pricing_money($billableKm),
        'included_km'=>pricing_money($includedKm), 'included_minutes'=>$includedMinutes,
        'included_hours'=>pricing_money(pricing_round(100, $includedMinutes, 60)),
        'trip_minutes'=>$trip['minutes'], 'trip_days'=>$days, 'overnights'=>$nights, 'day_basis'=>$row['day_basis'],
        'charges'=>$charges, 'subtotal'=>pricing_money($subtotal),
        'discount'=>$offer === null ? null : ['id'=>(int) $offer['id'], 'name'=>$offer['name'], 'amount'=>pricing_money($discount)],
        'payable'=>pricing_money($subtotal - $discount), 'separate_charges'=>$separate, 'warnings'=>$warnings,
    ] + (array_key_exists('package_style',$row) ? [
        'package_style'=>$row['package_style'],'package_code'=>$row['package_code'],
        'operating_km'=>pricing_money($garageKm+$emptyKm),'expense_responsibility'=>$expenses,
        'agreed_rates'=>array_intersect_key($row,array_flip(['extra_km_rate','extra_hour_rate','waiting_hour_rate','km_rate',
            'included_km','included_minutes','method','free_wait_minutes','distance_basis','empty_return_km','daily_allowance','overnight_rate','min_km','min_daily_km'])),
    ] : []);
}
