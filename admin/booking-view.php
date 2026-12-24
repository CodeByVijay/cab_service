<?php
require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/masters.php';
require_once __DIR__.'/../app/bookings.php';
require_once __DIR__.'/../app/data/corporate.php';
require_once __DIR__.'/../app/data/trips.php';
require_once __DIR__.'/../app/data/billing-lists.php';
require_once __DIR__.'/includes/billing-fields.php';

$active_menu='bookings';
$active_submenu='all-bookings';
$staff=cab_require_admin('bookings.all-bookings.view');
$actor=(int)$staff['id'];
$db=cab_pdo();
try {
    $id=pricing_id($_GET['id'] ?? null);
} catch (DomainException $failure) {
    $id=null;
}
$record=$id ? booking_detail($db,$id) : null;
if (!$record) {
    http_response_code(404);
    $page_heading='Record Not Found';
    $breadcrumbs=['Bookings','Record Not Found'];
    $extra_css=['assets/css/modules.css'];
    require __DIR__.'/includes/app-header.php';
    ?><div class="mod-stack"><div class="mod-head"><h1 class="mod-head__title">Record Not Found</h1><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('bookings.php')); ?>">Back to list</a></div><section class="adm-card"><div class="adm-card__body"><p>The requested booking record does not exist or the identifier is invalid.</p></div></section></div><?php
    require __DIR__.'/includes/app-footer.php';
    exit;
}
$permissions=[
    'confirm'=>'bookings.all-bookings.confirm','confirm-group'=>'bookings.all-bookings.confirm','cancel'=>'bookings.all-bookings.cancel','edit'=>'bookings.all-bookings.edit',
    'reprice'=>'bookings.all-bookings.reprice','reschedule'=>'bookings.all-bookings.reschedule',
    'assign'=>'drivers.trip-assignments.assign','reassign'=>'drivers.trip-assignments.reassign','release'=>'drivers.trip-assignments.release',
    'replace'=>'bookings.ongoing-trips.replace','extend'=>'bookings.ongoing-trips.extend','delay'=>'bookings.upcoming-trips.delay',
    'customer-cancel'=>'bookings.all-bookings.cancel','no-show'=>'bookings.all-bookings.cancel',
    'decline-cancellation'=>'bookings.all-bookings.cancel','waive-advance'=>'bookings.all-bookings.waive-advance',
    'review-late'=>'bookings.all-bookings.waive-advance','corporate-details'=>'bookings.all-bookings.edit',
    'start'=>'bookings.upcoming-trips.start','complete'=>'bookings.ongoing-trips.complete','actuals'=>'bookings.ongoing-trips.adjust-actuals',
    'regenerate-link'=>'bookings.all-bookings.edit','revoke-link'=>'bookings.all-bookings.edit','retry-auto-invoice'=>'payments.invoices.issue'
];
$can=[];
foreach ($permissions as $key=>$permission) {$can[$key]=cab_admin_can($db,$actor,$permission);}
if ($record['status']==='new' && cab_admin_can($db,$actor,'bookings.new-requests.confirm')) {$can['confirm']=true;}
$error='';
$notice=$_SESSION['booking_notice'] ?? '';
unset($_SESSION['booking_notice']);
$submitted=[];
$revision=null;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    try {
        foreach (['operation','reason','internal_remarks','pickup_address','drop_address','starts_at','ends_at','started_at','ended_at',
            'replacement_km','replacement_odometer','free_upgrade','odometer_start','odometer_end','actual_km','waiting_minutes','toll','parking','manual_charge','manual_reason','remarks','vehicle_id',
            'credit_exception_reason','driver_id','vendor_amount','waive_cancellation','revision_fingerprint','reschedule_at','reschedule_return'] as $field) {
            $submitted[$field]=pricing_text($_POST[$field] ?? null);
        }
        $operation=$submitted['operation'];
        if (!isset($can[$operation]) || !$can[$operation] || $operation==='actuals' || ($operation==='reschedule' && !$can['reprice'])) {
            http_response_code(403);exit('Access denied.');
        }
        if (!cab_csrf_valid($_POST['csrf'] ?? null)) {
            http_response_code(403);throw new DomainException('The form expired. Reload it and try again.');
        }
        if (in_array($operation,['reprice','reschedule'],true)) {
            throw new DomainException('Create a revised quotation and obtain customer acceptance for changes to price or schedule.');
        }
        if ($operation==='corporate-details') {
            corporate_booking_save($db,$id,$_POST,$actor);
        } elseif ($operation==='regenerate-link') {
            $newToken = booking_direct_link_regenerate($db,$id,$actor);
            $_SESSION['tracking_link_once'][$id] = $newToken;
            $_SESSION['booking_notice']='A new secure direct tracking link was generated. Copy it now; it will not be shown again.';
            header('Location: '.admin_page_url('booking-view.php?id='.$id),true,303);exit;
        } elseif ($operation==='revoke-link') {
            booking_direct_link_revoke($db,$id,$actor);
            unset($_SESSION['tracking_link_once'][$id]);
            $_SESSION['booking_notice']='The direct tracking link has been revoked.';
            header('Location: '.admin_page_url('booking-view.php?id='.$id),true,303);exit;
        } elseif ($operation==='retry-auto-invoice') {
            require_once __DIR__.'/../app/data/invoices.php';
            $autoResult = invoice_auto_issue($db,$id,$actor);
            if ($autoResult['status']==='issued') {
                $_SESSION['booking_notice']='Final invoice issued successfully.';
            } elseif ($autoResult['status']==='skipped') {
                $_SESSION['booking_notice']=$autoResult['error'] ?? 'Automatic invoice skipped.';
            } else {
                throw new DomainException($autoResult['error'] ?? 'Automatic invoice retry failed.');
            }
            header('Location: '.admin_page_url('booking-view.php?id='.$id),true,303);exit;
        } elseif ($operation==='confirm-group') {
            trip_group_confirm($db,(string)($record['group_code'] ?? ''),$actor,$submitted);
        } else {
            trip_manage($db,$id,$operation,$submitted,$actor,$can['actuals']);
        }
        if (!$revision) {
            $_SESSION['booking_notice']='Booking updated.';
            header('Location: '.admin_page_url('booking-view.php?id='.$id),true,303);exit;
        }
    } catch (DomainException $failure) {
        if (http_response_code()<400) {http_response_code(422);}
        $error=$failure->getMessage();
    } catch (PDOException $failure) {
        if (in_array((int)($failure->errorInfo[1] ?? 0),[1062,1205,1213],true)) {
            http_response_code(409);$error='Another update affected this booking or assignment. Reload and try again.';
        } else {cab_auth_unavailable();}
    } catch (Throwable $failure) {cab_auth_unavailable();}
}

