<?php
/**
 * Centralized Admin Batch 2 Demo Data (Phases 2.6 & 2.7)
 * Payments & Billing | Reports | Website Management
 * Strictly illustrative sample records (zero database/SQL).
 * References matching IDs/names from includes/module-data.php.
 */

require_once __DIR__ . '/module-data.php';

/* ==========================================================================
   Payments & Billing Demo Data
   ========================================================================== */
$b2_payments = [
    ['id' => 'TXN-9041', 'booking' => 'VC-24095', 'customer' => 'Priya Menon',       'total' => 3250, 'paid' => 3250, 'method' => 'UPI',             'datetime' => '2026-12-23 10:25 AM', 'ref' => 'UPI-4358910221', 'status' => 'Paid',     'by' => 'Aarav K.', 'remarks' => 'Full trip payment settled.'],
    ['id' => 'TXN-9040', 'booking' => 'VC-24103', 'customer' => 'Karan Malhotra',    'total' => 4150, 'paid' => 4150, 'method' => 'Card',            'datetime' => '2026-12-23 09:40 AM', 'ref' => 'CRD-88412093',   'status' => 'Paid',     'by' => 'Online',   'remarks' => 'Online booking checkout.'],
    ['id' => 'TXN-9039', 'booking' => 'VC-24104', 'customer' => 'Ananya Iyer',       'total' => 2400, 'paid' => 1000, 'method' => 'UPI',             'datetime' => '2026-12-23 09:12 AM', 'ref' => 'UPI-4358901188', 'status' => 'Partial',  'by' => 'Aarav K.', 'remarks' => 'Advance collected; balance post-trip.'],
    ['id' => 'TXN-9038', 'booking' => 'VC-24101', 'customer' => 'Vikramaditya Shah', 'total' => 1600, 'paid' => 1600, 'method' => 'Bank Transfer',   'datetime' => '2026-12-22 06:15 PM', 'ref' => 'NEFT-22190844',  'status' => 'Paid',     'by' => 'Nisha R.', 'remarks' => 'Corporate NEFT reference.'],
    ['id' => 'TXN-9037', 'booking' => 'VC-24099', 'customer' => 'Neha Verma',        'total' => 950,  'paid' => 950,  'method' => 'Cash',            'datetime' => '2026-12-23 12:45 PM', 'ref' => 'CSH-24099',      'status' => 'Paid',     'by' => 'Ramesh P.','remarks' => 'Collected by driver at pickup.'],
    ['id' => 'TXN-9036', 'booking' => 'VC-24094', 'customer' => 'Ananya Iyer',       'total' => 1350, 'paid' => 1350, 'method' => 'Payment Gateway', 'datetime' => '2026-12-23 08:50 AM', 'ref' => 'PG-77410023',    'status' => 'Paid',     'by' => 'Online',   'remarks' => 'Gateway settlement pending T+1.'],
    ['id' => 'TXN-9035', 'booking' => 'VC-24090', 'customer' => 'Karan Malhotra',    'total' => 3600, 'paid' => 3600, 'method' => 'UPI',             'datetime' => '2026-12-22 07:30 AM', 'ref' => 'UPI-4358800192', 'status' => 'Refunded', 'by' => 'Online',   'remarks' => 'Refunded due to weather cancellation.'],
];

