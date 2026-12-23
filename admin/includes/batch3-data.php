<?php
/**
 * Centralized Admin Batch 3 Demo Data (Phase 2.8)
 * Notifications | Users & Permissions | Settings | My Account
 * Strictly illustrative UI-only sample data (zero DB/SQL, zero real credentials).
 */

$b3_notifications = [
    ['id' => 'NTF-1', 'title' => 'New booking request VC-24108', 'desc' => 'Rohan Deshmukh requested Mumbai Airport T2 → Pune Station (Sedan).', 'cat' => 'Bookings', 'priority' => 'High',   'time' => 'Today, 12:18 PM', 'unread' => true,  'url' => 'booking-view.php?id=VC-24108'],
    ['id' => 'NTF-2', 'title' => 'Payment received — ₹3,250',    'desc' => 'Ref TXN-9041 via UPI for booking VC-24095 (Priya Menon).',          'cat' => 'Payments', 'priority' => 'Normal', 'time' => 'Today, 10:25 AM', 'unread' => true,  'url' => 'payments.php'],
    ['id' => 'NTF-3', 'title' => 'Vehicle insurance expiring',   'desc' => 'Honda City MH 01 DN 4412 insurance expires in 10 days.',             'cat' => 'Fleet',    'priority' => 'High',   'time' => 'Today, 09:00 AM', 'unread' => true,  'url' => 'vehicle-documents.php'],
    ['id' => 'NTF-4', 'title' => 'Follow-up reminder: ENQ-401',  'desc' => 'Send Shirdi round-trip quote to Kavita Sharma by 3:30 PM.',          'cat' => 'CRM',      'priority' => 'Normal', 'time' => 'Today, 08:30 AM', 'unread' => false, 'url' => 'follow-ups.php'],
    ['id' => 'NTF-5', 'title' => 'UI Preview Mode Active',       'desc' => 'Settings changes remain temporary previews until Backend B2.',       'cat' => 'System',   'priority' => 'Low',    'time' => 'Yesterday',       'unread' => false, 'url' => 'index.php'],
];