$assignment=trip_active($db,$id);
$actual=trip_actual_record($db,$id);
$snapshot=booking_snapshot_latest($db,$id);
$financial = cab_admin_can($db,$actor,'payments.payment-transactions.view') && company_settings_available($db) ? billing_summary($db,$record,$snapshot,$actual) : null;
$estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
$advance=(cab_admin_can($db,$actor,'bookings.all-bookings.advance-view') || $financial || $can['confirm'] || $can['waive-advance'])
    ? booking_advance_state($db,$record,$financial,$snapshot) : null;
$cancellationRequest=json_decode($record['cancellation_request'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
$cancellation=json_decode($record['cancellation_finance'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
$options=$record['status']==='confirmed'?trip_operational_options($db,$record):['vehicles'=>[],'drivers'=>[]];
$statusNames=['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];
$page_heading='Booking Details';
$breadcrumbs=['Bookings',$record['reference']];
$extra_css=['assets/css/modules.css'];
$extra_js=['assets/js/corporate-billing.js'];
require __DIR__.'/includes/app-header.php';

function trip_input(string $name,string $label,string $type,array $submitted,string $default=''): void
{
    $ph = '';
    if (!in_array($type, ['date', 'time', 'datetime-local', 'file', 'hidden', 'checkbox', 'radio'], true)) {
        $map = [
            'replacement_km' => 'Enter outgoing segment distance in km',
            'replacement_odometer' => 'Enter incoming odometer reading',
            'vendor_amount' => 'Enter agreed vendor amount',
            'reason' => 'Enter reason or remarks',
            'credit_exception_reason' => 'Enter credit exception justification',
            'internal_remarks' => 'Enter internal remarks',
            'odometer_start' => 'Enter starting odometer reading',
            'odometer_end' => 'Enter ending odometer reading',
            'actual_km' => 'Enter actual trip distance in km',
            'waiting_minutes' => 'Enter waiting minutes',
            'toll' => 'Enter actual toll charges',
            'parking' => 'Enter actual parking charges',
            'manual_charge' => 'Enter additional charge amount',
            'manual_reason' => 'Enter adjustment reason',
            'remarks' => 'Enter completion remarks',
        ];
        $ph = $map[$name] ?? 'Enter ' . strtolower($label);
    }
    ?><label class="adm-field"><span class="adm-label"><?php echo e($label); ?></span><input class="adm-input" name="<?php echo e($name); ?>" type="<?php echo e($type); ?>" value="<?php echo e($submitted[$name]??$default); ?>" <?php echo $ph !== '' ? 'placeholder="'.e($ph).'"' : ''; ?> <?php echo $type==='number'?'min="0" step="0.01"':''; ?>></label><?php
}
$formSubmitted = static function (array $ops) use ($submitted): array {
    return in_array($submitted['operation'] ?? '', $ops, true) ? $submitted : [];
};
?>
<div class="mod-stack">
  <div class="mod-head"><div><h1 class="mod-head__title"><?php echo e($record['reference']); ?></h1><p class="mod-head__sub"><?php echo e($statusNames[$record['status']]); ?></p></div><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('bookings.php')); ?>">Back to bookings</a></div>
  <?php if ($error): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="adm-alert adm-alert--success" role="status"><?php echo e($notice); ?></div><?php endif; ?>
  <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Passenger &amp; Trip</h2></div><div class="adm-card__body mod-stack">
    <dl class="mod-record-card__grid"><?php foreach (['Passenger'=>$record['customer_name'],'Mobile'=>$record['customer_mobile'],'Email'=>$record['customer_email'],
      'Service'=>booking_modes(true)[$record['service']],'Pickup time'=>crm_local($record['starts_at']),'Pickup'=>$record['pickup_address'],
      'Drop'=>$record['drop_address'],'Passengers'=>$record['passengers'],'Bags'=>$record['luggage'],'Flight'=>$record['flight'],
      'Requirements'=>$record['requirements'],'Internal remarks'=>$record['internal_remarks']] as $label=>$value): ?><div><dt><?php echo e($label); ?></dt><dd><?php echo e((string)($value ?: '—')); ?></dd></div><?php endforeach; ?></dl>
    <h3 class="adm-label">Agreed estimate · <?php echo e($estimate['currency'].' '.$estimate['payable']); ?></h3>
    <?php if (!empty($estimate['quotation'])):
        $agreed=$estimate['quotation']; ?>
      <div class="adm-alert">
        <?php echo e($agreed['reference'].' · Agreed advance '.$estimate['currency'].' '.$agreed['advance']); ?>
        <?php if (cab_admin_can($db,$actor,'bookings.quotations.view')): ?>
          <a class="adm-btn adm-btn--soft adm-btn--sm" href="<?php echo e(admin_page_url('quotations.php?id='.$agreed['id'])); ?>">Agreed Quotation</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php include __DIR__.'/../includes/booking-estimate.php'; ?>
    <?php if ($actual && $actual['final_payable']!==null): ?>
      <h3 class="adm-label">Actual trip charges</h3>
      <dl class="mod-record-card__grid">
        <?php foreach (json_decode($actual['final_breakdown'],true,512,JSON_THROW_ON_ERROR) as $code=>$amount): ?>
          <?php if ($amount==='0.00') {continue;} ?>
          <div><dt><?php echo e(ucfirst(str_replace('-',' ',$code))); ?></dt><dd><?php echo e($estimate['currency'].' '.$amount); ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php if ($actual['manual_reason']): ?><p>Adjustment reason: <?php echo e($actual['manual_reason']); ?></p><?php endif; ?>
      <p class="adm-alert adm-alert--success">Final payable: <?php echo e($estimate['currency'].' '.$actual['final_payable']); ?>.</p>
    <?php endif; ?>
  </div></section>

  <?php if ($corporate=corporate_booking_profile($db,$record)):
    $corporateInput=json_decode($record['corporate_details'],true) ?: [];
    if ($error && ($submitted['operation'] ?? '')==='corporate-details') {$corporateInput=array_filter($_POST,'is_string')+$corporateInput;}
    $corporateInput['corporate_contact_id']=$corporateInput['authorized_contact']['id'] ?? '';
    $corporateInput['payment_arrangement']=$record['payment_arrangement'];$corporateInput['corporate_advance']=$record['corporate_advance']; ?>
  <section class="adm-card"><div class="adm-card__body mod-stack"><h2 class="adm-card__title">Corporate Billing · <?php echo e($corporate['company_legal_name'] ?: $corporate['name']); ?></h2>
  <p><?php echo e($record['payment_arrangement'].' · '.($corporate['billing_address'] ?? '').' · '.($corporate['gstin'] ?? '')); ?></p>
  <?php if ($record['status']==='new' && $can['corporate-details']): ?><form method="post" class="mod-stack"><?php billing_hidden(); ?>
  <?php $corporateContacts=corporate_contacts($db,(int)$record['customer_id']);$corporateFixed=true;require __DIR__.'/includes/corporate-booking-fields.php'; ?>
  <div><button class="adm-btn adm-btn--soft" name="operation" value="corporate-details">Save Corporate Billing Details</button></div></form>
  <?php else: ?><dl class="mod-record-card__grid"><?php foreach (corporate_booking_fields() as $key=>$label): if (!empty($corporateInput[$key])): ?><div><dt><?php echo e($label); ?></dt><dd><?php echo e($corporateInput[$key]); ?></dd></div><?php endif; endforeach; ?></dl><?php endif; ?>
  </div></section><?php endif; ?>
  <?php if (in_array($record['status'],['new','confirmed'],true)
      && cab_admin_can($db,$actor,'bookings.quotations.view') && cab_admin_can($db,$actor,'bookings.quotations.create')): ?>
    <div><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('quotations.php?action=add&booking='.$id)); ?>">Create Quotation</a></div>
  <?php endif; ?>
  <?php if (!empty($record['group_code'])): ?><section class="adm-card"><div class="adm-card__body">
    <h2 class="adm-card__title">Linked Trips</h2>
    <ul><?php foreach (booking_group_rows($db,$record['group_code']) as $linked): ?>
      <li><a href="<?php echo e(admin_page_url('booking-view.php?id='.$linked['id'])); ?>"><?php echo e($linked['reference'].' · '.crm_local($linked['starts_at']).' · '.$statusNames[$linked['status']]); ?></a></li>
    <?php endforeach; ?></ul>
  </div></section><?php endif; ?>
  <?php if (cab_admin_can($db,$actor,'bookings.trip-expenses.view')): ?>
    <div><a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('trip-expenses.php?booking='.$id)); ?>">Trip Expenses</a></div>
  <?php endif; ?>
  <?php if ($assignment && in_array($record['status'],['confirmed','ongoing'],true)): ?>
    <?php foreach (['replace'=>'Replace assigned resources','extend'=>'Extend dispatch window','delay'=>'Record pickup delay'] as $operation=>$label):
        if (!$can[$operation] || $operation==='delay' && $record['status']!=='confirmed') {continue;}
        $values=$formSubmitted([$operation]); ?>
      <details class="adm-card"><summary class="adm-card__body"><?php echo e($label); ?></summary>
        <form method="post" class="adm-card__body mod-stack">
          <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
          <div class="mod-form-grid mod-form-grid--3">
            <?php if ($operation==='replace'):
                $upgrade=cab_admin_can($db,$actor,'bookings.ongoing-trips.upgrade');
                $choices=trip_operational_options($db,$record,$upgrade);
                foreach (['vehicle_id'=>['Vehicle','vehicles'],'driver_id'=>['Driver','drivers']] as $field=>[$title,$key]):
                    if ($field==='vehicle_id' && $record['service']==='driver-only') {continue;} ?>
                  <label class="adm-field"><span class="adm-label"><?php echo e($title); ?></span>
                    <select class="adm-input" name="<?php echo e($field); ?>" required>
                      <?php foreach ($choices[$key] as $choice): ?><option value="<?php echo (int)$choice['id']; ?>"
                        <?php echo (int)($values[$field] ?? $assignment[$field])===(int)$choice['id'] ? 'selected' : ''; ?>><?php echo e($choice['label']); ?></option><?php endforeach; ?>
                    </select>
                  </label>
                <?php endforeach;
                if ($upgrade && $record['service']!=='driver-only'): ?>
                  <label class="vc-toggle"><input type="checkbox" name="free_upgrade" value="1"><span class="vc-toggle__track"></span> Free vehicle upgrade</label>
                <?php endif;
                if ($record['status']==='ongoing' && $record['service']!=='driver-only'):
                  trip_input('replacement_km','Outgoing vehicle segment distance (km)','number',$values);
                  trip_input('replacement_odometer','Incoming vehicle odometer','number',$values);
                endif;
              elseif ($operation==='delay'):
                trip_input('starts_at','Revised dispatch pickup','datetime-local',$values,crm_local($assignment['starts_at'],'Y-m-d\TH:i'));
              endif;
              if (cab_admin_can($db,$actor,'vendors.terms.manage')) {
                  trip_input('vendor_amount','Manually agreed vendor amount (manual terms only)','number',$values);
              }
              trip_input('ends_at','Scheduled end','datetime-local',$values,crm_local($assignment['ends_at'],'Y-m-d\TH:i'));
              trip_input('reason','Required reason','text',$values);
            ?>
          </div>
          <div><button class="adm-btn adm-btn--primary" name="operation" value="<?php echo e($operation); ?>">Confirm Dispatch Change</button></div>
        </form>
      </details>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php if ($financial):
      $amounts = ['Agreed estimate'=>$financial['estimated'],'Final payable'=>$financial['final'],
         'Successful payments'=>$financial['received'],'Verified toward required advance'=>$advance['verified'] ?? 0,
         'Refunded'=>$financial['refunded'],'Net received'=>$financial['net'],
         ($record['status']==='cancelled' ? 'Outstanding' : ($financial['final']===null ? 'Estimated outstanding' : 'Final outstanding'))=>$financial['outstanding'],
         'Excess received'=>$financial['excess']];
      ?>
      <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Payments &amp; Billing</h2></div>
        <div class="adm-card__body mod-stack">
          <?php billing_status($financial['status']); ?>
          <dl class="mod-record-card__grid"><?php foreach ($amounts as $label=>$amount): if ($amount===null) {continue;} ?>
            <div><dt><?php echo e($label); ?></dt><dd><?php echo e(billing_amount($amount,$financial['currency'])); ?></dd></div>
          <?php endforeach; ?></dl>
          <div class="mod-form-actions">
            <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('payments.php?booking='.$id)); ?>">Payment History</a>
            <?php if (cab_admin_can($db,$actor,'payments.payment-transactions.record') &&
                ($financial['outstanding'] || cab_admin_can($db,$actor,'payments.payment-transactions.excess'))): ?>
              <a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('payments.php?action=add&booking='.$id)); ?>">Record Payment</a>
            <?php endif; ?>
            <?php if ($financial['invoice_id'] && cab_admin_can($db,$actor,'payments.invoices.view')): ?>
              <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('invoice-view.php?id='.$financial['invoice_id'])); ?>">View Invoice</a>
            <?php elseif ($record['status']==='completed' && cab_admin_can($db,$actor,'payments.invoices.view') && cab_admin_can($db,$actor,'payments.invoices.issue')): ?>
              <a class="adm-btn adm-btn--soft" href="<?php echo e(admin_page_url('invoices.php?action=add&booking='.$id)); ?>">Issue Invoice</a>
              <?php if (($record['auto_invoice_status'] ?? '')==='failed'): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
                  <button type="submit" class="adm-btn adm-btn--primary" name="operation" value="retry-auto-invoice">Retry Auto Invoice</button>
                </form>
              <?php endif; ?>
            <?php else: ?><span><?php echo $financial['invoice_id'] ? 'Invoice issued' : 'Invoice pending'; ?></span><?php endif; ?>
          </div>
          <?php if (empty($financial['invoice_id']) && !empty($record['auto_invoice_status']) && $record['auto_invoice_status']!=='issued'): ?>
            <p class="adm-alert <?php echo $record['auto_invoice_status']==='failed' ? 'adm-alert--danger' : ''; ?>">
              <strong>Auto-invoice <?php echo e($record['auto_invoice_status']); ?>:</strong>
              <?php echo e($record['auto_invoice_error'] ?? 'See booking billing actions.'); ?>
              <?php if (!empty($record['auto_invoice_attempted_at'])): ?> (<?php echo e(crm_local($record['auto_invoice_attempted_at'])); ?>)<?php endif; ?>
            </p>
          <?php endif; ?>
        </div>
      </section>
  <?php endif; ?>

  <?php if ($can['edit']):
      $trackingLinkState = booking_direct_link_status($db,$id);
      $onceToken = $_SESSION['tracking_link_once'][$id] ?? null;
      unset($_SESSION['tracking_link_once'][$id]);
      $onceUrl = $onceToken ? booking_tracking_url($onceToken) : null;
  ?>
  <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Secure Tracking Link</h2></div>
    <div class="adm-card__body mod-stack">
      <p>Status: <strong><?php echo e(ucfirst($trackingLinkState['state'])); ?></strong>
        <?php if (!empty($trackingLinkState['expires_at'])): ?> · Expires <?php echo e(crm_local($trackingLinkState['expires_at'])); ?><?php endif; ?>
        <?php if (!empty($trackingLinkState['revoked_at'])): ?> · Revoked <?php echo e(crm_local($trackingLinkState['revoked_at'])); ?><?php endif; ?>
      </p>
      <?php if ($onceUrl): ?>
        <div class="adm-alert adm-alert--success">
          <p><strong>Generated Link (shown once — copy now):</strong></p>
          <input type="text" class="adm-input" value="<?php echo e($onceUrl); ?>" readonly>
        </div>
      <?php endif; ?>
      <form method="post" class="mod-form-actions">
        <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <button type="submit" class="adm-btn adm-btn--soft" name="operation" value="regenerate-link"><?php echo $trackingLinkState['state']==='active' ? 'Regenerate Link' : 'Generate Link'; ?></button>
        <?php if ($trackingLinkState['state']==='active'): ?>
          <button type="submit" class="adm-btn adm-btn--ghost" name="operation" value="revoke-link">Revoke Link</button>
        <?php endif; ?>
      </form>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($advance): ?>
  <section class="adm-card"><div class="adm-card__body mod-stack">
    <h2 class="adm-card__title">Advance and cancellation</h2>
    <p><?php echo e($advance['status'].' · Required '.billing_amount($advance['required'],$snapshot['currency'])
      .' · Remaining '.billing_amount($advance['remaining'],$snapshot['currency'])); ?></p>
    <?php if (!empty($advance['deadline'])): ?><p>Advance deadline <?php echo e(crm_local($advance['deadline'])); ?></p><?php endif; ?>
    <?php if ($advance['override']): ?><p><?php echo e($advance['override']['reason'].' · Administrator '.$advance['override']['actor'].' · '.crm_local($advance['override']['at'])); ?></p><?php endif; ?>
    <p><?php echo e(booking_policy_terms($estimate['financial_terms']['cancellation'] ?? null,$snapshot['currency'])); ?></p>
    <?php if ($cancellation): ?><p><?php echo e('Cancellation charge '.billing_amount($cancellation['fee'],$snapshot['currency'])
        .' · '.$cancellation['reason']); ?></p><?php endif; ?>
    <?php if (cab_admin_can($db,$actor,'payments.payment-proofs.view')): ?>
      <a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('payment-proofs.php?booking='.$id)); ?>">Payment Proofs</a>
    <?php endif; ?>
  </div></section>
  <?php endif; ?>
  <?php if ($record['status']==='new' && $advance && $advance['required'] && $can['waive-advance']): ?>
    <form method="post" class="adm-card"><div class="adm-card__body mod-stack">
      <?php billing_hidden(); trip_input('reason','Waiver reason','text',$formSubmitted(['waive-advance'])); ?>
      <button class="adm-btn adm-btn--ghost" name="operation" value="waive-advance">Waive Advance</button>
    </div></form>
    <?php if ($advance['expired']): $lateOptions=trip_operational_options($db,$record); ?>
      <form method="post" class="adm-card"><div class="adm-card__body mod-stack">
        <h2 class="adm-card__title">Review late advance and availability</h2>
        <?php billing_hidden(); trip_input('reason','Review reason','text',$formSubmitted(['review-late']));
        if ($record['service']!=='driver-only') {
            billing_field('vehicle_id','Available vehicle',[],'select',true,[''=>'Select a vehicle']+array_column($lateOptions['vehicles'],'label','id'));
        }
        billing_field('driver_id','Available driver',[],'select',true,[''=>'Select a driver']+array_column($lateOptions['drivers'],'label','id'));
        trip_input('ends_at','Scheduled end','datetime-local',[],!empty($record['quoted_end_at']) ? crm_local($record['quoted_end_at'],'Y-m-d\TH:i') : ''); ?>
        <button class="adm-btn adm-btn--ghost" name="operation" value="review-late">Record Review</button>
      </div></form>
    <?php endif; ?>
  <?php endif; ?>

  <?php if (($can['confirm'] || $can['confirm-group']) && $record['status']==='new' || $can['cancel'] && in_array($record['status'],['new','confirmed','ongoing'],true)): ?>
  <form method="post" class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Booking Status</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <?php if (($cancellationRequest['status'] ?? '')==='pending'): ?>
      <p><?php echo e('Customer cancellation request · '.crm_local($cancellationRequest['at']).' · '.$cancellationRequest['reason']); ?></p>
    <?php endif; ?>
    <?php if (!empty($record['corporate_snapshot']) && cab_admin_can($db,$actor,'payments.corporate-billing.exception')) {trip_input('credit_exception_reason','Credit exception reason (required for a limit or facility exception)','text',$submitted);} ?>
    <?php trip_input('reason','Remarks, cancellation decision or waiver reason','text',$formSubmitted(['confirm','cancel','customer-cancel','no-show','decline-cancellation'])); ?>
    <div class="mod-form-actions">
    <?php if ($can['confirm'] && $record['status']==='new' && empty($record['group_code'])): ?><button class="adm-btn adm-btn--primary" name="operation" value="confirm">Confirm Booking</button><?php endif; ?>
    <?php if ($can['confirm-group'] && $record['status']==='new' && !empty($record['group_code'])): ?><button class="adm-btn adm-btn--primary" name="operation" value="confirm-group">Confirm All Linked Trips</button><?php endif; ?>
    <?php if ($can['cancel'] && in_array($record['status'],['new','confirmed','ongoing'],true)): ?><details><summary class="adm-btn adm-btn--ghost">Cancel booking</summary><button class="adm-btn adm-btn--ghost" name="operation" value="cancel">Operator cancellation</button>
      <button class="adm-btn adm-btn--ghost" name="operation" value="customer-cancel">Customer cancellation</button>
      <?php if (($cancellationRequest['status'] ?? '')==='pending'): ?>
        <button class="adm-btn adm-btn--ghost" name="operation" value="decline-cancellation">Decline Cancellation Request</button>
      <?php endif; ?>
      <?php if (cab_admin_can($db,$actor,'bookings.all-bookings.waive-cancellation')): ?>
        <label class="adm-checkbox-label"><input type="checkbox" name="waive_cancellation" value="1"> Waive charge with the reason above</label>
      <?php endif; ?>
      <?php if ($record['status']!=='ongoing' && $record['starts_at']<=gmdate('Y-m-d H:i:s')): ?>
        <button class="adm-btn adm-btn--ghost" name="operation" value="no-show">Record no-show</button>
      <?php endif; ?></details><?php endif; ?>
    </div>
  </div></form><?php endif; ?>

  <?php if ($can['edit'] && in_array($record['status'],['new','confirmed'],true)): ?>
  <form method="post" class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Internal Remarks</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><div class="mod-form-grid">
    <input type="hidden" name="pickup_address" value="<?php echo e($record['pickup_address']); ?>">
    <input type="hidden" name="drop_address" value="<?php echo e($record['drop_address']); ?>">
    <?php trip_input('internal_remarks','Internal remarks','text',$formSubmitted(['edit']),(string)($record['internal_remarks'] ?? '')); ?>
    </div><div><button name="operation" value="edit" class="adm-btn adm-btn--primary">Save Details</button></div>
  </div></form><?php endif; ?>

  <?php if ($record['status']==='confirmed' && ($assignment?$can['reassign']:$can['assign'])): ?>
      <form method="post" class="mod-stack"><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <div class="mod-form-grid">
          <?php if ($record['service']!=='driver-only'): ?><label class="adm-field"><span class="adm-label">Eligible category vehicles</span><select class="adm-input" name="vehicle_id" required><option value="">Select</option><?php foreach ($options['vehicles'] as $option): ?><option value="<?php echo (int)$option['id']; ?>" <?php echo (string)($formSubmitted(['assign','reassign'])['vehicle_id']??($assignment['vehicle_id']??''))===(string)$option['id']?'selected':''; ?>><?php echo e($option['label']); ?></option><?php endforeach; ?></select></label><?php endif; ?>
          <label class="adm-field"><span class="adm-label">Available driver</span><select class="adm-input" name="driver_id" required><option value="">Select</option><?php foreach ($options['drivers'] as $option): ?><option value="<?php echo (int)$option['id']; ?>" <?php echo (string)($formSubmitted(['assign','reassign'])['driver_id']??($assignment['driver_id']??''))===(string)$option['id']?'selected':''; ?>><?php echo e($option['label']); ?></option><?php endforeach; ?></select></label>
          <?php trip_input('starts_at','Scheduled start','datetime-local',$formSubmitted(['assign','reassign']),crm_local($record['starts_at'],'Y-m-d\TH:i')); ?>
          <?php trip_input('ends_at','Explicit scheduled end','datetime-local',$formSubmitted(['assign','reassign']),($assignment['ends_at']??$record['quoted_end_at'])?crm_local($assignment['ends_at']??$record['quoted_end_at'],'Y-m-d\TH:i'):''); ?>
          <?php if (cab_admin_can($db,$actor,'vendors.terms.manage')) {
              trip_input('vendor_amount','Manually agreed vendor amount (manual terms only)','number',$formSubmitted(['assign','reassign']));
          } ?>
          <?php trip_input('reason','Assignment remarks','text',$formSubmitted(['assign','reassign'])); ?>
        </div><div><button class="adm-btn adm-btn--primary" name="operation" value="<?php echo $assignment?'reassign':'assign'; ?>"><?php echo $assignment?'Reassign':'Reserve Vehicle and Driver'; ?></button></div>
      </form>
    <?php endif; ?>
    <?php if ($assignment && $record['status']==='confirmed' && ($can['release'] || $can['start'])): ?>
      <form method="post" class="mod-stack"><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><div class="mod-form-grid">
        <?php if ($can['start']): trip_input('started_at','Actual start','datetime-local',$formSubmitted(['start']),crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')); trip_input('odometer_start','Starting odometer','number',$formSubmitted(['start'])); endif; ?>
        <?php if ($can['release']): trip_input('reason','Release reason','text',$formSubmitted(['release'])); endif; ?>
        </div><div class="mod-form-actions"><?php if ($can['start']): ?><button class="adm-btn adm-btn--primary" name="operation" value="start">Start Trip</button><?php endif; ?>
        <?php if ($can['release']): ?><button class="adm-btn adm-btn--ghost" name="operation" value="release">Release Assignment</button><?php endif; ?></div>
      </form>
    <?php endif; ?>
    <?php if ($assignment && $record['status']==='ongoing' && $can['complete']): ?>
      <form method="post" class="mod-stack"><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><div class="mod-form-grid">
        <?php trip_input('ended_at','Actual end','datetime-local',$formSubmitted(['complete']),crm_local(gmdate('Y-m-d H:i:s'),'Y-m-d\TH:i')); ?>
        <?php foreach (['odometer_end'=>'Ending odometer','actual_km'=>'Actual kilometres','waiting_minutes'=>'Waiting minutes','toll'=>'Actual toll','parking'=>'Actual parking'] as $field=>$label): trip_input($field,$label,'number',$formSubmitted(['complete']),in_array($field,['waiting_minutes','toll','parking'],true)?'0':''); endforeach; ?>
        <?php if ($can['actuals']): trip_input('manual_charge','Manual additional charge','number',$formSubmitted(['complete'])); trip_input('manual_reason','Required adjustment reason','text',$formSubmitted(['complete'])); endif; ?>
        <?php trip_input('remarks','Completion remarks','text',$formSubmitted(['complete'])); ?>
        </div><div><button class="adm-btn adm-btn--primary" name="operation" value="complete">Complete Trip</button></div>
      </form>
    <?php endif; ?>
    <?php if ($actual): ?>
      <p><?php echo e('Started '.crm_local($actual['started_at']).($actual['ended_at']?' · Ended '.crm_local($actual['ended_at']).' · '.$actual['actual_km'].' km · '.$actual['minutes_total'].' min':'')); ?></p>
      <?php if ($actual['remarks']): ?><p><?php echo e($actual['remarks']); ?></p><?php endif; ?>
    <?php endif; ?>

  <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Booking History</h2></div><div class="adm-card__body mod-stack">
    <h3>Status</h3><ul><?php foreach (booking_history_list($db,$id) as $event): ?><li><?php echo e(crm_local($event['created_at']).' · '.($event['previous_status']?$statusNames[$event['previous_status']].' → ':'').$statusNames[$event['status']].' · '.($event['display_name']??'Website').($event['reason']?' · '.$event['reason']:'')); ?></li><?php endforeach; ?></ul>
    <h3>Assignments</h3><ul><?php foreach (trip_assignment_history($db,$id) as $event): ?><li><?php echo e(crm_local($event['starts_at']).' · '.$event['registration'].' · '.$event['driver'].' · '.$event['status'].($event['closing_reason']?' · '.$event['closing_reason']:'')); ?></li><?php endforeach; ?></ul>
    <h3>Fare revisions</h3><ul><?php foreach (booking_versions($db,$id) as $version): ?><li><?php echo e(crm_local($version['created_at']).' · '.$version['currency'].' '.$version['payable'].' · '.$version['kind'].($version['reason']?' · '.$version['reason']:'')); ?></li><?php endforeach; ?></ul>
  </div></section>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
