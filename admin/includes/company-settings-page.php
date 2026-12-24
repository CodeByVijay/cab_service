<?php
require_once __DIR__.'/admin-config.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/data/billing-settings.php';
require_once __DIR__.'/billing-fields.php';
require_once __DIR__.'/../../app/cms-validation.php';
require_once __DIR__.'/../../app/data/cms-media.php';

$groups = ['payments'=>['payment-settings','Payment Settings'],'tax'=>['tax-invoice-settings','Tax & Invoice Settings'],
    'identity'=>['company-profile','Company Profile'],'branding'=>['branding-theme','Branding & Theme'],
    'contact'=>['contact-support','Contact & Support'],'seo'=>['seo-metadata','SEO & Metadata']];
[$active_submenu,$page_heading] = $groups[$companyGroup];
$active_menu = 'settings';
$permission = 'settings.'.$active_submenu;
$actor = (int)cab_require_admin($permission.'.view')['id'];
$db = cab_pdo();
$canEdit = cab_admin_can($db,$actor,$permission.'.edit');
$canDestinations = $companyGroup==='payments' && $canEdit && cab_admin_can($db,$actor,$permission.'.destinations');
$values = company_settings($db,$companyGroup);
$breadcrumbs = ['Settings',$page_heading];
$extra_css = ['assets/css/modules.css','assets/css/billing.css','assets/css/cms.css'];
$extra_js = ['assets/js/modules.js','assets/js/billing.js','assets/js/cms.js'];
$error = '';
$notice = $_SESSION['company_notice'] ?? '';
unset($_SESSION['company_notice']);
$cmsSettings = in_array($companyGroup,['branding','contact','seo'],true);
if ($companyGroup==='tax') {
    $values += ['prefix'=>'INV','year_basis'=>'calendar','financial_month'=>1,'taxable_codes'=>[],'rate'=>0];
    $values['taxable_codes'] = implode(',',$values['taxable_codes']);
    $values['rate'] = pricing_money($values['rate']);
    $values['approved'] = !empty($values['enabled']);
} elseif ($companyGroup==='identity') {
    $values += ['business_name'=>$site['business_name'],'website_name'=>$site['website_name']];
} elseif ($companyGroup==='payments') {
    foreach (array_keys(billing_enabled_methods($values)) as $code) {
        $values['method_'.$code] = true;
    }
    foreach ($values['published_methods'] ?? [] as $code) {$values['publish_'.$code]=true;}
    foreach (['upi','bank'] as $group) {
        foreach ($values[$group] ?? [] as $key=>$value) {$values[$group.'_'.$key]=$value;}
    }
    foreach ($values['proof'] ?? [] as $group=>$configuration) {
        foreach ($configuration as $key=>$value) {$values[$group.'_'.$key]=$value;}
    }
}
if ($companyGroup==='branding') {
    $values += ($values['colors'] ?? []) + $site['colors'] + ['tagline'=>$site['tagline'],'copyright_owner'=>$site['copyright_owner']];
} elseif ($companyGroup==='contact') {
    $values += ($values['social'] ?? []) + array_intersect_key($site,cms_company_fields('contact'));
} elseif ($companyGroup==='seo') {
    $values += ['robots'=>'index,follow','meta_description'=>$site['meta_description'],'meta_keywords'=>$site['meta_keywords']];
}
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    $values = array_filter($_POST,'is_string');
    try {
        if ($companyGroup==='payments') {
            company_save($db,$companyGroup,$values,$actor,static function (array $input,array $saved) use ($canDestinations): array {
                return billing_setting_values('payments',$input,$canDestinations ? null : $saved);
            });
        } else {
            $data = $cmsSettings ? cms_company_values($companyGroup,$values) : billing_setting_values($companyGroup,$values);
            company_save($db,$companyGroup,$data,$actor);
        }
        $_SESSION['company_notice'] = 'Settings saved.';
        header('Location: '.admin_page_url($active_submenu.'.php'),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    }
}
require __DIR__.'/app-header.php';
$toggle = static function (string $name, string $label,bool $disabled=false) use ($values): void {
    ?><label class="adm-checkbox-label vc-toggle" data-billing-field="<?php echo e($name); ?>">
      <input class="adm-checkbox" type="checkbox" name="<?php echo e($name); ?>" value="1" <?php echo !empty($values[$name]) ? 'checked' : ''; ?> <?php echo $disabled?'disabled data-permission-locked="1"':''; ?>>
      <span class="vc-toggle__track" aria-hidden="true"></span><span><?php echo e($label); ?></span>
    </label><?php
};
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" class="adm-card" data-cms-form="settings" data-billing-transaction data-company-settings="<?php echo e($companyGroup); ?>">
    <fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <?php billing_hidden(); ?>
      <div class="mod-form-grid mod-form-grid--3">
        <?php if ($companyGroup==='payments'):
            foreach (billing_methods() as $code=>$label) {
                echo '<div class="mod-stack">';
                $toggle('method_'.$code,$label);
                if ($code!=='online') {
                    $toggle('publish_'.$code,'Show to customers',!$canDestinations && in_array($code,['upi','upi-qr','bank','imps','neft','rtgs'],true));
                }
                echo '</div>';
            }
            billing_field('cash_policy','Cash verification',$values,'select',true,[
                'independent'=>'Independent approval required','trusted'=>'Authorized staff may verify collection']);
            billing_field('other_label','Other payment method name',$values);
            ?>
      </div>
      <fieldset class="mod-form-grid mod-form-grid--3" <?php echo $canDestinations ? '' : 'disabled'; ?>>
        <legend class="adm-label">UPI and bank instructions</legend>
        <?php
            billing_field('upi_id','UPI ID',$values);
            billing_field('upi_holder','UPI merchant name',$values);
            ?>
            <div class="adm-field" data-cms-media>
              <label class="adm-label" for="billing-upi_qr_id">UPI QR image from Media Library</label>
              <select class="adm-input" name="upi_qr_id" id="billing-upi_qr_id" data-searchable="true">
                <option value="">No QR image</option>
                <?php foreach (cms_media_options($db) as $media): ?>
                  <option value="<?php echo (int)$media['id']; ?>" data-preview="<?php echo e(admin_shared_asset_url(cms_media_url($media))); ?>"
                    <?php echo (int)($values['upi_qr_id'] ?? 0)===(int)$media['id'] ? 'selected' : ''; ?>><?php echo e($media['original_name']); ?></option>
                <?php endforeach; ?>
              </select>
              <img class="cms-thumbnail" alt="Selected UPI QR code preview" hidden>
            </div>
            <?php
            billing_field('upi_instructions','UPI instructions',$values,'textarea');
            $toggle('upi_intent','Show UPI app action');
            foreach (['name'=>'Bank name','holder'=>'Account holder','account'=>'Account number','ifsc'=>'IFSC','branch'=>'Branch'] as $field=>$label) {
                billing_field('bank_'.$field,$label,$values);
            }
            billing_field('bank_instructions','Bank transfer instructions',$values,'textarea');
            foreach (['upi'=>'UPI','bank'=>'Bank transfer'] as $code=>$label) {
                $toggle($code.'_reference_required',$label.' reference required');
                $toggle($code.'_screenshot_required',$label.' image required');
            }
        ?>
      </fieldset>
      <div class="mod-form-grid mod-form-grid--3">
        <?php
            foreach (['card'=>'Card / POS','cheque'=>'Cheque','other'=>'Other'] as $code=>$label) {
                billing_field($code.'_instructions',$label.' instructions',$values,'textarea');
                $toggle($code.'_reference_required',$label.' reference required');
                $toggle($code.'_screenshot_required',$label.' image required');
            }
        elseif ($companyGroup==='tax'):
            $toggle('enabled','Enable an inclusive tax breakdown');
            $toggle('gst','GST registered');
            $toggle('approved','Inclusive treatment approved for eligible fares');
            $toggle('utgst','Use UTGST for supplies within the registered territory');
            $toggle('allow_exemption','Allow authorized invoice exemptions');
            billing_field('effective_from','Tax effective from (pickup date)',$values,'date');
            billing_field('effective_to','Tax effective through (pickup date)',$values,'date');
            billing_field('place','Default place of supply',$values);
            billing_field('gstin','GSTIN',$values);
            billing_field('state','Registered state',$values);
            billing_field('state_code','State code',$values);
            billing_field('sac','Service classification (SAC)',$values);
            billing_field('label','Tax label',$values);
            billing_field('rate','Inclusive tax rate (%)',$values,'number');
            billing_field('taxable_codes','Taxable charge codes (comma separated)',$values);
            billing_field('prefix','Invoice prefix',$values,'text',true);
            billing_field('year_basis','Numbering year',$values,'select',true,['calendar'=>'Calendar year','financial'=>'Financial year']);
            billing_field('financial_month','Financial year start',$values,'select',false,array_combine(range(1,12),
                array_map(static function (int $i): string {return gmdate('F',gmmktime(0,0,0,$i,1,2000));},range(1,12))));
            billing_field('terms','Invoice footer',$values,'textarea');
        elseif ($companyGroup==='identity'):
            billing_field('business_name','Brand name',$values,'text',true);
            billing_field('website_name','Website name',$values,'text',true);
            billing_field('legal_name','Legal company name',$values,'text',true);
            billing_field('billing_address','Registered billing address',$values,'textarea',true);
        else:
            $mediaChoices = in_array($companyGroup,['branding','seo'],true) ? cms_media_options($db) : [];
            foreach (cms_company_fields($companyGroup) as $key=>$label):
                if (substr($key,-3)==='_id'): ?>
                  <div class="adm-field" data-cms-media>
                    <label class="adm-label" for="asset-<?php echo e($key); ?>"><?php echo e($label); ?></label>
                    <select class="adm-input" name="<?php echo e($key); ?>" id="asset-<?php echo e($key); ?>" data-searchable="true">
                      <option value="">Use default image</option>
                      <?php foreach ($mediaChoices as $media): ?>
                        <option value="<?php echo (int)$media['id']; ?>" data-preview="<?php echo e(admin_shared_asset_url(cms_media_url($media))); ?>"
                          <?php echo (int)($values[$key] ?? 0)===(int)$media['id'] ? 'selected' : ''; ?>><?php echo e($media['original_name']); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <img class="cms-thumbnail" alt="" hidden>
                  </div>
                <?php elseif ($key==='robots'):
                    billing_field($key,$label,$values,'select',true,['index,follow'=>'Index and follow','noindex,follow'=>'Exclude from indexing',
                        'noindex,nofollow'=>'Exclude from indexing and disallow following']);
                else:
                    billing_field($key,$label,$values,$key==='email' ? 'email' : ($key==='meta_description' ? 'textarea' : 'text'));
                endif;
            endforeach;
        endif; ?>
      </div>
      <?php if ($companyGroup==='payments'): ?><p>Gateway payments are disabled. Upload a merchant QR image through Media Library to select it here.</p><?php endif; ?>
      <?php if ($canEdit): ?><div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Save Settings</button></div><?php endif; ?>
    </fieldset>
  </form>
</div>
<?php require __DIR__.'/app-footer.php'; ?>
