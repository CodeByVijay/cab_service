
-- Quotation records and version history. Apply once after b7_website_cms.sql.
CREATE TABLE quotations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference CHAR(27) COLLATE utf8mb4_bin NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    enquiry_id BIGINT UNSIGNED DEFAULT NULL,
    source_booking_id BIGINT UNSIGNED DEFAULT NULL,
    previous_id BIGINT UNSIGNED DEFAULT NULL,
    booking_id BIGINT UNSIGNED DEFAULT NULL,
    fare_rule_id BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) COLLATE utf8mb4_bin NOT NULL,
    standard_fare DECIMAL(12,2) NOT NULL,
    offered_fare DECIMAL(12,2) NOT NULL,
    advance DECIMAL(12,2) NOT NULL DEFAULT 0,
    status VARCHAR(16) COLLATE utf8mb4_bin NOT NULL DEFAULT 'draft',
    valid_until DATETIME NOT NULL,
    details JSON NOT NULL,
    internal_reason VARCHAR(400) DEFAULT NULL,
    token_hash BINARY(32) DEFAULT NULL,
    verification_hash VARCHAR(255) COLLATE utf8mb4_bin DEFAULT NULL,
    issued_at DATETIME DEFAULT NULL,
    issued_by BIGINT UNSIGNED DEFAULT NULL,
    responded_at DATETIME DEFAULT NULL,
    acceptance JSON DEFAULT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_quotation_reference (reference),
    UNIQUE KEY uq_quotation_token (token_hash), UNIQUE KEY uq_quotation_previous (previous_id),
    KEY ix_quotation_status_validity (status,valid_until,id),
    KEY ix_quotation_customer (customer_id,created_at,id),
    KEY ix_quotation_source_booking (source_booking_id,id),
    CHECK (standard_fare>=0 AND offered_fare>=0 AND advance>=0 AND advance<=offered_fare),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (enquiry_id) REFERENCES enquiries(id),
    FOREIGN KEY (source_booking_id) REFERENCES bookings(id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (previous_id) REFERENCES quotations(id),
    FOREIGN KEY (fare_rule_id) REFERENCES fare_rules(id),
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    FOREIGN KEY (issued_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (code,description) VALUES
    ('bookings.quotations.view','View quotations and history'),
    ('bookings.quotations.create','Create quotation drafts'),
    ('bookings.quotations.edit','Edit quotation drafts'),
    ('bookings.quotations.issue','Issue quotations to customers'),
    ('bookings.quotations.revise','Revise quotations'),
    ('bookings.quotations.withdraw','Withdraw quotations'),
    ('bookings.quotations.negotiate','Approve negotiated quotation fares'),
    ('bookings.quotations.discount','Apply booking-specific quotation discounts'),
    ('bookings.quotations.advance','Set booking-specific quotation advances'),
    ('bookings.quotations.offline','Record offline quotation acceptance');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code LIKE 'bookings.quotations.%';

CREATE TABLE expense_types (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) COLLATE utf8mb4_bin NOT NULL,
    name VARCHAR(100) NOT NULL,
    treatments JSON NOT NULL,
    active TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id), UNIQUE KEY uq_expense_type_code (code),
    KEY ix_expense_type_active (active,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fare_expense_rules (
    fare_rule_id BIGINT UNSIGNED NOT NULL,
    expense_type_id BIGINT UNSIGNED NOT NULL,
    treatment VARCHAR(16) COLLATE utf8mb4_bin NOT NULL,
    amount DECIMAL(12,2) DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    updated_by BIGINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (fare_rule_id,expense_type_id),
    CHECK ((treatment='fixed' AND amount IS NOT NULL AND amount>0) OR (treatment<>'fixed' AND amount IS NULL)),
    FOREIGN KEY (fare_rule_id) REFERENCES fare_rules(id),
    FOREIGN KEY (expense_type_id) REFERENCES expense_types(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO expense_types (code,name,treatments) VALUES
    ('petrol','Petrol','["included","direct","actual","fixed","na"]'),
    ('diesel','Diesel','["included","direct","actual","fixed","na"]'),
    ('cng','CNG','["included","direct","actual","fixed","na"]'),
    ('ev-charging','EV charging','["included","direct","actual","fixed","na"]'),
    ('toll','Toll / FASTag','["included","direct","actual","fixed","na"]'),
    ('parking','Parking','["included","direct","actual","fixed","na"]'),
    ('driver-food','Driver food','["included","direct","actual","fixed","na"]'),
    ('driver-accommodation','Driver accommodation','["included","direct","actual","fixed","na"]'),
    ('driver-allowance','Driver allowance','["included","fixed","na"]'),
    ('night-halt','Night halt','["included","fixed","na"]'),
    ('night-charge','Night-time charge','["included","fixed","na"]'),
    ('state-entry-tax','State entry tax','["included","direct","actual","fixed","na"]'),
    ('permit','Permit charge','["included","direct","actual","fixed","na"]');

INSERT INTO permissions (code,description) VALUES
    ('pricing.expense-responsibility.view','View configurable trip expense responsibilities'),
    ('pricing.expense-responsibility.edit','Manage expense types and fare package expense responsibilities');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code LIKE 'pricing.expense-responsibility.%';

INSERT INTO permissions (code,description) VALUES
    ('bookings.quotations.modify-booking','Issue revisions to existing bookings');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code='bookings.quotations.modify-booking';

ALTER TABLE fare_rules
    ADD COLUMN package_code VARCHAR(40) COLLATE utf8mb4_bin DEFAULT NULL,
    ADD COLUMN package_style VARCHAR(14) NOT NULL DEFAULT 'custom',
    ADD COLUMN season VARCHAR(12) NOT NULL DEFAULT 'standard',
    ADD COLUMN weekday_mask TINYINT UNSIGNED NOT NULL DEFAULT 127,
    ADD COLUMN distance_basis VARCHAR(16) NOT NULL DEFAULT 'pickup-drop',
    ADD COLUMN garage_out_km DECIMAL(8,2) DEFAULT NULL,
    ADD COLUMN garage_return_km DECIMAL(8,2) DEFAULT NULL,
    ADD COLUMN empty_return_km DECIMAL(8,2) DEFAULT NULL,
    ADD COLUMN free_wait_minutes INT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE pricing_discounts
    ADD COLUMN customer_id BIGINT UNSIGNED DEFAULT NULL,
    ADD CONSTRAINT fk_discount_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    ADD KEY ix_discount_customer (customer_id,status);

CREATE TABLE trip_expenses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    expense_code VARCHAR(40) COLLATE utf8mb4_bin NOT NULL,
    expense_label VARCHAR(100) NOT NULL,
    payer VARCHAR(10) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    receipt_file_id BIGINT UNSIGNED DEFAULT NULL,
    request_key BINARY(32) NOT NULL,
    remarks VARCHAR(400) NOT NULL,
    status VARCHAR(12) NOT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    reviewed_by BIGINT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_trip_expense_request (request_key),
    KEY ix_trip_expense_booking (booking_id,status,id),
    CHECK (amount>0),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (receipt_file_id) REFERENCES b2_files(id),
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY (reviewed_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (code,description) VALUES
    ('bookings.trip-expenses.view','View trip expenses and proof'),
    ('bookings.trip-expenses.record','Record trip expenses and upload proof'),
    ('bookings.trip-expenses.approve','Approve or reject operator-paid expenses');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code LIKE 'bookings.trip-expenses.%';

ALTER TABLE trip_actuals
    ADD COLUMN carried_km DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN segment_odometer DECIMAL(12,2) DEFAULT NULL,
    ADD COLUMN vehicle_changes INT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO permissions (code,description) VALUES
    ('bookings.ongoing-trips.replace','Replace a driver or vehicle and record the handover'),
    ('bookings.ongoing-trips.extend','Extend a trip using agreed pricing and availability'),
    ('bookings.upcoming-trips.delay','Record flight or train delays and recheck availability'),
    ('bookings.ongoing-trips.upgrade','Authorize a free capacity upgrade');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.code='owner'
    AND p.code IN ('bookings.ongoing-trips.replace','bookings.ongoing-trips.extend','bookings.upcoming-trips.delay','bookings.ongoing-trips.upgrade');

ALTER TABLE quotations MODIFY COLUMN fare_rule_id BIGINT UNSIGNED DEFAULT NULL;
ALTER TABLE bookings
    MODIFY COLUMN category_id BIGINT UNSIGNED DEFAULT NULL,
    ADD COLUMN group_code CHAR(24) COLLATE utf8mb4_bin DEFAULT NULL,
    ADD KEY ix_booking_group (group_code,id);
ALTER TABLE booking_fare_snapshots MODIFY COLUMN fare_rule_id BIGINT UNSIGNED DEFAULT NULL;
ALTER TABLE trip_assignments MODIFY COLUMN vehicle_id BIGINT UNSIGNED DEFAULT NULL;
INSERT INTO company_settings(code,details) VALUES('special-trips','{}');
INSERT INTO permissions(code,description) VALUES
    ('bookings.special-services.view','View special service configuration'),
    ('bookings.special-services.edit','Enable special services and configure their requirements');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code LIKE 'bookings.special-services.%';

INSERT INTO permissions (code,description) VALUES
    ('bookings.quotations.expense-override','Change expense responsibility for a negotiated booking');
INSERT INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='owner' AND p.code='bookings.quotations.expense-override';
