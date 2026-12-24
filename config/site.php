<?php
/**
 * Centralized White-Label Site Configuration
 * Phase 1 Frontend Demonstration Build
 *
 * Replace these values per client deployment.
 * Changing brand colors here updates CSS custom properties across all pages.
 */

$site = [
    // Brand Identity
    'business_name'   => 'VeloCab',
    'website_name'    => 'VeloCab Mobility',
    'tagline'         => 'Reliable Local & Outstation Cab Services',
    'logo_dark'       => 'assets/images/branding/logo-dark.svg',
    'logo_light'      => 'assets/images/branding/logo-light.svg',
    'favicon'         => 'assets/images/branding/favicon.svg',
    'hero_image'      => 'assets/images/banners/hero-bg.webp',
    'hero_image_small'=> 'assets/images/banners/hero-bg-720.webp',
    'og_image'        => 'assets/images/banners/hero-bg.jpg',

    // Theme Colors (applied as CSS variables in header.php)
    'colors' => [
        'primary'      => '#0B2B2E',
        'secondary'    => '#144448',
        'accent'       => '#C85A17',
        'accent_hover' => '#A8470E',
        'surface'      => '#F5F4F0',
        'text'         => '#101C1D',
        'muted'        => '#526365',
    ],

    // Contact Details (Neutral demonstration placeholders)
    'phone_display'   => '+91 98000 00000',
    'phone_raw'       => '+919800000000',
    'whatsapp_number' => '919800000000',
    'whatsapp_text'   => 'Hello, I would like to inquire about booking a cab.',
    'email'           => 'support@example.com',
    'address'         => 'Business Address Line, City, State, PIN (Configurable Demo Placeholder)',
    'support_hours'   => 'Support hours configurable per client',

    // Social Media Links (empty values hide icons gracefully)
    'social' => [
        'facebook'  => '#',
        'instagram' => '#',
        'twitter'   => '#',
        'linkedin'  => '#',
    ],

    // Regional & Operational Defaults
    'currency_code'   => 'INR',
    'currency_symbol' => '₹',
    'default_city'    => 'Mumbai',
    'demo_mode'       => true,
    'copyright_owner' => 'VeloCab Mobility',

    // SEO Defaults
    'meta_description' => 'Book comfortable local, airport transfer, hourly rental, and outstation cabs with transparent illustrative fares and simple step-by-step booking.',
    'meta_keywords'    => 'cab booking, outstation cab, airport transfer, local hourly rental, taxi service, intercity cab',
    'canonical_base'   => '', // Set to full domain URL in production e.g. https://yourdomain.com

    // Enabled Services (controls booking tabs, menus & cards)
    'enabled_services' => [
        'one_way',
        'round_trip',
        'local_cab',
        'hourly_rental',
        'airport',
    ],
];

/**
 * Simple helper to escape output safely in HTML contexts.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Compute base path dynamically so relative asset & page links work
 * on both root domains and subdirectories (e.g. /cab/).
 */
function base_path(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $dir === '' ? '' : $dir;
}

/**
 * Build a safe relative URL for internal pages or assets.
 */
function asset_url(string $path): string
{
    $base = base_path();
    $fragment = '';
    $query = '';
    $path_without_fragment = $path;
    $fragment_position = strpos($path_without_fragment, '#');
    if ($fragment_position !== false) {
        $fragment = substr($path_without_fragment, $fragment_position);
        $path_without_fragment = substr($path_without_fragment, 0, $fragment_position);
    }
    $query_position = strpos($path_without_fragment, '?');
    if ($query_position !== false) {
        $query = substr($path_without_fragment, $query_position + 1);
        $path_without_fragment = substr($path_without_fragment, 0, $query_position);
    }
    $clean = ltrim($path_without_fragment, '/');
    $url = ($base !== '' ? $base . '/' : '') . $clean;

    // Version local assets by their modification time so browsers can cache
    // them safely while still receiving changes without a hard refresh.
    $asset_path = __DIR__ . '/../' . $clean;
    if (strpos($clean, 'assets/') === 0 && is_file($asset_path)) {
        $modified = @filemtime($asset_path);
        if ($modified !== false) {
            $query .= ($query === '' ? '' : '&') . 'v=' . (int) $modified;
        }
    }

    return $url . ($query === '' ? '' : '?' . $query) . $fragment;
}

/**
 * Build an internal page URL.
 */
function page_url(string $page): string
{
    return asset_url($page);
}

/**
 * Format currency consistently using configured symbol.
 */
function format_price($amount): string
{
    global $site;
    return $site['currency_symbol'] . number_format((float) $amount, 0, '.', ',');
}

/**
 * Build WhatsApp chat shortcut URL.
 */
function whatsapp_url(?string $customText = null): string
{
    global $site;
    $msg = rawurlencode($customText ?? $site['whatsapp_text']);
    return 'https://wa.me/' . preg_replace('/[^0-9]/', '', $site['whatsapp_number']) . '?text=' . $msg;
}

require_once __DIR__.'/../app/website.php';
$site = website_settings($site);
