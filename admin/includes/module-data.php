<?php
/**
 * Centralized Admin Module Demo Data (Phases 2.3, 2.4 & 2.5)
 * Strictly illustrative sample records for UI preview only (zero database/SQL).
 * Cross-referenced consistently across Bookings, CRM, Fleet, Drivers, Locations & Pricing.
 */

$mod_vehicle_categories = [
    ['id' => 'cat-hatch', 'name' => 'Hatchback',       'image' => 'assets/images/vehicles/hatchback.webp',       'seats' => 4,  'luggage' => 2, 'order' => 1, 'status' => 'Active',   'vehicles' => 4, 'desc' => 'Compact city & budget intercity rides.'],
    ['id' => 'cat-sedan', 'name' => 'Sedan',           'image' => 'assets/images/vehicles/sedan.webp',           'seats' => 4,  'luggage' => 3, 'order' => 2, 'status' => 'Active',   'vehicles' => 8, 'desc' => 'Comfortable AC sedans for airport & highway trips.'],
    ['id' => 'cat-suv',   'name' => 'SUV',             'image' => 'assets/images/vehicles/suv.webp',             'seats' => 6,  'luggage' => 4, 'order' => 3, 'status' => 'Active',   'vehicles' => 7, 'desc' => 'Spacious family & outstation SUVs.'],
    ['id' => 'cat-psuv',  'name' => 'Premium SUV',     'image' => 'assets/images/vehicles/premium-suv.webp',     'seats' => 6,  'luggage' => 5, 'order' => 4, 'status' => 'Active',   'vehicles' => 4, 'desc' => 'Executive Innova Crysta & Hycross class.'],
    ['id' => 'cat-lux',   'name' => 'Luxury Sedan',    'image' => 'assets/images/vehicles/luxury.webp',          'seats' => 4,  'luggage' => 3, 'order' => 5, 'status' => 'Active',   'vehicles' => 3, 'desc' => 'Chauffeur-driven corporate & wedding sedans.'],
    ['id' => 'cat-tempo', 'name' => 'Tempo Traveller', 'image' => 'assets/images/vehicles/tempo-traveller.webp', 'seats' => 12, 'luggage' => 10,'order' => 6, 'status' => 'Active',   'vehicles' => 2, 'desc' => 'Group outstation & corporate shuttle vans.'],
];

$mod_vehicles = [
    ['id' => 'veh-1', 'name' => 'Maruti Dzire Tour',   'reg' => 'MH 01 AB 3910', 'category' => 'Sedan',           'make' => 'Maruti Suzuki', 'model' => 'Dzire',          'year' => 2024, 'fuel' => 'CNG',    'transmission' => 'Manual',    'seats' => 4,  'luggage' => 3, 'ac' => true, 'image' => 'assets/images/vehicles/sedan.webp',           'driver' => 'Ramesh Patil',  'status' => 'On Trip',     'visible' => true],
    ['id' => 'veh-2', 'name' => 'Toyota Etios GD',     'reg' => 'MH 03 CD 7124', 'category' => 'Sedan',           'make' => 'Toyota',        'model' => 'Etios',          'year' => 2022, 'fuel' => 'Diesel', 'transmission' => 'Manual',    'seats' => 4,  'luggage' => 3, 'ac' => true, 'image' => 'assets/images/vehicles/sedan.webp',           'driver' => 'Imran Khan',    'status' => 'On Trip',     'visible' => true],
    ['id' => 'veh-3', 'name' => 'Honda City V i-VTEC', 'reg' => 'MH 01 DN 4412', 'category' => 'Sedan',           'make' => 'Honda',         'model' => 'City',           'year' => 2024, 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'seats' => 4,  'luggage' => 3, 'ac' => true, 'image' => 'assets/images/vehicles/sedan.webp',           'driver' => 'Sanjay Yadav',  'status' => 'Assigned',    'visible' => true],
    ['id' => 'veh-4', 'name' => 'Toyota Innova Crysta','reg' => 'MH 02 EF 8820', 'category' => 'Premium SUV',     'make' => 'Toyota',        'model' => 'Innova Crysta',  'year' => 2024, 'fuel' => 'Diesel', 'transmission' => 'Automatic', 'seats' => 6,  'luggage' => 5, 'ac' => true, 'image' => 'assets/images/vehicles/premium-suv.webp',     'driver' => 'Prakash More',  'status' => 'Assigned',    'visible' => true],
    ['id' => 'veh-5', 'name' => 'Innova Hycross VX',   'reg' => 'MH 12 PQ 9011', 'category' => 'Premium SUV',     'make' => 'Toyota',        'model' => 'Innova Hycross', 'year' => 2025, 'fuel' => 'Hybrid', 'transmission' => 'Automatic', 'seats' => 6,  'luggage' => 5, 'ac' => true, 'image' => 'assets/images/vehicles/premium-suv.webp',     'driver' => 'Deepak Shinde', 'status' => 'Available',   'visible' => true],
    ['id' => 'veh-6', 'name' => 'Maruti Ertiga ZXi',   'reg' => 'MH 04 GH 2109', 'category' => 'SUV',             'make' => 'Maruti Suzuki', 'model' => 'Ertiga',         'year' => 2023, 'fuel' => 'CNG',    'transmission' => 'Manual',    'seats' => 6,  'luggage' => 4, 'ac' => true, 'image' => 'assets/images/vehicles/suv.webp',             'driver' => 'Mahesh Sawant', 'status' => 'Available',   'visible' => true],
    ['id' => 'veh-7', 'name' => 'Hyundai Aura SX',     'reg' => 'MH 01 JK 5582', 'category' => 'Hatchback',       'make' => 'Hyundai',       'model' => 'Aura',           'year' => 2023, 'fuel' => 'Petrol', 'transmission' => 'Manual',    'seats' => 4,  'luggage' => 2, 'ac' => true, 'image' => 'assets/images/vehicles/hatchback.webp',       'driver' => 'Unassigned',    'status' => 'Available',   'visible' => true],
    ['id' => 'veh-8', 'name' => 'Audi A6 Technology',  'reg' => 'MH 01 LX 0009', 'category' => 'Luxury Sedan',    'make' => 'Audi',          'model' => 'A6',             'year' => 2024, 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'seats' => 4,  'luggage' => 3, 'ac' => true, 'image' => 'assets/images/vehicles/luxury.webp',          'driver' => 'Rajesh Nair',   'status' => 'Available',   'visible' => true],
    ['id' => 'veh-9', 'name' => 'Force Urbania 12S',   'reg' => 'MH 04 TT 6640', 'category' => 'Tempo Traveller', 'make' => 'Force Motors',  'model' => 'Urbania',        'year' => 2024, 'fuel' => 'Diesel', 'transmission' => 'Manual',    'seats' => 12, 'luggage' => 10,'ac' => true, 'image' => 'assets/images/vehicles/tempo-traveller.webp', 'driver' => 'Suresh Pawar',  'status' => 'Maintenance', 'visible' => true],
    ['id' => 'veh-10','name' => 'Kia Carens Prestige', 'reg' => 'MH 43 KL 1984', 'category' => 'SUV',             'make' => 'Kia',           'model' => 'Carens',         'year' => 2022, 'fuel' => 'Diesel', 'transmission' => 'Manual',    'seats' => 6,  'luggage' => 4, 'ac' => true, 'image' => 'assets/images/vehicles/suv.webp',             'driver' => 'Unassigned',    'status' => 'Inactive',    'visible' => false],
];

