<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/special-trips.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='bookings';
$active_submenu='special-services';
$page_heading='Special Services';
$breadcrumbs=['Bookings',$page_heading];
$actor=(int)cab_require_admin('bookings.special-services.view')['id'];
$db=cab_pdo();
$canEdit=cab_admin_can($db,$actor,'bookings.special-services.edit');
$config=company_settings($db,'special-trips');
$extra_css=['assets/css/modules.css'];
$extra_js=['assets/js/billing.js'];
$error='';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Access denied or expired form.');}
    try {
        $enabled=[];
        foreach (special_trip_types() as $key=>$label) {
            if (($_POST['enabled_'.$key] ?? '')==='1') {$enabled[]=$key;}
        }
        $requirements=billing_text($_POST['school_requirements'] ?? null,1200,in_array('school',$enabled,true));
        company_save($db,'special-trips',['enabled'=>$enabled,'school_requirements'=>$requirements],$actor);
        header('Location: '.admin_page_url('special-services.php?saved=1'),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);$error=$failure->getMessage();
        $config=['enabled'=>$enabled,'school_requirements'=>is_string($_POST['school_requirements'] ?? null) ? $_POST['school_requirements'] : ''];
    }
}
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Special Services</h1></div>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if (isset($_GET['saved'])): ?><div class="adm-alert adm-alert--success" role="status">Service configuration saved.</div><?php endif; ?>
  <form method="post" class="adm-card" data-special-services><fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
    <?php billing_hidden(); ?>
    <div class="mod-form-grid mod-form-grid--3"><?php foreach (special_trip_types() as $key=>$label): ?>
      <label class="vc-toggle"><input type="checkbox" name="enabled_<?php echo e($key); ?>" value="1"
        <?php echo in_array($key,$config['enabled'] ?? [],true) ? 'checked' : ''; ?>>
        <span class="vc-toggle__track" aria-hidden="true"></span><span><?php echo e($label); ?></span>
      </label>
    <?php endforeach; ?></div>
    <label class="adm-field" data-school-requirements><span class="adm-label">School transport operating and safety requirements <span class="mod-req">*</span></span>
      <textarea class="mod-textarea" name="school_requirements" maxlength="1200" placeholder="Enter school transport safety and operating requirements"><?php echo e($config['school_requirements'] ?? ''); ?></textarea>
    </label>
    <?php if ($canEdit): ?><div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Save Special Services</button></div><?php endif; ?>
  </fieldset></form>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
