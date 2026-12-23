-- B5 bookings and dispatch. Apply once after b4_crm.sql.
CREATE TABLE bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference CHAR(27) NOT NULL,
    request_key BINARY(32) NOT NULL,
    tracking_hash BINARY(32) NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    enquiry_id BIGINT UNSIGNED DEFAULT NULL,
    source VARCHAR(12) NOT NULL,
    created_by BIGINT UNSIGNED DEFAULT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'new',
    service VARCHAR(16) NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    pickup_id BIGINT UNSIGNED DEFAULT NULL,
    drop_id BIGINT UNSIGNED DEFAULT NULL,
    location_id BIGINT UNSIGNED DEFAULT NULL,
    area_id BIGINT UNSIGNED DEFAULT NULL,
    airport_id BIGINT UNSIGNED DEFAULT NULL,
    terminal_id BIGINT UNSIGNED DEFAULT NULL,
    package_id BIGINT UNSIGNED DEFAULT NULL,
    direction VARCHAR(8) DEFAULT NULL,
    starts_at DATETIME NOT NULL,
    return_at DATETIME DEFAULT NULL,
    quoted_end_at DATETIME DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_mobile VARCHAR(16) NOT NULL,
    customer_email VARCHAR(254) DEFAULT NULL,
    pickup_address VARCHAR(400) NOT NULL,
    drop_address VARCHAR(400) DEFAULT NULL,
    passengers SMALLINT UNSIGNED NOT NULL,
    luggage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    flight VARCHAR(40) DEFAULT NULL,
    requirements TEXT,
    internal_remarks TEXT,
    terms_accepted_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_booking_reference (reference), UNIQUE KEY uq_booking_request (request_key),
    UNIQUE KEY uq_booking_enquiry (enquiry_id), KEY ix_booking_status_schedule (status,starts_at,id),
    KEY ix_booking_customer (customer_id,created_at), KEY ix_booking_created (created_at,id),
    FOREIGN KEY (customer_id) REFERENCES customers (id), FOREIGN KEY (enquiry_id) REFERENCES enquiries (id),
    FOREIGN KEY (created_by) REFERENCES admin_users (id), FOREIGN KEY (category_id) REFERENCES vehicle_categories (id),
    FOREIGN KEY (pickup_id) REFERENCES locations (id), FOREIGN KEY (drop_id) REFERENCES locations (id),
    FOREIGN KEY (location_id) REFERENCES locations (id), FOREIGN KEY (area_id) REFERENCES service_areas (id),
    FOREIGN KEY (airport_id) REFERENCES airports (id), FOREIGN KEY (terminal_id) REFERENCES airport_terminals (id),
    FOREIGN KEY (package_id) REFERENCES fare_rules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_fare_snapshots (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    fare_rule_id BIGINT UNSIGNED NOT NULL,
    discount_id BIGINT UNSIGNED DEFAULT NULL,
    approved_by BIGINT UNSIGNED DEFAULT NULL,
    kind VARCHAR(12) NOT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    currency CHAR(3) NOT NULL,
    payable DECIMAL(12,2) NOT NULL,
    breakdown JSON NOT NULL,
    quote_input JSON NOT NULL,
    agreed_rates JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY ix_booking_fare_version (booking_id,id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id), FOREIGN KEY (fare_rule_id) REFERENCES fare_rules (id),
    FOREIGN KEY (discount_id) REFERENCES pricing_discounts (id), FOREIGN KEY (approved_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED DEFAULT NULL,
    previous_status VARCHAR(16) DEFAULT NULL,
    status VARCHAR(16) NOT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY ix_booking_history (booking_id,id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id), FOREIGN KEY (actor_id) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trip_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    driver_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status VARCHAR(14) NOT NULL,
    active_slot TINYINT UNSIGNED DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    closed_by BIGINT UNSIGNED DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    closing_reason VARCHAR(400) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_trip_active_slot (booking_id,active_slot),
    KEY ix_vehicle_reservation (vehicle_id,status,starts_at,ends_at),
    KEY ix_driver_reservation (driver_id,status,starts_at,ends_at),
    FOREIGN KEY (booking_id) REFERENCES bookings (id), FOREIGN KEY (vehicle_id) REFERENCES vehicles (id),
    FOREIGN KEY (driver_id) REFERENCES drivers (id), FOREIGN KEY (assigned_by) REFERENCES admin_users (id),
    FOREIGN KEY (closed_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trip_actuals (
    booking_id BIGINT UNSIGNED NOT NULL,
    assignment_id BIGINT UNSIGNED NOT NULL,
    started_at DATETIME NOT NULL,
    ended_at DATETIME DEFAULT NULL,
    odometer_start DECIMAL(12,2) DEFAULT NULL,
    odometer_end DECIMAL(12,2) DEFAULT NULL,
    actual_km DECIMAL(10,2) DEFAULT NULL,
    minutes_total INT UNSIGNED DEFAULT NULL,
    waiting_minutes INT UNSIGNED DEFAULT NULL,
    toll DECIMAL(12,2) DEFAULT NULL,
    parking DECIMAL(12,2) DEFAULT NULL,
    manual_charge DECIMAL(12,2) DEFAULT NULL,
    manual_reason VARCHAR(400) DEFAULT NULL,
    final_payable DECIMAL(12,2) DEFAULT NULL,
    final_breakdown JSON DEFAULT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    started_by BIGINT UNSIGNED NOT NULL,
    completed_by BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (booking_id), UNIQUE KEY uq_actual_assignment (assignment_id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id), FOREIGN KEY (assignment_id) REFERENCES trip_assignments (id),
    FOREIGN KEY (started_by) REFERENCES admin_users (id), FOREIGN KEY (completed_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupon_redemptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    discount_id BIGINT UNSIGNED NOT NULL,
    active_slot TINYINT UNSIGNED DEFAULT NULL,
    redeemed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    released_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_booking_active_offer (booking_id,active_slot), KEY ix_coupon_usage (discount_id,active_slot),
    FOREIGN KEY (booking_id) REFERENCES bookings (id), FOREIGN KEY (discount_id) REFERENCES pricing_discounts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE communication_logs ADD COLUMN booking_id BIGINT UNSIGNED DEFAULT NULL,
    ADD CONSTRAINT fk_communication_booking FOREIGN KEY (booking_id) REFERENCES bookings (id);

INSERT INTO permissions (code,description) VALUES
    ('bookings.all-bookings.reprice','Preview and approve booking repricing'),
    ('bookings.ongoing-trips.adjust-actuals','Approve manual trip charges');
INSERT INTO role_permissions (role_id,permission_id)
    SELECT r.id,p.id FROM roles r JOIN permissions p ON p.code IN ('bookings.all-bookings.reprice','bookings.ongoing-trips.adjust-actuals') WHERE r.code='owner';