$mod_vehicle_docs = [
    ['id' => 'vdoc-1', 'vehicle' => 'MH 01 DN 4412 (Honda City)',    'type' => 'Insurance',            'number' => 'INS-9948210', 'expiry' => '2027-01-02', 'days' => 10,  'status' => 'Expiring Soon'],
    ['id' => 'vdoc-2', 'vehicle' => 'MH 04 TT 6640 (Force Urbania)', 'type' => 'Permit',               'number' => 'PRM-441092',  'expiry' => '2027-01-06', 'days' => 14,  'status' => 'Expiring Soon'],
    ['id' => 'vdoc-3', 'vehicle' => 'MH 02 EF 8820 (Innova Crysta)', 'type' => 'Fitness Certificate',  'number' => 'FIT-229104',  'expiry' => '2026-12-29', 'days' => 6,   'status' => 'Expiring Soon'],
    ['id' => 'vdoc-4', 'vehicle' => 'MH 01 AB 3910 (Dzire)',         'type' => 'Pollution Certificate','number' => 'PUC-77821',   'expiry' => '2026-12-20', 'days' => -3,  'status' => 'Expired'],
    ['id' => 'vdoc-5', 'vehicle' => 'MH 12 PQ 9011 (Hycross)',       'type' => 'Registration (RC)',    'number' => 'RC-MH12-9011','expiry' => '2039-06-15', 'days' => 4557,'status' => 'Valid'],
    ['id' => 'vdoc-6', 'vehicle' => 'MH 01 LX 0009 (Audi A6)',       'type' => 'Insurance',            'number' => 'INS-7745120', 'expiry' => '2027-08-22', 'days' => 242, 'status' => 'Valid'],
];

$mod_drivers = [
    ['id' => 'drv-1', 'name' => 'Ramesh Patil',  'phone' => '+91 98200 11201', 'email' => 'ramesh.p@example.com',  'licence' => 'MH01 20160044120', 'expiry' => '2029-05-14', 'exp' => '8 yrs',  'vehicle' => 'MH 01 AB 3910', 'emergency' => '+91 98200 11299', 'status' => 'On Trip',   'active' => true,  'address' => 'Andheri East, Mumbai'],
    ['id' => 'drv-2', 'name' => 'Imran Khan',    'phone' => '+91 98200 11202', 'email' => 'imran.k@example.com',   'licence' => 'MH03 20170089112', 'expiry' => '2028-11-30', 'exp' => '7 yrs',  'vehicle' => 'MH 03 CD 7124', 'emergency' => '+91 98200 11298', 'status' => 'On Trip',   'active' => true,  'address' => 'Kurla West, Mumbai'],
    ['id' => 'drv-3', 'name' => 'Sanjay Yadav',  'phone' => '+91 98200 11203', 'email' => 'sanjay.y@example.com',  'licence' => 'MH01 20150033290', 'expiry' => '2027-01-05', 'exp' => '9 yrs',  'vehicle' => 'MH 01 DN 4412', 'emergency' => '+91 98200 11297', 'status' => 'Assigned',  'active' => true,  'address' => 'Borivali West, Mumbai'],
    ['id' => 'drv-4', 'name' => 'Prakash More',  'phone' => '+91 98200 11204', 'email' => 'prakash.m@example.com', 'licence' => 'MH02 20140019284', 'expiry' => '2029-03-19', 'exp' => '11 yrs', 'vehicle' => 'MH 02 EF 8820', 'emergency' => '+91 98200 11296', 'status' => 'Assigned',  'active' => true,  'address' => 'Thane West'],
    ['id' => 'drv-5', 'name' => 'Deepak Shinde', 'phone' => '+91 98200 11205', 'email' => 'deepak.s@example.com',  'licence' => 'MH12 20180077412', 'expiry' => '2030-07-08', 'exp' => '6 yrs',  'vehicle' => 'MH 12 PQ 9011', 'emergency' => '+91 98200 11295', 'status' => 'Available', 'active' => true,  'address' => 'Wakad, Pune'],
    ['id' => 'drv-6', 'name' => 'Mahesh Sawant', 'phone' => '+91 98200 11206', 'email' => 'mahesh.s@example.com',  'licence' => 'MH04 20190055210', 'expiry' => '2029-09-21', 'exp' => '5 yrs',  'vehicle' => 'MH 04 GH 2109', 'emergency' => '+91 98200 11294', 'status' => 'Available', 'active' => true,  'address' => 'Ghodbunder, Thane'],
    ['id' => 'drv-7', 'name' => 'Rajesh Nair',   'phone' => '+91 98200 11207', 'email' => 'rajesh.n@example.com',  'licence' => 'MH01 20130011204', 'expiry' => '2028-04-12', 'exp' => '12 yrs', 'vehicle' => 'MH 01 LX 0009', 'emergency' => '+91 98200 11293', 'status' => 'Available', 'active' => true,  'address' => 'Chembur, Mumbai'],
    ['id' => 'drv-8', 'name' => 'Suresh Pawar',  'phone' => '+91 98200 11208', 'email' => 'suresh.p@example.com',  'licence' => 'MH04 20160099123', 'expiry' => '2028-02-01', 'exp' => '8 yrs',  'vehicle' => 'MH 04 TT 6640', 'emergency' => '+91 98200 11292', 'status' => 'On Leave',  'active' => true,  'address' => 'Navi Mumbai'],
];

