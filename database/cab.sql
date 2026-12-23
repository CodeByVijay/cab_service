-- VeloCab cumulative schema. Select the target empty database before importing.
SET NAMES utf8mb4;

CREATE TABLE roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(60) COLLATE utf8mb4_bin NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    description VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
    email VARCHAR(254) COLLATE utf8mb4_bin NOT NULL,
    display_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) COLLATE utf8mb4_bin NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    owner_slot TINYINT UNSIGNED NULL DEFAULT NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    last_login_at DATETIME(6) NULL DEFAULT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username),
    UNIQUE KEY uq_admin_email (email),
    UNIQUE KEY uq_admin_owner (owner_slot),
    KEY ix_admin_role_status (role_id, status),
    CONSTRAINT ck_admin_owner_active CHECK (owner_slot IS NULL OR (owner_slot = 1 AND status = 'active')),
    CONSTRAINT fk_admin_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    KEY ix_role_permissions_permission (permission_id, role_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_user_id BIGINT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    used_at DATETIME(6) NULL DEFAULT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_reset_token (token_hash),
    KEY ix_reset_admin (admin_user_id, used_at, expires_at),
    KEY ix_reset_expires (expires_at),
    CONSTRAINT fk_reset_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    action VARCHAR(40) COLLATE utf8mb4_bin NOT NULL,
    bucket_hash BINARY(32) NOT NULL,
    window_start DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (action, bucket_hash, window_start),
    KEY ix_rate_limits_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id BIGINT UNSIGNED NULL DEFAULT NULL,
    action VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    outcome VARCHAR(20) NOT NULL,
    request_id CHAR(32) COLLATE utf8mb4_bin NOT NULL,
    details JSON NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY ix_activity_actor (actor_id, created_at),
    KEY ix_activity_action (action, created_at),
    CONSTRAINT fk_activity_actor FOREIGN KEY (actor_id) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE TRIGGER admin_users_protect_owner_update
BEFORE UPDATE ON admin_users FOR EACH ROW
BEGIN
    IF OLD.owner_slot = 1 AND (
        NOT (NEW.owner_slot <=> OLD.owner_slot) OR NEW.status <> 'active' OR NEW.role_id <> OLD.role_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The owner account must remain active and retain its role';
    END IF;
END$$

CREATE TRIGGER admin_users_protect_owner_delete
BEFORE DELETE ON admin_users FOR EACH ROW
BEGIN
    IF OLD.owner_slot = 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The owner account cannot be removed';
    END IF;
END$$
DELIMITER ;

INSERT INTO roles (code, name) VALUES
    ('owner', 'Owner Administrator'),
    ('read-only', 'Read-only Administrator');

INSERT INTO permissions (code, description) VALUES
    ('dashboard.overview.view', 'View Business Overview'),
    ('bookings.all-bookings.view', 'View All Bookings'),
    ('bookings.all-bookings.edit', 'Edit All Bookings'),
    ('bookings.all-bookings.confirm', 'Confirm All Bookings'),
    ('bookings.all-bookings.cancel', 'Cancel All Bookings'),
    ('bookings.all-bookings.reschedule', 'Reschedule All Bookings'),
    ('bookings.new-requests.view', 'View New Booking Requests'),
    ('bookings.new-requests.confirm', 'Confirm New Booking Requests'),
    ('bookings.new-requests.reject', 'Reject New Booking Requests'),
    ('bookings.confirmed-bookings.view', 'View Confirmed Bookings'),
    ('bookings.upcoming-trips.view', 'View Upcoming Trips'),
    ('bookings.upcoming-trips.reschedule', 'Reschedule Upcoming Trips'),
    ('bookings.upcoming-trips.start', 'Start Upcoming Trips'),
    ('bookings.ongoing-trips.view', 'View Ongoing Trips'),
    ('bookings.ongoing-trips.complete', 'Complete Ongoing Trips'),
    ('bookings.completed-trips.view', 'View Completed Trips'),
    ('bookings.cancelled-bookings.view', 'View Cancelled Bookings'),
    ('bookings.create-booking.view', 'View Create Booking'),
    ('bookings.create-booking.create', 'Create Create Booking'),
    ('crm.customer-directory.view', 'View Customer Directory'),
    ('crm.customer-directory.create', 'Create Customer Directory'),
    ('crm.customer-directory.edit', 'Edit Customer Directory'),
    ('crm.customer-directory.archive', 'Archive Customer Directory'),
    ('crm.enquiries-leads.view', 'View Enquiries & Leads'),
    ('crm.enquiries-leads.create', 'Create Enquiries & Leads'),
    ('crm.enquiries-leads.edit', 'Edit Enquiries & Leads'),
    ('crm.enquiries-leads.convert', 'Convert Enquiries & Leads'),
    ('crm.enquiries-leads.archive', 'Archive Enquiries & Leads'),
    ('crm.follow-ups.view', 'View Follow-ups'),
    ('crm.follow-ups.create', 'Create Follow-ups'),
    ('crm.follow-ups.edit', 'Edit Follow-ups'),
    ('crm.follow-ups.complete', 'Complete Follow-ups'),
    ('crm.call-whatsapp-logs.view', 'View Call & WhatsApp Logs'),
    ('crm.call-whatsapp-logs.create', 'Create Call & WhatsApp Logs'),
    ('fleet.vehicle-categories.view', 'View Vehicle Categories'),
    ('fleet.vehicle-categories.create', 'Create Vehicle Categories'),
    ('fleet.vehicle-categories.edit', 'Edit Vehicle Categories'),
    ('fleet.vehicle-categories.archive', 'Archive Vehicle Categories'),
    ('fleet.vehicle-master.view', 'View Vehicle Master'),
    ('fleet.vehicle-master.create', 'Create Vehicle Master'),
    ('fleet.vehicle-master.edit', 'Edit Vehicle Master'),
    ('fleet.vehicle-master.archive', 'Archive Vehicle Master'),
    ('fleet.vehicle-availability.view', 'View Vehicle Availability'),
    ('fleet.vehicle-availability.edit', 'Edit Vehicle Availability'),
    ('fleet.vehicle-documents.view', 'View Vehicle Documents'),
    ('fleet.vehicle-documents.upload', 'Upload Vehicle Documents'),
    ('fleet.vehicle-documents.replace', 'Replace Vehicle Documents'),
    ('fleet.vehicle-documents.download', 'Download Vehicle Documents'),
    ('drivers.driver-master.view', 'View Driver Master'),
    ('drivers.driver-master.create', 'Create Driver Master'),
    ('drivers.driver-master.edit', 'Edit Driver Master'),
    ('drivers.driver-master.archive', 'Archive Driver Master'),
    ('drivers.driver-availability.view', 'View Driver Availability'),
    ('drivers.driver-availability.edit', 'Edit Driver Availability'),
    ('drivers.driver-documents.view', 'View Driver Documents'),
    ('drivers.driver-documents.upload', 'Upload Driver Documents'),
    ('drivers.driver-documents.replace', 'Replace Driver Documents'),
    ('drivers.driver-documents.download', 'Download Driver Documents'),
    ('drivers.trip-assignments.view', 'View Trip Assignments'),
    ('drivers.trip-assignments.assign', 'Assign Trip Assignments'),
    ('drivers.trip-assignments.reassign', 'Reassign Trip Assignments'),
    ('drivers.trip-assignments.release', 'Release Trip Assignments'),
    ('locations.cities-places.view', 'View Cities & Places'),
    ('locations.cities-places.create', 'Create Cities & Places'),
    ('locations.cities-places.edit', 'Edit Cities & Places'),
    ('locations.cities-places.archive', 'Archive Cities & Places'),
    ('locations.service-areas.view', 'View Service Areas'),
    ('locations.service-areas.create', 'Create Service Areas'),
    ('locations.service-areas.edit', 'Edit Service Areas'),
    ('locations.service-areas.archive', 'Archive Service Areas'),
    ('locations.popular-routes.view', 'View Popular Routes'),
    ('locations.popular-routes.create', 'Create Popular Routes'),
    ('locations.popular-routes.edit', 'Edit Popular Routes'),
    ('locations.popular-routes.publish', 'Publish Popular Routes'),
    ('locations.popular-routes.archive', 'Archive Popular Routes'),
    ('locations.popular-destinations.view', 'View Popular Destinations'),
    ('locations.popular-destinations.create', 'Create Popular Destinations'),
    ('locations.popular-destinations.edit', 'Edit Popular Destinations'),
    ('locations.popular-destinations.publish', 'Publish Popular Destinations'),
    ('locations.popular-destinations.archive', 'Archive Popular Destinations'),
    ('locations.airports-terminals.view', 'View Airports & Terminals'),
    ('locations.airports-terminals.create', 'Create Airports & Terminals'),
    ('locations.airports-terminals.edit', 'Edit Airports & Terminals'),
    ('locations.airports-terminals.archive', 'Archive Airports & Terminals'),
    ('pricing.one-way-fares.view', 'View One Way Fares'),
    ('pricing.one-way-fares.create', 'Create One Way Fares'),
    ('pricing.one-way-fares.edit', 'Edit One Way Fares'),
    ('pricing.one-way-fares.publish', 'Publish One Way Fares'),
    ('pricing.one-way-fares.archive', 'Archive One Way Fares'),
    ('pricing.round-trip-fares.view', 'View Round Trip Fares'),
    ('pricing.round-trip-fares.create', 'Create Round Trip Fares'),
    ('pricing.round-trip-fares.edit', 'Edit Round Trip Fares'),
    ('pricing.round-trip-fares.publish', 'Publish Round Trip Fares'),
    ('pricing.round-trip-fares.archive', 'Archive Round Trip Fares'),
    ('pricing.in-city-fares.view', 'View In-City Fares'),
    ('pricing.in-city-fares.create', 'Create In-City Fares'),
    ('pricing.in-city-fares.edit', 'Edit In-City Fares'),
    ('pricing.in-city-fares.publish', 'Publish In-City Fares'),
    ('pricing.in-city-fares.archive', 'Archive In-City Fares'),
    ('pricing.hourly-rental-packages.view', 'View Hourly Rental Packages'),
    ('pricing.hourly-rental-packages.create', 'Create Hourly Rental Packages'),
    ('pricing.hourly-rental-packages.edit', 'Edit Hourly Rental Packages'),
    ('pricing.hourly-rental-packages.publish', 'Publish Hourly Rental Packages'),
    ('pricing.hourly-rental-packages.archive', 'Archive Hourly Rental Packages'),
    ('pricing.airport-transfer-fares.view', 'View Airport Transfer Fares'),
    ('pricing.airport-transfer-fares.create', 'Create Airport Transfer Fares'),
    ('pricing.airport-transfer-fares.edit', 'Edit Airport Transfer Fares'),
    ('pricing.airport-transfer-fares.publish', 'Publish Airport Transfer Fares'),
    ('pricing.airport-transfer-fares.archive', 'Archive Airport Transfer Fares'),
    ('pricing.additional-charges.view', 'View Additional Charges'),
    ('pricing.additional-charges.create', 'Create Additional Charges'),
    ('pricing.additional-charges.edit', 'Edit Additional Charges'),
    ('pricing.additional-charges.archive', 'Archive Additional Charges'),
    ('pricing.discounts-offers.view', 'View Discounts & Offers'),
    ('pricing.discounts-offers.create', 'Create Discounts & Offers'),
    ('pricing.discounts-offers.edit', 'Edit Discounts & Offers'),
    ('pricing.discounts-offers.publish', 'Publish Discounts & Offers'),
    ('pricing.discounts-offers.archive', 'Archive Discounts & Offers'),
    ('payments.payment-transactions.view', 'View Payment Transactions'),
    ('payments.payment-transactions.record', 'Record Payment Transactions'),
    ('payments.payment-transactions.verify', 'Verify Payment Transactions'),
    ('payments.pending-payments.view', 'View Pending Payments'),
    ('payments.pending-payments.send-reminder', 'Send reminder Pending Payments'),
    ('payments.invoices.view', 'View Invoices'),
    ('payments.invoices.issue', 'Issue Invoices'),
    ('payments.invoices.download', 'Download Invoices'),
    ('payments.refunds.view', 'View Refunds'),
    ('payments.refunds.request', 'Request Refunds'),
    ('payments.refunds.approve', 'Approve Refunds'),
    ('payments.refunds.process', 'Process Refunds'),
    ('website.homepage-sections.view', 'View Homepage Sections'),
    ('website.homepage-sections.edit', 'Edit Homepage Sections'),
    ('website.homepage-sections.reorder', 'Reorder Homepage Sections'),
    ('website.homepage-sections.publish', 'Publish Homepage Sections'),
    ('website.hero-banners.view', 'View Hero & Banners'),
    ('website.hero-banners.edit', 'Edit Hero & Banners'),
    ('website.hero-banners.publish', 'Publish Hero & Banners'),
    ('website.services.view', 'View Services'),
    ('website.services.edit', 'Edit Services'),
    ('website.services.publish', 'Publish Services'),
    ('website.travel-occasions.view', 'View Travel Occasions'),
    ('website.travel-occasions.create', 'Create Travel Occasions'),
    ('website.travel-occasions.edit', 'Edit Travel Occasions'),
    ('website.travel-occasions.publish', 'Publish Travel Occasions'),
    ('website.travel-occasions.archive', 'Archive Travel Occasions'),
    ('website.why-choose-us.view', 'View Why Choose Us'),
    ('website.why-choose-us.create', 'Create Why Choose Us'),
    ('website.why-choose-us.edit', 'Edit Why Choose Us'),
    ('website.why-choose-us.publish', 'Publish Why Choose Us'),
    ('website.why-choose-us.archive', 'Archive Why Choose Us'),
    ('website.customer-reviews.view', 'View Customer Reviews'),
    ('website.customer-reviews.create', 'Create Customer Reviews'),
    ('website.customer-reviews.moderate', 'Moderate Customer Reviews'),
    ('website.customer-reviews.publish', 'Publish Customer Reviews'),
    ('website.faqs.view', 'View FAQs'),
    ('website.faqs.create', 'Create FAQs'),
    ('website.faqs.edit', 'Edit FAQs'),
    ('website.faqs.publish', 'Publish FAQs'),
    ('website.faqs.archive', 'Archive FAQs'),
    ('website.static-pages-policies.view', 'View Static Pages & Policies'),
    ('website.static-pages-policies.edit', 'Edit Static Pages & Policies'),
    ('website.static-pages-policies.publish', 'Publish Static Pages & Policies'),
    ('website.header-footer.view', 'View Header & Footer'),
    ('website.header-footer.edit', 'Edit Header & Footer'),
    ('website.header-footer.publish', 'Publish Header & Footer'),
    ('website.navigation-menus.view', 'View Navigation Menus'),
    ('website.navigation-menus.create', 'Create Navigation Menus'),
    ('website.navigation-menus.edit', 'Edit Navigation Menus'),
    ('website.navigation-menus.reorder', 'Reorder Navigation Menus'),
    ('website.navigation-menus.publish', 'Publish Navigation Menus'),
    ('website.navigation-menus.archive', 'Archive Navigation Menus'),
    ('website.media-library.view', 'View Media Library'),
    ('website.media-library.upload', 'Upload Media Library'),
    ('website.media-library.edit', 'Edit Media Library'),
    ('website.media-library.archive', 'Archive Media Library'),
    ('reports.booking-report.view', 'View Booking Report'),
    ('reports.booking-report.export', 'Export Booking Report'),
    ('reports.revenue-report.view', 'View Revenue Report'),
    ('reports.revenue-report.export', 'Export Revenue Report'),
    ('reports.customer-report.view', 'View Customer Report'),
    ('reports.customer-report.export', 'Export Customer Report'),
    ('reports.vehicle-performance.view', 'View Vehicle Performance'),
    ('reports.vehicle-performance.export', 'Export Vehicle Performance'),
    ('reports.driver-performance.view', 'View Driver Performance'),
    ('reports.driver-performance.export', 'Export Driver Performance'),
    ('reports.enquiry-conversion-report.view', 'View Enquiry & Conversion Report'),
    ('reports.enquiry-conversion-report.export', 'Export Enquiry & Conversion Report'),
    ('notifications.notification-overview.view', 'View Notification Overview'),
    ('notifications.notification-overview.retry', 'Retry Notification Overview'),
    ('notifications.notification-settings.view', 'View Notification Settings'),
    ('notifications.notification-settings.edit', 'Edit Notification Settings'),
    ('notifications.message-templates.view', 'View Message Templates'),
    ('notifications.message-templates.create', 'Create Message Templates'),
    ('notifications.message-templates.edit', 'Edit Message Templates'),
    ('notifications.message-templates.publish', 'Publish Message Templates'),
    ('users.admin-users.view', 'View Admin Users'),
    ('users.admin-users.create', 'Create Admin Users'),
    ('users.admin-users.edit', 'Edit Admin Users'),
    ('users.admin-users.deactivate', 'Deactivate Admin Users'),
    ('users.roles-permissions.view', 'View Roles & Permissions'),
    ('users.roles-permissions.create', 'Create Roles & Permissions'),
    ('users.roles-permissions.edit', 'Edit Roles & Permissions'),
    ('users.roles-permissions.assign', 'Assign Roles & Permissions'),
    ('users.roles-permissions.archive', 'Archive Roles & Permissions'),
    ('users.activity-logs.view', 'View Activity Logs'),
    ('users.activity-logs.export', 'Export Activity Logs'),
    ('settings.company-profile.view', 'View Company Profile'),
    ('settings.company-profile.edit', 'Edit Company Profile'),
    ('settings.branding-theme.view', 'View Branding & Theme'),
    ('settings.branding-theme.edit', 'Edit Branding & Theme'),
    ('settings.contact-support.view', 'View Contact & Support'),
    ('settings.contact-support.edit', 'Edit Contact & Support'),
    ('settings.seo-metadata.view', 'View SEO & Metadata'),
    ('settings.seo-metadata.edit', 'Edit SEO & Metadata'),
    ('settings.booking-settings.view', 'View Booking Settings'),
    ('settings.booking-settings.edit', 'Edit Booking Settings'),
    ('settings.payment-settings.view', 'View Payment Settings'),
    ('settings.payment-settings.edit', 'Edit Payment Settings'),
    ('settings.payment-settings.test', 'Test Payment Settings'),
    ('settings.tax-invoice-settings.view', 'View Tax & Invoice Settings'),
    ('settings.tax-invoice-settings.edit', 'Edit Tax & Invoice Settings'),
    ('settings.email-configuration.view', 'View Email Configuration'),
    ('settings.email-configuration.edit', 'Edit Email Configuration'),
    ('settings.email-configuration.test', 'Test Email Configuration'),
    ('settings.whatsapp-configuration.view', 'View WhatsApp Configuration'),
    ('settings.whatsapp-configuration.edit', 'Edit WhatsApp Configuration'),
    ('settings.whatsapp-configuration.test', 'Test WhatsApp Configuration'),
    ('settings.integration-settings.view', 'View Integration Settings'),
    ('settings.integration-settings.edit', 'Edit Integration Settings'),
    ('settings.integration-settings.test', 'Test Integration Settings'),
    ('account.my-profile.view', 'View My Profile'),
    ('account.my-profile.edit', 'Edit My Profile'),
    ('account.change-password.view', 'View Change Password'),
    ('account.change-password.change', 'Change Change Password');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'owner'
   OR (r.code = 'read-only' AND p.code = 'dashboard.overview.view');

-- First-time owner setup.
CREATE TABLE installation_setup (
    id TINYINT UNSIGNED NOT NULL,
    completed_at DATETIME(6) NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT ck_installation_setup_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO installation_setup (id, completed_at)
SELECT 1, IF(EXISTS(SELECT 1 FROM admin_users), UTC_TIMESTAMP(6), NULL);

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

-- B3 pricing. Apply once after b2_master_crud.sql. No production rates are seeded.
CREATE TABLE fare_rules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(140) NOT NULL,
    service VARCHAR(16) NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    pickup_id BIGINT UNSIGNED DEFAULT NULL,
    drop_id BIGINT UNSIGNED DEFAULT NULL,
    location_id BIGINT UNSIGNED DEFAULT NULL,
    area_id BIGINT UNSIGNED DEFAULT NULL,
    airport_id BIGINT UNSIGNED DEFAULT NULL,
    terminal_id BIGINT UNSIGNED DEFAULT NULL,
    direction VARCHAR(8) DEFAULT NULL,
    method VARCHAR(12) NOT NULL,
    base_amount DECIMAL(10,2) DEFAULT NULL,
    km_rate DECIMAL(10,2) DEFAULT NULL,
    min_km DECIMAL(8,2) DEFAULT NULL,
    included_km DECIMAL(8,2) DEFAULT NULL,
    extra_km_rate DECIMAL(10,2) DEFAULT NULL,
    min_fare DECIMAL(10,2) DEFAULT NULL,
    min_daily_km DECIMAL(8,2) DEFAULT NULL,
    day_basis VARCHAR(12) DEFAULT NULL,
    daily_allowance DECIMAL(10,2) DEFAULT NULL,
    overnight_rate DECIMAL(10,2) DEFAULT NULL,
    included_minutes INT UNSIGNED DEFAULT NULL,
    extra_hour_rate DECIMAL(10,2) DEFAULT NULL,
    waiting_hour_rate DECIMAL(10,2) DEFAULT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE DEFAULT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'inactive',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_fare_match (service, category_id, status, starts_on, ends_on),
    KEY ix_fare_endpoints (pickup_id, drop_id),
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (id),
    FOREIGN KEY (pickup_id) REFERENCES locations (id),
    FOREIGN KEY (drop_id) REFERENCES locations (id),
    FOREIGN KEY (location_id) REFERENCES locations (id),
    FOREIGN KEY (area_id) REFERENCES service_areas (id),
    FOREIGN KEY (airport_id) REFERENCES airports (id),
    FOREIGN KEY (terminal_id) REFERENCES airport_terminals (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pricing_charges (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(140) NOT NULL,
    code VARCHAR(40) NOT NULL,
    service VARCHAR(16) NOT NULL,
    category_id BIGINT UNSIGNED DEFAULT NULL,
    location_id BIGINT UNSIGNED DEFAULT NULL,
    route_id BIGINT UNSIGNED DEFAULT NULL,
    fare_rule_id BIGINT UNSIGNED DEFAULT NULL,
    kind VARCHAR(12) NOT NULL,
    billing VARCHAR(12) NOT NULL,
    amount DECIMAL(10,2) DEFAULT NULL,
    night_from TIME DEFAULT NULL,
    night_to TIME DEFAULT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE DEFAULT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'inactive',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_charge_match (status, service, category_id, starts_on, ends_on),
    KEY ix_charge_code (code, status, starts_on),
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (id),
    FOREIGN KEY (location_id) REFERENCES locations (id),
    FOREIGN KEY (route_id) REFERENCES routes (id),
    FOREIGN KEY (fare_rule_id) REFERENCES fare_rules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pricing_discounts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(140) NOT NULL,
    coupon VARCHAR(40) DEFAULT NULL,
    service VARCHAR(16) NOT NULL,
    category_id BIGINT UNSIGNED DEFAULT NULL,
    location_id BIGINT UNSIGNED DEFAULT NULL,
    route_id BIGINT UNSIGNED DEFAULT NULL,
    kind VARCHAR(12) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    minimum_fare DECIMAL(10,2) DEFAULT NULL,
    maximum_discount DECIMAL(10,2) DEFAULT NULL,
    usage_limit INT UNSIGNED DEFAULT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE DEFAULT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'inactive',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pricing_coupon (coupon),
    KEY ix_discount_match (status, service, category_id, starts_on, ends_on),
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (id),
    FOREIGN KEY (location_id) REFERENCES locations (id),
    FOREIGN KEY (route_id) REFERENCES routes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
