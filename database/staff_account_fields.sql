-- Adds optional staff mobile number and first-login password change flag.
-- Apply once after E2. Fresh installations import database/cab.sql only.
ALTER TABLE admin_users
    ADD COLUMN mobile VARCHAR(20) NULL DEFAULT NULL AFTER email,
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER owner_slot;
