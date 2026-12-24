<?php
/**
 * Data/Model functions for Admin Users, Roles & Permissions, Activity Logs, and My Account.
 * Reuses existing auth tables, permissions, owner triggers and cab_record_activity().
 */

function staff_module_labels(): array
{
    return [
        'dashboard'     => 'Dashboard',
        'bookings'      => 'Bookings',
        'crm'           => 'Customers & CRM',
        'fleet'         => 'Fleet Management',
        'drivers'       => 'Driver Management',
        'locations'     => 'Locations & Routes',
        'pricing'       => 'Pricing & Packages',
        'payments'      => 'Payments & Billing',
        'website'       => 'Website Management',
        'reports'       => 'Reports',
        'notifications' => 'Notifications',
        'users'         => 'Users & Permissions',
        'settings'      => 'Settings',
        'account'       => 'My Account',
    ];
}

function staff_text($value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $clean = trim(preg_replace('/\s+/', ' ', $value));
    return mb_substr($clean, 0, $max, 'UTF-8');
}

function staff_valid_mobile(string $mobile): bool
{
    return $mobile === '' || (bool) preg_match('/\A\+?[0-9][0-9\s\-]{6,18}\z/', $mobile);
}

function staff_actor_is_owner(PDO $db, int $actorId): bool
{
    $stmt = $db->prepare('SELECT owner_slot FROM admin_users WHERE id = ? AND status = ?');
    $stmt->execute([$actorId, 'active']);
    return (int) $stmt->fetchColumn() === 1;
}

