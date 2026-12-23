-- Backend B2. Apply once after b1_owner_setup.sql to an existing B1 database.
CREATE TABLE b2_files (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    storage_name CHAR(32) CHARACTER SET ascii NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    mime_type VARCHAR(40) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    file_data MEDIUMBLOB NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_b2_file_name (storage_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_city_id BIGINT UNSIGNED DEFAULT NULL,
    scope_key VARCHAR(24) NOT NULL,
    kind VARCHAR(12) NOT NULL,
    name VARCHAR(120) NOT NULL,
    region VARCHAR(100) NOT NULL DEFAULT '',
    coverage VARCHAR(16) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_location_scope (scope_key, name, region),
    KEY ix_location_list (kind, status, name),
    FOREIGN KEY (parent_city_id) REFERENCES locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_areas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    location_id BIGINT UNSIGNED NOT NULL,
    one_way TINYINT UNSIGNED NOT NULL DEFAULT 0,
    round_trip TINYINT UNSIGNED NOT NULL DEFAULT 0,
    local_cab TINYINT UNSIGNED NOT NULL DEFAULT 0,
    hourly_rental TINYINT UNSIGNED NOT NULL DEFAULT 0,
    airport TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_area_location (location_id),
    KEY ix_service_area_status (status),
    FOREIGN KEY (location_id) REFERENCES locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE routes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    from_location_id BIGINT UNSIGNED NOT NULL,
    to_location_id BIGINT UNSIGNED NOT NULL,
    distance_km DECIMAL(8,2) NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    display_fare DECIMAL(12,2) DEFAULT NULL,
    image_id BIGINT UNSIGNED DEFAULT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    published TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_directed_route (from_location_id, to_location_id),
    KEY ix_route_status (status, sort_order),
    FOREIGN KEY (from_location_id) REFERENCES locations (id),
    FOREIGN KEY (to_location_id) REFERENCES locations (id),
    FOREIGN KEY (image_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE destinations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    location_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(140) NOT NULL,
    description TEXT,
    image_id BIGINT UNSIGNED DEFAULT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    published TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_destination_title (location_id, title),
    KEY ix_destination_status (status, sort_order),
    FOREIGN KEY (location_id) REFERENCES locations (id),
    FOREIGN KEY (image_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE airports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    city_id BIGINT UNSIGNED NOT NULL,
    code CHAR(3) NOT NULL,
    name VARCHAR(150) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_airport_code (code),
    KEY ix_airport_status (status, name),
    FOREIGN KEY (city_id) REFERENCES locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE airport_terminals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    airport_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    transfers VARCHAR(16) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_terminal_name (airport_id, name),
    KEY ix_terminal_status (status),
    FOREIGN KEY (airport_id) REFERENCES airports (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    seats SMALLINT UNSIGNED NOT NULL,
    luggage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    visible TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(12) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_category_name (name),
    KEY ix_category_status (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    registration VARCHAR(32) NOT NULL,
    registration_key VARCHAR(32) NOT NULL,
    name VARCHAR(120) NOT NULL,
    make VARCHAR(80) DEFAULT NULL,
    model VARCHAR(80) DEFAULT NULL,
    model_year SMALLINT UNSIGNED DEFAULT NULL,
    fuel VARCHAR(16) NOT NULL,
    transmission VARCHAR(16) NOT NULL,
    seats SMALLINT UNSIGNED NOT NULL,
    luggage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    visible TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    availability VARCHAR(16) NOT NULL DEFAULT 'available',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicle_registration (registration_key),
    KEY ix_vehicle_status (status, availability, name),
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicle_image_file (file_id),
    KEY ix_vehicle_image_owner (vehicle_id, id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles (id),
    FOREIGN KEY (file_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE drivers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(24) NOT NULL,
    email VARCHAR(254) DEFAULT NULL,
    licence VARCHAR(48) NOT NULL,
    licence_key VARCHAR(48) NOT NULL,
    licence_expiry DATE DEFAULT NULL,
    experience VARCHAR(80) DEFAULT NULL,
    emergency_phone VARCHAR(24) DEFAULT NULL,
    address VARCHAR(400) DEFAULT NULL,
    photo_id BIGINT UNSIGNED DEFAULT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    availability VARCHAR(16) NOT NULL DEFAULT 'available',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_driver_licence (licence_key),
    KEY ix_driver_status (status, availability, name),
    FOREIGN KEY (photo_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(24) NOT NULL,
    document_number VARCHAR(80) NOT NULL,
    issued_on DATE DEFAULT NULL,
    expires_on DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicle_document (vehicle_id, document_type, document_number),
    UNIQUE KEY uq_vehicle_document_file (file_id),
    KEY ix_vehicle_document_expiry (expires_on),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles (id),
    FOREIGN KEY (file_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE driver_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    driver_id BIGINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(24) NOT NULL,
    document_number VARCHAR(80) NOT NULL,
    issued_on DATE DEFAULT NULL,
    expires_on DATE DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_driver_document (driver_id, document_type, document_number),
    UNIQUE KEY uq_driver_document_file (file_id),
    KEY ix_driver_document_expiry (expires_on),
    FOREIGN KEY (driver_id) REFERENCES drivers (id),
    FOREIGN KEY (file_id) REFERENCES b2_files (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