$b3_notif_events = [
    ['group' => 'Bookings', 'event' => 'New booking request',          'cust' => false, 'admin' => true,  'inapp' => true,  'email' => true,  'wa' => true,  'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Booking confirmation',         'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => true,  'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Booking cancellation',         'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Booking rescheduling',         'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Upcoming trip reminder',       'cust' => true,  'admin' => false, 'inapp' => true,  'email' => false, 'wa' => true,  'timing' => '2 hrs before'],
    ['group' => 'Bookings', 'event' => 'Vehicle & driver assignment',  'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => true,  'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Trip started',                 'cust' => true,  'admin' => true,  'inapp' => true,  'email' => false, 'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Bookings', 'event' => 'Trip completed',               'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Payments', 'event' => 'Payment received',             'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Payments', 'event' => 'Pending payment reminder',     'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Daily'],
    ['group' => 'Payments', 'event' => 'Refund status update',         'cust' => true,  'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'Fleet',    'event' => 'Vehicle document expiry',      'cust' => false, 'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => '15 days before'],
    ['group' => 'Fleet',    'event' => 'Driver document expiry',       'cust' => false, 'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => '15 days before'],
    ['group' => 'CRM',      'event' => 'New enquiry received',         'cust' => false, 'admin' => true,  'inapp' => true,  'email' => true,  'wa' => false, 'timing' => 'Instant'],
    ['group' => 'CRM',      'event' => 'Follow-up reminder',           'cust' => false, 'admin' => true,  'inapp' => true,  'email' => false, 'wa' => false, 'timing' => '30 mins before'],
];

$b3_templates = [
    ['name' => 'Booking Confirmation (EN)', 'event' => 'Booking confirmation', 'channel' => 'WhatsApp', 'lang' => 'English', 'status' => 'Active', 'subject' => '', 'body' => 'Hello {{customer_name}}, your booking {{booking_number}} with {{company_name}} is confirmed! Pickup: {{pickup_location}} on {{pickup_datetime}}. Total Fare: {{total_fare}}. Support: {{support_phone}}.'],
    ['name' => 'बुकिंग पुष्टि (HI)',          'event' => 'Booking confirmation', 'channel' => 'WhatsApp', 'lang' => 'Hindi',   'status' => 'Active', 'subject' => '', 'body' => 'नमस्ते {{customer_name}}, {{company_name}} के साथ आपकी बुकिंग {{booking_number}} कन्फर्म हो गई है। पिकअप: {{pickup_location}} ({{pickup_datetime}})। कुल किराया: {{total_fare}}।'],
    ['name' => 'Payment Receipt Email',     'event' => 'Payment received',     'channel' => 'Email',    'lang' => 'English', 'status' => 'Active', 'subject' => 'Payment Received — {{booking_number}}', 'body' => 'Dear {{customer_name}}, we received {{paid_amount}} for booking {{booking_number}}. Balance due: {{outstanding_amount}}. Track trip: {{tracking_url}}'],
    ['name' => 'Driver Assignment Alert',   'event' => 'Vehicle & driver assignment', 'channel' => 'SMS', 'lang' => 'English', 'status' => 'Inactive', 'subject' => '', 'body' => 'Driver {{driver_name}} ({{driver_phone}}) in {{vehicle_name}} assigned for {{booking_number}}.'],
];

$b3_admin_users = [
    ['id' => 'USR-1', 'name' => 'Owner Account (Active)', 'username' => 'owner',     'email' => 'owner@example.com',    'phone' => '+91 98000 00001', 'role' => 'Business Owner',  'status' => 'Active',   'last_login' => 'Current session',     'created' => '2026-12-23'],
    ['id' => 'USR-2', 'name' => 'Aarav Kulkarni (Demo)',  'username' => 'aarav.ops', 'email' => 'aarav@example.com',    'phone' => '+91 98000 00002', 'role' => 'Booking Manager', 'status' => 'Active',   'last_login' => '2026-12-23 11:20 AM', 'created' => '2026-11-12'],
    ['id' => 'USR-3', 'name' => 'Nisha Rao (Demo)',       'username' => 'nisha.crm', 'email' => 'nisha@example.com',    'phone' => '+91 98000 00003', 'role' => 'CRM Staff',       'status' => 'Active',   'last_login' => '2026-12-22 06:45 PM', 'created' => '2026-11-19'],
    ['id' => 'USR-4', 'name' => 'Fleet Desk (Demo)',      'username' => 'fleet.desk','email' => 'fleet@example.com',    'phone' => '+91 98000 00004', 'role' => 'Fleet Manager',   'status' => 'Invited',  'last_login' => 'Never',               'created' => '2026-12-20'],
    ['id' => 'USR-5', 'name' => 'Accounts Desk (Demo)',   'username' => 'accounts',  'email' => 'accounts@example.com', 'phone' => '+91 98000 00005', 'role' => 'Accounts Staff',  'status' => 'Inactive', 'last_login' => '2026-12-10 04:10 PM', 'created' => '2026-10-05'],
];

$b3_roles = [
    ['name' => 'Business Owner',  'users' => 1, 'status' => 'Protected', 'desc' => 'Full unrestricted access across all 14 modules and settings.'],
    ['name' => 'Administrator',   'users' => 0, 'status' => 'Active',    'desc' => 'Daily operations, catalog, pricing and team management.'],
    ['name' => 'Booking Manager', 'users' => 1, 'status' => 'Active',    'desc' => 'Manage bookings, dispatch assignments and customer enquiries.'],
    ['name' => 'Fleet Manager',   'users' => 1, 'status' => 'Active',    'desc' => 'Vehicles, drivers, availability and document renewals.'],
    ['name' => 'Accounts Staff',  'users' => 1, 'status' => 'Active',    'desc' => 'Payments, pending dues, invoices, refunds and revenue reports.'],
    ['name' => 'CRM Staff',       'users' => 1, 'status' => 'Active',    'desc' => 'Customer directory, leads, follow-ups and call/WhatsApp logs.'],
    ['name' => 'Website Manager', 'users' => 0, 'status' => 'Active',    'desc' => 'Homepage sections, services, banners, FAQs, pages and media.'],
];

$b3_activity_logs = [
    ['id' => 'ACT-301', 'user' => 'owner',     'action' => 'Login',  'module' => 'Authentication',     'record' => 'Session',     'desc' => 'Signed into admin operations console.',              'time' => '2026-12-23 02:15 PM', 'ip' => '127.0.0.1', 'result' => 'Success'],
    ['id' => 'ACT-300', 'user' => 'aarav.ops', 'action' => 'View',   'module' => 'Bookings',           'record' => 'VC-24108',    'desc' => 'Viewed new booking request details (demo).',         'time' => '2026-12-23 12:20 PM', 'ip' => '10.0.0.12', 'result' => 'Success'],
    ['id' => 'ACT-299', 'user' => 'nisha.crm', 'action' => 'Filter', 'module' => 'Customers & CRM',    'record' => 'ENQ-401',     'desc' => 'Reviewed Shirdi round-trip enquiry quote (demo).',   'time' => '2026-12-23 11:48 AM', 'ip' => '10.0.0.18', 'result' => 'Success'],
    ['id' => 'ACT-298', 'user' => 'accounts',  'action' => 'Preview','module' => 'Payments & Billing', 'record' => 'INV-2026-1041','desc' => 'Opened print-friendly invoice preview (demo).',     'time' => '2026-12-23 10:30 AM', 'ip' => '10.0.0.21', 'result' => 'Success'],
];

$b3_customer_pages = [
    'index.php', 'services.php', 'outstation-one-way.php', 'outstation-round-trip.php',
    'local-cab.php', 'local-rental.php', 'airport-transfer.php', 'fleet.php',
    'vehicle-details.php', 'routes.php', 'route-details.php', 'booking.php',
    'search-results.php', 'booking-confirmation.php', 'track-booking.php', 'about.php',
    'contact.php', 'faq.php', 'privacy-policy.php', 'terms.php', 'cancellation-policy.php', '404.php',
];

$b3_integrations = [
    ['name' => 'Google Maps Geocoding',  'provider' => 'Google Maps',   'category' => 'Maps & Geocoding', 'env' => 'Sandbox', 'status' => 'Not Configured'],
    ['name' => 'Distance Matrix Service', 'provider' => 'OpenRoute / Map','category' => 'Distance & Route', 'env' => 'Sandbox', 'status' => 'Not Configured'],
    ['name' => 'Transactional SMS',       'provider' => 'MSG91 / Adapter','category' => 'SMS',              'env' => 'Sandbox', 'status' => 'Not Configured'],
    ['name' => 'Web Analytics',           'provider' => 'GA4 / Plausible','category' => 'Analytics',        'env' => 'Sandbox', 'status' => 'Not Configured'],
    ['name' => 'Bot Protection',          'provider' => 'Cloudflare Turnstile','category' => 'CAPTCHA',     'env' => 'Sandbox', 'status' => 'Not Configured'],
];
