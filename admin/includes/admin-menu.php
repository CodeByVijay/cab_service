<?php
/**
 * Centralized Admin Navigation Configuration
 * Exact approved hierarchy: 14 main menus, 72 menu-level pages.
 *
 * Prepared for future role-based permissions:
 * each menu/item can later be filtered by a 'permission' key without
 * duplicating sidebar, mobile drawer, or search markup.
 */

$admin_menus = [
    [
        'id'    => 'dashboard',
        'label' => 'Dashboard',
        'icon'  => 'layout-dashboard',
        'group' => 'operations',
        'items' => [
            ['id' => 'overview', 'label' => 'Business Overview', 'url' => 'index.php', 'implemented' => true],
        ],
    ],
    [
        'id'    => 'bookings',
        'label' => 'Bookings',
        'icon'  => 'calendar-check-2',
        'group' => 'operations',
        'items' => [
            ['id' => 'all-bookings',       'label' => 'All Bookings',         'url' => 'bookings.php?view=all',       'implemented' => true],
            ['id' => 'new-requests',       'label' => 'New Booking Requests', 'url' => 'bookings.php?view=requests',  'implemented' => true],
            ['id' => 'confirmed-bookings', 'label' => 'Confirmed Bookings',   'url' => 'bookings.php?view=confirmed', 'implemented' => true],
            ['id' => 'upcoming-trips',     'label' => 'Upcoming Trips',       'url' => 'bookings.php?view=upcoming',  'implemented' => true],
            ['id' => 'ongoing-trips',      'label' => 'Ongoing Trips',        'url' => 'bookings.php?view=ongoing',   'implemented' => true],
            ['id' => 'completed-trips',    'label' => 'Completed Trips',      'url' => 'bookings.php?view=completed', 'implemented' => true],
            ['id' => 'cancelled-bookings', 'label' => 'Cancelled Bookings',   'url' => 'bookings.php?view=cancelled', 'implemented' => true],
            ['id' => 'create-booking',     'label' => 'Create Booking',       'url' => 'booking-create.php',          'implemented' => true],
        ],
    ],
    [
        'id'    => 'crm',
        'label' => 'Customers & CRM',
        'icon'  => 'users',
        'group' => 'operations',
        'items' => [
            ['id' => 'corporate-accounts', 'label' => 'Corporate Accounts', 'url' => 'corporate-accounts.php', 'implemented' => true],
            ['id' => 'customer-directory', 'label' => 'Customer Directory',  'url' => 'customers.php',          'implemented' => true],
            ['id' => 'enquiries-leads',    'label' => 'Enquiries & Leads',   'url' => 'enquiries.php',          'implemented' => true],
            ['id' => 'follow-ups',         'label' => 'Follow-ups',          'url' => 'follow-ups.php',         'implemented' => true],
            ['id' => 'call-whatsapp-logs', 'label' => 'Call & WhatsApp Logs','url' => 'communication-logs.php', 'implemented' => true],
        ],
    ],
    [
        'id'    => 'fleet',
        'label' => 'Fleet Management',
        'icon'  => 'car-front',
        'group' => 'operations',
        'items' => [
            ['id' => 'vehicle-categories',   'label' => 'Vehicle Categories',   'url' => 'vehicle-categories.php',   'implemented' => true],
            ['id' => 'vehicle-master',       'label' => 'Vehicle Master',       'url' => 'vehicles.php',             'implemented' => true],
            ['id' => 'vehicle-availability', 'label' => 'Vehicle Availability', 'url' => 'vehicle-availability.php', 'implemented' => true],
            ['id' => 'vehicle-documents',    'label' => 'Vehicle Documents',    'url' => 'vehicle-documents.php',    'implemented' => true],
        ],
    ],
    [
        'id'    => 'drivers',
        'label' => 'Driver Management',
        'icon'  => 'id-card',
        'group' => 'operations',
        'items' => [
            ['id' => 'driver-master',       'label' => 'Driver Master',       'url' => 'drivers.php',             'implemented' => true],
            ['id' => 'driver-availability', 'label' => 'Driver Availability', 'url' => 'driver-availability.php', 'implemented' => true],
            ['id' => 'driver-documents',    'label' => 'Driver Documents',    'url' => 'driver-documents.php',    'implemented' => true],
            ['id' => 'trip-assignments',    'label' => 'Trip Assignments',    'url' => 'trip-assignments.php',    'implemented' => true],
        ],
    ],
    [
        'id'    => 'locations',
        'label' => 'Locations & Routes',
        'icon'  => 'map-pin',
        'group' => 'catalog',
        'items' => [
            ['id' => 'cities-places',        'label' => 'Cities & Places',        'url' => 'cities.php',               'implemented' => true],
            ['id' => 'service-areas',        'label' => 'Service Areas',          'url' => 'service-areas.php',        'implemented' => true],
            ['id' => 'popular-routes',       'label' => 'Popular Routes',         'url' => 'popular-routes.php',       'implemented' => true],
            ['id' => 'popular-destinations', 'label' => 'Popular Destinations',   'url' => 'popular-destinations.php', 'implemented' => true],
            ['id' => 'airports-terminals',   'label' => 'Airports & Terminals',   'url' => 'airports.php',             'implemented' => true],
        ],
    ],
    [
        'id'    => 'pricing',
        'label' => 'Pricing & Packages',
        'icon'  => 'tags',
        'group' => 'catalog',
        'items' => [
            ['id' => 'one-way-fares',          'label' => 'One Way Fares',          'url' => 'fares.php?type=one-way',    'implemented' => true],
            ['id' => 'round-trip-fares',       'label' => 'Round Trip Fares',       'url' => 'fares.php?type=round-trip', 'implemented' => true],
            ['id' => 'in-city-fares',          'label' => 'In-City Fares',          'url' => 'fares.php?type=in-city',    'implemented' => true],
            ['id' => 'hourly-rental-packages', 'label' => 'Hourly Rental Packages', 'url' => 'fares.php?type=hourly',     'implemented' => true],
            ['id' => 'airport-transfer-fares', 'label' => 'Airport Transfer Fares', 'url' => 'fares.php?type=airport',    'implemented' => true],
            ['id' => 'additional-charges',     'label' => 'Additional Charges',     'url' => 'additional-charges.php',    'implemented' => true],
            ['id' => 'discounts-offers',       'label' => 'Discounts & Offers',     'url' => 'discounts.php',             'implemented' => true],
        ],
    ],
    [
        'id'    => 'payments',
        'label' => 'Payments & Billing',
        'icon'  => 'wallet',
        'group' => 'finance',
        'items' => [
            ['id' => 'driver-advances', 'label' => 'Driver Advances & Expenses', 'url' => 'driver-advances.php', 'implemented' => true],
            ['id' => 'driver-settlements', 'label' => 'Driver Settlements', 'url' => 'driver-settlements.php', 'implemented' => true],
            ['id' => 'cash-collections', 'label' => 'Cash Collections & Settlements', 'url' => 'cash-collections.php', 'implemented' => true],
            ['id' => 'payment-transactions', 'label' => 'Payment Transactions', 'url' => 'payments.php',         'implemented' => true],
            ['id' => 'payment-proofs',       'label' => 'Payment Proofs',       'url' => 'payment-proofs.php',   'implemented' => true],
            ['id' => 'pending-payments',     'label' => 'Pending Payments',     'url' => 'pending-payments.php', 'implemented' => true],
            ['id' => 'corporate-billing', 'label' => 'Corporate Billing', 'url' => 'corporate-billing.php', 'implemented' => true],
            ['id' => 'corporate-statements', 'label' => 'Corporate Statements & Outstanding', 'url' => 'corporate-statements.php', 'implemented' => true],
            ['id' => 'invoices',             'label' => 'Invoices',             'url' => 'invoices.php',         'implemented' => true],
            ['id' => 'refunds',              'label' => 'Refunds',              'url' => 'refunds.php',          'implemented' => true],
        ],
    ],
    [
        'id' => 'vendors',
        'label' => 'Vendors & Attached Vehicles',
        'icon' => 'building',
        'group' => 'finance',
        'items' => [
            ['id' => 'vendor-trips', 'label' => 'Vendor Trips & Payables', 'url' => 'vendor-trips.php', 'implemented' => true],
            ['id' => 'vendor-settlements', 'label' => 'Vendor Settlements', 'url' => 'vendor-settlements.php', 'implemented' => true],
            ['id' => 'vendor-master', 'label' => 'Vendor Master', 'url' => 'vendors.php', 'implemented' => true],
        ],
    ],
    [
        'id'    => 'website',
        'label' => 'Website Management',
        'icon'  => 'globe',
        'group' => 'growth',
        'items' => [
            ['id' => 'homepage-sections',    'label' => 'Homepage Sections',       'url' => 'homepage-sections.php', 'implemented' => true],
            ['id' => 'hero-banners',         'label' => 'Hero & Banners',          'url' => 'hero-banners.php',      'implemented' => true],
            ['id' => 'services',             'label' => 'Services',                'url' => 'cms-services.php',      'implemented' => true],
            ['id' => 'travel-occasions',     'label' => 'Travel Occasions',        'url' => 'travel-occasions.php',  'implemented' => true],
            ['id' => 'why-choose-us',        'label' => 'Why Choose Us',           'url' => 'why-choose-us.php',     'implemented' => true],
            ['id' => 'customer-reviews',     'label' => 'Customer Reviews',        'url' => 'customer-reviews.php',  'implemented' => true],
            ['id' => 'faqs',                 'label' => 'FAQs',                    'url' => 'cms-faqs.php',          'implemented' => true],
            ['id' => 'static-pages-policies','label' => 'Static Pages & Policies', 'url' => 'static-pages.php',      'implemented' => true],
            ['id' => 'header-footer',        'label' => 'Header & Footer',         'url' => 'header-footer.php',     'implemented' => true],
            ['id' => 'navigation-menus',     'label' => 'Navigation Menus',        'url' => 'navigation-menus.php',  'implemented' => true],
            ['id' => 'media-library',        'label' => 'Media Library',           'url' => 'media-library.php',     'implemented' => true],
        ],
    ],
    [
        'id'    => 'reports',
        'label' => 'Reports',
        'icon'  => 'bar-chart-3',
        'group' => 'growth',
        'items' => [
            ['id' => 'booking-report',            'label' => 'Booking Report',             'url' => 'reports.php?type=booking',  'implemented' => true],
            ['id' => 'revenue-report',            'label' => 'Revenue Report',             'url' => 'reports.php?type=revenue',  'implemented' => true],
            ['id' => 'customer-report',           'label' => 'Customer Report',            'url' => 'reports.php?type=customer', 'implemented' => true],
            ['id' => 'vehicle-performance',       'label' => 'Vehicle Performance',        'url' => 'reports.php?type=vehicle',  'implemented' => true],
            ['id' => 'driver-performance',        'label' => 'Driver Performance',         'url' => 'reports.php?type=driver',   'implemented' => true],
            ['id' => 'enquiry-conversion-report', 'label' => 'Enquiry & Conversion Report','url' => 'reports.php?type=enquiry',  'implemented' => true],
        ],
    ],
    [
        'id'    => 'notifications',
        'label' => 'Notifications',
        'icon'  => 'bell',
        'group' => 'system',
        'items' => [
            ['id' => 'notification-overview', 'label' => 'Notification Overview', 'url' => 'notifications.php',         'implemented' => true],
            ['id' => 'notification-settings', 'label' => 'Notification Settings', 'url' => 'notification-settings.php', 'implemented' => true],
            ['id' => 'message-templates',     'label' => 'Message Templates',     'url' => 'message-templates.php',     'implemented' => true],
        ],
    ],
    [
        'id'    => 'users',
        'label' => 'Users & Permissions',
        'icon'  => 'shield-check',
        'group' => 'system',
        'items' => [
            ['id' => 'admin-users',       'label' => 'Admin Users',         'url' => 'admin-users.php',       'implemented' => true],
            ['id' => 'roles-permissions', 'label' => 'Roles & Permissions', 'url' => 'roles-permissions.php', 'implemented' => true],
            ['id' => 'activity-logs',     'label' => 'Activity Logs',       'url' => 'activity-logs.php',     'implemented' => true],
        ],
    ],
    [
        'id'    => 'settings',
        'label' => 'Settings',
        'icon'  => 'settings',
        'group' => 'system',
        'items' => [
            ['id' => 'company-profile',       'label' => 'Company Profile',       'url' => 'company-profile.php',        'implemented' => true],
            ['id' => 'branding-theme',        'label' => 'Branding & Theme',      'url' => 'branding-theme.php',         'implemented' => true],
            ['id' => 'contact-support',       'label' => 'Contact & Support',     'url' => 'contact-support.php',        'implemented' => true],
            ['id' => 'seo-metadata',          'label' => 'SEO & Metadata',        'url' => 'seo-metadata.php',           'implemented' => true],
            ['id' => 'booking-settings',      'label' => 'Booking Settings',      'url' => 'booking-settings.php',       'implemented' => true],
            ['id' => 'booking-policies',      'label' => 'Booking Policies',      'url' => 'booking-policies.php', 'implemented' => true],
            ['id' => 'payment-settings',      'label' => 'Payment Settings',      'url' => 'payment-settings.php',       'implemented' => true],
            ['id' => 'tax-invoice-settings',  'label' => 'Tax & Invoice Settings','url' => 'tax-invoice-settings.php',   'implemented' => true],
            ['id' => 'email-configuration',   'label' => 'Email Configuration',   'url' => 'email-configuration.php',    'implemented' => true],
            ['id' => 'whatsapp-configuration','label' => 'WhatsApp Configuration','url' => 'whatsapp-configuration.php', 'implemented' => true],
            ['id' => 'integration-settings',  'label' => 'Integration Settings',  'url' => 'integration-settings.php',   'implemented' => true],
        ],
    ],
    [
        'id'    => 'account',
        'label' => 'My Account',
        'icon'  => 'user-circle-2',
        'group' => 'system',
        'items' => [
            ['id' => 'my-profile',      'label' => 'My Profile',      'url' => 'my-profile.php',      'implemented' => true],
            ['id' => 'change-password', 'label' => 'Change Password', 'url' => 'change-password.php', 'implemented' => true],
        ],
    ],
];

