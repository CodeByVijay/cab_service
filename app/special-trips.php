<?php

require_once __DIR__.'/data/billing.php';

function special_trip_types(): array
{
    return ['wedding'=>'Wedding','event'=>'Event','group'=>'Multiple vehicles','multi-day'=>'Multiple days',
        'pilgrimage'=>'Religious tour','sightseeing'=>'Sightseeing','multi-stop'=>'Multi-location itinerary',
        'airport'=>'Airport pickup','railway'=>'Railway station pickup','vip'=>'VIP trip','driver-only'=>'Driver-only service',
        'emergency'=>'Immediate / emergency request','open-return'=>'Open return',
        'employee'=>'Recurring employee transport','school'=>'Recurring school or college transport'];
}

function special_trip_plan(PDO $db,array $input,array $quote): array
{
    $type=billing_text($input['special_type'] ?? null,24);
    if ($type==='') {return [];}
    $settings=company_settings($db,'special-trips');
    if (!isset(special_trip_types()[$type]) || !in_array($type,$settings['enabled'] ?? [],true)) {
        throw new DomainException('Select an enabled special service.');
    }
    $requirements=billing_text($input['special_requirements'] ?? null,1200,true);
    $count=1;
    if (in_array($type,['wedding','event','group','multi-day'],true)) {
        $count=filter_var($input['vehicle_count'] ?? '1',FILTER_VALIDATE_INT,['options'=>['min_range'=>$type==='group' ? 2 : 1,'max_range'=>12]]);
        if (!$count) {throw new DomainException('Enter the number of vehicles required (maximum 12).');}
    }
    $start=cab_business_datetime($quote['pickup_at'],cab_business_timezone());
    $dates=[$start->format('Y-m-d')];
    $until='';
    $interval=0;
    $exceptions=[];
    if (in_array($type,['employee','school'],true)) {
        $until=billing_text($input['repeat_until'] ?? null,10,true);
        $last=cab_business_datetime($until.'T23:59',cab_business_timezone());
        $interval=filter_var($input['repeat_every'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>30]]);
        if (!$interval || $last<=$start || $last>$start->modify('+1 year')) {
            throw new DomainException('Set a recurrence interval and an end date within one year.');
        }
        $exceptions=preg_split('/[\s,]+/',billing_text($input['repeat_exceptions'] ?? null,800),-1,PREG_SPLIT_NO_EMPTY);
        foreach ($exceptions as $exception) {
            cab_business_datetime($exception.'T00:00',cab_business_timezone());
            if ($exception<$start->format('Y-m-d') || $exception>$until) {
                throw new DomainException('Recurrence exceptions must fall within the scheduled date range.');
            }
        }
        $dates=[];
        for ($date=$start;$date<=$last;$date=$date->modify('+'.$interval.' days')) {
            if (!in_array($date->format('Y-m-d'),$exceptions,true)) {$dates[]=$date->format('Y-m-d');}
            if (count($dates)>60) {throw new DomainException('Use a date range that generates at most 60 trips.');}
        }
        if (!$dates) {throw new DomainException('Select a recurring schedule with at least one trip.');}
    }
    if ($type==='school' && (empty($settings['school_requirements']) || ($input['school_reviewed'] ?? '')!=='1')) {
        throw new DomainException('Review the configured school transport requirements before saving this offer.');
    }
    if ($type==='driver-only' && $quote['service']!=='driver-only' || $type!=='driver-only' && $quote['service']==='driver-only'
        || $type==='open-return' && $quote['service']!=='round-trip' || $type==='airport' && $quote['service']!=='airport') {
        throw new DomainException('Select the booking service that matches the special request.');
    }
    $train=$type==='railway' ? billing_text($input['train_reference'] ?? null,80,true) : '';
    return ['type'=>$type,'label'=>special_trip_types()[$type],'requirements'=>$requirements,'vehicle_count'=>$count,'dates'=>$dates,
        'repeat_until'=>$until,'repeat_every'=>$interval,'exceptions'=>$exceptions,'train'=>$train,
        'school_requirements'=>$type==='school' ? $settings['school_requirements'] : ''];
}
