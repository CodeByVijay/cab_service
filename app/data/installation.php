<?php

require_once __DIR__ . '/auth.php';

function cab_installation_complete(PDO $db, bool $lock = false): bool
{
    $query = $db->query(
        'SELECT completed_at FROM installation_setup WHERE id = 1' . ($lock ? ' FOR UPDATE' : '')
    );
    $installation = $query->fetch();
    if ($installation === false) {
        throw new RuntimeException('The installation record is missing.');
    }
    return $installation['completed_at'] !== null;
}

function cab_install_owner(PDO $db, string $username, string $email, string $name, string $passwordHash): bool
{
    $db->beginTransaction();
    try {
        if (cab_installation_complete($db, true)) {
            $db->rollBack();
            return false;
        }

        $id = cab_create_owner($db, $username, $email, $name, $passwordHash);
        cab_record_activity($db, $id, 'auth.owner.create', 'success');
        $db->exec('UPDATE installation_setup SET completed_at = UTC_TIMESTAMP(6) WHERE id = 1');
        $db->commit();
        return true;
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $failure;
    }
}
