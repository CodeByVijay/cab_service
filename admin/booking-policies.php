<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/special-trips.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='settings';
$active_submenu='booking-policies';
$page_heading='Booking Policies';
$breadcrumbs=['Settings',$page_heading];
$staff=cab_require_admin('settings.booking-policies.view');
$actor=(int)$staff['id'];
$db=cab_pdo();
$canEdit=cab_admin_can($db,$actor,'settings.booking-policies.edit');
$settings=company_settings($db,'booking-finance');
$kind=($_GET['kind'] ?? '')==='cancellation' ? 'cancellation' : 'advance';
$rules=$settings[$kind] ?? [];
$key=pricing_text($_GET['key'] ?? null);
if ($key!=='' && !isset($rules[$key])) {http_response_code(404);exit('Policy not found.');}
$input=$rules[$key] ?? ['active'=>true];
foreach (['value','min','max','ongoing','no_show'] as $field) {
    $input[$field]=isset($input[$field]) ? pricing_money($input[$field]) : '';
}
$lines=[];
foreach ($input['slabs'] ?? [] as $slab) {
    $upper=$slab['upper']===null ? '*' : ($kind==='advance' ? pricing_money($slab['upper']) : $slab['upper']);
    $lines[]=$upper.': '.pricing_money($slab['value']).($slab['percent']?'%':'');
}
$input['slabs']=implode("\n",$lines);
$error='';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Access denied.');}
    $input=array_filter($_POST,'is_string');
    try {
        $rule=booking_policy_values($input,$kind);
        booking_policy_save($db,$kind,$key,$rule,$actor);
        header('Location: '.admin_page_url('booking-policies.php?kind='.$kind),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error=$failure->getMessage();
    }
}
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/billing.js'];
$modes=$kind==='advance' ? ['none'=>'No advance','fixed'=>'Fixed amount','percentage'=>'Percentage','distance'=>'Distance slabs',
    'full'=>'Full payment','waiver'=>'Customer waiver','later'=>'Pay later']
    : ['none'=>'Free cancellation','fixed'=>'Fixed charge','percentage'=>'Percentage','time'=>'Time before pickup slabs'];
$options=booking_admin_options($db);
$packages=booking_policy_packages($db);
if (!empty($input['package']) && !isset($packages[$input['package']])) {$packages[$input['package']]=$input['package'];}
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
  <nav class="mod-form-actions">
    <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-policies.php?kind=advance')); ?>">Advance policies</a>
    <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-policies.php?kind=cancellation')); ?>">Cancellation policies</a>
  </nav>
  <?php if ($error): ?><p class="adm-alert adm-alert--warning"><?php echo e($error); ?></p><?php endif; ?>
  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title"><?php echo $kind==='advance' ? 'Advance policies' : 'Cancellation policies'; ?></h2>
    <?php if (!$rules): ?><p>No policies configured.</p><?php endif; ?>
    <ul><?php foreach ($rules as $ruleKey=>$rule): ?><li><a class="adm-table-link" href="<?php echo e(admin_page_url('booking-policies.php?kind='.$kind.'&key='.$ruleKey)); ?>">
      <?php echo e($rule['label'].' · '.$modes[$rule['mode']].' · '.($rule['active']?'Active':'Inactive')); ?></a></li><?php endforeach; ?></ul>
  </div></section>
  <?php if ($canEdit || $key!==''): ?>
  <form class="adm-card" method="post" data-booking-policy>
    <fieldset class="adm-card__body mod-stack" <?php echo $canEdit ? '' : 'disabled'; ?>>
      <h2 class="adm-card__title"><?php echo $key!=='' ? 'Policy details' : 'Add policy'; ?></h2>
      <?php billing_hidden(); ?>
      <div class="mod-form-grid mod-form-grid--3">
      <?php
      billing_field('label','Policy name',$input,'text',true,[],'Enter policy name');
      billing_field('mode','Calculation',$input,'select',true,$modes);
      billing_field('service','Service or special service',$input,'select',false,
          [''=>'All services']+booking_modes(true)+booking_policy_special_services());
      billing_field('package','Applicable package or fare',$input,'select',false,$packages);
      billing_field('category','Vehicle category',$input,'select',false,[''=>'All categories']+array_column($options['categories'],'name','id'));
      billing_field('customer','Customer',$input,'select',false,[''=>'All customers']+array_column($options['customers'],'name','id'));
      billing_field('from','Pickup date from',$input,'date');
      billing_field('to','Pickup date through',$input,'date');
      ?>
      <div data-policy-modes="fixed percentage"><?php billing_field('value','Fixed amount or percentage',$input,'text',false,[],'Enter amount or percentage'); ?></div>
      <?php if ($kind==='advance'): ?>
      <div data-policy-modes="waiver"><?php billing_field('waiver_reason','Standing waiver reason',$input,'text',false,[],'Enter standing waiver reason'); ?></div>
      <div data-policy-modes="fixed percentage distance"><?php billing_field('min','Minimum advance',$input,'text',false,[],'Enter minimum advance'); ?></div>
      <div data-policy-modes="fixed percentage distance"><?php billing_field('max','Maximum advance',$input,'text',false,[],'Enter maximum advance'); ?></div>
      <?php billing_field('hours','Hours from acceptance (0 means before pickup)',$input,'text',false,[],'Enter hours from acceptance'); ?>
      <?php else:
          billing_field('no_show','No-show charge',$input,'text',false,[],'Enter no-show charge');
          billing_field('ongoing','Charge after trip start',$input,'text',false,[],'Enter charge after trip start');
      endif; ?>
      </div>
      <div data-policy-modes="distance time">
        <label class="adm-field"><span class="adm-label"><?php echo $kind==='advance'?'Distance limits in kilometres':'Time limits in minutes before pickup'; ?></span>
          <textarea class="mod-textarea" name="slabs" maxlength="3000" placeholder="<?php echo $kind==='advance' ? 'e.g. 50:500 (one limit:amount per line, * for final)' : 'e.g. 1440:0 (one minutes:charge per line, * for final)'; ?>"><?php echo e($input['slabs'] ?? ''); ?></textarea>
        </label>
        <p class="adm-field__hint">One inclusive upper limit and amount per line, separated by a colon. Use * for the final limit. Cancellation charges can use a % suffix.</p>
      </div>
      <label class="adm-checkbox-label"><input type="checkbox" name="active" value="1" <?php echo !empty($input['active'])?'checked':''; ?>> Active</label>
      <?php if ($canEdit): ?><div class="mod-form-actions"><button class="adm-btn adm-btn--primary">Save policy</button></div><?php endif; ?>
    </fieldset>
  </form>
  <?php endif; ?>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