$mod_driver_docs = [
    ['id' => 'ddoc-1', 'driver' => 'Sanjay Yadav',  'type' => 'Driving Licence',  'number' => 'MH01 20150033290', 'expiry' => '2027-01-05', 'days' => 13,  'status' => 'Expiring Soon'],
    ['id' => 'ddoc-2', 'driver' => 'Ramesh Patil',  'type' => 'Driving Licence',  'number' => 'MH01 20160044120', 'expiry' => '2029-05-14', 'days' => 873, 'status' => 'Valid'],
    ['id' => 'ddoc-3', 'driver' => 'Imran Khan',    'type' => 'Aadhaar / ID Proof','number' => 'XXXX-XXXX-4419',  'expiry' => 'Lifetime',   'days' => 9999,'status' => 'Valid'],
    ['id' => 'ddoc-4', 'driver' => 'Prakash More',  'type' => 'Police Verification','number' => 'PV-2025-8820',    'expiry' => '2026-12-28', 'days' => 5,   'status' => 'Expiring Soon'],
    ['id' => 'ddoc-5', 'driver' => 'Suresh Pawar',  'type' => 'Commercial Badge', 'number' => 'BDG-44190',        'expiry' => '2028-02-01', 'days' => 405, 'status' => 'Valid'],
];

$mod_customers = [
    ['id' => 'cust-1', 'name' => 'Rohan Deshmukh',    'phone' => '+91 98111 22301', 'email' => 'rohan.d@example.com',    'city' => 'Mumbai', 'bookings' => 8,  'spend' => 24600, 'last_trip' => '2026-12-23', 'notes' => 'Prefers morning airport sedans.'],
    ['id' => 'cust-2', 'name' => 'Meera Nair',        'phone' => '+91 98111 22302', 'email' => 'meera.n@example.com',    'city' => 'Mumbai', 'bookings' => 5,  'spend' => 11850, 'last_trip' => '2026-12-23', 'notes' => 'Travels frequently with cabin luggage.'],
    ['id' => 'cust-3', 'name' => 'Vikramaditya Shah', 'phone' => '+91 98111 22303', 'email' => 'vikram.s@example.com',   'city' => 'Thane',  'bookings' => 11, 'spend' => 48200, 'last_trip' => '2026-12-24', 'notes' => 'Corporate account contact; requests GST invoice.'],
    ['id' => 'cust-4', 'name' => 'Ananya Iyer',       'phone' => '+91 98111 22304', 'email' => 'ananya.i@example.com',   'city' => 'Mumbai', 'bookings' => 4,  'spend' => 9600,  'last_trip' => '2026-12-23', 'notes' => 'Regular hourly rental booking.'],
    ['id' => 'cust-5', 'name' => 'Karan Malhotra',    'phone' => '+91 98111 22305', 'email' => 'karan.m@example.com',    'city' => 'Pune',   'bookings' => 9,  'spend' => 36400, 'last_trip' => '2026-12-23', 'notes' => 'Mumbai-Pune highway regular.'],
    ['id' => 'cust-6', 'name' => 'Priya Menon',       'phone' => '+91 98111 22306', 'email' => 'priya.m@example.com',    'city' => 'Pune',   'bookings' => 6,  'spend' => 19500, 'last_trip' => '2026-12-23', 'notes' => 'Prefers Innova Hycross.'],
    ['id' => 'cust-7', 'name' => 'Neha Verma',        'phone' => '+91 98111 22307', 'email' => 'neha.v@example.com',     'city' => 'Mumbai', 'bookings' => 3,  'spend' => 4200,  'last_trip' => '2026-12-23', 'notes' => 'Airport pickups T2.'],
    ['id' => 'cust-8', 'name' => 'Siddharth Joshi',   'phone' => '+91 98111 22308', 'email' => 'siddharth.j@example.com','city' => 'Mumbai', 'bookings' => 7,  'spend' => 16900, 'last_trip' => '2026-12-23', 'notes' => 'Daily BKC meetings.'],
];

