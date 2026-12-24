-- VeloCab E4.2: Secure Direct Tracking Links & Automatic Final Invoice Tracking
-- Compatible with MySQL 8.0+ and MariaDB 10.11.20+.
-- Apply manually once after E3.4 and booking_tracking_settings.sql.
-- Do NOT re-run if columns already exist.
-- Fresh installations import database/cab.sql only.
-- Keeps existing table count at 60 tables and preserves all existing data.

ALTER TABLE bookings
    ADD COLUMN direct_tracking_hash BINARY(32) DEFAULT NULL AFTER tracking_hash,
    ADD COLUMN direct_tracking_expires_at DATETIME DEFAULT NULL AFTER direct_tracking_hash,
    ADD COLUMN direct_tracking_revoked_at DATETIME DEFAULT NULL AFTER direct_tracking_expires_at,
    ADD COLUMN auto_invoice_status VARCHAR(16) DEFAULT NULL AFTER credit_exception,
    ADD COLUMN auto_invoice_error VARCHAR(255) DEFAULT NULL AFTER auto_invoice_status,
    ADD COLUMN auto_invoice_attempted_at DATETIME DEFAULT NULL AFTER auto_invoice_error,
    ADD UNIQUE KEY uq_booking_direct_tracking (direct_tracking_hash);