$b2_pending_payments = [
    ['booking' => 'VC-24108', 'customer' => 'Rohan Deshmukh',    'phone' => '+91 98111 22301', 'total' => 2850, 'received' => 0,    'balance' => 2850, 'due' => '2026-12-23', 'status' => 'Unpaid'],
    ['booking' => 'VC-24107', 'customer' => 'Meera Nair',        'phone' => '+91 98111 22302', 'total' => 1450, 'received' => 0,    'balance' => 1450, 'due' => '2026-12-23', 'status' => 'Overdue'],
    ['booking' => 'VC-24106', 'customer' => 'Vikramaditya Shah', 'phone' => '+91 98111 22303', 'total' => 5600, 'received' => 0,    'balance' => 5600, 'due' => '2026-12-24', 'status' => 'Unpaid'],
    ['booking' => 'VC-24104', 'customer' => 'Ananya Iyer',       'phone' => '+91 98111 22304', 'total' => 2400, 'received' => 1000, 'balance' => 1400, 'due' => '2026-12-23', 'status' => 'Partial'],
    ['booking' => 'VC-24098', 'customer' => 'Siddharth Joshi',   'phone' => '+91 98111 22308', 'total' => 1180, 'received' => 0,    'balance' => 1180, 'due' => '2026-12-23', 'status' => 'Overdue'],
];

$b2_invoices = [
    ['id' => 'INV-2026-1041', 'booking' => 'VC-24095', 'customer' => 'Priya Menon',       'date' => '2026-12-23', 'taxable' => 3095, 'discount' => 100, 'tax' => 155, 'total' => 3250, 'paid' => 3250, 'gst_mode' => true,  'status' => 'Paid'],
    ['id' => 'INV-2026-1040', 'booking' => 'VC-24103', 'customer' => 'Karan Malhotra',    'date' => '2026-12-23', 'taxable' => 3952, 'discount' => 0,   'tax' => 198, 'total' => 4150, 'paid' => 4150, 'gst_mode' => true,  'status' => 'Paid'],
    ['id' => 'INV-2026-1039', 'booking' => 'VC-24104', 'customer' => 'Ananya Iyer',       'date' => '2026-12-23', 'taxable' => 2400, 'discount' => 0,   'tax' => 0,   'total' => 2400, 'paid' => 1000, 'gst_mode' => false, 'status' => 'Partial'],
    ['id' => 'INV-2026-1038', 'booking' => 'VC-24094', 'customer' => 'Ananya Iyer',       'date' => '2026-12-23', 'taxable' => 1286, 'discount' => 0,   'tax' => 64,  'total' => 1350, 'paid' => 1350, 'gst_mode' => true,  'status' => 'Paid'],
    ['id' => 'INV-2026-1037', 'booking' => 'VC-24108', 'customer' => 'Rohan Deshmukh',    'date' => '2026-12-23', 'taxable' => 2714, 'discount' => 0,   'tax' => 136, 'total' => 2850, 'paid' => 0,    'gst_mode' => true,  'status' => 'Unpaid'],
];

$b2_refunds = [
    ['id' => 'REF-501', 'booking' => 'VC-24090', 'customer' => 'Karan Malhotra',    'original' => 3600, 'requested' => 3600, 'deduction' => 0,   'approved' => 3600, 'method' => 'UPI',  'reason' => 'Weather advisory cancellation', 'date' => '2026-12-22', 'status' => 'Refunded'],
    ['id' => 'REF-502', 'booking' => 'VC-24107', 'customer' => 'Meera Nair',        'original' => 1450, 'requested' => 1450, 'deduction' => 200, 'approved' => 1250, 'method' => 'UPI',  'reason' => 'Flight rescheduled by airline', 'date' => '2026-12-23', 'status' => 'Under Review'],
    ['id' => 'REF-503', 'booking' => 'VC-24106', 'customer' => 'Vikramaditya Shah', 'original' => 5600, 'requested' => 1000, 'deduction' => 0,   'approved' => 1000, 'method' => 'Bank', 'reason' => 'Duplicate advance transfer',    'date' => '2026-12-23', 'status' => 'Approved'],
    ['id' => 'REF-504', 'booking' => 'VC-24098', 'customer' => 'Siddharth Joshi',   'original' => 1180, 'requested' => 500,  'deduction' => 500, 'approved' => 0,    'method' => 'Card', 'reason' => 'Post-dispatch route reduction', 'date' => '2026-12-21', 'status' => 'Rejected'],
];

/* ==========================================================================
   Reports Demo Data
   ========================================================================== */
