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

-- Website publishing and public media. Apply once after b6_billing.sql.
CREATE TABLE cms_media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_key CHAR(32) COLLATE utf8mb4_bin NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    mime VARCHAR(24) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    file_path VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
    alt VARCHAR(180) NOT NULL DEFAULT '',
    caption VARCHAR(400) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_cms_media_key (public_key),
    UNIQUE KEY uq_cms_media_file (file_path),
    KEY ix_cms_media_listing (created_at,id),
    FOREIGN KEY (created_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_content (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind VARCHAR(24) COLLATE utf8mb4_bin NOT NULL,
    code VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
    title VARCHAR(180) NOT NULL,
    draft JSON NOT NULL,
    published JSON DEFAULT NULL,
    visible TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    published_at DATETIME DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_cms_content_code (kind,code),
    KEY ix_cms_public_order (kind,visible,sort_order,id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO company_settings (code,details) VALUES ('website','{}');

-- JSON_OBJECT encodes line breaks in multiline seed fields. Legal pages start as hidden drafts.
INSERT INTO cms_content (kind,code,title,draft,published,visible,sort_order,published_at) VALUES
    ('section','reassurance','Booking assurances',
        JSON_OBJECT(
            'title', 'Booking assurances',
            'kicker', '',
            'description', '',
            'cta', '',
            'url', '',
            'order', 10,
            'items', 'Clear Fare Details | Inclusions and exclusions listed | receipt
Direct Support | Call or message customer support | headphones
No Sign-Up Needed | Submit a booking request online | zap'
        ),
        JSON_OBJECT(
            'title', 'Booking assurances',
            'kicker', '',
            'description', '',
            'cta', '',
            'url', '',
            'order', 10,
            'items', 'Clear Fare Details | Inclusions and exclusions listed | receipt
Direct Support | Call or message customer support | headphones
No Sign-Up Needed | Submit a booking request online | zap'
        ),1,10,UTC_TIMESTAMP()),
    ('section','routes','Popular city-to-city routes',
        '{"title":"Popular city-to-city routes","kicker":"Outstation travel","description":"Choose a route to prefill your pickup and destination.","cta":"All routes","url":"routes.php","order":20}',
        '{"title":"Popular city-to-city routes","kicker":"Outstation travel","description":"Choose a route to prefill your pickup and destination.","cta":"All routes","url":"routes.php","order":20}',1,20,UTC_TIMESTAMP()),
    ('section','fleet','Find the right cab for your group',
        '{"title":"Find the right cab for your group","kicker":"The fleet","description":"Compare seating capacity and luggage space.","cta":"View all vehicles","url":"fleet.php","order":30}',
        '{"title":"Find the right cab for your group","kicker":"The fleet","description":"Compare seating capacity and luggage space.","cta":"View all vehicles","url":"fleet.php","order":30}',1,30,UTC_TIMESTAMP()),
    ('section','services','A cab for every kind of trip',
        '{"title":"A cab for every kind of trip","kicker":"Our services","description":"Choose the trip format that fits your schedule, stops, and budget.","cta":"All services","url":"services.php","order":40}',
        '{"title":"A cab for every kind of trip","kicker":"Our services","description":"Choose the trip format that fits your schedule, stops, and budget.","cta":"All services","url":"services.php","order":40}',1,40,UTC_TIMESTAMP()),
    ('section','packages','Flexible local rental packages',
        '{"title":"Flexible local rental packages","kicker":"Hourly rentals","description":"Keep a cab at your disposal for meetings, shopping, errands, and sightseeing.","cta":"Explore rentals","url":"local-rental.php","order":50}',
        '{"title":"Flexible local rental packages","kicker":"Hourly rentals","description":"Keep a cab at your disposal for meetings, shopping, errands, and sightseeing.","cta":"Explore rentals","url":"local-rental.php","order":50}',1,50,UTC_TIMESTAMP()),
    ('section','benefits','Know what to expect before you book.',
        '{"title":"Know what to expect before you book.","kicker":"Why choose us?","description":"Review fare details, compare cab categories, and reach customer support.","cta":"Plan your trip","url":"#booking-widget","order":60}',
        '{"title":"Know what to expect before you book.","kicker":"Why choose us?","description":"Review fare details, compare cab categories, and reach customer support.","cta":"Plan your trip","url":"#booking-widget","order":60}',1,60,UTC_TIMESTAMP()),
    ('section','journey','Book your cab in three steps',
        JSON_OBJECT(
            'title', 'Book your cab in three steps',
            'kicker', 'How it works',
            'description', 'Choose your trip, review options and submit a booking request.',
            'cta', '',
            'url', '',
            'order', 70,
            'items', 'Enter trip details | Choose your service, pickup, and schedule. | map-pin
Compare and select a cab | Review capacity and fare estimates. | car
Submit a booking request | Receive a booking reference and private tracking code. | receipt'
        ),
        JSON_OBJECT(
            'title', 'Book your cab in three steps',
            'kicker', 'How it works',
            'description', 'Choose your trip, review options and submit a booking request.',
            'cta', '',
            'url', '',
            'order', 70,
            'items', 'Enter trip details | Choose your service, pickup, and schedule. | map-pin
Compare and select a cab | Review capacity and fare estimates. | car
Submit a booking request | Receive a booking reference and private tracking code. | receipt'
        ),1,70,UTC_TIMESTAMP()),
    ('section','occasions','Built for your travel needs',
        '{"title":"Built for your travel needs","kicker":"Every occasion","description":"From family weekend escapes to corporate travel and group events.","cta":"","url":"","order":80}',
        '{"title":"Built for your travel needs","kicker":"Every occasion","description":"From family weekend escapes to corporate travel and group events.","cta":"","url":"","order":80}',1,80,UTC_TIMESTAMP()),
    ('section','travel','Plan your next destination',
        '{"title":"Plan your next destination","kicker":"Explore","description":"","cta":"","url":"","order":90}',
        '{"title":"Plan your next destination","kicker":"Explore","description":"","cta":"","url":"","order":90}',1,90,UTC_TIMESTAMP()),
    ('section','reviews','What travellers say',
        '{"title":"What travellers say","kicker":"","description":"","cta":"","url":"","order":100}',
        '{"title":"What travellers say","kicker":"","description":"","cta":"","url":"","order":100}',1,100,UTC_TIMESTAMP()),
    ('section','coverage','Service areas',
        '{"title":"Service areas","kicker":"Coverage","description":"Select a city to begin planning a trip.","cta":"","url":"","order":110}',
        '{"title":"Service areas","kicker":"Coverage","description":"Select a city to begin planning a trip.","cta":"","url":"","order":110}',1,110,UTC_TIMESTAMP()),
    ('section','faq','Frequently asked questions',
        '{"title":"Frequently asked questions","kicker":"Help & support","description":"Find answers about fares, luggage, and booking.","cta":"View all FAQs","url":"faq.php","order":120}',
        '{"title":"Frequently asked questions","kicker":"Help & support","description":"Find answers about fares, luggage, and booking.","cta":"View all FAQs","url":"faq.php","order":120}',1,120,UTC_TIMESTAMP()),
    ('section','closing','Ready for your next ride?',
        '{"title":"Ready for your next ride?","kicker":"","description":"Compare cabs and check fares, or speak with our support desk.","cta":"Book a cab","url":"#booking-widget","order":130}',
        '{"title":"Ready for your next ride?","kicker":"","description":"Compare cabs and check fares, or speak with our support desk.","cta":"Book a cab","url":"#booking-widget","order":130}',1,130,UTC_TIMESTAMP()),
    ('hero','main','Crafted for the road.',
        JSON_OBJECT(
            'title', 'Crafted for the road.',
            'highlight', 'Built for every trip.',
            'kicker', 'Local · Airport · Outstation Cabs',
            'description', 'Compare cab categories, check a trip estimate and submit your booking request in three straightforward steps.',
            'mobile_description', 'Compare cabs, check fares, and book your ride.',
            'badges', 'Fare breakdown before booking
Direct phone and WhatsApp support',
            'cta', 'Check fare',
            'url', '#booking-widget',
            'order', 10
        ),
        JSON_OBJECT(
            'title', 'Crafted for the road.',
            'highlight', 'Built for every trip.',
            'kicker', 'Local · Airport · Outstation Cabs',
            'description', 'Compare cab categories, check a trip estimate and submit your booking request in three straightforward steps.',
            'mobile_description', 'Compare cabs, check fares, and book your ride.',
            'badges', 'Fare breakdown before booking
Direct phone and WhatsApp support',
            'cta', 'Check fare',
            'url', '#booking-widget',
            'order', 10
        ),1,10,UTC_TIMESTAMP()),
    ('service','one_way','Outstation One Way',
        JSON_OBJECT(
            'title', 'Outstation One Way',
            'description', 'Convenient single-direction intercity travel between major cities without paying for an unused return leg. Ideal for business trips, relocations, and point-to-point family travel.',
            'short_desc', 'Pay only for the distance you travel to your destination city with clear fare estimates.',
            'features', 'Doorstep pickup and drop-off
Single-direction fare
Multiple cab categories available
Transparent inclusions and exclusions',
            'icon', 'arrow-right-left',
            'asset', 'assets/images/destinations/highway-outstation.webp',
            'cta', 'View Service & Book',
            'order', 10
        ),
        JSON_OBJECT(
            'title', 'Outstation One Way',
            'description', 'Convenient single-direction intercity travel between major cities without paying for an unused return leg. Ideal for business trips, relocations, and point-to-point family travel.',
            'short_desc', 'Pay only for the distance you travel to your destination city with clear fare estimates.',
            'features', 'Doorstep pickup and drop-off
Single-direction fare
Multiple cab categories available
Transparent inclusions and exclusions',
            'icon', 'arrow-right-left',
            'asset', 'assets/images/destinations/highway-outstation.webp',
            'cta', 'View Service & Book',
            'order', 10
        ),1,10,UTC_TIMESTAMP()),
    ('service','round_trip','Outstation Round Trip',
        JSON_OBJECT(
            'title', 'Outstation Round Trip',
            'description', 'Plan flexible outstation itineraries with a dedicated vehicle for your entire journey. Travel at your own pace with planned stops and convenient return scheduling.',
            'short_desc', 'Keep the same cab and chauffeur for multi-day road trips, weekend getaways, and return journeys.',
            'features', 'Dedicated vehicle for the full itinerary
Flexible return date selection
Suitable for family and group trips
Clear per-km pricing',
            'icon', 'repeat',
            'asset', 'assets/images/destinations/highway-outstation.webp',
            'cta', 'View Service & Book',
            'order', 20
        ),
        JSON_OBJECT(
            'title', 'Outstation Round Trip',
            'description', 'Plan flexible outstation itineraries with a dedicated vehicle for your entire journey. Travel at your own pace with planned stops and convenient return scheduling.',
            'short_desc', 'Keep the same cab and chauffeur for multi-day road trips, weekend getaways, and return journeys.',
            'features', 'Dedicated vehicle for the full itinerary
Flexible return date selection
Suitable for family and group trips
Clear per-km pricing',
            'icon', 'repeat',
            'asset', 'assets/images/destinations/highway-outstation.webp',
            'cta', 'View Service & Book',
            'order', 20
        ),1,20,UTC_TIMESTAMP()),
    ('service','local_cab','In-City Pickup & Drop',
        JSON_OBJECT(
            'title', 'In-City Pickup & Drop',
            'description', 'Simple intra-city transfers designed for predictable pickups and comfortable urban travel across key neighborhoods, business hubs, and transit stations.',
            'short_desc', 'Quick point-to-point rides within the city for offices, stations, shopping, and daily errands.',
            'features', 'Pickup and drop within city limits
AC vehicles for comfortable commuting
Straightforward address selection
Quick fare check',
            'icon', 'map-pin',
            'asset', 'assets/images/destinations/city-drive.webp',
            'cta', 'View Service & Book',
            'order', 30
        ),
        JSON_OBJECT(
            'title', 'In-City Pickup & Drop',
            'description', 'Simple intra-city transfers designed for predictable pickups and comfortable urban travel across key neighborhoods, business hubs, and transit stations.',
            'short_desc', 'Quick point-to-point rides within the city for offices, stations, shopping, and daily errands.',
            'features', 'Pickup and drop within city limits
AC vehicles for comfortable commuting
Straightforward address selection
Quick fare check',
            'icon', 'map-pin',
            'asset', 'assets/images/destinations/city-drive.webp',
            'cta', 'View Service & Book',
            'order', 30
        ),1,30,UTC_TIMESTAMP()),
    ('service','hourly_rental','Local Hourly Rental',
        JSON_OBJECT(
            'title', 'Local Hourly Rental',
            'description', 'Ideal when your day includes multiple stops, client meetings, shopping visits, or local sightseeing. Select a simple hourly package and travel without rebooking.',
            'short_desc', 'Flexible multi-stop packages (where configured) with a cab at your disposal.',
            'features', 'Flexible hourly packages
Options for multiple stops
Ideal for meetings and city errands
Simple extra hour and km terms',
            'icon', 'clock',
            'asset', 'assets/images/destinations/city-drive.webp',
            'cta', 'View Service & Book',
            'order', 40
        ),
        JSON_OBJECT(
            'title', 'Local Hourly Rental',
            'description', 'Ideal when your day includes multiple stops, client meetings, shopping visits, or local sightseeing. Select a simple hourly package and travel without rebooking.',
            'short_desc', 'Flexible multi-stop packages (where configured) with a cab at your disposal.',
            'features', 'Flexible hourly packages
Options for multiple stops
Ideal for meetings and city errands
Simple extra hour and km terms',
            'icon', 'clock',
            'asset', 'assets/images/destinations/city-drive.webp',
            'cta', 'View Service & Book',
            'order', 40
        ),1,40,UTC_TIMESTAMP()),
    ('service','airport','Airport Transfer',
        JSON_OBJECT(
            'title', 'Airport Transfer',
            'description', 'Travel smoothly to and from the terminal with ample luggage space, pickup or drop mode selection, and clear vehicle choices for solo flyers or groups.',
            'short_desc', 'Planned airport pickups and drop-offs with luggage-friendly sedans, SUVs, and executive cars.',
            'features', 'Dedicated airport pickup or drop option
Luggage-ready vehicle recommendations
Flight note field during booking
Early morning and late night scheduling',
            'icon', 'plane',
            'asset', 'assets/images/destinations/airport-terminal.webp',
            'cta', 'View Service & Book',
            'order', 50
        ),
        JSON_OBJECT(
            'title', 'Airport Transfer',
            'description', 'Travel smoothly to and from the terminal with ample luggage space, pickup or drop mode selection, and clear vehicle choices for solo flyers or groups.',
            'short_desc', 'Planned airport pickups and drop-offs with luggage-friendly sedans, SUVs, and executive cars.',
            'features', 'Dedicated airport pickup or drop option
Luggage-ready vehicle recommendations
Flight note field during booking
Early morning and late night scheduling',
            'icon', 'plane',
            'asset', 'assets/images/destinations/airport-terminal.webp',
            'cta', 'View Service & Book',
            'order', 50
        ),1,50,UTC_TIMESTAMP()),
    ('benefit','benefit-1','Transparent Fare Details',
        '{"title":"Transparent Fare Details","description":"Review base fares, inclusions, and potential extra charges clearly before submitting your booking request.","icon":"shield-check","order":10}',
        '{"title":"Transparent Fare Details","description":"Review base fares, inclusions, and potential extra charges clearly before submitting your booking request.","icon":"shield-check","order":10}',1,10,UTC_TIMESTAMP()),
    ('benefit','benefit-2','Cab options for every group',
        '{"title":"Cab options for every group","description":"Choose from compact hatchbacks, comfortable sedans, spacious SUVs, luxury cars, and group vans suited to your trip.","icon":"sparkles","order":20}',
        '{"title":"Cab options for every group","description":"Choose from compact hatchbacks, comfortable sedans, spacious SUVs, luxury cars, and group vans suited to your trip.","icon":"sparkles","order":20}',1,20,UTC_TIMESTAMP()),
    ('benefit','benefit-3','Quick & Simple Booking',
        '{"title":"Quick & Simple Booking","description":"Enter your route, compare available cab categories, and submit your trip details in a few straightforward steps.","icon":"mouse-pointer-click","order":30}',
        '{"title":"Quick & Simple Booking","description":"Enter your route, compare available cab categories, and submit your trip details in a few straightforward steps.","icon":"mouse-pointer-click","order":30}',1,30,UTC_TIMESTAMP()),
    ('benefit','benefit-4','Direct access to support',
        '{"title":"Direct access to support","description":"Call or message customer support directly from any page whenever you need help with routes or custom requests.","icon":"headphones","order":40}',
        '{"title":"Direct access to support","description":"Call or message customer support directly from any page whenever you need help with routes or custom requests.","icon":"headphones","order":40}',1,40,UTC_TIMESTAMP()),
    ('occasion','occasion-1','Family Holidays',
        '{"title":"Family Holidays","description":"Plan a cab for a family getaway.","icon":"palmtree","scope":"index.php","order":10}',
        '{"title":"Family Holidays","description":"Plan a cab for a family getaway.","icon":"palmtree","scope":"index.php","order":10}',1,10,UTC_TIMESTAMP()),
    ('occasion','occasion-2','Pilgrimage Tours',
        '{"title":"Pilgrimage Tours","description":"Plan a return trip with stops along the way.","icon":"sparkles","scope":"index.php","order":20}',
        '{"title":"Pilgrimage Tours","description":"Plan a return trip with stops along the way.","icon":"sparkles","scope":"index.php","order":20}',1,20,UTC_TIMESTAMP()),
    ('occasion','occasion-3','Corporate Travel',
        '{"title":"Corporate Travel","description":"Find options for work trips and airport transfers.","icon":"briefcase","scope":"index.php","order":30}',
        '{"title":"Corporate Travel","description":"Find options for work trips and airport transfers.","icon":"briefcase","scope":"index.php","order":30}',1,30,UTC_TIMESTAMP()),
    ('occasion','occasion-4','Weddings & Events',
        '{"title":"Weddings & Events","description":"Contact support to discuss guest transport.","icon":"heart","scope":"index.php","order":40}',
        '{"title":"Weddings & Events","description":"Contact support to discuss guest transport.","icon":"heart","scope":"index.php","order":40}',1,40,UTC_TIMESTAMP()),
    ('occasion','occasion-5','Group Travel',
        '{"title":"Group Travel","description":"Compare capacities for your group.","icon":"users","scope":"index.php","order":50}',
        '{"title":"Group Travel","description":"Compare capacities for your group.","icon":"users","scope":"index.php","order":50}',1,50,UTC_TIMESTAMP()),
    ('faq','faq-1','How do I book a cab on this website?',
        '{"title":"How do I book a cab on this website?","description":"Choose a trip type, enter trip details, check available fares, and submit a booking request.","category":"Booking","scope":"all","order":10}',
        '{"title":"How do I book a cab on this website?","description":"Choose a trip type, enter trip details, check available fares, and submit a booking request.","category":"Booking","scope":"all","order":10}',1,10,UTC_TIMESTAMP()),
    ('faq','faq-2','How are cab fares calculated?',
        '{"title":"How are cab fares calculated?","description":"Fares depend on the trip information and applicable fare rules. Review the breakdown before submitting your booking.","category":"Fares","scope":"all","order":20}',
        '{"title":"How are cab fares calculated?","description":"Fares depend on the trip information and applicable fare rules. Review the breakdown before submitting your booking.","category":"Fares","scope":"all","order":20}',1,20,UTC_TIMESTAMP()),
    ('faq','faq-3','What is the difference between one-way and round-trip outstation cabs?',
        '{
            "title": "What is the difference between one-way and round-trip outstation cabs?",
            "description": "One-way bookings cover a single drop from your pickup city to your destination city. Round-trip bookings keep a dedicated cab available for your stay and return journey on your selected return date.",
            "category": "Services",
            "scope": "all",
            "order": 30
        }',
        '{
            "title": "What is the difference between one-way and round-trip outstation cabs?",
            "description": "One-way bookings cover a single drop from your pickup city to your destination city. Round-trip bookings keep a dedicated cab available for your stay and return journey on your selected return date.",
            "category": "Services",
            "scope": "all",
            "order": 30
        }',1,30,UTC_TIMESTAMP()),
    ('faq','faq-4','Are toll charges, parking fees, and state taxes included?',
        '{
            "title": "Are toll charges, parking fees, and state taxes included?",
            "description": "Review the fare breakdown and exclusions for your trip. Separate or actual charges are shown where applicable.",
            "category": "Charges",
            "scope": "all",
            "order": 40
        }',
        '{
            "title": "Are toll charges, parking fees, and state taxes included?",
            "description": "Review the fare breakdown and exclusions for your trip. Separate or actual charges are shown where applicable.",
            "category": "Charges",
            "scope": "all",
            "order": 40
        }',1,40,UTC_TIMESTAMP()),
    ('faq','faq-5','Are driver charges included in the estimate?',
        '{"title":"Are driver charges included in the estimate?","description":"Review the driver allowance in the fare breakdown for your trip.","category":"Charges","scope":"all","order":50}',
        '{"title":"Are driver charges included in the estimate?","description":"Review the driver allowance in the fare breakdown for your trip.","category":"Charges","scope":"all","order":50}',1,50,UTC_TIMESTAMP()),
    ('faq','faq-6','How do I know how much luggage fits in a cab?',
        '{"title":"How do I know how much luggage fits in a cab?","description":"Vehicle categories list passenger and luggage capacity. Contact support about oversized items.","category":"Fleet","scope":"all","order":60}',
        '{"title":"How do I know how much luggage fits in a cab?","description":"Vehicle categories list passenger and luggage capacity. Contact support about oversized items.","category":"Fleet","scope":"all","order":60}',1,60,UTC_TIMESTAMP()),
    ('faq','faq-7','What is the cancellation policy?',
        '{"title":"What is the cancellation policy?","description":"See the published cancellation policy or contact support about your booking.","category":"Cancellation","scope":"all","order":70}',
        '{"title":"What is the cancellation policy?","description":"See the published cancellation policy or contact support about your booking.","category":"Cancellation","scope":"all","order":70}',1,70,UTC_TIMESTAMP()),
    ('faq','faq-8','What payment options are available?',
        '{"title":"What payment options are available?","description":"Contact support to confirm payment methods for your booking.","category":"Payments","scope":"all","order":80}',
        '{"title":"What payment options are available?","description":"Contact support to confirm payment methods for your booking.","category":"Payments","scope":"all","order":80}',1,80,UTC_TIMESTAMP()),
    ('faq','faq-9','How do I receive booking confirmation?',
        '{"title":"How do I receive booking confirmation?","description":"The booking request displays a reference and a private tracking code. Use them to check confirmation and trip status.","category":"Confirmation","scope":"all","order":90}',
        '{"title":"How do I receive booking confirmation?","description":"The booking request displays a reference and a private tracking code. Use them to check confirmation and trip status.","category":"Confirmation","scope":"all","order":90}',1,90,UTC_TIMESTAMP()),
    ('page','about.php','About Us',
        '{"title":"About Us","body":"<p>Compare cab categories, review trip estimates and submit booking requests for local, airport and outstation travel.</p>","order":10}',
        '{"title":"About Us","body":"<p>Compare cab categories, review trip estimates and submit booking requests for local, airport and outstation travel.</p>","order":10}',1,10,UTC_TIMESTAMP()),
    ('page','contact.php','Contact Us',
        '{"title":"Contact Us","body":"","order":10}',
        '{"title":"Contact Us","body":"","order":10}',1,10,UTC_TIMESTAMP()),
    ('page','terms.php','Terms & Conditions',
        JSON_OBJECT(
            'title', 'Terms & Conditions',
            'body', '<h2>1. Booking Requests</h2>
<p>Submitting a booking creates a request for review. The operator confirms requests separately. Use your booking reference and private tracking code to check the status.</p>
<h2>2. Fare Estimates &amp; Extra Charges</h2>
<p>Your booking estimate shows the selected fare, discounts, and any charges payable separately. Any trip charges that depend on actual usage are determined after the trip under the agreed pricing.</p>
<h2>3. Passenger Responsibilities</h2>
<p>Passengers are expected to provide accurate pickup details, arrive on time for scheduled pickups, and choose a vehicle category suitable for their passenger count and luggage.</p>
<h2>4. Support</h2>
<p>For questions about booking terms, use the contact details on the Contact page.</p>',
            'order', 10
        ),NULL,0,10,NULL),
    ('page','privacy-policy.php','Privacy Policy',
        JSON_OBJECT(
            'title', 'Privacy Policy',
            'body', '<h2>1. Information Collection</h2>
<p>The operator may collect your name, phone number, email address and trip details to process booking requests and provide support.</p>
<h2>2. Use of Information</h2>
<p>Collected trip information is used strictly for confirming rides, coordinating pickup logistics, sharing booking status updates, and responding to customer inquiries.</p>
<h2>3. Data Security &amp; Retention</h2>
<p>Contact the operator for details about how booking records are protected and how long they are kept.</p>
<h2>4. Contact</h2>
<p>For privacy questions, use the contact details on the Contact page.</p>',
            'order', 10
        ),NULL,0,10,NULL),
    ('page','cancellation-policy.php','Cancellation & Refund Policy',
        JSON_OBJECT(
            'title', 'Cancellation & Refund Policy',
            'body', '<h2>1. Cancellation Requests</h2>
<p>To request a cancellation or schedule change before pickup, contact support with your booking reference.</p>
<h2>2. Refund Eligibility</h2>
<p>The operator reviews refund eligibility against the applicable booking terms and verified payments.</p>
<h2>3. Rescheduling</h2>
<p>Changes to pickup time, date, or vehicle category are subject to vehicle availability and any applicable fare difference.</p>
<h2>4. Contact Support</h2>
<p>To discuss a booking change, use the contact details on the Contact page.</p>',
            'order', 10
        ),NULL,0,10,NULL),
    ('page','services.php','Our Cab Services',
        '{"title":"Our Cab Services","body":"","order":10}',
        '{"title":"Our Cab Services","body":"","order":10}',1,10,UTC_TIMESTAMP()),
    ('page','routes.php','Popular Routes',
        '{"title":"Popular Routes","body":"","order":10}',
        '{"title":"Popular Routes","body":"","order":10}',1,10,UTC_TIMESTAMP()),
    ('page','fleet.php','Our Fleet',
        '{"title":"Our Fleet","body":"","order":10}',
        '{"title":"Our Fleet","body":"","order":10}',1,10,UTC_TIMESTAMP()),
    ('page','faq.php','Frequently Asked Questions',
        '{"title":"Frequently Asked Questions","body":"","order":10}',
        '{"title":"Frequently Asked Questions","body":"","order":10}',1,10,UTC_TIMESTAMP()),
    ('layout','site','Header & Footer',
        '{
            "title": "Header & Footer",
            "book_label": "Book a Cab",
            "support_label": "Call Support",
            "description": "Explore local, airport, hourly rental, and outstation cabs. Check fares and send a booking request.",
            "services_heading": "Services",
            "links_heading": "Quick Links",
            "contact_heading": "Contact Support",
            "order": 10
        }',
        '{
            "title": "Header & Footer",
            "book_label": "Book a Cab",
            "support_label": "Call Support",
            "description": "Explore local, airport, hourly rental, and outstation cabs. Check fares and send a booking request.",
            "services_heading": "Services",
            "links_heading": "Quick Links",
            "contact_heading": "Contact Support",
            "order": 10
        }',1,10,UTC_TIMESTAMP()),
    ('menu','header-home','Home',
        '{"title":"Home","placement":"header","link_type":"internal","route":"index.php","parent_id":0,"new_tab":"no","order":10}',
        '{"title":"Home","placement":"header","link_type":"internal","route":"index.php","parent_id":0,"new_tab":"no","order":10}',1,10,UTC_TIMESTAMP()),
    ('menu','header-services','Services',
        '{"title":"Services","placement":"header","link_type":"internal","route":"services.php","parent_id":0,"new_tab":"no","order":20}',
        '{"title":"Services","placement":"header","link_type":"internal","route":"services.php","parent_id":0,"new_tab":"no","order":20}',1,20,UTC_TIMESTAMP()),
    ('menu','header-fleet','Our Fleet',
        '{"title":"Our Fleet","placement":"header","link_type":"internal","route":"fleet.php","parent_id":0,"new_tab":"no","order":30}',
        '{"title":"Our Fleet","placement":"header","link_type":"internal","route":"fleet.php","parent_id":0,"new_tab":"no","order":30}',1,30,UTC_TIMESTAMP()),
    ('menu','header-routes','Popular Routes',
        '{"title":"Popular Routes","placement":"header","link_type":"internal","route":"routes.php","parent_id":0,"new_tab":"no","order":40}',
        '{"title":"Popular Routes","placement":"header","link_type":"internal","route":"routes.php","parent_id":0,"new_tab":"no","order":40}',1,40,UTC_TIMESTAMP()),
    ('menu','header-about','About',
        '{"title":"About","placement":"header","link_type":"internal","route":"about.php","parent_id":0,"new_tab":"no","order":50}',
        '{"title":"About","placement":"header","link_type":"internal","route":"about.php","parent_id":0,"new_tab":"no","order":50}',1,50,UTC_TIMESTAMP()),
    ('menu','header-contact','Contact',
        '{"title":"Contact","placement":"header","link_type":"internal","route":"contact.php","parent_id":0,"new_tab":"no","order":60}',
        '{"title":"Contact","placement":"header","link_type":"internal","route":"contact.php","parent_id":0,"new_tab":"no","order":60}',1,60,UTC_TIMESTAMP()),
    ('menu','footer-6','Our Fleet',
        '{"title":"Our Fleet","placement":"footer","link_type":"internal","route":"fleet.php","parent_id":0,"new_tab":"no","order":60}',
        '{"title":"Our Fleet","placement":"footer","link_type":"internal","route":"fleet.php","parent_id":0,"new_tab":"no","order":60}',1,60,UTC_TIMESTAMP()),
    ('menu','footer-7','Popular Routes',
        '{"title":"Popular Routes","placement":"footer","link_type":"internal","route":"routes.php","parent_id":0,"new_tab":"no","order":70}',
        '{"title":"Popular Routes","placement":"footer","link_type":"internal","route":"routes.php","parent_id":0,"new_tab":"no","order":70}',1,70,UTC_TIMESTAMP()),
    ('menu','footer-track','Track Booking',
        '{"title":"Track Booking","placement":"footer","link_type":"internal","route":"track-booking.php","parent_id":0,"new_tab":"no","order":80}',
        '{"title":"Track Booking","placement":"footer","link_type":"internal","route":"track-booking.php","parent_id":0,"new_tab":"no","order":80}',1,80,UTC_TIMESTAMP()),
    ('menu','footer-9','About Us',
        '{"title":"About Us","placement":"footer","link_type":"internal","route":"about.php","parent_id":0,"new_tab":"no","order":90}',
        '{"title":"About Us","placement":"footer","link_type":"internal","route":"about.php","parent_id":0,"new_tab":"no","order":90}',1,90,UTC_TIMESTAMP()),
    ('menu','footer-10','FAQ',
        '{"title":"FAQ","placement":"footer","link_type":"internal","route":"faq.php","parent_id":0,"new_tab":"no","order":100}',
        '{"title":"FAQ","placement":"footer","link_type":"internal","route":"faq.php","parent_id":0,"new_tab":"no","order":100}',1,100,UTC_TIMESTAMP()),
    ('menu','footer-11','Contact Us',
        '{"title":"Contact Us","placement":"footer","link_type":"internal","route":"contact.php","parent_id":0,"new_tab":"no","order":110}',
        '{"title":"Contact Us","placement":"footer","link_type":"internal","route":"contact.php","parent_id":0,"new_tab":"no","order":110}',1,110,UTC_TIMESTAMP()),
    ('menu','legal-12','Privacy Policy',
        '{"title":"Privacy Policy","placement":"legal","link_type":"internal","route":"privacy-policy.php","parent_id":0,"new_tab":"no","order":120}',
        '{"title":"Privacy Policy","placement":"legal","link_type":"internal","route":"privacy-policy.php","parent_id":0,"new_tab":"no","order":120}',1,120,UTC_TIMESTAMP()),
    ('menu','legal-13','Terms & Conditions',
        '{"title":"Terms & Conditions","placement":"legal","link_type":"internal","route":"terms.php","parent_id":0,"new_tab":"no","order":130}',
        '{"title":"Terms & Conditions","placement":"legal","link_type":"internal","route":"terms.php","parent_id":0,"new_tab":"no","order":130}',1,130,UTC_TIMESTAMP()),
    ('menu','legal-14','Cancellation Policy',
        '{"title":"Cancellation Policy","placement":"legal","link_type":"internal","route":"cancellation-policy.php","parent_id":0,"new_tab":"no","order":140}',
        '{"title":"Cancellation Policy","placement":"legal","link_type":"internal","route":"cancellation-policy.php","parent_id":0,"new_tab":"no","order":140}',1,140,UTC_TIMESTAMP());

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
