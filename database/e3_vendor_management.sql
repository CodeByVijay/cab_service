-- Vendor and attached vehicle records. Apply once after e3_driver_settlements.sql.
CREATE TABLE vendors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(160) NOT NULL,
    vendor_type VARCHAR(20) NOT NULL,
    business_name VARCHAR(160) DEFAULT NULL,
    contact_name VARCHAR(120) DEFAULT NULL,
    mobile VARCHAR(24) NOT NULL,
    alternate_mobile VARCHAR(24) DEFAULT NULL,
    email VARCHAR(254) DEFAULT NULL,
    address VARCHAR(400) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    state VARCHAR(100) DEFAULT NULL,
    pan VARCHAR(10) DEFAULT NULL,
    gstin VARCHAR(15) DEFAULT NULL,
    bank_holder VARCHAR(120) DEFAULT NULL,
    bank_name VARCHAR(120) DEFAULT NULL,
    bank_account VARCHAR(34) DEFAULT NULL,
    bank_ifsc VARCHAR(11) DEFAULT NULL,
    upi_id VARCHAR(100) DEFAULT NULL,
    payment_terms VARCHAR(400) DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    terms JSON DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(id),
    KEY ix_vendor_status(status,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE vehicles
    ADD vendor_id BIGINT UNSIGNED DEFAULT NULL,
    ADD vendor_terms JSON DEFAULT NULL,
    ADD KEY ix_vehicle_vendor(vendor_id,status),
    ADD FOREIGN KEY (vendor_id) REFERENCES vendors(id);

CREATE TABLE vendor_trip_agreements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vendor_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    assignment_id BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL,
    terms JSON NOT NULL,
    agreed_amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'estimated',
    approved_amount DECIMAL(12,2) DEFAULT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uq_vendor_agreement_assignment(assignment_id),
    KEY ix_vendor_trip_vendor(vendor_id,status),
    FOREIGN KEY(vendor_id) REFERENCES vendors(id),
    FOREIGN KEY(booking_id) REFERENCES bookings(id),
    FOREIGN KEY(assignment_id) REFERENCES trip_assignments(id),
    FOREIGN KEY(recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY(approved_by) REFERENCES admin_users(id),
    CHECK(agreed_amount>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key BINARY(32) NOT NULL,
    vendor_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED DEFAULT NULL,
    transaction_type VARCHAR(16) NOT NULL,
    currency CHAR(3) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    transacted_at DATETIME NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    remarks VARCHAR(400) DEFAULT NULL,
    proof_mime VARCHAR(24) DEFAULT NULL,
    proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    reviewed_by BIGINT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    reversed_by BIGINT UNSIGNED DEFAULT NULL,
    reversed_at DATETIME DEFAULT NULL,
    reversal_reason VARCHAR(400) DEFAULT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uq_vendor_transaction_request(request_key),
    KEY ix_vendor_transaction_balance(vendor_id,currency,status),
    FOREIGN KEY(vendor_id) REFERENCES vendors(id),
    FOREIGN KEY(booking_id) REFERENCES bookings(id),
    FOREIGN KEY(recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY(reviewed_by) REFERENCES admin_users(id),
    FOREIGN KEY(reversed_by) REFERENCES admin_users(id),
    CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(code,description) VALUES
 ('vendors.master.view','View vendors'),
 ('vendors.master.edit','Manage vendor details'),
 ('vendors.master.bank','Manage and view vendor banking details'),
 ('vendors.terms.manage','Manage vendor commercial terms'),
 ('vendors.trips.view','View vendor trip agreements'),
 ('vendors.trips.approve','Approve vendor payouts'),
 ('vendors.settlements.view','View vendor settlements'),
 ('vendors.settlements.record','Record vendor transactions'),
 ('vendors.settlements.verify','Verify vendor transactions'),
 ('vendors.settlements.reverse','Reverse vendor transactions');
INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.code='owner' AND p.code LIKE 'vendors.%';

ALTER TABLE vendor_trip_agreements
    ADD approval_reason VARCHAR(400) DEFAULT NULL,
    ADD reversed_at DATETIME DEFAULT NULL,
    ADD reversed_by BIGINT UNSIGNED DEFAULT NULL,
    ADD reversal_reason VARCHAR(400) DEFAULT NULL,
    ADD FOREIGN KEY(reversed_by) REFERENCES admin_users(id);
ALTER TABLE trip_expenses
    ADD vendor_agreement_id BIGINT UNSIGNED DEFAULT NULL,
    ADD KEY ix_expense_vendor_agreement(vendor_agreement_id,status),
    ADD FOREIGN KEY(vendor_agreement_id) REFERENCES vendor_trip_agreements(id);