$b2_vehicle_perf = [
    ['reg' => 'MH 12 PQ 9011', 'name' => 'Innova Hycross VX',    'assigned' => 34, 'completed' => 31, 'km' => 4120, 'revenue' => 86400, 'util' => 84, 'maint' => 1],
    ['reg' => 'MH 01 DN 4412', 'name' => 'Honda City V i-VTEC',  'assigned' => 42, 'completed' => 39, 'km' => 3280, 'revenue' => 64200, 'util' => 78, 'maint' => 2],
    ['reg' => 'MH 02 EF 8820', 'name' => 'Toyota Innova Crysta', 'assigned' => 29, 'completed' => 27, 'km' => 3640, 'revenue' => 78900, 'util' => 74, 'maint' => 1],
    ['reg' => 'MH 01 AB 3910', 'name' => 'Maruti Dzire Tour',    'assigned' => 48, 'completed' => 44, 'km' => 2950, 'revenue' => 51800, 'util' => 82, 'maint' => 0],
    ['reg' => 'MH 04 TT 6640', 'name' => 'Force Urbania 12S',    'assigned' => 12, 'completed' => 10, 'km' => 1820, 'revenue' => 48500, 'util' => 42, 'maint' => 6],
];

$b2_driver_perf = [
    ['name' => 'Deepak Shinde', 'assigned' => 34, 'completed' => 32, 'cancelled' => 1, 'rate' => 94, 'status' => 'Available', 'rating' => '4.9 (sample)'],
    ['name' => 'Ramesh Patil',  'assigned' => 46, 'completed' => 43, 'cancelled' => 2, 'rate' => 93, 'status' => 'On Trip',   'rating' => '4.8 (sample)'],
    ['name' => 'Prakash More',  'assigned' => 31, 'completed' => 28, 'cancelled' => 2, 'rate' => 90, 'status' => 'Assigned',  'rating' => '4.7 (sample)'],
    ['name' => 'Sanjay Yadav',  'assigned' => 39, 'completed' => 35, 'cancelled' => 3, 'rate' => 90, 'status' => 'Assigned',  'rating' => '4.6 (sample)'],
    ['name' => 'Imran Khan',    'assigned' => 28, 'completed' => 25, 'cancelled' => 2, 'rate' => 89, 'status' => 'On Trip',   'rating' => '4.7 (sample)'],
];

/* ==========================================================================
   Website Management Demo Data (Aligned with actual /var/www/html/cab/index.php)
   ========================================================================== */
