<?php

function company_settings(PDO $db, string $group, bool $lock = false): array
{
    $query = $db->prepare('SELECT details FROM company_settings WHERE code=?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$group]);
    return json_decode($query->fetchColumn() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
}

function company_save(PDO $db, string $group, array $settings, int $actor, ?callable $prepare=null): void
{
    $db->beginTransaction();
    try {
        if (in_array($group,['branding','seo'],true)) {
            company_settings($db,'website',true);
            foreach ($settings as $key=>$value) {
                if (substr($key,-3)==='_id' && $value && !cms_media_row($db,$value,false,true)) {
                    throw new DomainException('Select an existing media image.');
                }
            }
        }
        if ($group==='payments') {
            company_settings($db,'website',true);
            if ($prepare) {
                $settings=$prepare($settings,company_settings($db,'payments',true));
            }
            if (!empty($settings['upi']['qr_id']) && !cms_media_row($db,(int)$settings['upi']['qr_id'],false,true)) {
                throw new DomainException('Select an existing UPI QR image.');
            }
        }
        $query = $db->prepare('UPDATE company_settings SET details=? WHERE code=?');
        $query->execute([json_encode($settings, JSON_THROW_ON_ERROR), $group]);
        cab_record_activity($db, $actor, 'settings.' . $group . '.save', 'success');
        $db->commit();
    } catch (Throwable $failure) {
        $db->rollBack();
        throw $failure;
    }
}

function company_settings_available(PDO $db): bool
{
    try {
        $db->query('SELECT code FROM company_settings LIMIT 1');
        return true;
    } catch (PDOException $failure) {
        if ($failure->getCode() === '42S02') {
            return false;
        }
        throw $failure;
    }
}
