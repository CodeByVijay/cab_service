<?php

require_once __DIR__ . '/master-catalog.php';

function b2_choices(PDO $db, array $reference): array
{
    $label = 'r.' . $reference[1];
    if (isset($reference[3])) {
        $label = "CONCAT($label, ' · ', r." . $reference[3] . ')';
    } elseif ($reference[0] === 'locations') {
        $label = "CONCAT($label, IF(r.kind = 'city', CONCAT(' · ', r.region), CONCAT(' · ', p.name)))";
    }
    $sql = "SELECT r.id, $label AS label, r.status FROM " . $reference[0] . ' r';
    if ($reference[0] === 'locations') {
        $sql .= ' LEFT JOIN locations p ON p.id = r.parent_city_id';
    }
    if (isset($reference[2])) {
        $query = $db->prepare($sql . ' WHERE r.kind = ? ORDER BY label, r.id');
        $query->execute([$reference[2]]);
        return $query->fetchAll();
    }
    return $db->query($sql . ' ORDER BY label, r.id')->fetchAll();
}

function b2_query_parts(array $module): array
{
    $select = ['m.*'];
    $from = $module['table'] . ' m';
    $search = [];
    $sorts = ['id' => 'm.id'];
    foreach ($module['fields'] as $key => $field) {
        if (in_array($field[1], ['photos', 'file', 'document', 'checkbox'], true)) {
            continue;
        }
        $column = 'm.' . $key;
        if ($field[1] === 'ref') {
            $alias = 'ref_' . $key;
            $reference = $field[3];
            $from .= ' LEFT JOIN ' . $reference[0] . " $alias ON $alias.id = $column";
            $column = "$alias." . $reference[1];
            if (isset($reference[3])) {
                $column = "CONCAT($column, ' · ', $alias." . $reference[3] . ')';
            }
            $select[] = "$column AS label_$key";
        }
        $sorts[$key] = $column;
        if (!in_array($field[1], ['date', 'int', 'decimal'], true)) {
            $search[] = $column;
        }
    }
    if ($module['table'] === 'vehicles' && empty($module['availability'])) {
        $select[] = '(SELECT MIN(i.id) FROM vehicle_images i WHERE i.vehicle_id = m.id) AS preview_image';
    }
    if (!empty($module['documents'])) {
        $expiry = "CASE WHEN m.expires_on IS NULL THEN 'undated' WHEN m.expires_on < CURRENT_DATE THEN 'expired'
                        WHEN m.expires_on <= CURRENT_DATE + INTERVAL 30 DAY THEN 'expiring' ELSE 'valid' END";
        $select[] = "$expiry AS expiry";
        $sorts['expiry'] = $expiry;
    }
    if ($module['table'] === 'routes') {
        $sorts['route'] = $sorts['from_location_id'];
    }
    return [$select, $from, $search, $sorts];
}

