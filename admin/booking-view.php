<?php
require_once __DIR__.'/includes/admin-config.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/data/b2-masters.php';
require_once __DIR__.'/../app/bookings.php';
require_once __DIR__.'/../app/data/trips.php';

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
    'confirm'=>'bookings.all-bookings.confirm','cancel'=>'bookings.all-bookings.cancel','edit'=>'bookings.all-bookings.edit',
    'reprice'=>'bookings.all-bookings.reprice','reschedule'=>'bookings.all-bookings.reschedule',
    'assign'=>'drivers.trip-assignments.assign','reassign'=>'drivers.trip-assignments.reassign','release'=>'drivers.trip-assignments.release',
    'start'=>'bookings.upcoming-trips.start','complete'=>'bookings.ongoing-trips.complete','actuals'=>'bookings.ongoing-trips.adjust-actuals'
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
            'odometer_start','odometer_end','actual_km','waiting_minutes','toll','parking','manual_charge','manual_reason','remarks','vehicle_id',
            'driver_id','revision_fingerprint','reschedule_at','reschedule_return'] as $field) {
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
            $revision=booking_reprice($db,$id,$actor,$submitted['revision_fingerprint'],$submitted['reason'],$site['currency_code'],
                $operation==='reschedule'?$submitted['reschedule_at']:null,$submitted['reschedule_return']);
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
$estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
$options=$record['status']==='confirmed'?trip_operational_options($db,$record):['vehicles'=>[],'drivers'=>[]];
$statusNames=['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];
$page_heading='Booking Details';
$breadcrumbs=['Bookings',$record['reference']];
$extra_css=['assets/css/modules.css'];
require __DIR__.'/includes/app-header.php';

function trip_input(string $name,string $label,string $type,array $submitted,string $default=''): void
{
    ?><label class="adm-field"><span class="adm-label"><?php echo e($label); ?></span><input class="adm-input" name="<?php echo e($name); ?>" type="<?php echo e($type); ?>" value="<?php echo e($submitted[$name]??$default); ?>" <?php echo $type==='number'?'min="0" step="0.01"':''; ?>></label><?php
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
      'Service'=>booking_modes()[$record['service']],'Pickup time'=>crm_local($record['starts_at']),'Pickup'=>$record['pickup_address'],
      'Drop'=>$record['drop_address'],'Passengers'=>$record['passengers'],'Bags'=>$record['luggage'],'Flight'=>$record['flight'],
      'Requirements'=>$record['requirements'],'Internal remarks'=>$record['internal_remarks']] as $label=>$value): ?><div><dt><?php echo e($label); ?></dt><dd><?php echo e((string)($value ?: '—')); ?></dd></div><?php endforeach; ?></dl>
    <h3 class="adm-label">Agreed estimate · <?php echo e($estimate['currency'].' '.$estimate['payable']); ?></h3>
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
      <p class="adm-alert adm-alert--success">Final payable: <?php echo e($estimate['currency'].' '.$actual['final_payable']); ?>. Payment collection is pending.</p>
    <?php endif; ?>
  </div></section>

  <?php if ($can['confirm'] && $record['status']==='new' || $can['cancel'] && in_array($record['status'],['new','confirmed','ongoing'],true)): ?>
  <form method="post" class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Booking Status</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <?php trip_input('reason','Remarks or cancellation reason','text',$formSubmitted(['confirm','cancel'])); ?>
    <div class="mod-form-actions">
    <?php if ($can['confirm'] && $record['status']==='new'): ?><button class="adm-btn adm-btn--primary" name="operation" value="confirm">Confirm Booking</button><?php endif; ?>
    <?php if ($can['cancel'] && in_array($record['status'],['new','confirmed','ongoing'],true)): ?><details><summary class="adm-btn adm-btn--ghost">Cancel booking</summary><button class="adm-btn adm-btn--ghost" name="operation" value="cancel">Confirm cancellation</button></details><?php endif; ?>
    </div>
  </div></form><?php endif; ?>

  <?php if ($can['edit'] && in_array($record['status'],['new','confirmed'],true)): ?>
  <form method="post" class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Edit Pickup Details &amp; Remarks</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>"><div class="mod-form-grid">
    <?php foreach (['pickup_address'=>'Pickup address','drop_address'=>'Drop address','internal_remarks'=>'Internal remarks'] as $field=>$label): trip_input($field,$label,'text',$formSubmitted(['edit']),(string)($record[$field]??'')); endforeach; ?>
    </div><div><button name="operation" value="edit" class="adm-btn adm-btn--primary">Save Details</button></div>
  </div></form><?php endif; ?>

  <?php if ($can['reprice'] && !$assignment && in_array($record['status'],['new','confirmed'],true)): ?>
  <form method="post" class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Reprice or Reschedule</h2></div><div class="adm-card__body mod-stack">
    <input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
    <div class="mod-form-grid">
    <?php trip_input('reason','Required reason','text',$formSubmitted(['reprice','reschedule'])); ?>
    <?php if ($can['reschedule']): trip_input('reschedule_at','Revised pickup','datetime-local',$formSubmitted(['reprice','reschedule'])); if ($record['service']==='round-trip') {trip_input('reschedule_return','Revised return','datetime-local',$formSubmitted(['reprice','reschedule']));} endif; ?>
    </div>
    <?php if ($revision): ?>
      <div class="adm-alert adm-alert--warning">Previous estimate <?php echo e($revision['previous']); ?> · Revised estimate <?php echo e($revision['estimate']['payable']); ?></div>
      <input type="hidden" name="revision_fingerprint" value="<?php echo e($revision['accepted']); ?>">
      <button class="adm-btn adm-btn--primary" name="operation" value="<?php echo e($submitted['operation']); ?>">Accept Revised Estimate</button>
    <?php else: ?><div class="mod-form-actions"><button class="adm-btn adm-btn--soft" name="operation" value="reprice">Preview Current Pricing</button>
      <?php if ($can['reschedule']): ?><button class="adm-btn adm-btn--soft" name="operation" value="reschedule">Preview Reschedule</button><?php endif; ?></div>
    <?php endif; ?>
  </div></form><?php endif; ?>

  <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Assignment &amp; Trip</h2></div><div class="adm-card__body mod-stack">
    <?php if ($assignment): ?><p><strong><?php echo e($assignment['vehicle'].' · '.$assignment['driver']); ?></strong> · <?php echo e(crm_local($assignment['starts_at']).' to '.crm_local($assignment['ends_at'])); ?></p><?php else: ?><p>Unassigned</p><?php endif; ?>
    <?php if ($record['status']==='confirmed' && ($assignment?$can['reassign']:$can['assign'])): ?>
      <form method="post" class="mod-stack"><input type="hidden" name="csrf" value="<?php echo e(cab_csrf_token()); ?>">
        <div class="mod-form-grid">
          <label class="adm-field"><span class="adm-label">Eligible category vehicles</span><select class="adm-input" name="vehicle_id" required><option value="">Select</option><?php foreach ($options['vehicles'] as $option): ?><option value="<?php echo (int)$option['id']; ?>" <?php echo (string)($formSubmitted(['assign','reassign'])['vehicle_id']??($assignment['vehicle_id']??''))===(string)$option['id']?'selected':''; ?>><?php echo e($option['label']); ?></option><?php endforeach; ?></select></label>
          <label class="adm-field"><span class="adm-label">Available driver</span><select class="adm-input" name="driver_id" required><option value="">Select</option><?php foreach ($options['drivers'] as $option): ?><option value="<?php echo (int)$option['id']; ?>" <?php echo (string)($formSubmitted(['assign','reassign'])['driver_id']??($assignment['driver_id']??''))===(string)$option['id']?'selected':''; ?>><?php echo e($option['label']); ?></option><?php endforeach; ?></select></label>
          <?php trip_input('starts_at','Scheduled start','datetime-local',$formSubmitted(['assign','reassign']),crm_local($record['starts_at'],'Y-m-d\TH:i')); ?>
          <?php trip_input('ends_at','Explicit scheduled end','datetime-local',$formSubmitted(['assign','reassign']),($assignment['ends_at']??$record['quoted_end_at'])?crm_local($assignment['ends_at']??$record['quoted_end_at'],'Y-m-d\TH:i'):''); ?>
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
  </div></section>

  <section class="adm-card"><div class="adm-card__header"><h2 class="adm-card__title">Booking History</h2></div><div class="adm-card__body mod-stack">
    <h3>Status</h3><ul><?php foreach (booking_history_list($db,$id) as $event): ?><li><?php echo e(crm_local($event['created_at']).' · '.($event['previous_status']?$statusNames[$event['previous_status']].' → ':'').$statusNames[$event['status']].' · '.($event['display_name']??'Website').($event['reason']?' · '.$event['reason']:'')); ?></li><?php endforeach; ?></ul>
    <h3>Assignments</h3><ul><?php foreach (trip_assignment_history($db,$id) as $event): ?><li><?php echo e(crm_local($event['starts_at']).' · '.$event['registration'].' · '.$event['driver'].' · '.$event['status'].($event['closing_reason']?' · '.$event['closing_reason']:'')); ?></li><?php endforeach; ?></ul>
    <h3>Fare revisions</h3><ul><?php foreach (booking_versions($db,$id) as $version): ?><li><?php echo e(crm_local($version['created_at']).' · '.$version['currency'].' '.$version['payable'].' · '.$version['kind'].($version['reason']?' · '.$version['reason']:'')); ?></li><?php endforeach; ?></ul>
  </div></section>
</div>
<?php require __DIR__.'/includes/app-footer.php'; ?>
