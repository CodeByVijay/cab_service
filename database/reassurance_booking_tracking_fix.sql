-- =============================================================================
-- VeloCab Incremental CMS Correction: Homepage Reassurance Strip 4th Item
-- =============================================================================
-- Safe for existing installations (MySQL 8.x and MariaDB 10.11.20).
-- Appends "Booking Tracking | Track your booking status | map-pin" ONLY where
-- the exact original 3-item default content remains unchanged.
-- Preserves any customized CMS content and any unpublished draft changes.
-- Do NOT execute automatically; review and run manually if desired.
-- =============================================================================

START TRANSACTION;

SET @old_reassurance_items = 'Clear Fare Details | Inclusions and exclusions listed | receipt\nDirect Support | Call or message customer support | headphones\nNo Sign-Up Needed | Submit a booking request online | zap';
SET @new_reassurance_items = 'Clear Fare Details | Inclusions and exclusions listed | receipt\nDirect Support | Call or message customer support | headphones\nNo Sign-Up Needed | Submit a booking request online | zap\nBooking Tracking | Track your booking status | map-pin';

UPDATE cms_content
SET draft = CASE
        WHEN JSON_UNQUOTE(JSON_EXTRACT(draft, '$.items')) = @old_reassurance_items
            THEN JSON_SET(draft, '$.items', @new_reassurance_items)
        ELSE draft
    END,
    published = CASE
        WHEN JSON_UNQUOTE(JSON_EXTRACT(published, '$.items')) = @old_reassurance_items
            THEN JSON_SET(published, '$.items', @new_reassurance_items)
        ELSE published
    END,
    revision = revision + 1,
    published_at = CASE
        WHEN JSON_UNQUOTE(JSON_EXTRACT(published, '$.items')) = @old_reassurance_items
            THEN UTC_TIMESTAMP()
        ELSE published_at
    END
WHERE kind = 'section'
  AND code = 'reassurance'
  AND (
      JSON_UNQUOTE(JSON_EXTRACT(draft, '$.items')) = @old_reassurance_items
      OR JSON_UNQUOTE(JSON_EXTRACT(published, '$.items')) = @old_reassurance_items
  );

COMMIT;