$mod_bookings = [
    [
        'id' => 'VC-24108', 'customer_id' => 'cust-1', 'customer' => 'Rohan Deshmukh', 'phone' => '+91 98111 22301', 'email' => 'rohan.d@example.com',
        'source' => 'Website', 'service' => 'One Way', 'pickup' => 'Mumbai Airport T2', 'drop' => 'Pune Station',
        'date' => '2026-12-23', 'time' => '04:30 PM', 'return_dt' => '', 'category' => 'Sedan', 'vehicle' => 'Unassigned', 'driver' => 'Unassigned',
        'pax' => 3, 'luggage' => 2, 'base_fare' => 2450, 'charges' => 400, 'discount' => 0, 'fare' => 2850,
        'payment_status' => 'Unpaid', 'payment_tone' => 'warning', 'status' => 'Pending', 'status_key' => 'requests', 'status_tone' => 'warning',
        'instructions' => 'Call 15 mins prior to terminal arrival.', 'remarks' => 'Assign CNG sedan from airport queue.',
    ],
    [
        'id' => 'VC-24107', 'customer_id' => 'cust-2', 'customer' => 'Meera Nair', 'phone' => '+91 98111 22302', 'email' => 'meera.n@example.com',
        'source' => 'WhatsApp', 'service' => 'Airport Transfer', 'pickup' => 'Bandra West', 'drop' => 'CSMIA Terminal 1',
        'date' => '2026-12-23', 'time' => '06:00 PM', 'return_dt' => '', 'category' => 'SUV', 'vehicle' => 'Unassigned', 'driver' => 'Unassigned',
        'pax' => 4, 'luggage' => 4, 'base_fare' => 1300, 'charges' => 150, 'discount' => 0, 'fare' => 1450,
        'payment_status' => 'Advance Due', 'payment_tone' => 'danger', 'status' => 'Pending', 'status_key' => 'requests', 'status_tone' => 'warning',
        'instructions' => 'Flight departs at 8:45 PM.', 'remarks' => 'Confirm flight number before dispatch.',
    ],
    [
        'id' => 'VC-24106', 'customer_id' => 'cust-3', 'customer' => 'Vikramaditya Shah', 'phone' => '+91 98111 22303', 'email' => 'vikram.s@example.com',
        'source' => 'Phone', 'service' => 'Round Trip', 'pickup' => 'Thane West', 'drop' => 'Lonavala Hills',
        'date' => '2026-12-24', 'time' => '07:00 AM', 'return_dt' => '2026-12-25 06:00 PM', 'category' => 'Premium SUV', 'vehicle' => 'Unassigned', 'driver' => 'Unassigned',
        'pax' => 5, 'luggage' => 4, 'base_fare' => 5200, 'charges' => 600, 'discount' => 200, 'fare' => 5600,
        'payment_status' => 'Unpaid', 'payment_tone' => 'warning', 'status' => 'Pending', 'status_key' => 'requests', 'status_tone' => 'warning',
        'instructions' => 'Need GST billing in company name.', 'remarks' => 'Repeat corporate customer.',
    ],
    [
        'id' => 'VC-24104', 'customer_id' => 'cust-4', 'customer' => 'Ananya Iyer', 'phone' => '+91 98111 22304', 'email' => 'ananya.i@example.com',
        'source' => 'Website', 'service' => 'Hourly Rental', 'pickup' => 'Lower Parel', 'drop' => '8 Hrs / 80 Km Package',
        'date' => '2026-12-23', 'time' => '03:00 PM', 'return_dt' => '', 'category' => 'Sedan', 'vehicle' => 'Honda City · MH 01 DN 4412', 'driver' => 'Sanjay Yadav',
        'pax' => 2, 'luggage' => 1, 'base_fare' => 2400, 'charges' => 0, 'discount' => 0, 'fare' => 2400,
        'payment_status' => 'Advance Paid', 'payment_tone' => 'info', 'status' => 'Confirmed', 'status_key' => 'confirmed', 'status_tone' => 'success',
        'instructions' => 'Multiple client visits in South Mumbai.', 'remarks' => 'Driver notified.',
    ],
    [
        'id' => 'VC-24103', 'customer_id' => 'cust-5', 'customer' => 'Karan Malhotra', 'phone' => '+91 98111 22305', 'email' => 'karan.m@example.com',
        'source' => 'Website', 'service' => 'One Way', 'pickup' => 'Powai Hiranandani', 'drop' => 'Nashik City',
        'date' => '2026-12-23', 'time' => '05:15 PM', 'return_dt' => '', 'category' => 'Premium SUV', 'vehicle' => 'Innova Crysta · MH 02 EF 8820', 'driver' => 'Prakash More',
        'pax' => 4, 'luggage' => 3, 'base_fare' => 3800, 'charges' => 350, 'discount' => 0, 'fare' => 4150,
        'payment_status' => 'Paid', 'payment_tone' => 'success', 'status' => 'Upcoming', 'status_key' => 'upcoming', 'status_tone' => 'info',
        'instructions' => 'Pick up near Gate 2.', 'remarks' => 'Tolls billed on actuals.',
    ],
    [
        'id' => 'VC-24101', 'customer_id' => 'cust-3', 'customer' => 'Vikramaditya Shah', 'phone' => '+91 98111 22303', 'email' => 'vikram.s@example.com',
        'source' => 'Phone', 'service' => 'Airport Transfer', 'pickup' => 'Thane West', 'drop' => 'CSMIA Terminal 2',
        'date' => '2026-12-24', 'time' => '05:30 AM', 'return_dt' => '', 'category' => 'Sedan', 'vehicle' => 'Innova Hycross · MH 12 PQ 9011', 'driver' => 'Deepak Shinde',
        'pax' => 2, 'luggage' => 2, 'base_fare' => 1400, 'charges' => 200, 'discount' => 0, 'fare' => 1600,
        'payment_status' => 'Paid', 'payment_tone' => 'success', 'status' => 'Upcoming', 'status_key' => 'upcoming', 'status_tone' => 'info',
        'instructions' => 'Early morning pickup.', 'remarks' => 'Night surcharge applied.',
    ],
    [
        'id' => 'VC-24099', 'customer_id' => 'cust-7', 'customer' => 'Neha Verma', 'phone' => '+91 98111 22307', 'email' => 'neha.v@example.com',
        'source' => 'Website', 'service' => 'Airport Transfer', 'pickup' => 'CSMIA Terminal 2', 'drop' => 'Andheri West',
        'date' => '2026-12-23', 'time' => '12:40 PM', 'return_dt' => '', 'category' => 'Sedan', 'vehicle' => 'Dzire · MH 01 AB 3910', 'driver' => 'Ramesh Patil',
        'pax' => 2, 'luggage' => 2, 'base_fare' => 850, 'charges' => 100, 'discount' => 0, 'fare' => 950,
        'payment_status' => 'Paid', 'payment_tone' => 'success', 'status' => 'Ongoing', 'status_key' => 'ongoing', 'status_tone' => 'info',
        'instructions' => 'Placard pickup.', 'remarks' => 'Trip started on time.',
    ],
    [
        'id' => 'VC-24098', 'customer_id' => 'cust-8', 'customer' => 'Siddharth Joshi', 'phone' => '+91 98111 22308', 'email' => 'siddharth.j@example.com',
        'source' => 'WhatsApp', 'service' => 'In-City', 'pickup' => 'Colaba Causeway', 'drop' => 'BKC Corporate Park',
        'date' => '2026-12-23', 'time' => '01:05 PM', 'return_dt' => '', 'category' => 'Sedan', 'vehicle' => 'Etios · MH 03 CD 7124', 'driver' => 'Imran Khan',
        'pax' => 1, 'luggage' => 1, 'base_fare' => 1180, 'charges' => 0, 'discount' => 0, 'fare' => 1180,
        'payment_status' => 'Pending', 'payment_tone' => 'warning', 'status' => 'Ongoing', 'status_key' => 'ongoing', 'status_tone' => 'info',
        'instructions' => 'Express route via Sea Link.', 'remarks' => 'Sea Link toll payable.',
    ],
    [
        'id' => 'VC-24095', 'customer_id' => 'cust-6', 'customer' => 'Priya Menon', 'phone' => '+91 98111 22306', 'email' => 'priya.m@example.com',
        'source' => 'Website', 'service' => 'One Way', 'pickup' => 'Pune Wakad', 'drop' => 'Mumbai Airport T2',
        'date' => '2026-12-23', 'time' => '10:20 AM', 'return_dt' => '', 'category' => 'Premium SUV', 'vehicle' => 'Innova Hycross · MH 12 PQ 9011', 'driver' => 'Deepak Shinde',
        'pax' => 4, 'luggage' => 4, 'base_fare' => 3050, 'charges' => 300, 'discount' => 100, 'fare' => 3250,
        'payment_status' => 'Paid', 'payment_tone' => 'success', 'status' => 'Completed', 'status_key' => 'completed', 'status_tone' => 'success',
        'instructions' => 'Drop at Departure Gate 4.', 'remarks' => 'Customer rated 5/5.',
    ],
    [
        'id' => 'VC-24094', 'customer_id' => 'cust-4', 'customer' => 'Ananya Iyer', 'phone' => '+91 98111 22304', 'email' => 'ananya.i@example.com',
        'source' => 'Phone', 'service' => 'Hourly Rental', 'pickup' => 'Nariman Point', 'drop' => '4 Hrs / 40 Km Package',
        'date' => '2026-12-23', 'time' => '09:00 AM', 'return_dt' => '', 'category' => 'Hatchback', 'vehicle' => 'Aura · MH 01 JK 5582', 'driver' => 'Mahesh Sawant',
        'pax' => 2, 'luggage' => 1, 'base_fare' => 1350, 'charges' => 0, 'discount' => 0, 'fare' => 1350,
        'payment_status' => 'Paid', 'payment_tone' => 'success', 'status' => 'Completed', 'status_key' => 'completed', 'status_tone' => 'success',
        'instructions' => '', 'remarks' => 'Completed without extra km.',
    ],
    [
        'id' => 'VC-24090', 'customer_id' => 'cust-5', 'customer' => 'Karan Malhotra', 'phone' => '+91 98111 22305', 'email' => 'karan.m@example.com',
        'source' => 'Website', 'service' => 'Round Trip', 'pickup' => 'Mumbai', 'drop' => 'Alibaug Beach',
        'date' => '2026-12-22', 'time' => '08:00 AM', 'return_dt' => '2026-12-22 08:00 PM', 'category' => 'SUV', 'vehicle' => 'Ertiga · MH 04 GH 2109', 'driver' => 'Mahesh Sawant',
        'pax' => 5, 'luggage' => 3, 'base_fare' => 3400, 'charges' => 200, 'discount' => 0, 'fare' => 3600,
        'payment_status' => 'Refunded', 'payment_tone' => 'neutral', 'status' => 'Cancelled', 'status_key' => 'cancelled', 'status_tone' => 'danger',
        'instructions' => 'Cancelled due to weather advisory.', 'remarks' => 'Full demo refund logged.',
    ],
];

