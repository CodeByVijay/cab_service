<?php

// Field definitions are server-owned. Request data never supplies SQL identifiers.
function b2_catalog(): array
{
    $status = ['Status', 'select', true, ['active' => 'Active', 'inactive' => 'Inactive'], 'active'];
    $order = ['Display order', 'int', true, [0, 999999], '0'];
    $visible = ['Website visibility', 'select', true, ['0' => 'Hidden', '1' => 'Visible'], '0'];
    $photo = ['Photo', 'file', false];
    $location = ['locations', 'name'];
    $city = ['locations', 'name', 'city'];
    $vehicleStatus = ['Operational status', 'select', true, ['active' => 'Active', 'maintenance' => 'Maintenance', 'inactive' => 'Inactive'], 'active'];
    $vehicleAvailability = ['Availability', 'select', true, ['available' => 'Available', 'unavailable' => 'Unavailable'], 'available'];
    $driverAvailability = ['Availability', 'select', true, ['available' => 'Available', 'off-duty' => 'Off Duty', 'on-leave' => 'On Leave'], 'available'];
    $services = [
        'one_way' => 'One Way', 'round_trip' => 'Round Trip', 'local_cab' => 'In-City',
        'hourly_rental' => 'Hourly Rental', 'airport' => 'Airport Transfer',
    ];
    $areas = ['location_id' => ['City or place', 'ref', true, $location]];
    foreach ($services as $key => $label) {
        $areas[$key] = [$label, 'checkbox', false, [], '0'];
    }
    $areas['status'] = $status;

    $documentFields = [
        'document_number' => ['Document number', 'text', true, 80],
        'issued_on' => ['Issue date', 'date', false],
        'expires_on' => ['Expiry date', 'date', false],
        'file_id' => ['Document file', 'document', true],
    ];

    return [
        'cities' => [
            'title' => 'Cities & Places', 'section' => 'Locations & Routes', 'permission' => 'locations.cities-places',
            'table' => 'locations', 'page' => 'cities.php', 'add' => 'Add City or Place',
            'fields' => [
                'name' => ['City / place name', 'text', true, 120],
                'kind' => ['Record type', 'select', true, ['city' => 'City', 'place' => 'Place'], 'city'],
                'parent_city_id' => ['Parent city (places only)', 'ref', false, $city],
                'region' => ['State / region', 'text', false, 100],
                'coverage' => ['Location type', 'select', true, ['origin-drop' => 'Origin & Drop', 'destination' => 'Destination'], 'origin-drop'],
                'sort_order' => $order, 'status' => $status,
            ],
            'columns' => ['name', 'region', 'kind', 'parent_city_id', 'coverage', 'sort_order', 'status'],
            'filters' => ['kind', 'coverage', 'status'], 'sort' => 'sort_order',
        ],
        'service-areas' => [
            'title' => 'Service Areas', 'section' => 'Locations & Routes', 'permission' => 'locations.service-areas',
            'table' => 'service_areas', 'page' => 'service-areas.php', 'add' => 'Add Service Area',
            'fields' => $areas, 'columns' => ['location_id', 'services', 'status'], 'filters' => ['status'], 'sort' => 'location_id',
        ],
        'routes' => [
            'title' => 'Popular Routes', 'section' => 'Locations & Routes', 'permission' => 'locations.popular-routes',
            'table' => 'routes', 'page' => 'popular-routes.php', 'add' => 'Add Route', 'cards' => true,
            'fields' => [
                'from_location_id' => ['Origin', 'ref', true, $location],
                'to_location_id' => ['Destination', 'ref', true, $location],
                'distance_km' => ['Distance (km)', 'decimal', true, [0.01, 999999.99]],
                'duration_minutes' => ['Duration (minutes)', 'int', true, [1, 999999]],
                'display_fare' => ['Starting fare (display only)', 'decimal', false, [0, 9999999999.99]],
                'image_id' => $photo, 'sort_order' => $order, 'published' => $visible, 'status' => $status,
            ],
            'columns' => ['route', 'distance_km', 'duration_minutes', 'display_fare', 'sort_order', 'published', 'status'],
            'filters' => ['status', 'published'], 'sort' => 'sort_order',
        ],
        'destinations' => [
            'title' => 'Popular Destinations', 'section' => 'Locations & Routes', 'permission' => 'locations.popular-destinations',
            'table' => 'destinations', 'page' => 'popular-destinations.php', 'add' => 'Add Destination', 'cards' => true,
            'fields' => [
                'title' => ['Title', 'text', true, 140],
                'location_id' => ['City or place', 'ref', true, $location],
                'description' => ['Description', 'textarea', false, 3000],
                'image_id' => $photo, 'sort_order' => $order, 'published' => $visible, 'status' => $status,
            ],
            'columns' => ['title', 'location_id', 'description', 'sort_order', 'published', 'status'],
            'filters' => ['status', 'published'], 'sort' => 'sort_order',
        ],
        'airports' => [
            'title' => 'Airports & Terminals', 'section' => 'Locations & Routes', 'permission' => 'locations.airports-terminals',
            'table' => 'airports', 'page' => 'airports.php', 'add' => 'Add Airport',
            'fields' => ['name' => ['Airport', 'text', true, 150], 'code' => ['IATA code', 'text', true, 3], 'city_id' => ['City', 'ref', true, $city], 'status' => $status],
            'columns' => ['name', 'code', 'city_id', 'status'], 'filters' => ['status'], 'sort' => 'name',
        ],
        'terminals' => [
            'title' => 'Airports & Terminals', 'section' => 'Locations & Routes', 'permission' => 'locations.airports-terminals',
            'table' => 'airport_terminals', 'page' => 'airports.php', 'tab' => 'terminals', 'add' => 'Add Terminal',
            'fields' => [
                'name' => ['Terminal', 'text', true, 120], 'airport_id' => ['Airport', 'ref', true, ['airports', 'name', null, 'code']],
                'transfers' => ['Transfers', 'select', true, ['both' => 'Pickup & Drop', 'pickup' => 'Pickup', 'drop' => 'Drop'], 'both'], 'status' => $status,
            ],
            'columns' => ['name', 'airport_id', 'transfers', 'status'], 'filters' => ['airport_id', 'status'], 'sort' => 'name',
        ],
        'categories' => [
            'title' => 'Vehicle Categories', 'section' => 'Fleet Management', 'permission' => 'fleet.vehicle-categories',
            'table' => 'vehicle_categories', 'page' => 'vehicle-categories.php', 'add' => 'Add Vehicle Category', 'cards' => true,
            'fields' => [
                'name' => ['Category name', 'text', true, 100], 'description' => ['Description', 'textarea', false, 3000],
                'seats' => ['Seating capacity', 'int', true, [1, 100]], 'luggage' => ['Luggage capacity', 'int', true, [0, 100], '0'],
                'sort_order' => $order, 'visible' => $visible, 'status' => $status,
            ],
            'columns' => ['name', 'seats', 'luggage', 'sort_order', 'visible', 'status'],
            'filters' => ['status'], 'sort' => 'sort_order',
        ],
        'vehicles' => [
            'title' => 'Vehicle Master', 'section' => 'Fleet Management', 'permission' => 'fleet.vehicle-master',
            'table' => 'vehicles', 'page' => 'vehicles.php', 'form' => 'vehicle-form.php', 'add' => 'Add Vehicle',
            'fields' => [
                'name' => ['Vehicle name', 'text', true, 120], 'registration' => ['Registration number', 'text', true, 32],
                'category_id' => ['Category', 'ref', true, ['vehicle_categories', 'name']],
                'vendor_id' => ['Attached vendor (blank for company owned)', 'ref', false, ['vendors','name']],
                'make' => ['Make', 'text', false, 80], 'model' => ['Model', 'text', false, 80],
                'model_year' => ['Manufacturing year', 'int', false, [1886, (int) date('Y') + 1]],
                'fuel' => ['Fuel type', 'select', true, ['cng'=>'CNG', 'petrol'=>'Petrol', 'diesel'=>'Diesel', 'hybrid'=>'Hybrid', 'electric'=>'Electric', 'other'=>'Other'], 'petrol'],
                'transmission' => ['Transmission', 'select', true, ['manual'=>'Manual', 'automatic'=>'Automatic'], 'manual'],
                'seats' => ['Seating capacity', 'int', true, [1, 100], '4'], 'luggage' => ['Luggage capacity', 'int', true, [0, 100], '0'],
                'status' => $vehicleStatus, 'visible' => $visible, 'photos' => ['Vehicle photos', 'photos', false],
            ],
            'columns' => ['name', 'registration', 'category_id', 'seats', 'luggage', 'visible', 'status'],
            'filters' => ['category_id', 'status'], 'sort' => 'name',
        ],
        'vehicle-availability' => [
            'title' => 'Vehicle Availability', 'section' => 'Fleet Management', 'permission' => 'fleet.vehicle-availability',
            'table' => 'vehicles', 'page' => 'vehicle-availability.php', 'availability' => true, 'cards' => true,
            'fields' => [
                'name' => ['Vehicle', 'readonly'], 'registration' => ['Registration', 'readonly'],
                'status' => $vehicleStatus, 'availability' => $vehicleAvailability,
            ],
            'columns' => ['name', 'registration', 'status', 'availability'],
            'filters' => ['status', 'availability'], 'sort' => 'name',
        ],
        'vehicle-documents' => [
            'title' => 'Vehicle Documents', 'section' => 'Fleet Management', 'permission' => 'fleet.vehicle-documents',
            'table' => 'vehicle_documents', 'page' => 'vehicle-documents.php', 'add' => 'Add Document', 'documents' => true,
            'fields' => [
                'vehicle_id' => ['Vehicle', 'ref', true, ['vehicles', 'name', null, 'registration']],
                'document_type' => ['Document type', 'select', true, ['rc'=>'Registration (RC)', 'insurance'=>'Insurance', 'permit'=>'Permit', 'fitness'=>'Fitness', 'puc'=>'PUC', 'other'=>'Other']],
            ] + $documentFields,
            'columns' => ['vehicle_id', 'document_type', 'document_number', 'issued_on', 'expires_on', 'expiry'],
            'filters' => ['document_type', 'expiry'], 'sort' => 'expires_on',
        ],
        'drivers' => [
            'title' => 'Driver Master', 'section' => 'Driver Management', 'permission' => 'drivers.driver-master',
            'table' => 'drivers', 'page' => 'drivers.php', 'form' => 'driver-form.php', 'add' => 'Add Driver',
            'fields' => [
                'name' => ['Full name', 'text', true, 120], 'phone' => ['Phone', 'tel', true, 24],
                'email' => ['Email', 'email', false, 254], 'licence' => ['Driving licence number', 'text', true, 48],
                'licence_expiry' => ['Licence expiry', 'date', false], 'experience' => ['Experience', 'text', false, 80],
                'emergency_phone' => ['Emergency contact', 'tel', false, 24],
                'address' => ['Residential address', 'textarea', false, 400],
                'status' => $status, 'photo_id' => $photo,
            ],
            'columns' => ['name', 'phone', 'licence', 'licence_expiry', 'experience', 'status'],
            'filters' => ['status'], 'sort' => 'name',
        ],
        'driver-availability' => [
            'title' => 'Driver Availability', 'section' => 'Driver Management', 'permission' => 'drivers.driver-availability',
            'table' => 'drivers', 'page' => 'driver-availability.php', 'availability' => true, 'cards' => true,
            'fields' => ['name' => ['Driver', 'readonly'], 'status' => $status, 'availability' => $driverAvailability],
            'columns' => ['name', 'status', 'availability'], 'filters' => ['status', 'availability'], 'sort' => 'name',
        ],
        'driver-documents' => [
            'title' => 'Driver Documents', 'section' => 'Driver Management', 'permission' => 'drivers.driver-documents',
            'table' => 'driver_documents', 'page' => 'driver-documents.php', 'add' => 'Upload Driver Document', 'documents' => true,
            'fields' => [
                'driver_id' => ['Driver', 'ref', true, ['drivers', 'name']],
                'document_type' => ['Document type', 'select', true, ['licence'=>'Driving licence', 'identity'=>'Identity proof', 'address'=>'Address proof', 'verification'=>'Police verification', 'medical'=>'Medical certificate', 'other'=>'Other']],
            ] + $documentFields,
            'columns' => ['driver_id', 'document_type', 'document_number', 'issued_on', 'expires_on', 'expiry'],
            'filters' => ['document_type', 'expiry'], 'sort' => 'expires_on',
        ],
    ];
}
