<?php
/**
 * Shared Admin Authentication Page Head
 * Expects: $page_title, $page_description, $auth_body_class (optional)
 */
require_once __DIR__ . '/admin-config.php';

if (!headers_sent()) {
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
}

$page_title       = isset($page_title) ? $page_title : ($admin_brand['portal_label'] . ' — ' . $admin_brand['company_name']);
$page_description = isset($page_description) ? $page_description : ('Sign in to the ' . $admin_brand['company_name'] . ' admin operations console.');
$auth_body_class  = isset($auth_body_class) ? $auth_body_class : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="<?php echo e($admin_brand['colors']['primary']); ?>">
  <title><?php echo e($page_title); ?></title>
  <meta name="description" content="<?php echo e($page_description); ?>">

  <link rel="icon" type="image/svg+xml" href="<?php echo e(admin_shared_asset_url($admin_brand['favicon'])); ?>">

  <!-- Local Self-Hosted Fonts (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(admin_shared_asset_url('assets/fonts/fonts.css')); ?>">

  <!-- Local Compiled Tailwind Utilities (Zero CDN) -->
  <link rel="stylesheet" href="<?php echo e(admin_shared_asset_url('assets/vendor/tailwind/tailwind.min.css')); ?>">

  <!-- White-Label Admin Brand Variables -->
  <style>
    :root {
      --adm-primary: <?php echo e($admin_brand['colors']['primary']); ?>;
      --adm-secondary: <?php echo e($admin_brand['colors']['secondary']); ?>;
      --adm-accent: <?php echo e($admin_brand['colors']['accent']); ?>;
      --adm-accent-hover: <?php echo e($admin_brand['colors']['accent_hover']); ?>;
      --adm-canvas: <?php echo e($admin_brand['colors']['canvas']); ?>;
      --adm-surface: <?php echo e($admin_brand['colors']['surface']); ?>;
      --adm-text: <?php echo e($admin_brand['colors']['text']); ?>;
      --adm-muted: <?php echo e($admin_brand['colors']['muted']); ?>;
      --adm-gradient-brand: <?php echo $admin_brand['gradients']['brand']; ?>;
      --adm-gradient-accent: <?php echo $admin_brand['gradients']['accent']; ?>;
      --adm-gradient-overlay: <?php echo $admin_brand['gradients']['overlay']; ?>;
    }
  </style>

  <!-- Admin Design System & Auth Layout Styles -->
  <link rel="stylesheet" href="<?php echo e(admin_asset_url('assets/css/admin.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(admin_asset_url('assets/css/auth.css')); ?>">
</head>
<body class="adm-body adm-auth-body <?php echo e($auth_body_class); ?>">
