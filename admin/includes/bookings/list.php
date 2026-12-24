<?php
require_once __DIR__.'/../admin-config.php';
require_once __DIR__.'/../../../app/auth.php';
require_once __DIR__.'/../../../app/data/b2-masters.php';
require_once __DIR__.'/../../../app/bookings.php';

$modes=[
    'all'=>['All Bookings','all-bookings'],'requests'=>['New Booking Requests','new-requests'],
    'confirmed'=>['Confirmed Bookings','confirmed-bookings'],'upcoming'=>['Upcoming Trips','upcoming-trips'],
    'ongoing'=>['Ongoing Trips','ongoing-trips'],'completed'=>['Completed Trips','completed-trips'],'cancelled'=>['Cancelled Bookings','cancelled-bookings'],
    'dispatch'=>['Trip Assignments','trip-assignments']
];
$dispatch=!empty($bookingDispatch);
$filterView=pricing_text($_GET['view'] ?? null);
$view=$dispatch?'dispatch':(array_key_exists($filterView,$modes)&&$filterView!=='dispatch'?$filterView:'all');
[$page_heading,$active_submenu]=$modes[$view];
$active_menu=$dispatch?'drivers':'bookings';
$actor=cab_require_admin($active_menu.'.'.$active_submenu.'.view');
$db=cab_pdo();
$canDetail=cab_admin_can($db,(int)$actor['id'],'bookings.all-bookings.view');
$canCreate=cab_admin_can($db,(int)$actor['id'],'bookings.create-booking.view') && cab_admin_can($db,(int)$actor['id'],'bookings.create-booking.create');
$search=mb_substr(pricing_text($_GET['q'] ?? null),0,120,'UTF-8');
$service=pricing_text($_GET['service'] ?? null);
$status=pricing_text($_GET['status'] ?? null);
$from=pricing_text($_GET['from'] ?? null);
$through=pricing_text($_GET['through'] ?? null);
$sort=pricing_text($_GET['sort'] ?? null);
$dir=($_GET['dir'] ?? '')==='asc'?'asc':'desc';
$size=pricing_id($_GET['size'] ?? null) ?? 10;
$size=in_array($size,[10,25,50,100],true)?$size:10;
$error='';
$statuses=['new'=>'New Request','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];
try {
    $filter=['q'=>$search,'service'=>isset(booking_modes(true)[$service])?$service:'','status'=>isset($statuses[$status])?$status:''];
    if ($from!=='') {$filter['from']=crm_utc($from.'T00:00');}
    if ($through!=='') {
        $last=cab_business_datetime($through.'T00:00',cab_business_timezone())->modify('+1 day');
        $filter['until']=$last->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    if (isset($filter['from'],$filter['until']) && $filter['from']>=$filter['until']) {
        throw new DomainException('The end date must be on or after the start date.');
    }
    $result=booking_list($db,$view,$filter,pricing_id($_GET['page'] ?? null) ?? 1,$size,$sort,$dir);
} catch (DomainException $failure) {
    http_response_code(422);
    $error=$failure->getMessage();
    $result=['rows'=>[],'total'=>0,'pages'=>1,'page'=>1];
} catch (Throwable $failure) {
    cab_auth_unavailable();
}
$url=admin_page_url($dispatch?'trip-assignments.php':'bookings.php');
$state=compact('view','service','status','from','through','sort','dir','size')+['q'=>$search];
$breadcrumbs=[$dispatch?'Driver Management':'Bookings',$page_heading];
$extra_css=['assets/css/modules.css'];
require __DIR__.'/../app-header.php';
?>
<div class="mod-stack">
  <div class="mod-head"><h1 class="mod-head__title"><?php echo e($page_heading); ?></h1>
    <?php if ($canCreate && !$dispatch): ?><a class="adm-btn adm-btn--primary" href="<?php echo e(admin_page_url('booking-create.php')); ?>">Create Booking</a><?php endif; ?>
  </div>
  <?php if ($error): ?><div class="adm-alert adm-alert--danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <section class="adm-card">
    <form method="get" action="<?php echo e($url); ?>"><div class="mod-toolbar">
      <input type="hidden" name="view" value="<?php echo e($view); ?>">
      <div class="mod-search"><input type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search reference or customer" aria-label="Search bookings"></div>
      <div class="mod-filters">
        <select class="mod-select" name="service" aria-label="Service"><option value="">All services</option><?php foreach (booking_modes(true) as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo $service===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select>
        <select class="mod-select" name="status" aria-label="Status"><option value="">All statuses</option><?php foreach ($statuses as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo $status===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select>
        <label>From <input type="date" class="mod-select" name="from" value="<?php echo e($from); ?>"></label>
        <label>Through <input type="date" class="mod-select" name="through" value="<?php echo e($through); ?>"></label>
        <select class="mod-select" name="sort" aria-label="Sort by"><?php foreach (['created'=>'Created','schedule'=>'Pickup','reference'=>'Reference','customer'=>'Customer','status'=>'Status'] as $key=>$label): ?><option value="<?php echo e($key); ?>" <?php echo $sort===$key?'selected':''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select>
        <select class="mod-select" name="dir" aria-label="Sort direction"><option value="desc">Descending</option><option value="asc" <?php echo $dir==='asc'?'selected':''; ?>>Ascending</option></select>
        <select class="mod-select" name="size" aria-label="Rows per page"><?php foreach ([10,25,50,100] as $n): ?><option <?php echo $size===$n?'selected':''; ?>><?php echo $n; ?></option><?php endforeach; ?></select>
        <button class="adm-btn adm-btn--soft">Apply</button><a class="adm-btn adm-btn--ghost" href="<?php echo e($url.'?view='.$view); ?>">Clear filters</a>
      </div>
    </div></form>
    <?php $chips=['q'=>$search,'service'=>booking_modes(true)[$service] ?? '', 'status'=>$statuses[$status] ?? '', 'from'=>$from,'through'=>$through]; ?>
    <?php if (array_filter($chips)): ?><div class="mod-active-filters">
      <?php foreach ($chips as $key=>$value): if ($value==='') {continue;} ?>
        <span class="mod-chip"><?php echo e($value); ?> <a href="<?php echo e($url.'?'.http_build_query(array_replace($state,[$key=>'']))); ?>" aria-label="Remove filter">&times;</a></span>
      <?php endforeach; ?>
    </div><?php endif; ?>
    <?php if (!$result['rows']): ?><div class="mod-empty"><strong>No bookings match</strong></div><?php else: ?>
      <div class="mod-desktop-view adm-table-wrap"><table class="adm-table"><thead><tr><th>Reference</th><th>Customer</th><th>Service</th><th>Pickup</th><th>Estimated Fare</th><th>Status</th><?php if ($dispatch): ?><th>Assignment</th><?php endif; ?><th>Actions</th></tr></thead><tbody>
      <?php foreach ($result['rows'] as $row): ?><tr data-booking-id="<?php echo (int)$row['id']; ?>">
        <td><?php echo e($row['reference']); ?></td><td><?php echo e($row['customer_name']); ?></td><td><?php echo e(booking_modes(true)[$row['service']]); ?></td>
        <td><?php echo e(crm_local($row['starts_at'])); ?></td><td><?php echo e($row['currency'].' '.$row['payable']); ?></td>
        <td><span class="adm-badge adm-badge--info"><?php echo e($statuses[$row['status']]); ?></span></td>
        <?php if ($dispatch): ?><td><?php echo e($row['registration'] ? $row['registration'].' · '.$row['driver'] : 'Unassigned'); ?></td><?php endif; ?>
        <td><?php if ($canDetail): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$row['id'])); ?>"><?php echo $dispatch?'Open assignment':'View'; ?></a><?php endif; ?></td>
      </tr><?php endforeach; ?></tbody></table></div>
      <div class="mod-mobile-view"><?php foreach ($result['rows'] as $row): ?><article class="mod-record-card" data-booking-id="<?php echo (int)$row['id']; ?>">
        <div class="mod-record-card__title"><?php echo e($row['reference'].' · '.$row['customer_name']); ?></div>
        <div class="mod-record-card__grid"><div><?php echo e(booking_modes(true)[$row['service']]); ?></div><div><?php echo e(crm_local($row['starts_at'])); ?></div>
          <div><?php echo e($statuses[$row['status']]); ?></div><div><?php echo e($row['currency'].' '.$row['payable']); ?></div></div>
        <?php if ($dispatch): ?><p><?php echo e($row['registration'] ? $row['registration'].' · '.$row['driver'] : 'Unassigned'); ?></p><?php endif; ?>
        <?php if ($canDetail): ?><a class="adm-btn adm-btn--ghost" href="<?php echo e(admin_page_url('booking-view.php?id='.$row['id'])); ?>">View details</a><?php endif; ?>
      </article><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="mod-pagination"><span><?php echo $result['total']; ?> records</span><nav class="mod-pagination__btns"><?php foreach (['Previous'=>$result['page']-1,'Next'=>$result['page']+1] as $label=>$p):
      if ($p<1||$p>$result['pages']) {continue;} ?><a class="mod-page-btn" href="<?php echo e($url.'?'.http_build_query(['page'=>$p]+$state)); ?>"><?php echo e($label); ?></a><?php endforeach; ?>
      <span aria-current="page"><?php echo $result['page'].' / '.$result['pages']; ?></span></nav></div>
  </section>
</div>
<?php require __DIR__.'/../app-footer.php'; ?>