$mod_enquiries = [
    ['id' => 'ENQ-401', 'customer' => 'Kavita Sharma',   'phone' => '+91 97000 10011', 'source' => 'WhatsApp', 'service' => 'Round Trip',       'route' => 'Mumbai → Shirdi',          'date' => '2026-12-27', 'est_fare' => 6400, 'staff' => 'Aarav K.', 'status' => 'New',       'followup' => '2026-12-23', 'remarks' => 'Asked for Innova quote.'],
    ['id' => 'ENQ-402', 'customer' => 'Devendra Patel',  'phone' => '+91 97000 10012', 'source' => 'Phone',    'service' => 'Hourly Rental',    'route' => 'BKC Corporate Monthly',    'date' => '2027-01-01', 'est_fare' => 45000,'staff' => 'Nisha R.', 'status' => 'Quoted',    'followup' => '2026-12-23', 'remarks' => 'Proposal shared by email.'],
    ['id' => 'ENQ-403', 'customer' => 'Sneha Kulkarni',  'phone' => '+91 97000 10013', 'source' => 'Website',  'service' => 'Airport Transfer', 'route' => 'Thane → CSMIA T2',         'date' => '2026-12-25', 'est_fare' => 1650, 'staff' => 'Aarav K.', 'status' => 'Contacted', 'followup' => '2026-12-24', 'remarks' => 'Confirming passenger count.'],
    ['id' => 'ENQ-404', 'customer' => 'Harshvardhan R.', 'phone' => '+91 97000 10014', 'source' => 'Website',  'service' => 'One Way',          'route' => 'Mumbai → Surat',           'date' => '2026-12-28', 'est_fare' => 5200, 'staff' => 'Nisha R.', 'status' => 'Converted', 'followup' => 'Done',       'remarks' => 'Converted to booking.'],
    ['id' => 'ENQ-405', 'customer' => 'Tanvi Desai',     'phone' => '+91 97000 10015', 'source' => 'WhatsApp', 'service' => 'Round Trip',       'route' => 'Pune → Mahabaleshwar',     'date' => '2026-12-29', 'est_fare' => 4800, 'staff' => 'Aarav K.', 'status' => 'Lost',      'followup' => 'Closed',     'remarks' => 'Customer changed travel plans.'],
];

