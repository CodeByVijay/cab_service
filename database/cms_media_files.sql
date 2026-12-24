-- Apply once to installations that already have the B7 media table.
-- Keep CMS writes paused until bin/migrate-cms-media.php migrate finishes.
ALTER TABLE cms_media
    ADD file_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL AFTER height,
    ADD UNIQUE KEY uq_cms_media_file (file_path);