$b2_home_sections = [
    ['id' => 'hero',         'name' => 'Hero & Cinematic Banner',  'heading' => 'Reliable local & outstation cabs',      'order' => 1,  'enabled' => true,  'protected' => true,  'module' => 'hero-banners.php'],
    ['id' => 'booking',      'name' => 'Booking Console',          'heading' => 'Instant trip fare estimator & form',    'order' => 2,  'enabled' => true,  'protected' => true,  'module' => 'fares.php?type=one-way'],
    ['id' => 'reassurance',  'name' => 'Trust & Highlights Strip', 'heading' => 'Booking assurances bar',                'order' => 3,  'enabled' => true,  'protected' => false, 'module' => 'why-choose-us.php'],
    ['id' => 'routes',       'name' => 'Popular Routes',           'heading' => 'Popular city-to-city routes',           'order' => 4,  'enabled' => true,  'protected' => false, 'module' => 'popular-routes.php'],
    ['id' => 'fleet',        'name' => 'Fleet Showcase',           'heading' => 'Find the right cab for your group',     'order' => 5,  'enabled' => true,  'protected' => false, 'module' => 'vehicle-categories.php'],
    ['id' => 'services',     'name' => 'Our Services',             'heading' => 'A cab for every kind of trip',          'order' => 6,  'enabled' => true,  'protected' => false, 'module' => 'cms-services.php'],
    ['id' => 'packages',     'name' => 'Hourly Rental Packages',   'heading' => 'Flexible local rental packages',        'order' => 7,  'enabled' => true,  'protected' => false, 'module' => 'fares.php?type=hourly'],
    ['id' => 'why-us',       'name' => 'Why Choose Us',            'heading' => 'Know what to expect before you book.',  'order' => 8,  'enabled' => true,  'protected' => false, 'module' => 'why-choose-us.php'],
    ['id' => 'how-it-works', 'name' => 'How It Works',             'heading' => 'Your journey in three easy steps',      'order' => 9,  'enabled' => true,  'protected' => false, 'module' => 'cms-services.php'],
    ['id' => 'occasions',    'name' => 'Travel Occasions',         'heading' => 'Built for Indian travel needs',         'order' => 10, 'enabled' => true,  'protected' => false, 'module' => 'travel-occasions.php'],
    ['id' => 'destinations', 'name' => 'Popular Destinations',     'heading' => 'Plan your next destination',            'order' => 11, 'enabled' => true,  'protected' => false, 'module' => 'popular-destinations.php'],
    ['id' => 'reviews',      'name' => 'Customer Reviews',         'heading' => 'What travellers say',                   'order' => 12, 'enabled' => true,  'protected' => false, 'module' => 'customer-reviews.php'],
    ['id' => 'coverage',     'name' => 'Service Coverage',         'heading' => 'Cities available in this demo',         'order' => 13, 'enabled' => true,  'protected' => false, 'module' => 'cities.php'],
    ['id' => 'faqs',         'name' => 'FAQs Accordion',           'heading' => 'Frequently asked questions',            'order' => 14, 'enabled' => true,  'protected' => false, 'module' => 'cms-faqs.php'],
    ['id' => 'final-cta',    'name' => 'Final Call to Action',     'heading' => 'Ready to plan your next ride?',         'order' => 15, 'enabled' => true,  'protected' => false, 'module' => 'hero-banners.php'],
];

$b2_services = [
    ['id' => 'one_way',       'name' => 'One Way',          'icon' => 'arrow-right',    'image' => 'assets/images/destinations/highway-outstation.webp', 'desc' => 'Point-to-point intercity travel paying only for one direction.', 'features' => 'Doorstep pickup, transparent route slab, zero return fare.', 'cta' => 'Book One Way',       'order' => 1, 'visible' => true],
    ['id' => 'round_trip',    'name' => 'Round Trip',       'icon' => 'repeat',         'image' => 'assets/images/destinations/highway-outstation.webp', 'desc' => 'Comfortable multi-day return trips with a dedicated chauffeur.', 'features' => 'Flexible stops, daily km package, driver allowance listed.', 'cta' => 'Book Round Trip',    'order' => 2, 'visible' => true],
    ['id' => 'local_cab',     'name' => 'In-City',          'icon' => 'navigation',     'image' => 'assets/images/destinations/city-drive.webp',         'desc' => 'Quick point-to-point city rides for meetings and errands.',      'features' => 'AC hatchbacks & sedans, clean cabs, instant confirmation.', 'cta' => 'Book Local Cab',     'order' => 3, 'visible' => true],
    ['id' => 'hourly_rental', 'name' => 'Hourly Rental',    'icon' => 'clock-3',        'image' => 'assets/images/vehicles/sedan.webp',                  'desc' => 'Keep a cab and driver with you for 4, 8 or 12 hour blocks.',     'features' => 'Multiple stops, clear extra hr/km rates, business ready.',  'cta' => 'View Packages',      'order' => 4, 'visible' => true],
    ['id' => 'airport',       'name' => 'Airport Transfer', 'icon' => 'plane',          'image' => 'assets/images/destinations/airport-terminal.webp',   'desc' => 'Punctual airport terminal pickups and drops across terminals.',  'features' => 'Flight timing coordination, terminal gates, luggage help.', 'cta' => 'Book Airport Cab',   'order' => 5, 'visible' => true],
];