$mod_followups = [
    ['id' => 'FU-11', 'customer' => 'Kavita Sharma',  'enquiry' => 'ENQ-401', 'channel' => 'WhatsApp', 'date' => '2026-12-23', 'time' => '03:30 PM', 'staff' => 'Aarav K.', 'bucket' => 'today',     'note' => 'Send Shirdi Innova Crysta quote'],
    ['id' => 'FU-12', 'customer' => 'Devendra Patel', 'enquiry' => 'ENQ-402', 'channel' => 'Call',     'date' => '2026-12-23', 'time' => '05:00 PM', 'staff' => 'Nisha R.', 'bucket' => 'today',     'note' => 'Confirm corporate retainer discount'],
    ['id' => 'FU-13', 'customer' => 'Sneha Kulkarni', 'enquiry' => 'ENQ-403', 'channel' => 'Call',     'date' => '2026-12-24', 'time' => '11:00 AM', 'staff' => 'Aarav K.', 'bucket' => 'upcoming',  'note' => 'Verify flight timing & luggage'],
    ['id' => 'FU-14', 'customer' => 'Manoj Tiwari',   'enquiry' => 'ENQ-398', 'channel' => 'WhatsApp', 'date' => '2026-12-21', 'time' => '02:00 PM', 'staff' => 'Nisha R.', 'bucket' => 'overdue',   'note' => 'Pending wedding fleet quotation'],
    ['id' => 'FU-15', 'customer' => 'Harshvardhan R.','enquiry' => 'ENQ-404', 'channel' => 'Call',     'date' => '2026-12-22', 'time' => '04:15 PM', 'staff' => 'Nisha R.', 'bucket' => 'completed', 'note' => 'Confirmed booking & advance link'],
];

$mod_comm_logs = [
    ['id' => 'LOG-91', 'customer' => 'Kavita Sharma',  'channel' => 'WhatsApp', 'datetime' => '2026-12-23, 12:10 PM', 'staff' => 'Aarav K.', 'summary' => 'Shared Sedan & Innova Crysta fare chart for Shirdi.', 'followup' => 'Yes — Today 3:30 PM'],
    ['id' => 'LOG-92', 'customer' => 'Devendra Patel', 'channel' => 'Phone',    'datetime' => '2026-12-23, 11:45 AM', 'staff' => 'Nisha R.', 'summary' => 'Discussed 2 dedicated corporate sedans monthly.',    'followup' => 'Yes — Today 5:00 PM'],
    ['id' => 'LOG-93', 'customer' => 'Rohan Deshmukh', 'channel' => 'Phone',    'datetime' => '2026-12-23, 10:30 AM', 'staff' => 'Aarav K.', 'summary' => 'Confirmed pickup terminal gate for VC-24108.',       'followup' => 'No'],
    ['id' => 'LOG-94', 'customer' => 'Meera Nair',     'channel' => 'WhatsApp', 'datetime' => '2026-12-23, 09:50 AM', 'staff' => 'Aarav K.', 'summary' => 'Requested advance payment confirmation screenshot.', 'followup' => 'Yes — Before 5 PM'],
];

$mod_assignments = [
    ['booking' => 'VC-24108', 'route' => 'Mumbai Airport T2 → Pune',   'schedule' => 'Today, 04:30 PM', 'vehicle' => 'Pending Selection',           'driver' => 'Pending',       'status' => 'Unassigned', 'conflict' => 'Vehicle MH 01 DN 4412 busy until 11 PM'],
    ['booking' => 'VC-24107', 'route' => 'Bandra West → CSMIA T1',     'schedule' => 'Today, 06:00 PM', 'vehicle' => 'Pending Selection',           'driver' => 'Pending',       'status' => 'Unassigned', 'conflict' => ''],
    ['booking' => 'VC-24104', 'route' => 'Lower Parel (8 Hrs)',        'schedule' => 'Today, 03:00 PM', 'vehicle' => 'Honda City · MH 01 DN 4412',  'driver' => 'Sanjay Yadav',  'status' => 'Assigned',   'conflict' => ''],
    ['booking' => 'VC-24103', 'route' => 'Powai → Nashik City',        'schedule' => 'Today, 05:15 PM', 'vehicle' => 'Innova Crysta · MH 02 EF 8820','driver' => 'Prakash More', 'status' => 'Assigned',   'conflict' => ''],
    ['booking' => 'VC-24099', 'route' => 'CSMIA T2 → Andheri West',    'schedule' => 'Started 12:40 PM','vehicle' => 'Dzire · MH 01 AB 3910',       'driver' => 'Ramesh Patil',  'status' => 'On Trip',    'conflict' => ''],
];

$mod_cities = [
    ['id' => 'ct-1', 'name' => 'Mumbai',        'state' => 'Maharashtra', 'type' => 'Origin & Drop', 'order' => 1, 'status' => 'Active'],
    ['id' => 'ct-2', 'name' => 'Pune',          'state' => 'Maharashtra', 'type' => 'Origin & Drop', 'order' => 2, 'status' => 'Active'],
    ['id' => 'ct-3', 'name' => 'Lonavala',      'state' => 'Maharashtra', 'type' => 'Destination',   'order' => 3, 'status' => 'Active'],
    ['id' => 'ct-4', 'name' => 'Nashik',        'state' => 'Maharashtra', 'type' => 'Origin & Drop', 'order' => 4, 'status' => 'Active'],
    ['id' => 'ct-5', 'name' => 'Shirdi',        'state' => 'Maharashtra', 'type' => 'Destination',   'order' => 5, 'status' => 'Active'],
    ['id' => 'ct-6', 'name' => 'Surat',         'state' => 'Gujarat',     'type' => 'Origin & Drop', 'order' => 6, 'status' => 'Active'],
    ['id' => 'ct-7', 'name' => 'Mahabaleshwar', 'state' => 'Maharashtra', 'type' => 'Destination',   'order' => 7, 'status' => 'Active'],
];

