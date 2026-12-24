-- VeloCab E4.3: Email, WhatsApp & Automatic Notification Delivery
-- Compatible with MySQL 8.0+ and MariaDB 10.11.20+.
-- Apply manually once after E4.2 (e4_2_secure_tracking_billing.sql).
-- Do NOT re-run if columns already exist.
-- Fresh installations import database/cab.sql only.
-- Keeps existing table count at 60 tables, 130 notification templates and 22 notification events.

ALTER TABLE notification_queue
    MODIFY COLUMN status ENUM('pending', 'processing', 'accepted', 'sent', 'failed', 'skipped', 'cancelled') NOT NULL DEFAULT 'pending',
    ADD COLUMN locked_at DATETIME(6) NULL DEFAULT NULL AFTER sent_at,
    ADD COLUMN worker_id VARCHAR(64) NULL DEFAULT NULL AFTER locked_at,
    ADD COLUMN next_attempt_at DATETIME(6) NULL DEFAULT NULL AFTER worker_id,
    ADD COLUMN max_retries SMALLINT UNSIGNED NOT NULL DEFAULT 3 AFTER retry_count,
    ADD COLUMN payload_json TEXT NULL AFTER failure_reason,
    ADD KEY ix_notification_queue_claim (status, next_attempt_at, scheduled_at, locked_at);

ALTER TABLE notification_attempts
    MODIFY COLUMN status ENUM('accepted', 'sent', 'failed', 'skipped') NOT NULL,
    ADD COLUMN provider_message_id VARCHAR(120) NOT NULL DEFAULT '' AFTER status;
