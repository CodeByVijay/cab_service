<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/vendors.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='vendors';
$active_submenu='vendor-master';
$page_heading='Vendor Master';
$breadcrumbs=['Vendors & Attached Vehicles',$page_heading];
$actor=(int)cab_require_admin('vendors.master.view')['id'];
$db=cab_pdo();
$canEdit=cab_admin_can($db,$actor,'vendors.master.edit');
$canBank=cab_admin_can($db,$actor,'vendors.master.bank');
$error='';$input=[];$id=null;$row=null;
try {
    $id=pricing_id($_GET['id'] ?? null);
    $row=$id ? vendor_row($db,$id) : null;
    if ($id && !$row) {http_response_code(404);exit('Vendor not found.');}
    if ($row) {
        $input=$row;
        $terms=json_decode($row['terms'] ?? '{}',true);
        foreach ($terms as $field=>$value) {
            if (in_array($field,['rate','minimum','allowance','included_km','included_hours','extra_km','extra_hour'],true)) {$value=pricing_money($value);}
            $input['commercial_'.$field]=is_array($value) ? implode(',',$value) : $value;
        }
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
        if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null)) {http_response_code(403);exit('Access denied.');}
        $input=array_filter($_POST,'is_string');
        $id=vendor_save($db,$id,$input,$actor);
        header('Location: '.admin_page_url('vendors.php?id='.$id),true,303);exit;
    }
    $search=billing_text($_GET['q'] ?? null,100);
    $list=vendor_list($db,$search,max(1,(int)($_GET['page'] ?? 1)));
} catch (DomainException $failure) {http_response_code(422);$error=$failure->getMessage();}
$extra_css=['assets/css/modules.css','assets/css/billing.css'];
$extra_js=['assets/js/modules.js','assets/js/vendor-commercials.js'];
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head">
    <h1 class="mod-head__title"><?php echo $id ? 'Edit Vendor' : (isset($_GET['add']) ? 'Add Vendor' : 'Vendor Master'); ?></h1>
    <?php if ($id || isset($_GET['add'])): ?>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('vendors.php')); ?>">Back to List</a>
    <?php elseif ($canEdit): ?>
      <a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('vendors.php?add=1')); ?>">Add Vendor</a>
    <?php endif; ?>
  </div>
  <?php if ($error): ?><p class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></p><?php endif; ?>
  <?php if (!$id && !isset($_GET['add'])): ?>
  <form method="get" class="adm-card mod-filters">
    <div class="adm-field" data-billing-field="q">
      <label class="adm-label" for="billing-q">Search</label>
      <input class="adm-input" type="search" name="q" id="billing-q" value="<?php echo e($search ?? ''); ?>" placeholder="Search by name, mobile or city">
    </div>
    <div class="mod-filters__actions">
      <button class="adm-btn adm-btn--primary">Search</button>
    </div>
  </form>
  <section class="adm-card"><div class="adm-card__body mod-stack">
    <?php if (empty($list['rows'])): ?><p>No matching vendors.</p><?php endif; ?>
    <?php foreach ($list['rows'] ?? [] as $item): ?>
      <p><a href="<?php echo e(admin_page_url('vendors.php?id='.$item['id'])); ?>"><?php echo e($item['name'].' · '.$item['mobile'].' · '.ucfirst($item['status'])); ?></a></p>
    <?php endforeach; ?>
    <?php foreach (['Previous'=>$list['page']-1,'Next'=>$list['page']+1] as $label=>$number): if ($number<1 || $number>$list['pages']) {continue;} ?>
      <a href="<?php echo e(admin_page_url('vendors.php?'.http_build_query(['q'=>$search,'page'=>$number]))); ?>"><?php echo e($label); ?></a>
    <?php endforeach; ?>
  </div></section>
  <?php else: ?>
  <form method="post" class="adm-card"><fieldset class="adm-card__body mod-stack" <?php echo $canEdit?'':'disabled'; ?>>
    <?php billing_hidden(); ?><div class="mod-form-grid mod-form-grid--3">
      <?php billing_field('name','Vendor name',$input,'text',true);
      billing_field('vendor_type','Vendor type',$input,'select',true,['individual'=>'Individual owner','operator'=>'Cab operator','fleet'=>'Fleet vendor']);
      foreach (['business_name'=>'Business name','contact_name'=>'Contact person','mobile'=>'Mobile','alternate_mobile'=>'Alternate mobile',
        'email'=>'Email','city'=>'City','state'=>'State'] as $key=>$label) {
          billing_field($key,$label,$input,$key==='email'?'email':'text',$key==='mobile');
      }
      billing_field('address','Address',$input,'textarea');
      billing_field('payment_terms','Payment terms',$input,'textarea');
      billing_field('remarks','Remarks',$input,'textarea');
      billing_field('status','Status',$input+['status'=>'active'],'select',true,['active'=>'Active','inactive'=>'Inactive']);
      if ($canBank) {
          foreach (['pan'=>'PAN','gstin'=>'GSTIN','bank_holder'=>'Account holder','bank_name'=>'Bank name','bank_account'=>'Account number',
              'bank_ifsc'=>'IFSC','upi_id'=>'UPI ID'] as $key=>$label) {billing_field($key,$label,$input);}
      } ?>
    </div>
    <?php if (cab_admin_can($db,$actor,'vendors.terms.manage')): ?>
    <div class="mod-form-section">
      <div class="mod-form-section__head">
        <h2 class="mod-form-section__title">Commercial Terms</h2>
        <p class="mod-form-section__sub">Percentage applies to the accepted base fare after its allocated discount and included tax.</p>
      </div>
      <div class="mod-form-grid mod-form-grid--3" data-vendor-commercial>
      <?php billing_field('commercial_method','Commercial arrangement',$input,'select',true,[
          'manual'=>'Manually agreed amount','fixed'=>'Fixed per trip','per-km'=>'Per kilometre','per-day'=>'Per day',
          'per-hour'=>'Per hour','percentage'=>'Percentage of eligible base fare']);
      billing_field('commercial_rate','Rate or percentage',$input);
      billing_field('commercial_day_basis','Day billing basis',$input,'select',false,['calendar'=>'Calendar days','elapsed'=>'24-hour basis']);
      foreach (['minimum'=>'Minimum payout','allowance'=>'Daily driver allowance','included_km'=>'Included kilometres',
          'included_hours'=>'Included hours','extra_km'=>'Extra kilometre rate','extra_hour'=>'Extra hour rate',
          'due_days'=>'Payment due in days','reimburse'=>'Reimbursable expense codes (comma separated)'] as $key=>$label) {
          billing_field('commercial_'.$key,$label,$input);
      } ?>
      </div>
    </div>
    <?php endif; ?>
    <?php if ($canEdit): ?>
      <div class="mod-form-actions">
        <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('vendors.php')); ?>">Cancel</a>
        <button class="adm-btn adm-btn--primary"><?php echo $id ? 'Save Changes' : 'Save Vendor'; ?></button>
      </div>
    <?php endif; ?>
  </fieldset></form>
  <?php endif; ?>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
