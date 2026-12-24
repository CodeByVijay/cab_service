-- Booking financial policies and payment evidence. Apply once after E1.
INSERT INTO company_settings(code,details) VALUES ('booking-finance','{}');

ALTER TABLE bookings
    ADD advance_override JSON DEFAULT NULL,
    ADD cancellation_finance JSON DEFAULT NULL,
    ADD cancellation_request JSON DEFAULT NULL;

ALTER TABLE payments
    ADD channel VARCHAR(20) NOT NULL DEFAULT 'staff',
    ADD decision_reason VARCHAR(400) DEFAULT NULL,
    ADD credited_at DATETIME DEFAULT NULL,
    ADD collection_stage VARCHAR(20) DEFAULT NULL,
    ADD collected_by BIGINT UNSIGNED DEFAULT NULL,
    ADD cash_independent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD reference_checked TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD verified_reference VARCHAR(120) GENERATED ALWAYS AS (
        CASE WHEN reference_checked=1 AND status='successful' AND reversed_at IS NULL THEN NULLIF(TRIM(reference),'') END
    ) STORED,
    ADD reference_scope VARCHAR(32) COLLATE utf8mb4_bin GENERATED ALWAYS AS (
        CASE WHEN method IN ('upi','upi-qr') THEN 'upi'
             WHEN method IN ('bank','imps','neft','rtgs') THEN 'bank'
             ELSE method END
    ) STORED,
    ADD UNIQUE KEY uq_verified_payment_reference (reference_scope,verified_reference),
    ADD FOREIGN KEY (collected_by) REFERENCES admin_users(id),
    DROP INDEX uq_payment_reference;

ALTER TABLE refunds
    ADD kind VARCHAR(20) NOT NULL DEFAULT 'other',
    ADD reference_checked TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD reference_scope VARCHAR(32) COLLATE utf8mb4_bin GENERATED ALWAYS AS (
        CASE WHEN method IN ('upi','upi-qr') THEN 'upi'
             WHEN method IN ('bank','imps','neft','rtgs') THEN 'bank'
             ELSE method END
    ) STORED,
    ADD processed_reference VARCHAR(120) GENERATED ALWAYS AS (
        CASE WHEN reference_checked=1 AND status='processed' THEN NULLIF(TRIM(reference),'') END
    ) STORED,
    ADD UNIQUE KEY uq_refund_processed_reference (reference_scope,processed_reference),
    ADD proof_mime VARCHAR(24) DEFAULT NULL,
    ADD proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL;

CREATE TABLE payment_proofs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    request_key BINARY(32) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    purpose VARCHAR(12) NOT NULL,
    paid_at DATETIME NOT NULL,
    payer VARCHAR(120) NOT NULL,
    third_party VARCHAR(200) DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    destination JSON DEFAULT NULL,
    proof_mime VARCHAR(24) DEFAULT NULL,
    proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    submitted_by BIGINT UNSIGNED DEFAULT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_by BIGINT UNSIGNED DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    decision_reason VARCHAR(400) DEFAULT NULL,
    payment_id BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_proof_request (request_key),
    UNIQUE KEY uq_proof_payment (payment_id),
    KEY ix_proof_booking (booking_id,status),
    KEY ix_proof_status (status,submitted_at,id),
    KEY ix_proof_reference (reference),
    CHECK (amount > 0),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (submitted_by) REFERENCES admin_users(id),
    FOREIGN KEY (resolved_by) REFERENCES admin_users(id),
    FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(code,description) VALUES
    ('settings.booking-policies.view','View booking financial policies'),
    ('settings.booking-policies.edit','Manage advance and cancellation policies'),
    ('settings.payment-settings.destinations','Manage published UPI and bank destination details'),
    ('bookings.all-bookings.advance-view','View booking advance requirements'),
    ('bookings.all-bookings.waive-advance','Waive an advance or review a late payment'),
    ('bookings.all-bookings.waive-cancellation','Waive a cancellation charge'),
    ('payments.payment-proofs.view','View payment proofs and their files'),
    ('payments.payment-proofs.submit','Record offline payment proof'),
    ('payments.payment-proofs.verify','Approve payment evidence'),
    ('payments.payment-proofs.reject','Reject or request corrected evidence'),
    ('payments.payment-transactions.cash-record','Record booking cash collections'),
    ('payments.payment-transactions.cash-direct','Verify own cash collection when permitted'),
    ('payments.payment-transactions.cash-approve','Approve pending cash collections'),
    ('payments.payment-transactions.excess','Record verified excess funds'),
    ('payments.payment-transactions.receipt','Generate payment receipts'),
    ('payments.refunds.download','Download private refund documents');

INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.code='owner' AND p.code IN (
    'settings.booking-policies.view','settings.booking-policies.edit','settings.payment-settings.destinations','bookings.all-bookings.advance-view',
    'bookings.all-bookings.waive-advance','bookings.all-bookings.waive-cancellation',
    'payments.payment-proofs.view','payments.payment-proofs.submit','payments.payment-proofs.verify','payments.payment-proofs.reject',
    'payments.payment-transactions.cash-record','payments.payment-transactions.cash-direct','payments.payment-transactions.cash-approve',
    'payments.payment-transactions.excess','payments.payment-transactions.receipt','payments.refunds.download'
);
