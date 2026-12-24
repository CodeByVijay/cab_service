<?php

require_once __DIR__.'/../bookings.php';

function website_routes(PDO $db,?int $id=null): array
{
    $query = $db->prepare("SELECT r.id,r.from_location_id,r.to_location_id,f.name origin,t.name destination,r.distance_km,
        r.duration_minutes,r.image_id FROM routes r JOIN locations f ON f.id=r.from_location_id
        JOIN locations t ON t.id=r.to_location_id WHERE r.published=1 AND r.status='active'
        AND f.status='active' AND t.status='active' AND (r.id=? OR ? IS NULL) ORDER BY r.sort_order,r.id");
    $query->execute([$id,$id]);
    $routes = [];
    foreach ($query as $row) {
        $minutes = (int)$row['duration_minutes'];
        $routes[] = ['slug'=>(string)$row['id'],'from'=>$row['origin'],'to'=>$row['destination'],'from_id'=>$row['from_location_id'],
            'to_id'=>$row['to_location_id'],'distance_km'=>$row['distance_km'],'duration'=>intdiv($minutes,60).'h '.($minutes%60).'m',
            'image'=>$row['image_id'] ? 'catalog-image.php?type=route&id='.$row['id'] : '','starting'=>null,
            'overview'=>'Cab travel from '.$row['origin'].' to '.$row['destination'].'.'];
    }
    return $routes;
}

function website_fleet(PDO $db,?int $id=null): array
{
    $query = $db->prepare("SELECT c.id,c.name,c.description,c.seats,c.luggage,
        EXISTS(SELECT 1 FROM vehicles v JOIN vehicle_images p ON p.vehicle_id=v.id
            WHERE v.category_id=c.id AND v.status='active' AND v.visible=1) has_photo
        FROM vehicle_categories c WHERE c.status='active' AND c.visible=1 AND (c.id=? OR ? IS NULL) ORDER BY c.sort_order,c.id");
    $query->execute([$id,$id]);
    $vehicles = [];
    foreach ($query as $row) {
        $vehicles[$row['id']] = ['id'=>(string)$row['id'],'name'=>$row['name'],'description'=>$row['description'] ?: '',
            'passengers'=>$row['seats'],'luggage'=>$row['luggage'],
            'image'=>$row['has_photo'] ? 'category-photo.php?category='.$row['id'] : ''];
    }
    return $vehicles;
}

function website_destinations(PDO $db): array
{
    return $db->query("SELECT d.id,d.title,d.description,d.image_id,l.name FROM destinations d
        JOIN locations l ON l.id=d.location_id WHERE d.published=1 AND d.status='active' AND l.status='active' ORDER BY d.sort_order,d.id")->fetchAll();
}

function website_catalog_image(PDO $db,string $type,int $id): ?array
{
    $sql = [
        'route'=>"SELECT p.mime_type,p.size_bytes,p.file_data FROM routes r JOIN b2_files p ON p.id=r.image_id
            JOIN locations f ON f.id=r.from_location_id JOIN locations t ON t.id=r.to_location_id
            WHERE r.id=? AND r.published=1 AND r.status='active' AND f.status='active' AND t.status='active'",
        'vehicle'=>"SELECT f.mime_type,f.size_bytes,f.file_data FROM vehicle_images i JOIN vehicles v ON v.id=i.vehicle_id
            JOIN vehicle_categories c ON c.id=v.category_id JOIN b2_files f ON f.id=i.file_id
            WHERE i.id=? AND c.status='active' AND c.visible=1 AND v.status='active' AND v.visible=1",
        'destination'=>"SELECT p.mime_type,p.size_bytes,p.file_data FROM destinations d JOIN b2_files p ON p.id=d.image_id
            JOIN locations l ON l.id=d.location_id WHERE d.id=? AND d.published=1 AND d.status='active' AND l.status='active'",
    ];
    $query = $db->prepare($sql[$type]);
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function website_vehicle_gallery(PDO $db,int $category): array
{
    $query = $db->prepare("SELECT i.id FROM vehicle_images i JOIN vehicles v ON v.id=i.vehicle_id
        JOIN vehicle_categories c ON c.id=v.category_id JOIN b2_files f ON f.id=i.file_id
        WHERE c.id=? AND c.status='active' AND c.visible=1 AND v.status='active' AND v.visible=1
        AND f.mime_type IN ('image/jpeg','image/png','image/webp') ORDER BY i.id LIMIT 12");
    $query->execute([$category]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function website_route_estimates(PDO $db,array $route,array $vehicles,string $currency): array
{
    $masters = booking_options($db);
    $pickupAt = (new DateTimeImmutable('tomorrow 09:00',cab_business_timezone()))->format('Y-m-d\TH:i');
    $estimates = [];
    foreach ($vehicles as $vehicle) {
        $quote = ['service'=>'one-way','category_id'=>$vehicle['id'],'pickup_id'=>(string)$route['from_id'],
            'drop_id'=>(string)$route['to_id'],'pickup_at'=>$pickupAt];
        try {
            booking_public_scope($quote,$masters);
            $estimate = booking_estimate($db,$quote,$currency);
        } catch (DomainException $failure) {
            continue;
        }
        $estimates[] = $vehicle+['estimate'=>$estimate['payable'],'date'=>$estimate['pickup_date']];
    }
    return $estimates;
}

function website_hourly_packages(PDO $db, string $today, bool $visibleCategoriesOnly = true): array
{
    $sql = "SELECT f.id, f.name, f.category_id, c.name AS category_name,
            f.location_id, f.area_id, l.name AS city_name,
            f.included_minutes, f.included_km,
            GREATEST(COALESCE(f.base_amount, 0), COALESCE(f.min_fare, 0)) AS starting_fare,
            f.extra_km_rate, f.extra_hour_rate, f.waiting_hour_rate,
            f.starts_on, f.ends_on
        FROM fare_rules f
        JOIN vehicle_categories c ON c.id = f.category_id
        LEFT JOIN service_areas a ON a.id = f.area_id
        JOIN locations l ON l.id = COALESCE(f.location_id, a.location_id)
        LEFT JOIN locations p ON p.id = l.parent_city_id
        WHERE f.service = 'hourly'
          AND f.status = 'active'
          AND f.included_minutes > 0
          AND c.status = 'active'
          AND l.status = 'active'
          AND (l.parent_city_id IS NULL OR p.status = 'active')"
          . ($visibleCategoriesOnly ? ' AND c.visible = 1' : '') . "
          AND (f.area_id IS NULL OR (a.status = 'active' AND a.hourly_rental = 1))
          AND f.starts_on <= ?
          AND (f.ends_on IS NULL OR f.ends_on >= ?)
        ORDER BY f.included_minutes ASC, f.included_km ASC, starting_fare ASC, f.id ASC";
    $query = $db->prepare($sql);
    $query->execute([$today, $today]);
    $packages = $query->fetchAll();
    if (!$packages) {
        return [];
    }

    $ids = array_map('intval', array_column($packages, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $termsByFare = [];
    $termQuery = $db->prepare("SELECT r.fare_rule_id, r.treatment, t.name
        FROM fare_expense_rules r
        JOIN expense_types t ON t.id = r.expense_type_id
        WHERE r.fare_rule_id IN ($placeholders) AND t.active = 1 AND r.treatment <> 'na'
        ORDER BY t.name ASC, t.id ASC");
    $termQuery->execute($ids);
    foreach ($termQuery as $term) {
        $fid = (int)$term['fare_rule_id'];
        if (!isset($termsByFare[$fid])) {
            $termsByFare[$fid] = ['included' => [], 'excluded' => []];
        }
        if ($term['treatment'] === 'included') {
            $termsByFare[$fid]['included'][] = $term['name'];
        } else {
            $termsByFare[$fid]['excluded'][] = $term['name'];
        }
    }

    foreach ($packages as &$pkg) {
        $fid = (int)$pkg['id'];
        $pkg['inclusions'] = $termsByFare[$fid]['included'] ?? [];
        $pkg['exclusions'] = $termsByFare[$fid]['excluded'] ?? [];
    }
    unset($pkg);
    return $packages;
}