function staff_actor_permission_ids(PDO $db, int $actorId): array
{
    if (staff_actor_is_owner($db, $actorId)) {
        return array_map('intval', $db->query('SELECT id FROM permissions ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    }
    $stmt = $db->prepare('SELECT rp.permission_id
                          FROM admin_users a
                          JOIN role_permissions rp ON rp.role_id = a.role_id
                          WHERE a.id = ? AND a.status = ?');
    $stmt->execute([$actorId, 'active']);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function staff_role_permission_ids(PDO $db, int $roleId): array
{
    $stmt = $db->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
    $stmt->execute([$roleId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function staff_role_within_actor_scope(PDO $db, int $roleId, int $actorId): bool
{
    if (staff_actor_is_owner($db, $actorId)) {
        return true;
    }
    $roleStmt = $db->prepare('SELECT code FROM roles WHERE id = ?');
    $roleStmt->execute([$roleId]);
    $code = $roleStmt->fetchColumn();
    if ($code === false || $code === 'owner') {
        return false;
    }
    $allowed = array_flip(staff_actor_permission_ids($db, $actorId));
    foreach (staff_role_permission_ids($db, $roleId) as $permId) {
        if (!isset($allowed[$permId])) {
            return false;
        }
    }
    return true;
}

function staff_must_change_password(PDO $db, int $userId): bool
{
    try {
        $stmt = $db->prepare('SELECT must_change_password FROM admin_users WHERE id = ? AND status = ?');
        $stmt->execute([$userId, 'active']);
        return (int) $stmt->fetchColumn() === 1;
    } catch (PDOException $e) {
        // Migration staff_account_fields.sql may not be applied yet on an existing DB.
        return false;
    }
}

function staff_list(PDO $db, array $filters = [], int $page = 1, int $size = 25): array
{
    $page = max(1, $page);
    $size = in_array($size, [10, 25, 50, 100], true) ? $size : 25;
    $where = [];
    $params = [];

    $search = staff_text($filters['q'] ?? '', 100);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $where[] = '(a.display_name LIKE ? OR a.username LIKE ? OR a.email LIKE ? OR COALESCE(a.mobile, \'\') LIKE ? OR r.name LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $status = $filters['status'] ?? '';
    if (in_array($status, ['active', 'inactive'], true)) {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }
    $roleId = filter_var($filters['role_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($roleId !== false && $roleId !== null) {
        $where[] = 'a.role_id = ?';
        $params[] = $roleId;
    }

    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStmt = $db->prepare('SELECT COUNT(*) FROM admin_users a JOIN roles r ON r.id = a.role_id' . $sqlWhere);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = min($page, $pages);
    $offset = ($page - 1) * $size;

    $stmt = $db->prepare('SELECT a.id, a.role_id, a.username, a.email, a.mobile, a.display_name, a.status,
                                 a.owner_slot, a.must_change_password, a.last_login_at, a.created_at,
                                 r.name AS role_name, r.code AS role_code
                          FROM admin_users a
                          JOIN roles r ON r.id = a.role_id'
                          . $sqlWhere . '
                          ORDER BY a.owner_slot DESC, a.display_name ASC
                          LIMIT ' . (int) $size . ' OFFSET ' . (int) $offset);
    $stmt->execute($params);
    return [
        'rows'  => $stmt->fetchAll(),
        'total' => $total,
        'page'  => $page,
        'pages' => $pages,
        'size'  => $size,
    ];
}

function staff_find(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT a.id, a.role_id, a.username, a.email, a.mobile, a.display_name, a.status,
                                 a.owner_slot, a.must_change_password, a.session_version, a.last_login_at, a.created_at,
                                 r.name AS role_name, r.code AS role_code
                          FROM admin_users a
                          JOIN roles r ON r.id = a.role_id
                          WHERE a.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function staff_assignable_roles(PDO $db, int $actorId): array
{
    $isOwner = staff_actor_is_owner($db, $actorId);
    $rows = $db->query('SELECT id, code, name FROM roles ORDER BY (code = \'owner\') DESC, name ASC')->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        if ($isOwner || staff_role_within_actor_scope($db, (int) $row['id'], $actorId)) {
            $result[] = $row;
        }
    }
    return $result;
}

function staff_save(PDO $db, ?int $id, array $input, int $actorId): int
{
    $isEdit = $id !== null;
    $existing = $isEdit ? staff_find($db, $id) : null;
    if ($isEdit && !$existing) {
        throw new DomainException('Staff account not found.');
    }

    $actorIsOwner = staff_actor_is_owner($db, $actorId);
    $targetIsOwner = $existing && (int) $existing['owner_slot'] === 1;
    if ($targetIsOwner && !$actorIsOwner) {
        throw new DomainException('Only the owner account can update owner profile details.');
    }

    $displayName = staff_text($input['display_name'] ?? '', 120);
    $email = strtolower(staff_text($input['email'] ?? '', 254));
    $mobile = staff_text($input['mobile'] ?? '', 20);
    $username = $isEdit ? $existing['username'] : strtolower(staff_text($input['username'] ?? '', 80));
    $roleId = $targetIsOwner
        ? (int) $existing['role_id']
        : (int) filter_var($input['role_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $targetIsOwner ? 'active' : (($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active');
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    $passwordConfirm = is_string($input['password_confirm'] ?? null) ? $input['password_confirm'] : '';
    $requireChange = isset($input['must_change_password']) && $input['must_change_password'] === '1';

    if ($displayName === '') {
        throw new DomainException('Enter the staff member full name.');
    }
    if (!$isEdit && !preg_match('/\A[a-z0-9][a-z0-9._-]{2,79}\z/', $username)) {
        throw new DomainException('Username must be 3–80 characters using letters, numbers, dots, underscores or hyphens.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid email address.');
    }
    if (!staff_valid_mobile($mobile)) {
        throw new DomainException('Enter a valid mobile number or leave it blank.');
    }
    if ($roleId <= 0) {
        throw new DomainException('Select a role for this staff member.');
    }
    if ($targetIsOwner && $status !== 'active') {
        throw new DomainException('The owner account must remain active.');
    }
    if ($isEdit && $id === $actorId && $status !== 'active') {
        throw new DomainException('You cannot deactivate your own account.');
    }

    $roleStmt = $db->prepare('SELECT id, code FROM roles WHERE id = ?');
    $roleStmt->execute([$roleId]);
    $role = $roleStmt->fetch();
    if (!$role) {
        throw new DomainException('Selected role does not exist.');
    }
    if (!$targetIsOwner && $role['code'] === 'owner') {
        throw new DomainException('The Owner Administrator role cannot be assigned to another account.');
    }
    if (!$targetIsOwner && !staff_role_within_actor_scope($db, $roleId, $actorId)) {
        throw new DomainException('You cannot assign a role with permissions outside your authorized scope.');
    }

    if (!$isEdit) {
        if ($password === '' || $password !== $passwordConfirm || !cab_valid_new_password($password)) {
            throw new DomainException(CAB_ADMIN_PASSWORD_RULE_MESSAGE);
        }
    } elseif ($password !== '' || $passwordConfirm !== '') {
        if ($password !== $passwordConfirm || !cab_valid_new_password($password)) {
            throw new DomainException(CAB_ADMIN_PASSWORD_RULE_MESSAGE);
        }
    }

    $db->beginTransaction();
    try {
        if (!$isEdit) {
            $stmt = $db->prepare('INSERT INTO admin_users
                (role_id, username, email, mobile, display_name, password_hash, status, must_change_password)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
            $stmt->execute([
                $roleId, $username, $email, $mobile !== '' ? $mobile : null,
                $displayName, cab_hash_password($password), $status,
            ]);
            $savedId = (int) $db->lastInsertId();
            cab_record_activity($db, $actorId, 'users.admin-users.create', 'success');
        } else {
            $roleChanged = $roleId !== (int) $existing['role_id'];
            $deactivated = $existing['status'] === 'active' && $status === 'inactive';
            $bumpSession = $roleChanged || $deactivated || $password !== '';
            $sql = 'UPDATE admin_users SET role_id = ?, email = ?, mobile = ?, display_name = ?, status = ?';
            $params = [$roleId, $email, $mobile !== '' ? $mobile : null, $displayName, $status];
            if ($password !== '') {
                $sql .= ', password_hash = ?, must_change_password = ?';
                $params[] = cab_hash_password($password);
                $params[] = $requireChange ? 1 : 0;
            }
            if ($bumpSession) {
                $sql .= ', session_version = session_version + 1';
            }
            $sql .= ' WHERE id = ?';
            $params[] = $id;
            $db->prepare($sql)->execute($params);
            $savedId = $id;
            cab_record_activity($db, $actorId, 'users.admin-users.edit', 'success');
        }
        $db->commit();
        return $savedId;
    } catch (PDOException $e) {
        $db->rollBack();
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('That username or email address is already in use.');
        }
        throw $e;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function staff_set_status(PDO $db, int $id, string $status, int $actorId): void
{
    if (!in_array($status, ['active', 'inactive'], true)) {
        throw new DomainException('Invalid account status.');
    }
    $target = staff_find($db, $id);
    if (!$target) {
        throw new DomainException('Staff account not found.');
    }
    if ((int) $target['owner_slot'] === 1) {
        throw new DomainException('The owner account cannot be deactivated.');
    }
    if ($id === $actorId && $status === 'inactive') {
        throw new DomainException('You cannot deactivate your own account.');
    }
    if (!staff_actor_is_owner($db, $actorId) && !staff_role_within_actor_scope($db, (int) $target['role_id'], $actorId)) {
        throw new DomainException('You cannot change the status of an account outside your permission scope.');
    }
    $sql = $status === 'inactive'
        ? 'UPDATE admin_users SET status = ?, session_version = session_version + 1 WHERE id = ?'
        : 'UPDATE admin_users SET status = ? WHERE id = ?';
    $db->prepare($sql)->execute([$status, $id]);
    cab_record_activity($db, $actorId, 'users.admin-users.deactivate', 'success');
}

function staff_roles_list(PDO $db): array
{
    $sql = 'SELECT r.id, r.code, r.name, r.created_at,
                   COUNT(DISTINCT a.id) AS user_count,
                   COUNT(DISTINCT rp.permission_id) AS permission_count
            FROM roles r
            LEFT JOIN admin_users a ON a.role_id = r.id
            LEFT JOIN role_permissions rp ON rp.role_id = r.id
            GROUP BY r.id, r.code, r.name, r.created_at
            ORDER BY (r.code = \'owner\') DESC, r.name ASC';
    return $db->query($sql)->fetchAll();
}

function staff_role_find(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT r.id, r.code, r.name, r.created_at,
                                 (SELECT COUNT(*) FROM admin_users a WHERE a.role_id = r.id) AS user_count
                          FROM roles r WHERE r.id = ?');
    $stmt->execute([$id]);
    $role = $stmt->fetch();
    if (!$role) {
        return null;
    }
    $role['permission_ids'] = staff_role_permission_ids($db, $id);
    return $role;
}

function staff_permissions_grouped(PDO $db): array
{
    $labels = staff_module_labels();
    $rows = $db->query('SELECT id, code, description FROM permissions ORDER BY code ASC')->fetchAll();
    $groups = [];
    foreach ($rows as $row) {
        $parts = explode('.', $row['code']);
        $module = $parts[0];
        if (!isset($groups[$module])) {
            $groups[$module] = [
                'code'        => $module,
                'label'       => $labels[$module] ?? ucfirst($module),
                'permissions' => [],
            ];
        }
        $groups[$module]['permissions'][] = [
            'id'          => (int) $row['id'],
            'code'        => $row['code'],
            'description' => $row['description'],
            'action'      => $parts[count($parts) - 1],
        ];
    }
    return $groups;
}

function staff_role_slug(string $name): string
{
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    return substr($slug, 0, 60);
}

function staff_role_save(PDO $db, ?int $id, string $name, string $code, array $permissionIds, int $actorId): int
{
    $name = staff_text($name, 100);
    if ($name === '') {
        throw new DomainException('Enter a role name.');
    }
    $isEdit = $id !== null;
    $existing = $isEdit ? staff_role_find($db, $id) : null;
    if ($isEdit && !$existing) {
        throw new DomainException('Role not found.');
    }
    if ($existing && $existing['code'] === 'owner') {
        throw new DomainException('The Owner Administrator role is protected and cannot be modified.');
    }

    $slug = $isEdit ? $existing['code'] : staff_role_slug($code !== '' ? $code : $name);
    if (!$isEdit && ($slug === '' || $slug === 'owner' || !preg_match('/\A[a-z0-9][a-z0-9-]{1,59}\z/', $slug))) {
        throw new DomainException('Enter a valid unique role code (letters, numbers and hyphens).');
    }

    $allValidIds = array_map('intval', $db->query('SELECT id FROM permissions')->fetchAll(PDO::FETCH_COLUMN));
    $validMap = array_flip($allValidIds);
    $requestedIds = [];
    foreach ($permissionIds as $rawId) {
        $permId = (int) $rawId;
        if ($permId > 0 && isset($validMap[$permId])) {
            $requestedIds[$permId] = $permId;
        }
    }

    $isOwner = staff_actor_is_owner($db, $actorId);
    $actorAllowed = array_flip(staff_actor_permission_ids($db, $actorId));
    if (!$isOwner) {
        if ($existing && !staff_role_within_actor_scope($db, $id, $actorId)) {
            throw new DomainException('You cannot modify a role with permissions outside your authorized scope.');
        }
        foreach ($requestedIds as $permId) {
            if (!isset($actorAllowed[$permId])) {
                throw new DomainException('You cannot grant permissions outside your authorized scope.');
            }
        }
    }

    $db->beginTransaction();
    try {
        if (!$isEdit) {
            $stmt = $db->prepare('INSERT INTO roles (code, name) VALUES (?, ?)');
            $stmt->execute([$slug, $name]);
            $savedId = (int) $db->lastInsertId();
            $action = 'users.roles-permissions.create';
        } else {
            $db->prepare('UPDATE roles SET name = ? WHERE id = ?')->execute([$name, $id]);
            $db->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$id]);
            $savedId = $id;
            $action = 'users.roles-permissions.edit';
        }

        if ($requestedIds) {
            $insert = $db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($requestedIds as $permId) {
                $insert->execute([$savedId, $permId]);
            }
        }

        if ($isEdit) {
            $db->prepare('UPDATE admin_users SET session_version = session_version + 1 WHERE role_id = ?')->execute([$savedId]);
        }

        cab_record_activity($db, $actorId, $action, 'success');
        $db->commit();
        return $savedId;
    } catch (PDOException $e) {
        $db->rollBack();
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('A role with that code already exists.');
        }
        throw $e;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function staff_activity_actors(PDO $db): array
{
    return $db->query('SELECT id, display_name, username FROM admin_users ORDER BY display_name ASC')->fetchAll();
}

function staff_activity_modules(PDO $db): array
{
    $rows = $db->query('SELECT DISTINCT SUBSTRING_INDEX(action, \'.\', 1) AS module FROM activity_logs ORDER BY module ASC')->fetchAll(PDO::FETCH_COLUMN);
    $labels = staff_module_labels();
    $result = [];
    foreach ($rows as $code) {
        if ($code === '') {
            continue;
        }
        $result[$code] = $labels[$code] ?? ucfirst($code);
    }
    return $result;
}

function staff_safe_details(?string $json): array
{
    if ($json === null || $json === '') {
        return [];
    }
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [];
    }
    $safe = [];
    foreach ($decoded as $key => $value) {
        if (preg_match('/password|token|secret|hash|csrf|cookie|session|key/i', (string) $key)) {
            continue;
        }
        $safe[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
    }
    return $safe;
}

function staff_activity_list(PDO $db, array $filters = [], int $page = 1, int $size = 25): array
{
    $page = max(1, $page);
    $size = in_array($size, [10, 25, 50, 100], true) ? $size : 25;
    $where = [];
    $params = [];

    $actorId = filter_var($filters['actor_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($actorId !== false && $actorId !== null) {
        $where[] = 'l.actor_id = ?';
        $params[] = $actorId;
    }
    $module = staff_text($filters['module'] ?? '', 40);
    if ($module !== '' && preg_match('/\A[a-z0-9_-]+\z/', $module)) {
        $where[] = 'l.action LIKE ?';
        $params[] = $module . '.%';
    }
    $outcome = $filters['outcome'] ?? '';
    if (in_array($outcome, ['success', 'denied', 'throttled', 'failed'], true)) {
        $where[] = 'l.outcome = ?';
        $params[] = $outcome;
    }
    $dateFrom = staff_text($filters['date_from'] ?? '', 10);
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFrom)) {
        $where[] = 'l.created_at >= ?';
        $params[] = $dateFrom . ' 00:00:00';
    }
    $dateTo = staff_text($filters['date_to'] ?? '', 10);
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateTo)) {
        $where[] = 'l.created_at <= ?';
        $params[] = $dateTo . ' 23:59:59.999999';
    }
    $search = staff_text($filters['q'] ?? '', 100);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $where[] = '(l.action LIKE ? OR l.outcome LIKE ? OR COALESCE(a.display_name, \'\') LIKE ? OR COALESCE(a.username, \'\') LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }

    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStmt = $db->prepare('SELECT COUNT(*) FROM activity_logs l LEFT JOIN admin_users a ON a.id = l.actor_id' . $sqlWhere);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = min($page, $pages);
    $offset = ($page - 1) * $size;

    $stmt = $db->prepare('SELECT l.id, l.actor_id, l.action, l.outcome, l.request_id, l.details, l.created_at,
                                 a.display_name, a.username
                          FROM activity_logs l
                          LEFT JOIN admin_users a ON a.id = l.actor_id'
                          . $sqlWhere . '
                          ORDER BY l.created_at DESC, l.id DESC
                          LIMIT ' . (int) $size . ' OFFSET ' . (int) $offset);
    $stmt->execute($params);
    return [
        'rows'  => $stmt->fetchAll(),
        'total' => $total,
        'page'  => $page,
        'pages' => $pages,
        'size'  => $size,
    ];
}

function staff_profile_update(PDO $db, int $userId, string $displayName, string $email, string $mobile): void
{
    $displayName = staff_text($displayName, 120);
    $email = strtolower(staff_text($email, 254));
    $mobile = staff_text($mobile, 20);
    if ($displayName === '') {
        throw new DomainException('Enter your full name.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Enter a valid email address.');
    }
    if (!staff_valid_mobile($mobile)) {
        throw new DomainException('Enter a valid mobile number or leave it blank.');
    }
    try {
        $db->prepare('UPDATE admin_users SET display_name = ?, email = ?, mobile = ? WHERE id = ?')
            ->execute([$displayName, $email, $mobile !== '' ? $mobile : null, $userId]);
        cab_record_activity($db, $userId, 'account.my-profile.edit', 'success');
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('That email address is already in use by another account.');
        }
        throw $e;
    }
}

function staff_change_own_password(PDO $db, int $userId, string $currentPassword, string $newPassword): int
{
    if (!cab_valid_new_password($newPassword)) {
        throw new DomainException(CAB_ADMIN_PASSWORD_RULE_MESSAGE);
    }
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT password_hash, session_version, status FROM admin_users WHERE id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row || $row['status'] !== 'active') {
            throw new DomainException('Account is unavailable.');
        }
        if (!password_verify($currentPassword, $row['password_hash'])) {
            cab_record_activity($db, $userId, 'account.change-password.change', 'denied');
            $db->commit();
            throw new DomainException('Current password is incorrect.');
        }
        $newVersion = ((int) $row['session_version']) + 1;
        $db->prepare('UPDATE admin_users
                      SET password_hash = ?, session_version = ?, must_change_password = 0
                      WHERE id = ?')
            ->execute([cab_hash_password($newPassword), $newVersion, $userId]);
        $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP(6) WHERE admin_user_id = ? AND used_at IS NULL')
            ->execute([$userId]);
        cab_record_activity($db, $userId, 'account.change-password.change', 'success');
        $db->commit();
        return $newVersion;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