function b2_list(PDO $db, array $module, string $search, array $filters, string $sort, string $direction, int $page, int $size): array
{
    [$select, $from, $searchColumns, $sorts] = b2_query_parts($module);
    $where = [];
    $values = [];
    if ($search !== '') {
        $matches = [];
        $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        foreach ($searchColumns as $column) {
            $matches[] = "$column LIKE ? ESCAPE '!'";
            $values[] = $term;
        }
        $where[] = '(' . implode(' OR ', $matches) . ')';
    }
    foreach ($filters as $key => $value) {
        if ($value !== '') {
            $where[] = ($key === 'expiry' ? $sorts['expiry'] : 'm.' . $key) . ' = ?';
            $values[] = $value;
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = $db->prepare('SELECT COUNT(*) FROM ' . $from . $whereSql);
    $count->execute($values);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = min($page, $pages);
    $offset = ($page - 1) * $size;
    $order = $sorts[$sort] ?? $sorts[$module['sort']];
    $direction = $direction === 'desc' ? 'DESC' : 'ASC';
    $query = $db->prepare('SELECT ' . implode(', ', $select) . " FROM $from$whereSql
                          ORDER BY $order $direction, m.id ASC LIMIT $size OFFSET $offset");
    $query->execute($values);
    return ['rows' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function b2_find(PDO $db, array $module, int $id): ?array
{
    [$select, $from] = b2_query_parts($module);
    $query = $db->prepare('SELECT ' . implode(', ', $select) . " FROM $from WHERE m.id = ?");
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function b2_vehicle_images(PDO $db, int $id): array
{
    $query = $db->prepare('SELECT i.id, f.original_name FROM vehicle_images i JOIN b2_files f ON f.id = i.file_id
                           WHERE i.vehicle_id = ? ORDER BY i.id');
    $query->execute([$id]);
    return $query->fetchAll();
}

function b2_availability_counts(PDO $db, array $module): array
{
    $sql = "SELECT CASE WHEN status = 'active' THEN availability ELSE status END AS readiness, COUNT(*) AS total
            FROM " . $module['table'] . ' GROUP BY readiness';
    return array_column($db->query($sql)->fetchAll(), 'total', 'readiness');
}

function b2_insert_file(PDO $db, array $file): int
{
    $query = $db->prepare('INSERT INTO b2_files (storage_name, original_name, mime_type, size_bytes, file_data) VALUES (?, ?, ?, ?, ?)');
    $query->bindValue(1, bin2hex(random_bytes(16)));
    $query->bindValue(2, $file['name']);
    $query->bindValue(3, $file['mime']);
    $query->bindValue(4, strlen($file['data']), PDO::PARAM_INT);
    $query->bindValue(5, $file['data'], PDO::PARAM_LOB);
    $query->execute();
    return (int) $db->lastInsertId();
}

// The caller passes only fields validated by the master request handler.
function b2_write(PDO $db, array $module, ?int $id, array $values, array $uploads, string $action, int $actor): int
{
    $table = $module['table'];
    $db->beginTransaction();
    try {
        $previous = [];
        if ($id !== null) {
            $lock = $db->prepare("SELECT * FROM $table WHERE id = ? FOR UPDATE");
            $lock->execute([$id]);
            $previous = $lock->fetch();
            if ($previous === false) {
                throw new DomainException('This record no longer exists.');
            }
        }
        if ($table==='vehicles' && array_key_exists('vendor_id',$values)) {
            $changed=($id===null && !empty($values['vendor_id'])) || (string)($previous['vendor_id'] ?? '')!==(string)($values['vendor_id'] ?? '');
            if ($changed && !cab_admin_can($db,$actor,'vendors.terms.manage')) {
                throw new DomainException('Vendor commercial permission is required to change vehicle ownership.');
            }
            if ($changed && $values['vendor_id']) {
                require_once __DIR__.'/vendors.php';
                $vendor=vendor_row($db,(int)$values['vendor_id'],true);
                if (!$vendor || $vendor['status']!=='active') {throw new DomainException('Select an active vendor.');}
            }
        }
        $oldFiles = [];
        foreach ($uploads as $column => $files) {
            if ($column !== 'photos') {
                if (!empty($previous[$column])) {
                    $oldFiles[] = (int) $previous[$column];
                }
                $values[$column] = b2_insert_file($db, $files[0]);
            }
        }
        if ($action === 'remove-image') {
            $find = $db->prepare('SELECT file_id FROM vehicle_images WHERE id = ? AND vehicle_id = ? FOR UPDATE');
            $find->execute([$values['image'], $id]);
            $file = $find->fetchColumn();
            if ($file === false) {
                throw new DomainException('This photo no longer exists.');
            }
            $db->prepare('DELETE FROM vehicle_images WHERE id = ? AND vehicle_id = ?')->execute([$values['image'], $id]);
            $oldFiles[] = (int) $file;
        } elseif ($action === 'delete') {
            if ($previous['status'] !== 'inactive') {
                throw new DomainException('Deactivate this record before deleting it.');
            }
            // Restrictive foreign keys protect referenced records, including concurrent inserts.
            $db->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
            foreach (['image_id', 'photo_id'] as $column) {
                if (!empty($previous[$column])) {
                    $oldFiles[] = (int) $previous[$column];
                }
            }
        } else {
            if ($id === null) {
                $columns = implode(', ', array_keys($values));
                $slots = implode(', ', array_fill(0, count($values), '?'));
                $db->prepare("INSERT INTO $table ($columns) VALUES ($slots)")->execute(array_values($values));
                $id = (int) $db->lastInsertId();
            } else {
                $assignments = implode(' = ?, ', array_keys($values)) . ' = ?';
                $db->prepare("UPDATE $table SET $assignments WHERE id = ?")->execute(array_merge(array_values($values), [$id]));
            }
            if (!empty($uploads['photos'])) {
                $count = $db->prepare('SELECT COUNT(*) FROM vehicle_images WHERE vehicle_id = ?');
                $count->execute([$id]);
                if ((int) $count->fetchColumn() + count($uploads['photos']) > 8) {
                    throw new DomainException('A vehicle can have up to eight photos.');
                }
                $attach = $db->prepare('INSERT INTO vehicle_images (vehicle_id, file_id) VALUES (?, ?)');
                foreach ($uploads['photos'] as $photo) {
                    $attach->execute([$id, b2_insert_file($db, $photo)]);
                }
            }
        }
        foreach ($oldFiles as $fileId) {
            $db->prepare('DELETE FROM b2_files WHERE id = ?')->execute([$fileId]);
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
    }
}

function b2_record_file(PDO $db, array $module, int $id, ?int $image): ?array
{
    $table = $module['table'];
    if ($table === 'vehicles') {
        $query = $db->prepare('SELECT f.* FROM vehicle_images i JOIN b2_files f ON f.id = i.file_id
                               WHERE i.vehicle_id = ? AND i.id = ?');
        $query->execute([$id, $image]);
    } else {
        $column = !empty($module['documents']) ? 'file_id' : ($table === 'drivers' ? 'photo_id' : 'image_id');
        $query = $db->prepare("SELECT f.* FROM $table m JOIN b2_files f ON f.id = m.$column WHERE m.id = ?");
        $query->execute([$id]);
    }
    return $query->fetch() ?: null;
}
