<?php

require_once __DIR__ . '/pricing-catalog.php';
require_once __DIR__ . '/b2-masters.php';

function pricing_find(PDO $db, string $key, int $id): ?array
{
    $row = b2_find($db, pricing_catalog($key), $id);
    if ($row !== null && isset(pricing_modes()[$key]) && $row['service'] !== $key) {
        return null;
    }
    return $row;
}

function pricing_options(PDO $db, array $definition): array
{
    $table = $definition[0];
    if ($table === 'routes') {
        $sql = "SELECT r.id, CONCAT(a.name, ' → ', b.name) AS label, r.status
                FROM routes r JOIN locations a ON a.id=r.from_location_id JOIN locations b ON b.id=r.to_location_id ORDER BY label,r.id";
        return $db->query($sql)->fetchAll();
    }
    if ($table === 'service_areas') {
        return $db->query("SELECT r.id,l.name AS label,r.status FROM service_areas r JOIN locations l ON l.id=r.location_id ORDER BY label,r.id")->fetchAll();
    }
    if ($table === 'airport_terminals') {
        return $db->query("SELECT t.id, CONCAT(a.code, ' · ', t.name) AS label, t.status
                           FROM airport_terminals t JOIN airports a ON a.id=t.airport_id ORDER BY label,t.id")->fetchAll();
    }
    if ($table === 'fare_rules') {
        $sql = "SELECT f.id, CONCAT(f.name, ' · ', c.name, ' · ', f.service) AS label, f.status
                FROM fare_rules f JOIN vehicle_categories c ON c.id = f.category_id";
        if (isset($definition[2])) {
            $query = $db->prepare($sql . ' WHERE f.service = ? ORDER BY label, f.id');
            $query->execute([$definition[2]]);
            return $query->fetchAll();
        }
        return $db->query($sql . ' ORDER BY label, f.id')->fetchAll();
    }
    return b2_choices($db, $definition);
}

function pricing_master(PDO $db, string $table, ?int $id): ?array
{
    if ($id === null) {
        return null;
    }
    if (!in_array($table, ['locations','routes','service_areas','vehicle_categories','airports','airport_terminals','fare_rules','customers'], true)) {
        throw new LogicException('Unsupported pricing reference.');
    }
    $query = $db->prepare("SELECT * FROM $table WHERE id = ?");
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function pricing_directed_route(PDO $db, ?int $from, ?int $to): ?array
{
    if ($from === null || $to === null) {
        return null;
    }
    $query = $db->prepare("SELECT id,distance_km FROM routes WHERE from_location_id = ? AND to_location_id = ? AND status = 'active'");
    $query->execute([$from, $to]);
    return $query->fetch() ?: null;
}

function pricing_fares(PDO $db, string $service, int $category, string $date): array
{
    $query = $db->prepare("SELECT * FROM fare_rules WHERE service = ? AND category_id = ? AND status = 'active'
                           AND starts_on <= ? AND (ends_on IS NULL OR ends_on >= ?) ORDER BY id");
    $query->execute([$service, $category, $date, $date]);
    return $query->fetchAll();
}

function pricing_applicable_rows(PDO $db, string $table, string $service, int $category, string $date): array
{
    if (!in_array($table, ['pricing_charges','pricing_discounts'], true)) {
        throw new LogicException('Unsupported pricing adjustment.');
    }
    $query = $db->prepare("SELECT * FROM $table WHERE service IN (?, 'all') AND (category_id IS NULL OR category_id = ?)
                           AND status = 'active' AND starts_on <= ? AND (ends_on IS NULL OR ends_on >= ?) ORDER BY id");
    $query->execute([$service, $category, $date, $date]);
    return $query->fetchAll();
}

function pricing_validate_references(PDO $db, string $key, array $values, array $previous): void
{
    $fields = pricing_catalog($key)['fields'];
    foreach ($fields as $column => $field) {
        if ($field[1] === 'ref' && isset($values[$column])) {
            $id = (int) $values[$column];
            if (($previous['status'] ?? '') === 'inactive' && ($values['status'] ?? '') === 'inactive'
                && isset($previous[$column]) && (int) $previous[$column] === $id) {
                continue;
            }
            pricing_active_master($db, $field[3][0], $id);
        }
    }
    if (!empty($values['area_id'])) {
        $area = pricing_master($db, 'service_areas', (int) $values['area_id']);
        pricing_active_master($db, 'locations', (int) $area['location_id']);
        if (empty($area[pricing_area_mode($key)])) {
            throw new DomainException('The selected service area does not offer this service.');
        }
    }
    if (!empty($values['airport_id'])) {
        $airport = pricing_master($db, 'airports', (int) $values['airport_id']);
        pricing_active_master($db, 'locations', (int) $airport['city_id']);
        if (!empty($values['terminal_id'])) {
            $terminal = pricing_master($db, 'airport_terminals', (int) $values['terminal_id']);
            if ((int) $terminal['airport_id'] !== (int) $values['airport_id']
                || !in_array($terminal['transfers'], ['both', $values['direction']], true)) {
                throw new DomainException('The terminal does not match the airport and transfer direction.');
            }
        }
    }
    if (!empty($values['route_id'])) {
        $route = pricing_master($db, 'routes', (int) $values['route_id']);
        pricing_active_master($db, 'locations', (int) $route['from_location_id']);
        pricing_active_master($db, 'locations', (int) $route['to_location_id']);
    }
    if (!empty($values['fare_rule_id'])) {
        $fare = pricing_master($db, 'fare_rules', (int) $values['fare_rule_id']);
        if (($values['service'] !== 'all' && $fare['service'] !== $values['service'])
            || (isset($values['category_id']) && (int) $values['category_id'] !== (int) $fare['category_id'])) {
            throw new DomainException('The selected fare rule does not match the service or category scope.');
        }
    }
}

function pricing_check_overlap(PDO $db, string $table, array $row, ?int $id): void
{
    if ($row['status'] !== 'active' || $table === 'pricing_discounts') {
        return;
    }
    $keys = $table === 'fare_rules'
        ? ['service','category_id','pickup_id','drop_id','location_id','area_id','airport_id','terminal_id','direction']
        : ['code','service','category_id','location_id','route_id','fare_rule_id'];
    if ($table==='fare_rules') {
        $keys[]='package_code';
        $keys[]='season';
    }
    if ($table === 'fare_rules' && $row['service'] === 'hourly' && empty($row['package_code'])) {
        $keys[] = 'name';
    }
    $where = [];
    $values = [];
    foreach ($keys as $key) {
        $where[] = "$key <=> ?";
        $values[] = $row[$key] ?? null;
    }
    if ($table==='fare_rules') {
        $where[]='(weekday_mask & ?)<>0';
        $values[]=$row['weekday_mask'];
    }
    $values[] = $id ?? 0;
    $values[] = $row['ends_on'] ?? '9999-12-31';
    $values[] = $row['starts_on'];
    $query = $db->prepare("SELECT id FROM $table WHERE " . implode(' AND ', $where)
        . " AND id <> ? AND status = 'active' AND starts_on <= ? AND (ends_on IS NULL OR ends_on >= ?) LIMIT 1");
    $query->execute($values);
    if ($query->fetchColumn()) {
        throw new DomainException('An active record with the same scope already covers these dates.');
    }
}

// A database-scoped mutex serializes overlap checks with writes, including the first rule in an empty scope.
function pricing_write(PDO $db, string $key, ?int $id, array $values, string $action, int $actor, bool $allowActive = false): int
{
    $module = pricing_catalog($key);
    $table = $module['table'];
    if ((int) $db->query("SELECT GET_LOCK(CONCAT('velocab-b3:', SHA1(DATABASE())), 5)")->fetchColumn() !== 1) {
        throw new DomainException('Pricing is being updated. Try again shortly.');
    }
    try {
        $db->beginTransaction();
        $before = [];
        if ($id !== null) {
            $query = $db->prepare("SELECT * FROM $table WHERE id = ? FOR UPDATE");
            $query->execute([$id]);
            $before = $query->fetch();
            if (!$before || ($table === 'fare_rules' && $before['service'] !== $key)) {
                throw new DomainException('This pricing record no longer exists.');
            }
        }
        if ($action === 'delete') {
            if (($before['status'] ?? '') !== 'inactive') {
                throw new DomainException('Deactivate the record before deleting it.');
            }
            $db->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
        } else {
            $after = array_replace($before, $values);
            if ($after['status'] === 'active' && !$allowActive) {
                throw new DomainException('Publishing or editing active pricing requires publish permission.');
            }
            if ($after['status'] === 'active') {
                pricing_validate_references($db, $key, $after, []);
            }
            pricing_check_overlap($db, $table, $after, $id);
            if ($id === null) {
                $names = implode(', ', array_keys($values));
                $slots = implode(', ', array_fill(0, count($values), '?'));
                $db->prepare("INSERT INTO $table ($names) VALUES ($slots)")->execute(array_values($values));
                $id = (int) $db->lastInsertId();
            } else {
                $assign = implode(' = ?, ', array_keys($values)) . ' = ?';
                $db->prepare("UPDATE $table SET $assign WHERE id = ?")->execute(array_merge(array_values($values), [$id]));
            }
        }
        $log = $db->prepare('INSERT INTO activity_logs (actor_id, action, outcome, request_id, details) VALUES (?, ?, ?, ?, ?)');
        $log->execute([$actor, $module['permission'] . '.' . $action, 'success', bin2hex(random_bytes(16)),
            json_encode(['table' => $table, 'id' => $id])]);
        $db->commit();
        return $id;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $failure;
    } finally {
        $db->query("SELECT RELEASE_LOCK(CONCAT('velocab-b3:', SHA1(DATABASE())))");
    }
}

function pricing_status_totals(PDO $db, string $service): array
{
    $query = $db->prepare('SELECT status, COUNT(*) AS count FROM fare_rules WHERE service = ? GROUP BY status');
    $query->execute([$service]);
    return array_column($query->fetchAll(), 'count', 'status');
}

function pricing_preview_fields(string $key): array
{
    $fields = [
        'category_id'=>['Vehicle category','ref',true,['vehicle_categories','name']],
        'pickup_at'=>['Pickup date and time','datetime-local',true],
        'distance_km'=>['Estimated total distance (km)','decimal',false],
    ];
    if ($key === 'one-way' || $key === 'round-trip') {
        $fields['pickup_id'] = ['Pickup location','ref',true,['locations','name']];
        $fields['drop_id'] = ['Destination location','ref',true,['locations','name']];
    }
    if ($key === 'round-trip') {
        $fields['return_at'] = ['Return date and time','datetime-local',true];
    } else {
        $fields['duration_minutes'] = ['Estimated duration (minutes)','int',false];
    }
    if (in_array($key, ['in-city','hourly','airport'], true)) {
        $fields['location_id'] = ['Location or city','ref',$key === 'airport',['locations','name']];
    }
    if ($key === 'in-city' || $key === 'hourly') {
        $fields['area_id'] = ['Service area (alternative to location)','ref',false,['service_areas','id']];
    }
    if ($key === 'airport') {
        $fields['airport_id'] = ['Airport','ref',true,['airports','name',null,'code']];
        $fields['terminal_id'] = ['Terminal','ref',false,['airport_terminals','name']];
        $fields['direction'] = ['Transfer direction','select',true,['pickup'=>'Airport pickup','drop'=>'Airport drop-off']];
    }
    if ($key === 'hourly') {
        $fields['package_id'] = ['Hourly package','ref',true,['fare_rules','name','hourly']];
    }
    $fields['waiting_minutes'] = ['Estimated waiting minutes','int',false];
    $fields['coupon'] = ['Coupon code','text',false,40];
    return $fields;
}