$mod_service_areas = [
    ['city' => 'Mumbai', 'covered' => 'South Mumbai, Bandra, Andheri, Powai, BKC', 'services' => 'One Way, Round Trip, In-City, Hourly, Airport', 'status' => 'Active'],
    ['city' => 'Pune',   'covered' => 'Wakad, Hinjewadi, Kothrud, Viman Nagar',    'services' => 'One Way, Round Trip, Hourly, Airport',          'status' => 'Active'],
    ['city' => 'Thane',  'covered' => 'Ghodbunder Road, Majiwada, Vartak Nagar',   'services' => 'One Way, Round Trip, In-City, Airport',         'status' => 'Active'],
    ['city' => 'Nashik', 'covered' => 'City Center, Panchavati, Trimbak Road',     'services' => 'One Way, Round Trip',                           'status' => 'Active'],
];

$mod_routes = [
    ['name' => 'Mumbai → Pune',      'distance' => '150 km', 'duration' => '3h 15m', 'fare' => 2450, 'image' => 'assets/images/destinations/highway-outstation.webp', 'order' => 1, 'visible' => true],
    ['name' => 'Mumbai → Lonavala',  'distance' => '83 km',  'duration' => '2h 00m', 'fare' => 1850, 'image' => 'assets/images/destinations/highway-outstation.webp', 'order' => 2, 'visible' => true],
    ['name' => 'Mumbai → Nashik',    'distance' => '167 km', 'duration' => '3h 40m', 'fare' => 2850, 'image' => 'assets/images/destinations/highway-outstation.webp', 'order' => 3, 'visible' => true],
    ['name' => 'Mumbai → Shirdi',    'distance' => '240 km', 'duration' => '5h 00m', 'fare' => 3900, 'image' => 'assets/images/destinations/highway-outstation.webp', 'order' => 4, 'visible' => true],
    ['name' => 'Pune → Mumbai Airport','distance' => '155 km','duration' => '3h 30m','fare' => 2550, 'image' => 'assets/images/destinations/airport-terminal.webp',   'order' => 5, 'visible' => true],
];

$mod_destinations = [
    ['name' => 'Lonavala & Khandala', 'state' => 'Maharashtra', 'image' => 'assets/images/destinations/highway-outstation.webp', 'desc' => 'Scenic weekend hill station getaway.',       'order' => 1, 'visible' => true],
    ['name' => 'Mumbai City Tour',    'state' => 'Maharashtra', 'image' => 'assets/images/destinations/city-drive.webp',         'desc' => 'Heritage, Marine Drive & business districts.','order' => 2, 'visible' => true],
    ['name' => 'Airport Corridors',   'state' => 'Maharashtra', 'image' => 'assets/images/destinations/airport-terminal.webp',   'desc' => 'Punctual T1 & T2 terminal transfers.',       'order' => 3, 'visible' => true],
    ['name' => 'Shirdi Pilgrimage',   'state' => 'Maharashtra', 'image' => 'assets/images/destinations/highway-outstation.webp', 'desc' => 'Same-day & overnight family packages.',      'order' => 4, 'visible' => true],
];

$mod_airports = [
    ['name' => 'Chhatrapati Shivaji Maharaj Intl Airport', 'code' => 'BOM', 'city' => 'Mumbai', 'terminal' => 'Terminal 1 (Domestic)',      'transfers' => 'Pickup & Drop', 'status' => 'Active'],
    ['name' => 'Chhatrapati Shivaji Maharaj Intl Airport', 'code' => 'BOM', 'city' => 'Mumbai', 'terminal' => 'Terminal 2 (International)', 'transfers' => 'Pickup & Drop', 'status' => 'Active'],
    ['name' => 'Pune International Airport',               'code' => 'PNQ', 'city' => 'Pune',   'terminal' => 'New Integrated Terminal',    'transfers' => 'Pickup & Drop', 'status' => 'Active'],
    ['name' => 'Surat International Airport',              'code' => 'STV', 'city' => 'Surat',  'terminal' => 'Main Terminal',              'transfers' => 'Pickup & Drop', 'status' => 'Active'],
];

