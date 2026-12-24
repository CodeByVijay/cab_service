-- Collector custody and deposits. Apply once after the existing migrations.
ALTER TABLE payments ADD collector_driver_id BIGINT UNSIGNED DEFAULT NULL,
    ADD KEY ix_cash_driver (collector_driver_id,method,status),
    ADD KEY ix_cash_staff (collected_by,method,status),
    ADD CONSTRAINT fk_payment_collector_driver FOREIGN KEY (collector_driver_id) REFERENCES drivers(id);

CREATE TABLE cash_deposits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key BINARY(32) NOT NULL,
    collector_staff_id BIGINT UNSIGNED DEFAULT NULL,
    collector_driver_id BIGINT UNSIGNED DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    method VARCHAR(12) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    deposited_at DATETIME NOT NULL,
    received_by BIGINT UNSIGNED NOT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    verified_by BIGINT UNSIGNED DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    rejected_by BIGINT UNSIGNED DEFAULT NULL,
    rejected_at DATETIME DEFAULT NULL,
    reversed_by BIGINT UNSIGNED DEFAULT NULL,
    reversed_at DATETIME DEFAULT NULL,
    decision_reason VARCHAR(400) DEFAULT NULL,
    reversal_reason VARCHAR(400) DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    proof_mime VARCHAR(24) DEFAULT NULL,
    proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    active_reference VARCHAR(120) GENERATED ALWAYS AS
        (CASE WHEN status IN ('pending','verified') THEN NULLIF(TRIM(reference),'') END) STORED,
    PRIMARY KEY(id),
    UNIQUE KEY uq_cash_deposit_request (request_key),
    UNIQUE KEY uq_cash_deposit_reference (method,active_reference),
    KEY ix_cash_deposit_staff (collector_staff_id,currency,status),
    KEY ix_cash_deposit_driver (collector_driver_id,currency,status),
    KEY ix_cash_deposit_date (deposited_at,id),
    CHECK (amount>0),
    CHECK ((collector_staff_id IS NULL) <> (collector_driver_id IS NULL)),
    FOREIGN KEY (collector_staff_id) REFERENCES admin_users(id),
    FOREIGN KEY (collector_driver_id) REFERENCES drivers(id),
    FOREIGN KEY (received_by) REFERENCES admin_users(id),
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY (verified_by) REFERENCES admin_users(id),
    FOREIGN KEY (rejected_by) REFERENCES admin_users(id),
    FOREIGN KEY (reversed_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(code,description) VALUES
 ('payments.cash-collections.view','View cash collections and deposits'),
 ('payments.cash-collections.deposit','Record cash deposits'),
 ('payments.cash-collections.deposit-verify','Verify or reject cash deposits'),
 ('payments.cash-collections.reverse','Reverse cash deposits');
INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.code='owner'
AND p.code IN ('payments.cash-collections.view',
 'payments.cash-collections.deposit','payments.cash-collections.deposit-verify','payments.cash-collections.reverse');
