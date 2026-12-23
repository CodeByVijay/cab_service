<?php
require_once __DIR__ . '/includes/batch3-data.php';

$active_menu    = 'settings';
$active_submenu = 'branding-theme';
$page_heading   = 'Branding & Theme';
$breadcrumbs    = ['Settings', 'Branding & Theme'];
$extra_css      = ['assets/css/modules.css'];
$extra_js       = ['assets/js/modules.js'];

require __DIR__ . '/includes/app-header.php';
?>

<div class="mod-stack">
  <div class="mod-head">
    <div><h1 class="mod-head__title">Branding &amp; Theme</h1><p class="mod-head__sub">Preview white-label colors, logos and local typography (temporary UI preview only).</p></div>
    <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" onclick="window.location.reload();">Reset Preview</button>
  </div>

  <div class="mod-form-layout mod-form-layout--aside">
    <form class="mod-stack" data-demo-form novalidate>
      <section class="adm-card">
        <div class="adm-card__header"><h2 class="adm-card__title">Brand Colors</h2></div>
        <div class="adm-card__body mod-form-grid mod-form-grid--3">
          <?php
          $colors = [
              ['id' => 'clr-primary',   'label' => 'Primary Color',      'val' => $site['colors']['primary']],
              ['id' => 'clr-secondary', 'label' => 'Secondary Color',    'val' => $site['colors']['secondary']],
              ['id' => 'clr-accent',    'label' => 'Accent Color',       'val' => $site['colors']['accent']],
              ['id' => 'clr-accent-h',  'label' => 'Accent Hover',       'val' => $site['colors']['accent_hover']],
              ['id' => 'clr-surface',   'label' => 'Surface Background', 'val' => $site['colors']['surface']],
              ['id' => 'clr-text',      'label' => 'Primary Text',       'val' => $site['colors']['text']],
          ];
          foreach ($colors as $c):
          ?>
          <div class="adm-field">
            <label for="<?php echo e($c['id']); ?>" class="adm-label"><?php echo e($c['label']); ?></label>
            <div style="display:flex;gap:0.45rem;align-items:center;">
              <input type="color" id="<?php echo e($c['id']); ?>" name="<?php echo e($c['id']); ?>" value="<?php echo e($c['val']); ?>" style="width:44px;height:44px;border:1px solid var(--adm-border);border-radius:8px;padding:2px;background:#fff;cursor:pointer;" oninput="this.nextElementSibling.value=this.value;document.getElementById('brand-live-preview').style.setProperty('--pv-<?php echo e($c['id']); ?>',this.value);">
              <input type="text" id="<?php echo e($c['id']); ?>-hex" name="<?php echo e($c['id']); ?>_hex" aria-label="<?php echo e($c['label']); ?> hex value" class="adm-input" value="<?php echo e($c['val']); ?>" style="font-family:monospace;" oninput="this.previousElementSibling.value=this.value;">
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="adm-card">
        <div class="adm-card__header"><h2 class="adm-card__title">Logos &amp; Local Fonts</h2></div>
        <div class="adm-card__body mod-form-grid">
          <div class="adm-field"><label for="brand-heading-font" class="adm-label">Heading Font</label><select id="brand-heading-font" name="heading_font" class="adm-input"><option selected>Plus Jakarta Sans (Local)</option><option>Inter (Local)</option></select></div>
          <div class="adm-field"><label for="brand-body-font" class="adm-label">Body Font</label><select id="brand-body-font" name="body_font" class="adm-input"><option selected>Inter (Local)</option><option>Plus Jakarta Sans (Local)</option></select></div>
          <div class="adm-field"><label class="adm-label">Dark Logo (Light BG)</label><img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_dark'])); ?>" alt="Dark logo" style="height:30px;padding:0.25rem 0;"></div>
          <div class="adm-field"><label class="adm-label">Light Logo (Dark BG)</label><div style="background:#0B2B2E;padding:0.5rem 0.75rem;border-radius:8px;display:inline-flex;"><img src="<?php echo e(admin_shared_asset_url($admin_brand['logo_light'])); ?>" alt="Light logo" style="height:28px;"></div></div>
        </div>
        <div class="adm-card__body"><div class="mod-form-actions"><button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Validate Theme Preview</button></div></div>
      </section>
    </form>

    <aside class="adm-card" id="brand-live-preview" style="position:sticky;top:82px;">
      <div class="adm-card__header"><h2 class="adm-card__title">Live Brand Preview</h2></div>
      <div class="adm-card__body mod-stack" style="gap:0.75rem;">
        <div style="background:var(--pv-clr-primary, <?php echo e($site['colors']['primary']); ?>);color:#FFFFFF;padding:1rem;border-radius:10px;">
          <strong style="display:block;font-family:var(--adm-font-display);font-size:1.05rem;"><?php echo e($site['business_name']); ?></strong>
          <span style="font-size:0.8rem;color:#CBD5D5;">Dark Header / Sidebar Preview</span>
        </div>
        <button type="button" class="adm-btn adm-btn--block" style="background:var(--pv-clr-accent, <?php echo e($site['colors']['accent']); ?>);color:#FFFFFF;">Sample Primary CTA</button>
        <div class="adm-alert adm-alert--info"><i data-lucide="info" aria-hidden="true"></i><span>Changes are live UI previews only and do not overwrite saved theme files.</span></div>
      </div>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/includes/app-footer.php'; ?>