$b2_occasions = [
    ['title' => 'Family Trips',     'icon' => 'heart-handshake', 'image' => 'assets/images/vehicles/suv.webp',                    'desc' => 'Spacious SUVs with generous luggage boot for weekends.',   'cta' => 'Explore SUVs',      'order' => 1, 'active' => true],
    ['title' => 'Pilgrimage',       'icon' => 'landmark',        'image' => 'assets/images/destinations/highway-outstation.webp', 'desc' => 'Comfortable temple & spiritual tours for all ages.',       'cta' => 'Plan Pilgrimage',   'order' => 2, 'active' => true],
    ['title' => 'Corporate Travel', 'icon' => 'briefcase',       'image' => 'assets/images/vehicles/luxury.webp',                 'desc' => 'Reliable sedans & GST invoicing for business teams.',      'cta' => 'Corporate Inquiry', 'order' => 3, 'active' => true],
    ['title' => 'Weddings',         'icon' => 'sparkles',        'image' => 'assets/images/vehicles/premium-suv.webp',            'desc' => 'Coordinated guest cars and luxury bridal sedans.',         'cta' => 'Request Fleet',     'order' => 4, 'active' => true],
    ['title' => 'Group Travel',     'icon' => 'users',           'image' => 'assets/images/vehicles/tempo-traveller.webp',        'desc' => '12-seater Tempo Travellers for outings and tours.',        'cta' => 'View Vans',         'order' => 5, 'active' => true],
];

$b2_benefits = [
    ['title' => 'Transparent Fare Breakdown', 'icon' => 'receipt',      'desc' => 'Configure and show base fare, tolls, parking and taxes clearly before booking.', 'order' => 1, 'visible' => true],
    ['title' => 'Flexible Service Modes',     'icon' => 'layers',       'desc' => 'Offer one-way, round-trip, local, hourly and airport transfers from one site.',  'order' => 2, 'visible' => true],
    ['title' => 'Direct Operator Support',    'icon' => 'phone-call',   'desc' => 'Display your verified phone, email and WhatsApp contact details prominently.',   'order' => 3, 'visible' => true],
    ['title' => 'Clean Fleet Details',        'icon' => 'car-front',    'desc' => 'Showcase real photographs and seating capacities of your own vehicles.',         'order' => 4, 'visible' => true],
];

$b2_reviews = [
    ['name' => 'Sample Traveller A', 'rating' => 5, 'source' => 'Website', 'date' => '2026-12-12', 'text' => 'Placeholder sample review showing how approved customer feedback will appear.', 'status' => 'Approved', 'featured' => true],
    ['name' => 'Sample Traveller B', 'rating' => 5, 'source' => 'Google',  'date' => '2026-12-08', 'text' => 'Illustrative review record — replace with genuine verified customer testimonials.', 'status' => 'Pending',  'featured' => false],
    ['name' => 'Sample Traveller C', 'rating' => 4, 'source' => 'Website', 'date' => '2026-12-02', 'text' => 'Sample hidden review demonstrating moderation status filtering.', 'status' => 'Hidden',   'featured' => false],
];

$b2_faqs = [
    ['q' => 'How do I book an outstation cab?',                  'a' => 'Select One Way or Round Trip in the booking form, choose your cities and date, and confirm your preferred cab category.', 'category' => 'Booking',          'service' => 'One Way',          'order' => 1, 'active' => true],
    ['q' => 'Are tolls and parking included in the fare?',       'a' => 'Tolls, parking and state permits are clearly indicated as included or payable on actuals per route configuration.',      'category' => 'Pricing',          'service' => 'All Services',     'order' => 2, 'active' => true],
    ['q' => 'Can I cancel or reschedule my booking?',            'a' => 'Yes. Cancellation windows and refund rules are managed by the operator in Cancellation Policy.',                         'category' => 'Cancellation',     'service' => 'All Services',     'order' => 3, 'active' => true],
    ['q' => 'How are airport pickup timings handled?',           'a' => 'Operators coordinate terminal gate pickups based on your flight number and arrival schedule.',                            'category' => 'Airport Transfers','service' => 'Airport Transfer', 'order' => 4, 'active' => true],
];