$admin_menu_groups = [
    'operations' => 'Operations',
    'catalog'    => 'Locations & Fares',
    'finance'    => 'Finance',
    'growth'     => 'Website & Reports',
    'system'     => 'Administration',
];

$admin_mobile_nav = [
    ['id' => 'dashboard', 'label' => 'Home',     'icon' => 'home',            'url' => 'index.php',     'implemented' => true],
    ['id' => 'bookings',  'label' => 'Bookings', 'icon' => 'calendar-check-2','url' => 'bookings.php',  'implemented' => true],
    ['id' => 'fleet',     'label' => 'Fleet',    'icon' => 'car-front',       'url' => 'vehicles.php',  'implemented' => true],
    ['id' => 'crm',       'label' => 'CRM',      'icon' => 'users',           'url' => 'enquiries.php', 'implemented' => true],
    ['id' => 'more',      'label' => 'More',     'icon' => 'menu',            'action' => 'open-more'],
];

if (isset($admin_account['id'])) {
    $extensions = [
        'bookings'=>[
            ['id'=>'quotations','label'=>'Quotations & Offers','url'=>'quotations.php','implemented'=>true],
            ['id'=>'special-services','label'=>'Special Services','url'=>'special-services.php','implemented'=>true],
        ],
        'pricing'=>[['id'=>'expense-responsibility','label'=>'Expense Responsibility','url'=>'fare-expenses.php','implemented'=>true]],
    ];
    foreach ($admin_menus as &$menu) {
        foreach ($extensions[$menu['id']] ?? [] as $extension) {
            if (cab_admin_can(cab_pdo(),(int)$admin_account['id'],$menu['id'].'.'.$extension['id'].'.view')) {
                $menu['items'][] = $extension;
            }
        }
        $menu['items'] = array_values(array_filter($menu['items'], static function (array $item) use ($menu, $admin_account): bool {
            return cab_admin_can(cab_pdo(), (int) $admin_account['id'], $menu['id'] . '.' . $item['id'] . '.view');
        }));
    }
    unset($menu);
    $admin_menus = array_values(array_filter($admin_menus, static function (array $menu): bool {
        return !empty($menu['items']);
    }));
}
