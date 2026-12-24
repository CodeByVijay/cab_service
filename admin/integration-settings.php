<?php
require_once __DIR__ . '/includes/admin-config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data/system-settings.php';
require_once __DIR__ . '/includes/billing-fields.php';

$active_menu    = 'settings';
$active_submenu = 'integration-settings';
$page_heading   = 'Integration Settings';
$breadcrumbs    = ['Settings', 'Integration Settings'];
$staff          = cab_require_admin('settings.integration-settings.view');
$actor          = (int) $staff['id'];
$db             = cab_pdo();
$canEdit        = cab_admin_can($db, $actor, 'settings.integration-settings.edit');
$canTest        = cab_admin_can($db, $actor, 'settings.integration-settings.test');

$extra_css = ['assets/css/modules.css', 'assets/css/billing.css'];
$extra_js  = ['assets/js/modules.js', 'assets/js/system-settings.js'];
$saved     = settings_load($db, 'integrations', settings_integration_defaults());
$hasBrowserKey = !empty($saved['google_maps']['browser_api_key']);
$isDemoInstall = settings_demo_installation();
$demoModeOn    = settings_demo_mode($db);
$isOwner       = strtolower((string) ($staff['role'] ?? '')) === 'owner administrator' || cab_admin_can($db, $actor, 'settings.roles-permissions.edit');
$error     = '';
$notice    = $_SESSION['integration_settings_notice'] ?? '';
unset($_SESSION['integration_settings_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        if (($_POST['form_action'] ?? '') === 'demo_mode') {
            if (!$isOwner) {
                http_response_code(403);
                exit('Only the Owner Administrator can change Demo Mode.');
            }
            settings_demo_mode_save($db, !empty($_POST['demo_mode_enabled']), $actor);
            $_SESSION['integration_settings_notice'] = !empty($_POST['demo_mode_enabled'])
                ? 'Demo Mode enabled. External payment and notification delivery are blocked.'
                : 'Demo Mode disabled.';
        } else {
            settings_integration_save($db, $_POST, $saved, $actor);
            $_SESSION['integration_settings_notice'] = 'Integration settings saved. No external Google Maps API call was made.';
        }
        header('Location: ' . admin_page_url('integration-settings.php'), true, 303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}

require __DIR__ . '/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <div>
      <h1 class="mod-head__title">Integration Settings</h1>
      <p class="mod-head__sub">Essential Google Maps and distance calculation configuration. Email, WhatsApp and payments are managed on their own pages.</p>
    </div>
  </div>

  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>

  <form method="post" class="mod-stack" data-integration-settings>
    <fieldset class="mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
          <h2 class="adm-card__title">Google Maps Configuration</h2>
          <span class="adm-badge adm-badge--<?php echo !empty($saved['google_maps']['enabled']) ? 'warning' : 'neutral'; ?>"><?php echo !empty($saved['google_maps']['enabled']) ? 'Enabled (Adapter Pending)' : 'Disabled'; ?></span>
        </div>

        <label class="adm-checkbox-label vc-toggle">
          <input type="checkbox" class="adm-checkbox" name="google_maps[enabled]" value="1" data-maps-enabled <?php echo !empty($saved['google_maps']['enabled']) ? 'checked' : ''; ?>>
          <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable Google Maps Integration</span>
        </label>

        <div class="mod-form-grid mod-form-grid--3" data-maps-section>
          <label class="adm-field">
            <span class="adm-label">Browser-Restricted Public API Key (<?php echo $hasBrowserKey ? 'Saved — Masked' : 'Not set'; ?>)</span>
            <input type="password" class="adm-input" name="google_maps[browser_api_key]" value="" data-browser-key placeholder="<?php echo $hasBrowserKey ? 'Leave blank to keep saved key' : 'HTTP-referrer restricted key'; ?>" autocomplete="new-password">
          </label>
          <?php if ($hasBrowserKey): ?>
            <label class="adm-checkbox-label vc-toggle">
              <input type="checkbox" class="adm-checkbox" name="google_maps[remove_browser_api_key]" value="1" data-remove-browser-key>
              <span class="vc-toggle__track" aria-hidden="true"></span><span>Remove saved browser key</span>
            </label>
          <?php endif; ?>
          <label class="adm-field">
            <span class="adm-label">Country Restriction (ISO 2-letter)</span>
            <input type="text" class="adm-input" name="google_maps[country_restriction]" maxlength="2" value="<?php echo e($saved['google_maps']['country_restriction']); ?>" placeholder="IN">
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="google_maps[autocomplete_enabled]" value="1" <?php echo !empty($saved['google_maps']['autocomplete_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Location Autocomplete</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="google_maps[distance_enabled]" value="1" data-maps-distance-toggle <?php echo !empty($saved['google_maps']['distance_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Distance Calculation</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="google_maps[duration_enabled]" value="1" <?php echo !empty($saved['google_maps']['duration_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Travel Duration Calculation</span>
          </label>
        </div>

        <div class="adm-alert adm-alert--warning" role="status">
          <strong>Private server-side API key:</strong> Persistence is disabled in VeloCab V1.0 until encrypted or environment-backed credential storage is enabled for Google Maps server keys. No plaintext server key is saved to the database.
        </div>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-field">
            <span class="adm-label">Private Server-Side API Key (Storage Pending)</span>
            <input type="password" class="adm-input" value="" placeholder="Disabled until secure storage is added" disabled data-permission-locked="1" autocomplete="off">
          </label>
        </div>
      </div></section>

      <section class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Distance Calculation Sources</h2>
        <p style="font-size:0.8125rem;color:var(--adm-muted);">Fake or arbitrary distances are never generated. When reliable distance is unavailable, the existing fare-unavailable or enquiry flow is preserved.</p>
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="distance[google_maps_enabled]" value="1" data-source-google <?php echo !empty($saved['distance']['google_maps_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Google Maps Distance</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="distance[configured_routes_enabled]" value="1" <?php echo !empty($saved['distance']['configured_routes_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Configured Route Distances</span>
          </label>
          <label class="adm-checkbox-label vc-toggle">
            <input type="checkbox" class="adm-checkbox" name="distance[manual_entry_enabled]" value="1" <?php echo !empty($saved['distance']['manual_entry_enabled']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Authorized Manual Distance Entry</span>
          </label>
        </div>
        <div><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('popular-routes.php')); ?>">Manage Configured Routes</a></div>
      </div></section>

      <?php if ($canEdit): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--primary">Save Integration Settings</button>
          <button type="reset" class="adm-btn adm-btn--ghost">Reset</button>
        </div>
      <?php endif; ?>
    </fieldset>
  </form>

  <section class="adm-card"><div class="adm-card__body mod-stack">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
      <h2 class="adm-card__title">Demo Mode (Dedicated Demo Installation Only)</h2>
      <span class="adm-badge adm-badge--<?php echo $demoModeOn ? 'warning' : 'neutral'; ?>"><?php echo $demoModeOn ? 'Demo Mode Active' : 'Disabled'; ?></span>
    </div>
    <p style="font-size:0.8125rem;color:var(--adm-muted);">Displays a clear demo indicator and blocks real external payment and notification delivery. Disabled by default and never modifies or resets operational client data.</p>
    <?php if (!$isDemoInstall): ?>
      <div class="adm-alert adm-alert--info" role="status">
        Demo Mode is locked on this installation. To allow Demo Mode on a dedicated demo environment, set <code>'demo_installation' =&gt; true</code> in <code>config/database.local.php</code>.
      </div>
    <?php endif; ?>
    <form method="post" class="mod-stack">
      <input type="hidden" name="form_action" value="demo_mode">
      <?php billing_hidden(); ?>
      <label class="adm-checkbox-label vc-toggle">
        <input type="checkbox" class="adm-checkbox" name="demo_mode_enabled" value="1" <?php echo $demoModeOn ? 'checked' : ''; ?> <?php echo ($isDemoInstall && $isOwner) ? '' : 'disabled'; ?>>
        <span class="vc-toggle__track" aria-hidden="true"></span><span>Enable Demo Mode indicator &amp; external delivery guard</span>
      </label>
      <?php if ($isDemoInstall && $isOwner): ?>
        <div class="mod-form-actions">
          <button type="submit" class="adm-btn adm-btn--soft">Save Demo Mode</button>
        </div>
      <?php endif; ?>
    </form>
  </div></section>

  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Test Configuration</h2>
    <div class="adm-alert adm-alert--info" role="status">Google Maps connection, autocomplete and distance tests are disabled because the server-side Maps adapter is not enabled in this release.</div>
    <div class="mod-form-grid mod-form-grid--3">
      <label class="adm-field"><span class="adm-label">Test Origin</span><input type="text" class="adm-input" placeholder="e.g. Airport Terminal 1" disabled></label>
      <label class="adm-field"><span class="adm-label">Test Destination</span><input type="text" class="adm-input" placeholder="e.g. City Center" disabled></label>
    </div>
    <div class="mod-form-actions">
      <button type="button" class="adm-btn adm-btn--soft" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Test Google Maps Connection</button>
      <button type="button" class="adm-btn adm-btn--soft" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Test Location Autocomplete</button>
      <button type="button" class="adm-btn adm-btn--primary" disabled <?php echo $canTest ? '' : 'title="Permission required"'; ?>>Test Distance &amp; Duration</button>
    </div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