$mod_fares = [
    'one-way' => [
        ['category' => 'Hatchback',   'scope' => 'Mumbai → Pune',   'base' => 1950, 'per_km' => 11, 'min_fare' => 1800, 'inc_km' => 150, 'extra_km' => 11, 'night' => 250, 'allowance' => 0,   'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'Sedan',       'scope' => 'Mumbai → Pune',   'base' => 2450, 'per_km' => 13, 'min_fare' => 2200, 'inc_km' => 150, 'extra_km' => 13, 'night' => 300, 'allowance' => 0,   'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'SUV',         'scope' => 'Mumbai → Pune',   'base' => 3350, 'per_km' => 17, 'min_fare' => 3000, 'inc_km' => 150, 'extra_km' => 17, 'night' => 350, 'allowance' => 0,   'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'Premium SUV', 'scope' => 'Mumbai → Nashik', 'base' => 4200, 'per_km' => 20, 'min_fare' => 3800, 'inc_km' => 170, 'extra_km' => 20, 'night' => 400, 'allowance' => 0,   'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
    ],
    'round-trip' => [
        ['category' => 'Hatchback',   'scope' => 'All Outstation', 'base' => 0, 'per_km' => 10, 'min_daily_km' => 250, 'allowance' => 300, 'night' => 250, 'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'Sedan',       'scope' => 'All Outstation', 'base' => 0, 'per_km' => 12, 'min_daily_km' => 250, 'allowance' => 350, 'night' => 300, 'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'SUV',         'scope' => 'All Outstation', 'base' => 0, 'per_km' => 16, 'min_daily_km' => 250, 'allowance' => 400, 'night' => 350, 'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
        ['category' => 'Premium SUV', 'scope' => 'All Outstation', 'base' => 0, 'per_km' => 19, 'min_daily_km' => 250, 'allowance' => 450, 'night' => 400, 'tax' => '5% GST', 'toll' => 'Extra (Actuals)', 'status' => 'Active'],
    ],
    'in-city' => [
        ['category' => 'Hatchback', 'scope' => 'Mumbai Metro', 'base' => 350, 'inc_km' => 10, 'per_km' => 14, 'min_fare' => 350, 'night' => 150, 'tax' => '5% GST', 'toll' => 'Extra', 'status' => 'Active'],
        ['category' => 'Sedan',     'scope' => 'Mumbai Metro', 'base' => 450, 'inc_km' => 10, 'per_km' => 16, 'min_fare' => 450, 'night' => 200, 'tax' => '5% GST', 'toll' => 'Extra', 'status' => 'Active'],
        ['category' => 'SUV',       'scope' => 'Mumbai Metro', 'base' => 650, 'inc_km' => 10, 'per_km' => 20, 'min_fare' => 650, 'night' => 250, 'tax' => '5% GST', 'toll' => 'Extra', 'status' => 'Active'],
    ],
    'hourly' => [
        ['category' => 'Hatchback',   'scope' => '4 Hrs / 40 Km',  'base' => 1150, 'inc_hr' => 4,  'inc_km' => 40,  'extra_km' => 12, 'extra_hr' => 150, 'tax' => '5% GST', 'status' => 'Active'],
        ['category' => 'Sedan',       'scope' => '8 Hrs / 80 Km',  'base' => 2400, 'inc_hr' => 8,  'inc_km' => 80,  'extra_km' => 14, 'extra_hr' => 200, 'tax' => '5% GST', 'status' => 'Active'],
        ['category' => 'SUV',         'scope' => '8 Hrs / 80 Km',  'base' => 3200, 'inc_hr' => 8,  'inc_km' => 80,  'extra_km' => 18, 'extra_hr' => 250, 'tax' => '5% GST', 'status' => 'Active'],
        ['category' => 'Premium SUV', 'scope' => '12 Hrs / 120 Km','base' => 4800, 'inc_hr' => 12, 'inc_km' => 120, 'extra_km' => 21, 'extra_hr' => 350, 'tax' => '5% GST', 'status' => 'Active'],
    ],
    'airport' => [
        ['category' => 'Sedan',       'scope' => 'Mumbai City ↔ BOM T1/T2', 'base' => 950,  'inc_km' => 20, 'extra_km' => 15, 'night' => 200, 'tax' => '5% GST', 'toll' => 'Included', 'status' => 'Active'],
        ['category' => 'SUV',         'scope' => 'Mumbai City ↔ BOM T1/T2', 'base' => 1400, 'inc_km' => 20, 'extra_km' => 19, 'night' => 250, 'tax' => '5% GST', 'toll' => 'Included', 'status' => 'Active'],
        ['category' => 'Premium SUV', 'scope' => 'Thane ↔ BOM T2',          'base' => 1750, 'inc_km' => 28, 'extra_km' => 21, 'night' => 300, 'tax' => '5% GST', 'toll' => 'Included', 'status' => 'Active'],
        ['category' => 'Sedan',       'scope' => 'Pune City ↔ PNQ',         'base' => 800,  'inc_km' => 18, 'extra_km' => 14, 'night' => 150, 'tax' => '5% GST', 'toll' => 'Included', 'status' => 'Active'],
    ],
];

$mod_additional_charges = [
    ['name' => 'Night Driving Charge (10 PM–6 AM)', 'type' => 'Fixed',      'value' => '₹250', 'services' => 'All Services',          'status' => 'Active'],
    ['name' => 'Airport Parking Fee',               'type' => 'Fixed',      'value' => '₹150', 'services' => 'Airport Transfer',      'status' => 'Active'],
    ['name' => 'Driver Daily Allowance',            'type' => 'Fixed',      'value' => '₹350', 'services' => 'Round Trip',            'status' => 'Active'],
    ['name' => 'Pet / Special Luggage Handling',    'type' => 'Fixed',      'value' => '₹300', 'services' => 'One Way, Round Trip',   'status' => 'Active'],
    ['name' => 'Peak Holiday Surcharge',            'type' => 'Percentage', 'value' => '10%',  'services' => 'All Outstation',        'status' => 'Inactive'],
];

$mod_discounts = [
    ['name' => 'First Ride Welcome',    'code' => 'FIRST150', 'type' => 'Fixed',      'value' => '₹150', 'min_amt' => 1200, 'max_disc' => 150, 'services' => 'One Way, Airport',  'validity' => '2026-12-01 – 2027-03-31', 'status' => 'Active'],
    ['name' => 'Weekend Outstation',    'code' => 'WKND10',   'type' => 'Percentage', 'value' => '10%',  'min_amt' => 3000, 'max_disc' => 600, 'services' => 'Round Trip',        'validity' => '2026-12-01 – 2027-01-31', 'status' => 'Active'],
    ['name' => 'Airport Early Bird',    'code' => 'FLY100',   'type' => 'Fixed',      'value' => '₹100', 'min_amt' => 900,  'max_disc' => 100, 'services' => 'Airport Transfer',  'validity' => '2026-11-15 – 2027-02-28', 'status' => 'Active'],
    ['name' => 'Corporate Hourly Saver','code' => 'CORP8',    'type' => 'Percentage', 'value' => '8%',   'min_amt' => 2400, 'max_disc' => 450, 'services' => 'Hourly Rental',     'validity' => '2026-10-01 – 2027-03-31', 'status' => 'Active'],
    ['name' => 'Festive Flat Off',      'code' => 'FEST500',  'type' => 'Fixed',      'value' => '₹500', 'min_amt' => 6000, 'max_disc' => 500, 'services' => 'All Outstation',    'validity' => 'Expired 2026-11-15',      'status' => 'Inactive'],
];
