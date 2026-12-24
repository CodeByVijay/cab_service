<?php
require_once __DIR__ . '/trips.php';

function trip_resource_states(PDO $db,string $kind,array $ids): array
{
    if (!$ids) {return [];}
    $column=$kind==='vehicles'?'vehicle_id':'driver_id';
    $slots=implode(',',array_fill(0,count($ids),'?'));
    $q=$db->prepare("SELECT t.$column AS resource_id,MAX(CASE WHEN t.status='ongoing' THEN 2 ELSE 1 END) AS readiness
        FROM trip_assignments t WHERE t.$column IN ($slots) AND t.active_slot=1 GROUP BY t.$column");
    $q->execute(array_values($ids));
    return array_column($q->fetchAll(),'readiness','resource_id');
}

function dashboard_resources(PDO $db): array
{
    $result=[];
    foreach (['vehicles'=>'vehicle_id','drivers'=>'driver_id'] as $table=>$column) {
        $q=$db->query("SELECT COUNT(*) total,
         COALESCE(SUM(r.status='active' AND r.availability='available' AND x.reserved IS NULL),0) free,
         COALESCE(SUM(r.status='maintenance'),0) maintenance,
         COALESCE(SUM(x.reserved IS NOT NULL),0) assigned,COALESCE(SUM(x.ongoing=1),0) on_trip
         FROM $table r LEFT JOIN (SELECT $column,1 reserved, MAX(status='ongoing') ongoing FROM trip_assignments
          WHERE active_slot=1 AND (status='ongoing' OR (starts_at<=UTC_TIMESTAMP() AND ends_at>UTC_TIMESTAMP()))
          GROUP BY $column) x ON x.$column=r.id");
        $row=$q->fetch();
        foreach ($row as $key=>$value) {$result[$table.'_'.$key]=(int)$value;}
    }
    return $result;
}

function dashboard_bookings(PDO $db,int $days): array
{
    [$from,$to]=crm_day_window($days);
    $q=$db->prepare('SELECT status,service,starts_at,created_at FROM bookings WHERE created_at>=? AND created_at<? ORDER BY created_at');
    $q->execute([$from,$to]);
    $now=gmdate('Y-m-d H:i:s');
    $states=['new'=>0,'confirmed'=>0,'ongoing'=>0,'completed'=>0,'cancelled'=>0];
    $services=array_fill_keys(array_keys(booking_modes(true)),0);
    $labels=[];$series=[];$today=new DateTimeImmutable('today',cab_business_timezone());
    for ($n=$days-1;$n>=0;$n--) {
        $day=$today->modify('-'.$n.' days');
        $labels[]=$day->format('d M');
        $series[$day->format('Y-m-d')]=0;
    }
    $upcoming=0;
    foreach ($q as $row) {
        $states[$row['status']]++;
        $services[$row['service']]++;
        $series[crm_local($row['created_at'],'Y-m-d')]++;
        if ($row['status']==='confirmed' && $row['starts_at']>=$now) {$upcoming++;}
    }
    $count=array_sum($states);
    $colors=['#0E7490','#0B2B2E','#C85A17','#0F766E','#A64444'];
    $statuses=['new'=>'New Requests','confirmed'=>'Confirmed','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'];
    $statusDist=[];$serviceDist=[];$i=0;
    foreach ($statuses as $key=>$label) {$statusDist[]=['label'=>$label,'value'=>$states[$key],'color'=>$colors[$i++]];}
    $i=0;
    foreach (booking_modes(true) as $key=>$label) {
        $serviceDist[]=['label'=>$label,'value'=>$services[$key],'pct'=>$count?round(100*$services[$key]/$count):0,'color'=>$colors[$i++ % count($colors)]];
    }
    return ['bookings'=>$count,'new'=>$states['new'],'pending_req'=>$states['new'],'confirmed'=>$states['confirmed'],'upcoming'=>$upcoming,
        'ongoing'=>$states['ongoing'],'completed'=>$states['completed'],'cancelled'=>$states['cancelled'],'status_dist'=>$statusDist,'service_dist'=>$serviceDist,
        'chart_labels'=>$labels,'booking_series'=>array_values($series),'bookings_trend'=>'Recorded bookings','subtitle'=>'Bookings created in the selected company dates'];
}

function dashboard_recent_bookings(PDO $db,string $bucket): array
{
    $where=['requests'=>"b.status='new'",'upcoming'=>"b.status='confirmed' AND b.starts_at>=UTC_TIMESTAMP()",
        'ongoing'=>"b.status='ongoing'",'completed'=>"b.status='completed'"][$bucket];
    $query=$db->query("SELECT b.*,s.payable,v.registration,d.name AS driver FROM bookings b
       JOIN booking_fare_snapshots s ON s.id=(SELECT MAX(k.id) FROM booking_fare_snapshots k WHERE k.booking_id=b.id)
       LEFT JOIN trip_assignments x ON x.booking_id=b.id AND x.active_slot=1
       LEFT JOIN vehicles v ON v.id=x.vehicle_id LEFT JOIN drivers d ON d.id=x.driver_id
       WHERE $where ORDER BY b.created_at DESC,b.id DESC LIMIT 5");
    $rows=[];
    foreach ($query as $r) {
        $rows[]=['number'=>$r['reference'],'customer'=>$r['customer_name'],'service'=>booking_modes(true)[$r['service']],
            'pickup'=>$r['pickup_address'],'drop'=>$r['drop_address'] ?: 'As arranged','schedule'=>crm_local($r['starts_at']),
            'vehicle'=>$r['registration'] ?? 'Unassigned','driver'=>$r['driver'] ?? 'Unassigned','fare'=>$r['payable'],
            'status'=>$r['status']==='new'?'New Request':ucfirst($r['status']),'status_tone'=>'info','payment'=>'Pending','payment_tone'=>'neutral'];
    }
    return $rows;
}
