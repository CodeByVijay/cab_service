<?php

require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/expense-rules.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu = 'pricing';
$active_submenu = 'expense-responsibility';
$page_heading = 'Expense Responsibility';
$breadcrumbs = ['Pricing & Packages',$page_heading];
$actor = (int)cab_require_admin('pricing.expense-responsibility.view')['id'];
$db = cab_pdo();
$canEdit = cab_admin_can($db,$actor,'pricing.expense-responsibility.edit');
$extra_css = ['assets/css/modules.css','assets/css/billing.css'];
$extra_js = ['assets/js/modules.js','assets/js/billing.js','assets/js/expense-rules.js'];
$url = admin_page_url('fare-expenses.php');
try {
    $fareId = pricing_id($_GET['fare'] ?? null);
    $typeId = pricing_id($_GET['type'] ?? null);
} catch (DomainException $failure) {
    http_response_code(400);
    exit('Invalid fare or expense identifier.');
}
$fare = $fareId ? pricing_master($db,'fare_rules',$fareId) : null;
$types = array_column(expense_types($db),null,'id');
$type = $types[$typeId ?? 0] ?? null;
if (($fareId && !$fare) || ($typeId && !$type)) {
    http_response_code(404);
    exit('Fare or expense type not found.');
}
$rules = $fare ? array_column(package_expense_rules($db,$fareId),null,'expense_type_id') : [];
$treatments = expense_treatments();
$error = '';
$notice = $_SESSION['expense_notice'] ?? '';
unset($_SESSION['expense_notice']);
$ruleInput = $rules[$typeId ?? 0] ?? [];
$typeInput = $type ?? ['active'=>'1','treatments'=>'[]'];
$allowedTypes = [];
foreach (json_decode($typeInput['treatments'],true,512,JSON_THROW_ON_ERROR) as $key) {$allowedTypes[$key]=true;}
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    $operation = $_POST['operation'] ?? '';
    if (!$canEdit || !cab_csrf_valid($_POST['csrf'] ?? null) ||
        !in_array($operation,$fare ? ['save_rule','remove'] : ['save_type'],true)) {
        http_response_code(403);
        exit('Access denied or expired form.');
    }
    try {
        $input = array_filter($_POST,'is_string');
        if ($fare) {
            $ruleInput = $input;
            $selected = pricing_id($input['expense_type_id'] ?? null);
            if (!$selected) {throw new DomainException('Select an expense type.');}
            expense_save_rule($db,$fareId,$selected,$operation,$input,$actor);
        } else {
            $typeInput = $input;
            $allowedTypes = [];
            foreach ($treatments as $key=>$label) {$allowedTypes[$key]=isset($input['allow_'.$key]);}
            expense_save_type($db,$typeId,$input,$actor);
        }
        $_SESSION['expense_notice'] = 'Expense settings saved.';
        header('Location: '.$url.($fare ? '?fare='.$fareId : ''),true,303);
        exit;
    } catch (DomainException $failure) {
        http_response_code(422);
        $error = $failure->getMessage();
    } catch (PDOException $failure) {
        if ((int)($failure->errorInfo[1] ?? 0)!==1062) {cab_auth_unavailable();}
        http_response_code(409);
        $error = 'This expense code is already in use.';
    }
}
require __DIR__.'/includes/app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1></div>
  <?php if ($error): ?><div class="adm-alert adm-alert--warning" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?> <button type="button" data-billing-dismiss aria-label="Dismiss">×</button></div><?php endif; ?>
  <form method="get" class="adm-card mod-filters">
    <?php $fares = [''=>'Expense type catalogue']+array_column(expense_fares($db),'label','id');
    billing_field('fare','Fare package',['fare'=>$fareId],'select',false,$fares); ?>
    <div class="mod-filters__actions">
      <button class="adm-btn adm-btn--primary">Open</button>
      <?php if ($fare): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e($url); ?>">Expense Types</a><?php endif; ?>
    </div>
  </form>
  <p>Changes apply to new estimates. Existing bookings retain their agreed expense responsibilities.</p>
  <?php if ($fare): ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title"><?php echo e($fare['name']); ?></h2>
      <?php if (!$rules): ?><p>No supplemental expense responsibilities have been configured for this fare.</p><?php endif; ?>
      <?php foreach ($rules as $rule): ?>
        <div class="mod-form-actions">
          <span><?php echo e($rule['name'].' · '.$treatments[$rule['treatment']].($rule['amount']!==null ? ' · '.$site['currency_code'].' '.$rule['amount'] : '')); ?></span>
          <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($url.'?fare='.$fareId.'&type='.$rule['expense_type_id']); ?>">Edit</a><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if ($canEdit && $type && isset($rules[$typeId])): ?>
        <details><summary>Remove this rule</summary><form method="post" data-billing-transaction>
          <?php billing_hidden(); ?>
          <input type="hidden" name="operation" value="remove">
          <input type="hidden" name="expense_type_id" value="<?php echo (int)$typeId; ?>">
          <button class="adm-btn adm-btn--ghost">Confirm Removal</button>
        </form></details>
      <?php endif; ?>
    </div></section>
    <?php if ($canEdit): ?>
      <form method="post" class="adm-card" data-expense-rule data-billing-transaction><div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <input type="hidden" name="operation" value="save_rule">
        <div class="mod-form-grid mod-form-grid--3">
          <label class="adm-field"><span class="adm-label">Expense type *</span>
            <select class="adm-input" name="expense_type_id" data-searchable="true" required>
              <option value="">Select an expense type</option>
              <?php foreach ($types as $item): if (!$item['active']) {continue;} ?>
                <option value="<?php echo (int)$item['id']; ?>" data-treatments="<?php echo e($item['treatments']); ?>"
                  <?php echo (int)($ruleInput['expense_type_id'] ?? $typeId)===(int)$item['id'] ? 'selected' : ''; ?>><?php echo e($item['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php billing_field('treatment','Responsibility',$ruleInput,'select',true,[''=>'Choose responsibility']+$treatments);
          billing_field('amount','Fixed charge in '.$site['currency_code'],$ruleInput,'number');
          billing_field('remarks','Remarks',$ruleInput,'textarea'); ?>
        </div>
        <div><button class="adm-btn adm-btn--primary">Save Expense Rule</button></div>
      </div></form>
    <?php endif; ?>
  <?php else: ?>
    <section class="adm-card"><div class="adm-card__body mod-stack">
      <h2 class="adm-card__title">Expense Types</h2>
      <?php foreach ($types as $item): ?>
        <div class="mod-form-actions">
          <span><?php echo e($item['name'].' · '.($item['active'] ? 'Active' : 'Inactive')); ?></span>
          <?php if ($canEdit): ?><a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e($url.'?type='.$item['id']); ?>">Edit</a><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div></section>
    <?php if ($canEdit): ?>
      <form method="post" class="adm-card" data-billing-transaction><div class="adm-card__body mod-stack">
        <?php billing_hidden(); ?>
        <input type="hidden" name="operation" value="save_type">
        <h2 class="adm-card__title"><?php echo $type ? 'Edit Expense Type' : 'Create Expense Type'; ?></h2>
        <div class="mod-form-grid mod-form-grid--3">
          <?php billing_field('name','Name',$typeInput,'text',true);
          if (!$type) {billing_field('code','Stable expense code',$typeInput,'text',true);} ?>
          <label class="vc-toggle"><input type="checkbox" name="active" value="1" <?php echo !empty($typeInput['active']) ? 'checked' : ''; ?>>
            <span class="vc-toggle__track" aria-hidden="true"></span><span>Active</span>
          </label>
        </div>
        <fieldset><legend class="adm-label">Allowed treatments</legend><div class="vc-radio-group">
          <?php foreach ($treatments as $key=>$label): ?>
            <label class="vc-radio-pill"><input type="checkbox" name="allow_<?php echo e($key); ?>" value="1" <?php echo !empty($allowedTypes[$key]) ? 'checked' : ''; ?>>
              <?php echo e($label); ?>
            </label>
          <?php endforeach; ?>
        </div></fieldset>
        <div><button class="adm-btn adm-btn--primary">Save Expense Type</button></div>
      </div></form>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
