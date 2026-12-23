-- B4 CRM. Apply once after b3_pricing.sql.
CREATE TABLE customers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(28) NOT NULL,
    name VARCHAR(120) NOT NULL,
    mobile VARCHAR(16) NOT NULL,
    alternate_mobile VARCHAR(16) DEFAULT NULL,
    email VARCHAR(254) DEFAULT NULL,
    address VARCHAR(400) DEFAULT NULL,
    city_id BIGINT UNSIGNED DEFAULT NULL,
    customer_type VARCHAR(20) NOT NULL DEFAULT 'individual',
    source VARCHAR(20) NOT NULL,
    notes TEXT,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_crm_ref (reference), UNIQUE KEY uq_crm_mobile (mobile),
    KEY ix_crm_customer_status (status, name),
    FOREIGN KEY (city_id) REFERENCES locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(28) NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    mobile VARCHAR(16) NOT NULL,
    email VARCHAR(254) DEFAULT NULL,
    source VARCHAR(20) NOT NULL,
    service VARCHAR(16) DEFAULT NULL,
    pickup_id BIGINT UNSIGNED DEFAULT NULL,
    drop_id BIGINT UNSIGNED DEFAULT NULL,
    pickup_at DATETIME DEFAULT NULL,
    return_at DATETIME DEFAULT NULL,
    category_id BIGINT UNSIGNED DEFAULT NULL,
    estimated_fare DECIMAL(12,2) DEFAULT NULL,
    subject VARCHAR(120) DEFAULT NULL,
    requirements TEXT NOT NULL,
    assigned_to BIGINT UNSIGNED DEFAULT NULL,
    priority VARCHAR(12) NOT NULL DEFAULT 'normal',
    status VARCHAR(16) NOT NULL DEFAULT 'new',
    lost_reason VARCHAR(400) DEFAULT NULL,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_enquiry_reference (reference),
    KEY ix_enquiry_status_date (status,created_at), KEY ix_enquiry_customer_date (customer_id,created_at),
    FOREIGN KEY (customer_id) REFERENCES customers (id),
    FOREIGN KEY (pickup_id) REFERENCES locations (id), FOREIGN KEY (drop_id) REFERENCES locations (id),
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (id), FOREIGN KEY (assigned_to) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enquiry_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    enquiry_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED DEFAULT NULL,
    previous_status VARCHAR(16) DEFAULT NULL,
    status VARCHAR(16) NOT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY ix_enquiry_history (enquiry_id,id), KEY ix_enquiry_stage (status,created_at),
    FOREIGN KEY (enquiry_id) REFERENCES enquiries (id), FOREIGN KEY (actor_id) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE follow_ups (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id BIGINT UNSIGNED NOT NULL,
    enquiry_id BIGINT UNSIGNED DEFAULT NULL,
    assigned_to BIGINT UNSIGNED NOT NULL,
    purpose VARCHAR(160) NOT NULL,
    scheduled_at DATETIME NOT NULL,
    channel VARCHAR(16) NOT NULL,
    priority VARCHAR(12) NOT NULL DEFAULT 'normal',
    notes TEXT,
    status VARCHAR(12) NOT NULL DEFAULT 'open',
    completion_remarks VARCHAR(400) DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY ix_follow_up_queue (status,scheduled_at,id), KEY ix_follow_up_customer (customer_id,scheduled_at),
    FOREIGN KEY (customer_id) REFERENCES customers (id), FOREIGN KEY (enquiry_id) REFERENCES enquiries (id),
    FOREIGN KEY (assigned_to) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE communication_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id BIGINT UNSIGNED NOT NULL,
    enquiry_id BIGINT UNSIGNED DEFAULT NULL,
    channel VARCHAR(16) NOT NULL,
    direction VARCHAR(12) NOT NULL,
    occurred_at DATETIME NOT NULL,
    contact_number VARCHAR(16) DEFAULT NULL,
    subject VARCHAR(160) NOT NULL,
    notes TEXT,
    outcome VARCHAR(240) DEFAULT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), KEY ix_comm_occurred (occurred_at,id), KEY ix_comm_customer (customer_id,occurred_at),
    FOREIGN KEY (customer_id) REFERENCES customers (id), FOREIGN KEY (enquiry_id) REFERENCES enquiries (id),
    FOREIGN KEY (recorded_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
