<?php

function pricing_modes(): array
{
    return [
        'one-way' => ['One Way Fares', 'one-way-fares'],
        'round-trip' => ['Round Trip Fares', 'round-trip-fares'],
        'in-city' => ['In-City Fares', 'in-city-fares'],
        'hourly' => ['Hourly Rental Packages', 'hourly-rental-packages'],
        'airport' => ['Airport Transfer Fares', 'airport-transfer-fares'],
    ];
}

function pricing_catalog(string $key): array
{
    $modes = pricing_modes();
    $services = ['all' => 'All services'] + array_map(static function (array $mode): string { return $mode[0]; }, $modes);
    $category = ['Vehicle category', 'ref', true, ['vehicle_categories', 'name']];
    $location = ['Location / city', 'ref', false, ['locations', 'name']];
    $scope = [
        'service' => ['Service', 'select', true, $services, 'all'],
        'category_id' => ['Vehicle category', 'ref', false, ['vehicle_categories', 'name']],
        'location_id' => $location,
        'route_id' => ['Directed route', 'ref', false, ['routes', 'id']],
    ];
    $period = [
        'starts_on' => ['Valid from', 'date', true],
        'ends_on' => ['Valid through (inclusive)', 'date', false],
        'status' => ['Status', 'select', true, ['inactive' => 'Inactive', 'active' => 'Active'], 'inactive'],
    ];
    $amount = static function (string $label, bool $required = false): array {
        return [$label, 'decimal', $required, [0, 99999999.99]];
    };
    $km = static function (string $label): array {
        return [$label, 'decimal', false, [0, 100000]];
    };
    $name = ['name' => ['Name', 'text', true, 140]];

    if ($key === 'charges') {
        return [
            'table' => 'pricing_charges', 'title' => 'Additional Charges', 'permission' => 'pricing.additional-charges',
            'fields' => $name + [
                'code' => ['Charge code', 'text', true, 40],
                'kind' => ['Calculation', 'select', true, ['fixed'=>'Fixed', 'per-km'=>'Per billable km', 'per-hour'=>'Per trip hour', 'per-day'=>'Per billable day', 'percent'=>'Percentage of base fare', 'actual'=>'Actual amount later']],
                'billing' => ['Treatment', 'select', true, ['included'=>'Included in fare', 'estimate'=>'Add to estimate', 'separate'=>'Pay separately', 'after-trip'=>'Calculate after trip']],
                'amount' => $amount('Rate or percentage'),
                'night_from' => ['Night pickup from', 'time', false],
                'night_to' => ['Night pickup until', 'time', false],
                'fare_rule_id' => ['Specific fare rule or package', 'ref', false, ['fare_rules', 'name']],
            ] + $scope + $period,
            'columns' => ['name', 'code', 'kind', 'amount', 'billing', 'service', 'starts_on', 'ends_on', 'status'],
            'filters' => ['kind', 'service', 'status'],
        ];
    }
    if ($key === 'discounts') {
        return [
            'table' => 'pricing_discounts', 'title' => 'Discounts & Offers', 'permission' => 'pricing.discounts-offers',
            'fields' => $name + [
                'coupon' => ['Coupon code (blank for automatic offers)', 'text', false, 40],
                'kind' => ['Calculation', 'select', true, ['fixed'=>'Fixed', 'percent'=>'Percentage']],
                'amount' => $amount('Amount or percentage', true),
                'minimum_fare' => $amount('Minimum eligible subtotal'),
                'maximum_discount' => $amount('Maximum discount'),
                'usage_limit' => ['Booking usage limit', 'int', false, [1, 1000000000]],
                'customer_id' => ['Specific customer (staff quotes)', 'ref', false, ['customers','name']],
            ] + $scope + $period,
            'columns' => ['name', 'coupon', 'kind', 'amount', 'minimum_fare', 'maximum_discount', 'service', 'starts_on', 'ends_on', 'status'],
            'filters' => ['kind', 'service', 'status'],
        ];
    }
    [$title, $permission] = $modes[$key];
    $fields = $name + ['category_id' => $category];
    if (in_array($key, ['one-way', 'round-trip'], true)) {
        $fields['pickup_id'] = ['Pickup location', 'ref', true, ['locations', 'name']];
        $fields['drop_id'] = ['Destination location', 'ref', true, ['locations', 'name']];
    } else {
        $fields['location_id'] = $location;
        if ($key === 'airport') {
            $fields['location_id'][2] = true;
            $fields['airport_id'] = ['Airport', 'ref', true, ['airports', 'name', null, 'code']];
            $fields['terminal_id'] = ['Terminal (blank for airport-level pricing)', 'ref', false, ['airport_terminals', 'name']];
            $fields['direction'] = ['Transfer direction', 'select', true, ['pickup'=>'Airport pickup', 'drop'=>'Airport drop-off']];
        } else {
            $fields['area_id'] = ['Service area (alternative to location)', 'ref', false, ['service_areas', 'id']];
        }
    }
    if ($key !== 'hourly') {
        $fields['method'] = ['Pricing method', 'select', true, ['fixed'=>'Fixed fare', 'distance'=>'Distance-based fare']];
        $fields['km_rate'] = $amount('Rate per billable kilometre (distance method)');
        $fields['min_km'] = $km('Minimum billable distance before inclusions');
        $fields['min_fare'] = $amount('Minimum fare before charges');
    }
    $fields['base_amount'] = $amount($key === 'hourly' ? 'Package fare' : 'Base or fixed fare', $key === 'hourly');
    $fields['included_km'] = $km('Included kilometres');
    if ($key === 'hourly') {
        $fields['included_km'][2] = true;
    }
    $fields['extra_km_rate'] = $amount('Extra kilometre rate (fixed fares and packages)');
    if ($key === 'hourly') {
        $fields['included_minutes'] = ['Included duration (minutes)', 'int', true, [1, 525600]];
        $fields['extra_hour_rate'] = $amount('Extra hour rate');
    } elseif ($key === 'round-trip') {
        $fields['day_basis'] = ['Daily billing basis', 'select', true, ['calendar'=>'Calendar days (both local dates)', 'elapsed'=>'24-hour basis (partial days rounded up)']];
        $fields['min_daily_km'] = $km('Minimum kilometres per billed day');
        $fields['daily_allowance'] = $amount('Driver allowance per billed day');
        $fields['overnight_rate'] = $amount('Allowance per local overnight');
    } elseif ($key === 'in-city') {
        $fields['waiting_hour_rate'] = $amount('Waiting rate per hour');
    }
    $fields += [
        'package_code'=>['Package code (blank uses standard fare)', 'text', false, 40],
        'package_style'=>['Package presentation','select',false,['custom'=>'Custom inclusions','inclusive'=>'All inclusive','cab-only'=>'Cab only'],'custom'],
        'season'=>['Pricing period','select',false,['standard'=>'Standard','weekend'=>'Weekend / selected weekdays','seasonal'=>'Seasonal','festival'=>'Festival'],'standard'],
        'weekday_mask'=>['Days of week (1 Mon to 7 Sun, comma separated)','text',false,13],
        'free_wait_minutes'=>['Free waiting minutes','int',false,[1,525600]],
        'waiting_hour_rate'=>$amount('Waiting rate per hour'),
        'distance_basis'=>['Distance basis','select',false,['pickup-drop'=>'Pickup to drop','garage'=>'Garage to garage'],'pickup-drop'],
        'garage_out_km'=>$km('Garage to pickup (km)'),
        'garage_return_km'=>$km('Drop to garage (km)'),
    ];
    if ($key==='one-way') {$fields['empty_return_km']=$km('Chargeable empty return (km)');}
    $columns = ['name', 'category_id'];
    foreach ($fields as $field => $definition) {
        if ($definition[1] === 'ref' && $field !== 'category_id') {
            $columns[] = $field;
        }
    }
    return [
        'table' => 'fare_rules', 'title' => $title, 'permission' => 'pricing.' . $permission,
        'fields' => $fields + $period,
        'columns' => array_merge($columns, ['base_amount', 'starts_on', 'ends_on', 'status']),
        'filters' => ['category_id', 'status'],
    ];
}
