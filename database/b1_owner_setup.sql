-- First-time owner setup. Apply once after b1_foundation.sql on existing installations.
CREATE TABLE installation_setup (
    id TINYINT UNSIGNED NOT NULL,
    completed_at DATETIME(6) NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT ck_installation_setup_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO installation_setup (id, completed_at)
SELECT 1, IF(EXISTS(SELECT 1 FROM admin_users), UTC_TIMESTAMP(6), NULL);
