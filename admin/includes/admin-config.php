<?php
/**
 * Admin White-Label Configuration & URL Helpers
 *
 * Reuses the existing site configuration without modifying shared files.
 * Future database-backed tenant branding can populate $admin_brand here
 * without changing any admin presentation templates.
 */

require_once __DIR__ . '/../../config/site.php';

/**
 * Determine the base project URL path (e.g. "/cab" or "").
 * Handles requests inside /admin/ as well as root deployments.
 */
function admin_app_base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(dirname($script), '/');

    // Strip trailing "/admin" segment so root-level shared assets resolve properly.
    if (substr($dir, -6) === '/admin') {
        $dir = rtrim(substr($dir, 0, -6), '/');
    }

    return ($dir === '' || $dir === '.') ? '' : $dir;
}

/**
 * Append filemtime query string for automatic browser cache versioning.
 */
function admin_append_version(string $url, string $disk_path): string
{
    if (is_file($disk_path)) {
        $modified = @filemtime($disk_path);
        if ($modified !== false) {
            $separator = strpos($url, '?') === false ? '?' : '&';
            return $url . $separator . 'v=' . (int) $modified;
        }
    }

    return $url;
}

/**
 * Build a versioned URL for shared root-level assets (fonts, vendor, images).
 */
function admin_shared_asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $base = admin_app_base_path();
    $url = ($base !== '' ? $base . '/' : '/') . $clean;
    $disk_path = dirname(__DIR__, 2) . '/' . $clean;

    return admin_append_version($url, $disk_path);
}

/**
 * Build a versioned URL for admin-isolated assets inside /admin/assets/.
 */
function admin_asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $base = admin_app_base_path();
    $url = ($base !== '' ? $base . '/' : '/') . 'admin/' . $clean;
    $disk_path = dirname(__DIR__) . '/' . $clean;

    return admin_append_version($url, $disk_path);
}

/**
 * Build an internal URL for an admin page inside /admin/.
 */
function admin_page_url(string $page): string
{
    $clean = ltrim($page, '/');
    $base = admin_app_base_path();

    return ($base !== '' ? $base . '/' : '/') . 'admin/' . $clean;
}

/**
 * Centralized White-Label Admin Branding Configuration
 * Defaults sourced from config/site.php until database company settings load.
 */
$admin_brand = [
    // Identity
    'company_name'       => $site['business_name'],
    'workspace_name'     => $site['website_name'],
    'portal_label'       => 'Operations Console',
    'logo_dark'          => $site['logo_dark'],
    'logo_light'         => $site['logo_light'],
    'favicon'            => $site['favicon'],
    'login_hero_image'   => 'assets/images/banners/hero-bg.webp',

    // Color Tokens (injected as CSS custom properties in auth-header.php)
    'colors' => [
        'primary'         => $site['colors']['primary'],      // #0B2B2E
        'secondary'       => $site['colors']['secondary'],    // #144448
        'accent'          => $site['colors']['accent'],       // #C85A17
        'accent_hover'    => $site['colors']['accent_hover'], // #A8470E
        'canvas'          => '#F4F6F6',
        'surface'         => '#FFFFFF',
        'text'            => $site['colors']['text'],         // #101C1D
        'muted'           => $site['colors']['muted'],        // #526365
    ],

    // Gradient Tokens
    'gradients' => [
        'brand'   => 'linear-gradient(145deg, #071E20 0%, ' . $site['colors']['primary'] . ' 46%, ' . $site['colors']['secondary'] . ' 100%)',
        'accent'  => 'linear-gradient(135deg, ' . $site['colors']['accent'] . ' 0%, ' . $site['colors']['accent_hover'] . ' 100%)',
        'overlay' => 'linear-gradient(165deg, rgba(7, 30, 32, 0.88) 0%, rgba(11, 43, 46, 0.72) 48%, rgba(7, 30, 32, 0.94) 100%)',
    ],

    // Auth Messaging
    'login_eyebrow'       => 'Fleet & Dispatch Workspace',
    'login_hero_title'    => 'Every booking, driver, and route in one calm command center.',
    'login_hero_subtitle' => 'Built for independent cab operators managing local, airport, and outstation fleets from mobile or desktop.',
    'login_heading'       => 'Welcome back',
    'login_subheading'    => 'Sign in to access your operations workspace.',
    'forgot_heading'      => 'Reset your password',
    'forgot_subheading'   => 'Enter your registered admin email to request password recovery.',

    // Support & Footer
    'support_phone_display' => $site['phone_display'],
    'support_phone_raw'     => $site['phone_raw'],
    'support_email'         => $site['email'],
    'copyright_owner'       => $site['copyright_owner'],
    'footer_note'           => 'Authorized personnel only',
    'demo_mode'             => !empty($site['demo_mode']),
];
