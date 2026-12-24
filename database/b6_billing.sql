
-- Payments, billing and shared company settings. Apply once after b5_bookings.sql.
CREATE TABLE company_settings (
    code VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    details JSON NOT NULL,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO company_settings (code,details) VALUES
    ('identity','{}'),('branding','{}'),('contact','{}'),('seo','{}'),('tax','{}'),('payments','{}');

CREATE TABLE payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    request_key BINARY(32) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    status VARCHAR(12) NOT NULL,
    purpose VARCHAR(12) NOT NULL,
    paid_at DATETIME NOT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    verified_by BIGINT UNSIGNED DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    reversed_by BIGINT UNSIGNED DEFAULT NULL,
    reversed_at DATETIME DEFAULT NULL,
    reversal_reason VARCHAR(400) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_payment_request (request_key),
    UNIQUE KEY uq_payment_reference (method,reference),
    KEY ix_payment_booking (booking_id,status), KEY ix_payment_date (paid_at,id),
    KEY ix_payment_verified (verified_at,id), KEY ix_payment_reversed (reversed_at,id),
    CHECK (amount > 0),
    FOREIGN KEY (booking_id) REFERENCES bookings (id),
    FOREIGN KEY (recorded_by) REFERENCES admin_users (id),
    FOREIGN KEY (verified_by) REFERENCES admin_users (id),
    FOREIGN KEY (reversed_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refunds (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id BIGINT UNSIGNED NOT NULL,
    request_key BINARY(32) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reason VARCHAR(400) NOT NULL,
    status VARCHAR(12) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin DEFAULT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED DEFAULT NULL,
    processed_by BIGINT UNSIGNED DEFAULT NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL,
    processed_at DATETIME DEFAULT NULL,
    history JSON NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_refund_request (request_key),
    UNIQUE KEY uq_refund_reference (method,reference),
    KEY ix_refund_payment (payment_id,status), KEY ix_refund_processed (processed_at,id),
    CHECK (amount > 0),
    FOREIGN KEY (payment_id) REFERENCES payments (id),
    FOREIGN KEY (requested_by) REFERENCES admin_users (id),
    FOREIGN KEY (approved_by) REFERENCES admin_users (id),
    FOREIGN KEY (processed_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_sequences (
    series VARCHAR(48) COLLATE utf8mb4_bin NOT NULL,
    last_number BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (series)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    request_key BINARY(32) NOT NULL,
    number VARCHAR(70) COLLATE utf8mb4_bin NOT NULL,
    active_slot TINYINT UNSIGNED DEFAULT 1,
    snapshot JSON NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    issued_by BIGINT UNSIGNED NOT NULL,
    cancelled_at DATETIME DEFAULT NULL,
    cancelled_by BIGINT UNSIGNED DEFAULT NULL,
    cancellation_reason VARCHAR(400) DEFAULT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_invoice_number (number),
    UNIQUE KEY uq_invoice_request (request_key),
    UNIQUE KEY uq_invoice_current (booking_id,active_slot),
    KEY ix_invoice_issued (issued_at,id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id),
    FOREIGN KEY (issued_by) REFERENCES admin_users (id),
    FOREIGN KEY (cancelled_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (code,description) VALUES
    ('payments.payment-transactions.reverse','Reverse an erroneous payment'),
    ('payments.invoices.cancel','Cancel an issued invoice');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code IN ('payments.payment-transactions.reverse','payments.invoices.cancel');
