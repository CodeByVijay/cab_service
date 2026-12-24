<?php

require_once __DIR__.'/cms-media.php';

function cms_media_migrate(PDO $db,bool $restore): int
{
    $columns = $db->query('SHOW COLUMNS FROM cms_media')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('file_path',$columns,true)) {
        throw new RuntimeException('Apply cms_media_files.sql before migrating an existing installation.');
    }
    if ($restore && !in_array('image_data',$columns,true)) {
        $db->exec('ALTER TABLE cms_media ADD image_data MEDIUMBLOB DEFAULT NULL AFTER file_path');
    } elseif (!$restore && !in_array('image_data',$columns,true)) {
        throw new RuntimeException('The media table already uses file storage.');
    }

    $db->beginTransaction();
    try {
        company_settings($db,'website',true);
        $query = $db->prepare('SELECT id,public_key,mime,size_bytes,file_path,image_data
            FROM cms_media WHERE id>? ORDER BY id LIMIT 1 FOR UPDATE');
        $save = $db->prepare($restore ? 'UPDATE cms_media SET image_data=? WHERE id=?'
            : 'UPDATE cms_media SET file_path=? WHERE id=?');
        $id = 0;
        $count = 0;
        while (true) {
            $query->execute([$id]);
            $media = $query->fetch();
            $query->closeCursor();
            if (!$media) {
                break;
            }
            $id = (int)$media['id'];
            $name = cms_media_file_name($media['public_key'],$media['mime']);
            $legacy = $media['image_data'];
            if (!$restore && (!is_string($legacy) || strlen($legacy)!==(int)$media['size_bytes'])) {
                throw new RuntimeException('The original bytes are missing or incomplete for media ID '.$id.'.');
            }
            if ($media['file_path']!==null && $media['file_path']!==$name) {
                throw new RuntimeException('Unexpected file path for media ID '.$id.'.');
            }
            $media['file_path'] = $name;
            $path = cms_media_file_path($name);
            if (!$restore && !file_exists($path)) {
                cms_media_write_file($name,$legacy);
            }
            $bytes = cms_media_file_bytes($media);
            if ($bytes===null || ($legacy!==null && !hash_equals(hash('sha256',$legacy),hash('sha256',$bytes)))) {
                throw new RuntimeException('File verification failed for media ID '.$id.'.');
            }
            $save->execute([$restore ? $bytes : $name,$id]);
            $count++;
        }
        $db->commit();
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $failure;
    }

    // MySQL and MariaDB commit DDL separately. CMS writes stay paused for both steps.
    if ($restore) {
        $db->exec('ALTER TABLE cms_media MODIFY image_data MEDIUMBLOB NOT NULL,
            DROP INDEX uq_cms_media_file, DROP COLUMN file_path');
    } else {
        $db->exec('ALTER TABLE cms_media MODIFY file_path VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
            DROP COLUMN image_data');
    }
    return $count;
}