$b2_static_pages = [
    ['title' => 'About Us',            'slug' => 'about.php',               'status' => 'Published', 'updated' => '2026-12-21', 'desc' => 'Company introduction, mission and fleet overview.'],
    ['title' => 'Contact Us',          'slug' => 'contact.php',             'status' => 'Published', 'updated' => '2026-12-21', 'desc' => 'Support phone, email, address and inquiry form.'],
    ['title' => 'Privacy Policy',      'slug' => 'privacy-policy.php',      'status' => 'Published', 'updated' => '2026-12-21', 'desc' => 'Editable client privacy policy template (review legally before launch).'],
    ['title' => 'Terms & Conditions',  'slug' => 'terms.php',               'status' => 'Published', 'updated' => '2026-12-21', 'desc' => 'Booking terms and operator liability policy template.'],
    ['title' => 'Cancellation Policy', 'slug' => 'cancellation-policy.php', 'status' => 'Published', 'updated' => '2026-12-21', 'desc' => 'Refund eligibility and rescheduling window policy.'],
];

$b2_media_items = [
    ['name' => 'hero-bg.webp',            'path' => 'assets/images/banners/hero-bg.webp',                'cat' => 'Hero & Banners',   'type' => 'WebP', 'dims' => '1344×768',  'size' => '54 KB',  'alt' => 'Modern SUV on sunset bridge'],
    ['name' => 'logo-dark.svg',           'path' => 'assets/images/branding/logo-dark.svg',              'cat' => 'Company Branding', 'type' => 'SVG',  'dims' => '210×44',    'size' => '1 KB',   'alt' => 'Dark brand logo'],
    ['name' => 'logo-light.svg',          'path' => 'assets/images/branding/logo-light.svg',             'cat' => 'Company Branding', 'type' => 'SVG',  'dims' => '210×44',    'size' => '1 KB',   'alt' => 'Light brand logo'],
    ['name' => 'sedan.webp',              'path' => 'assets/images/vehicles/sedan.webp',                 'cat' => 'Vehicles',         'type' => 'WebP', 'dims' => '1000×625',  'size' => '32 KB',  'alt' => 'Sedan cab photo'],
    ['name' => 'suv.webp',                'path' => 'assets/images/vehicles/suv.webp',                   'cat' => 'Vehicles',         'type' => 'WebP', 'dims' => '1000×625',  'size' => '39 KB',  'alt' => 'SUV cab photo'],
    ['name' => 'premium-suv.webp',        'path' => 'assets/images/vehicles/premium-suv.webp',           'cat' => 'Vehicles',         'type' => 'WebP', 'dims' => '1000×625',  'size' => '38 KB',  'alt' => 'Premium SUV photo'],
    ['name' => 'luxury.webp',             'path' => 'assets/images/vehicles/luxury.webp',                'cat' => 'Vehicles',         'type' => 'WebP', 'dims' => '1000×625',  'size' => '33 KB',  'alt' => 'Luxury sedan photo'],
    ['name' => 'highway-outstation.webp', 'path' => 'assets/images/destinations/highway-outstation.webp','cat' => 'Routes',           'type' => 'WebP', 'dims' => '1280×720',  'size' => '118 KB', 'alt' => 'Outstation highway route'],
    ['name' => 'city-drive.webp',         'path' => 'assets/images/destinations/city-drive.webp',        'cat' => 'Destinations',     'type' => 'WebP', 'dims' => '1280×720',  'size' => '128 KB', 'alt' => 'City street drive'],
    ['name' => 'airport-terminal.webp',   'path' => 'assets/images/destinations/airport-terminal.webp',  'cat' => 'Services',         'type' => 'WebP', 'dims' => '1280×720',  'size' => '87 KB',  'alt' => 'Airport terminal transfer'],
];
