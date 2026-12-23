<?php

function cab_find_admin(PDO $db, string $identifier): ?array
{
    $column = strpos($identifier, '@') === false ? 'username' : 'email';
    $query = $db->prepare('SELECT id, password_hash, status, session_version
                           FROM admin_users WHERE ' . $column . ' = ?');
    $query->execute([$identifier]);
    $user = $query->fetch();

    return $user ?: null;
}

function cab_authenticated_admin(PDO $db, int $id): ?array
{
    $query = $db->prepare('SELECT a.id, a.display_name, a.email, a.session_version, a.owner_slot, r.name AS role
                           FROM admin_users a JOIN roles r ON r.id = a.role_id
                           WHERE a.id = ? AND a.status = ?');
    $query->execute([$id, 'active']);
    $user = $query->fetch();
    return $user ?: null;
}

function cab_admin_can(PDO $db, int $id, string $permission): bool
{
    $query = $db->prepare('SELECT 1 FROM admin_users a
                           JOIN permissions p ON p.code = ?
                           LEFT JOIN role_permissions rp ON rp.permission_id = p.id AND rp.role_id = a.role_id
                           WHERE a.id = ? AND a.status = ?
                             AND (a.owner_slot = 1 OR rp.role_id IS NOT NULL)');
    $query->execute([$permission, $id, 'active']);
    return (bool) $query->fetchColumn();
}

function cab_record_login(PDO $db, array $user, string $hash): bool
{
    $query = $db->prepare('UPDATE admin_users SET password_hash = ?, last_login_at = UTC_TIMESTAMP(6)
                           WHERE id = ? AND password_hash = ? AND session_version = ? AND status = ?');
    $query->execute([$hash, $user['id'], $user['password_hash'], $user['session_version'], 'active']);
    return $query->rowCount() === 1;
}

function cab_record_activity(PDO $db, ?int $actor, string $action, string $outcome): void
{
    static $requestId;
    if ($requestId === null) {
        $requestId = bin2hex(random_bytes(16));
    }
    $query = $db->prepare('INSERT INTO activity_logs (actor_id, action, outcome, request_id) VALUES (?, ?, ?, ?)');
    $query->execute([$actor, $action, $outcome, $requestId]);
}

function cab_rate_attempt(PDO $db, string $action, string $bucket, int $windowSeconds): int
{
    $window = intdiv(time(), $windowSeconds) * $windowSeconds;
    $query = $db->prepare('INSERT INTO rate_limits (action, bucket_hash, window_start, expires_at, attempts)
                           VALUES (?, ?, ?, ?, LAST_INSERT_ID(1))
                           ON DUPLICATE KEY UPDATE attempts = LAST_INSERT_ID(LEAST(attempts + 1, 1000000))');
    $query->execute([
        $action, hash('sha256', $bucket, true), gmdate('Y-m-d H:i:s', $window),
        gmdate('Y-m-d H:i:s', $window + $windowSeconds),
    ]);

    return (int) $db->lastInsertId();
}

function cab_create_owner(PDO $db, string $username, string $email, string $name, string $hash): int
{
    $query = $db->prepare('INSERT INTO admin_users (role_id, username, email, display_name, password_hash, owner_slot)
                           SELECT id, ?, ?, ?, ?, 1 FROM roles WHERE code = ?');
    $query->execute([$username, $email, $name, $hash, 'owner']);
    if ($query->rowCount() !== 1) {
        throw new RuntimeException('The owner role has not been installed.');
    }
    return (int) $db->lastInsertId();
}

function cab_store_reset(PDO $db, int $userId, string $digest): void
{
    $query = $db->prepare('INSERT INTO password_resets (admin_user_id, token_hash, expires_at)
                           VALUES (?, ?, UTC_TIMESTAMP(6) + INTERVAL 30 MINUTE)');
    $query->execute([$userId, $digest]);
}

function cab_reset_candidate(PDO $db, string $digest): ?int
{
    $query = $db->prepare('SELECT r.admin_user_id FROM password_resets r
                           JOIN admin_users a ON a.id = r.admin_user_id
                           WHERE r.token_hash = ? AND r.used_at IS NULL
                             AND r.expires_at > UTC_TIMESTAMP(6) AND a.status = ?');
    $query->execute([$digest, 'active']);
    $id = $query->fetchColumn();
    return $id === false ? null : (int) $id;
}

// The caller runs this operation and its audit write in one transaction.
function cab_consume_reset(PDO $db, string $digest, string $hash): ?int
{
    if (!$db->inTransaction()) {
        throw new LogicException('A password reset requires a transaction.');
    }

    $userId = cab_reset_candidate($db, $digest);
    if ($userId === null) {
        return null;
    }

    $lock = $db->prepare('SELECT status FROM admin_users WHERE id = ? FOR UPDATE');
    $lock->execute([$userId]);
    if ($lock->fetchColumn() !== 'active') {
        return null;
    }

    $consume = $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP(6)
                             WHERE admin_user_id = ? AND token_hash = ? AND used_at IS NULL
                               AND expires_at > UTC_TIMESTAMP(6)');
    $consume->execute([$userId, $digest]);
    if ($consume->rowCount() !== 1) {
        return null;
    }

    $update = $db->prepare('UPDATE admin_users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?');
    $update->execute([$hash, $userId]);

    $invalidate = $db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP(6)
                                WHERE admin_user_id = ? AND used_at IS NULL');
    $invalidate->execute([$userId]);
    return $userId;
}
