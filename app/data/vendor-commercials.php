<?php

require_once __DIR__.'/vendors.php';

function vendor_commercial_values(array $input): array
{
    $method=billing_text($input['commercial_method'] ?? null,12,true);
    if (!in_array($method,['fixed','per-km','per-day','per-hour','percentage','manual'],true)) {
        throw new DomainException('Select a valid vendor commercial arrangement.');
    }
    $rate=$method==='manual' ? 0 : billing_minor($input['commercial_rate'] ?? null);
    if ($method==='percentage' && $rate>10000) {throw new DomainException('Vendor percentage must not exceed 100.');}
    $terms=['method'=>$method,'rate'=>$rate];
    foreach (['minimum','allowance','included_km','included_hours','extra_km','extra_hour'] as $field) {
        $terms[$field]=billing_minor(pricing_text($input['commercial_'.$field] ?? null) ?: '0');
    }
    $terms['day_basis']=$method==='per-day' ? billing_text($input['commercial_day_basis'] ?? null,12,true) : '';
    if ($method==='per-day' && !in_array($terms['day_basis'],['calendar','elapsed'],true)) {
        throw new DomainException('Choose calendar days or 24-hour billing.');
    }
    $terms['due_days']=filter_var(pricing_text($input['commercial_due_days'] ?? null) ?: '0',FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>0,'max_range'=>3650]]);
    if ($terms['due_days']===false) {throw new DomainException('Enter a valid payment due period.');}
    $terms['percentage_base']=$method==='percentage' ? 'accepted-base-fare-after-discount' : '';
    $codes=billing_text($input['commercial_reimburse'] ?? null,400);
    $terms['reimburse']=$codes==='' ? [] : array_values(array_unique(preg_split('/\s*,\s*/',$codes)));
    foreach ($terms['reimburse'] as $code) {
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$code)) {throw new DomainException('Enter valid expense codes.');}
    }
    return $terms;
}

function vendor_commercial_calculate(array $terms,array $snapshot,string $start,string $end,?string $manual=null): int
{
    $estimate=json_decode($snapshot['breakdown'],true,512,JSON_THROW_ON_ERROR);
    $seconds=strtotime($end.' UTC')-strtotime($start.' UTC');
    if ($seconds<=0) {throw new DomainException('The vendor trip needs a valid schedule.');}
    $from=new DateTimeImmutable($start.' UTC');$to=new DateTimeImmutable($end.' UTC');
    $calendar=$from->setTimezone(cab_business_timezone())->setTime(0,0)->diff($to->setTimezone(cab_business_timezone())->setTime(0,0))->days+1;
    $days=$terms['day_basis']==='calendar' ? $calendar : intdiv($seconds+86399,86400);
    $hours=intdiv($seconds*100+3599,3600);
    $distance=isset($estimate['distance_km']) ? billing_minor($estimate['distance_km']) : null;
    $method=$terms['method'];$rate=$terms['rate'];
    if ($method==='manual') {
        $amount=billing_minor($manual);
    } elseif ($method==='fixed') {
        $amount=$rate;
    } elseif ($method==='per-km') {
        if ($distance===null) {throw new DomainException('An agreed distance is required for vendor kilometre pricing.');}
        $amount=pricing_round($rate,$distance,100);
    } elseif ($method==='per-hour') {
        $amount=pricing_round($rate,$hours,100);
    } elseif ($method==='per-day') {
        $amount=pricing_round($rate,$days,1);
    } else {
        $base=billing_minor($estimate['base_fare']);
        $subtotal=billing_minor($estimate['subtotal']);
        $discount=billing_minor($estimate['discount']['amount'] ?? '0');
        if ($subtotal>0) {
            require_once __DIR__.'/invoices.php';
            $base-=invoice_discount_share($base,$discount,$subtotal);
        }
        $tax=$estimate['financial_terms']['tax'] ?? [];
        if (!empty($tax['enabled']) && in_array('base',$tax['taxable_codes'] ?? [],true)) {
            $base-=pricing_round($base,(int)$tax['rate'],10000+(int)$tax['rate']);
        }
        $amount=pricing_round(max(0,$base),$rate,10000);
    }
    if ($terms['extra_km']) {
        if ($distance===null) {throw new DomainException('An agreed distance is required for extra kilometres.');}
        $amount+=pricing_round($terms['extra_km'],max(0,$distance-$terms['included_km']),100);
    }
    if ($terms['extra_hour']) {$amount+=pricing_round($terms['extra_hour'],max(0,$hours-$terms['included_hours']),100);}
    return max($terms['minimum'],$amount)+pricing_round($terms['allowance'],$days,1);
}

function vendor_assignment_snapshot(PDO $db,int $assignmentId,int $actor,array $input): void
{
    $query=$db->prepare('SELECT t.*,v.vendor_id,v.vendor_terms FROM trip_assignments t
        JOIN vehicles v ON v.id=t.vehicle_id WHERE t.id=?');
    $query->execute([$assignmentId]);$trip=$query->fetch();
    if (!$trip || !$trip['vendor_id']) {return;}
    $vendor=vendor_row($db,(int)$trip['vendor_id'],true);
    if (!$vendor || $vendor['status']!=='active') {throw new DomainException('The vehicle vendor is inactive.');}
    if (!cab_admin_can($db,$actor,'vendors.terms.manage')) {throw new DomainException('Vendor commercial authorization is required to assign this vehicle.');}
    $terms=json_decode($trip['vendor_terms'] ?? $vendor['terms'] ?? 'null',true,512,JSON_THROW_ON_ERROR);
    if (!$terms) {throw new DomainException('Configure vendor commercial terms before assigning this vehicle.');}
    $snapshot=booking_snapshot_latest($db,(int)$trip['booking_id']);
    $amount=vendor_commercial_calculate($terms,$snapshot,$trip['starts_at'],$trip['ends_at'],$input['vendor_amount'] ?? null);
    $terms['vendor_name']=$vendor['name'];
    $terms['vehicle_id']=(int)$trip['vehicle_id'];
    $db->prepare('INSERT INTO vendor_trip_agreements(vendor_id,booking_id,assignment_id,currency,terms,agreed_amount,recorded_by)
        VALUES(?,?,?,?,?,?,?)')->execute([$vendor['id'],$trip['booking_id'],$assignmentId,$snapshot['currency'],json_encode($terms,JSON_THROW_ON_ERROR),
            pricing_money($amount),$actor]);
}
