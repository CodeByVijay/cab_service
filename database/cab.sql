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
    mobile VARCHAR(20) NULL DEFAULT NULL,
    display_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) COLLATE utf8mb4_bin NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    owner_slot TINYINT UNSIGNED NULL DEFAULT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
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
No Sign-Up Needed | Submit a booking request online | zap
Booking Tracking | Track your booking status | map-pin'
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
No Sign-Up Needed | Submit a booking request online | zap
Booking Tracking | Track your booking status | map-pin'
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

-- Notification Management & Communication Configuration.
-- Apply once after E2 (and staff_account_fields.sql). Fresh installations import database/cab.sql only.
-- External notification delivery defaults to disabled.

CREATE TABLE notification_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_key VARCHAR(64) COLLATE utf8mb4_bin NOT NULL,
    event_group VARCHAR(40) NOT NULL,
    label VARCHAR(120) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    recipients_json JSON NOT NULL,
    channels_json JSON NOT NULL,
    template_ids_json JSON NOT NULL,
    delivery_timing ENUM('immediate', 'scheduled') NOT NULL DEFAULT 'immediate',
    delay_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL DEFAULT NULL,
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_notification_events_key (event_key),
    CONSTRAINT fk_notification_events_actor FOREIGN KEY (updated_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE message_templates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    template_code VARCHAR(80) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    event_key VARCHAR(64) COLLATE utf8mb4_bin NOT NULL,
    channel ENUM('email', 'whatsapp', 'sms', 'in_app') NOT NULL,
    recipient_type ENUM('customer', 'staff', 'driver') NOT NULL DEFAULT 'customer',
    language CHAR(2) COLLATE utf8mb4_bin NOT NULL DEFAULT 'en',
    subject VARCHAR(200) NOT NULL DEFAULT '',
    body TEXT NOT NULL,
    body_format ENUM('text', 'html') NOT NULL DEFAULT 'text',
    provider_template_name VARCHAR(120) NOT NULL DEFAULT '',
    provider_template_lang VARCHAR(20) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL DEFAULT NULL,
    updated_by BIGINT UNSIGNED NULL DEFAULT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_message_templates_code (template_code),
    KEY ix_message_templates_lookup (event_key, channel, recipient_type, language, is_active),
    CONSTRAINT fk_message_templates_creator FOREIGN KEY (created_by) REFERENCES admin_users (id),
    CONSTRAINT fk_message_templates_updater FOREIGN KEY (updated_by) REFERENCES admin_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_queue (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    dedupe_key VARCHAR(120) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    event_key VARCHAR(64) COLLATE utf8mb4_bin NOT NULL,
    channel ENUM('email', 'whatsapp', 'sms', 'in_app') NOT NULL,
    recipient_type ENUM('customer', 'staff', 'driver') NOT NULL,
    recipient_id BIGINT UNSIGNED NULL DEFAULT NULL,
    recipient_name VARCHAR(120) NOT NULL DEFAULT '',
    recipient_contact VARCHAR(190) NOT NULL DEFAULT '',
    template_id BIGINT UNSIGNED NULL DEFAULT NULL,
    subject VARCHAR(200) NOT NULL DEFAULT '',
    rendered_body TEXT NOT NULL,
    status ENUM('pending', 'processing', 'accepted', 'sent', 'failed', 'skipped', 'cancelled') NOT NULL DEFAULT 'pending',
    scheduled_at DATETIME(6) NULL DEFAULT NULL,
    sent_at DATETIME(6) NULL DEFAULT NULL,
    locked_at DATETIME(6) NULL DEFAULT NULL,
    worker_id VARCHAR(64) NULL DEFAULT NULL,
    next_attempt_at DATETIME(6) NULL DEFAULT NULL,
    retry_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    max_retries SMALLINT UNSIGNED NOT NULL DEFAULT 3,
    failure_reason VARCHAR(500) NOT NULL DEFAULT '',
    payload_json TEXT NULL,
    reference_type VARCHAR(40) NOT NULL DEFAULT '',
    reference_id BIGINT UNSIGNED NULL DEFAULT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_notification_queue_dedupe (dedupe_key),
    KEY ix_notification_queue_status (status, scheduled_at),
    KEY ix_notification_queue_claim (status, next_attempt_at, scheduled_at, locked_at),
    KEY ix_notification_queue_event (event_key, channel, created_at),
    CONSTRAINT fk_notification_queue_template FOREIGN KEY (template_id) REFERENCES message_templates (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    notification_id BIGINT UNSIGNED NOT NULL,
    attempt_number SMALLINT UNSIGNED NOT NULL,
    status ENUM('accepted', 'sent', 'failed', 'skipped') NOT NULL,
    provider_message_id VARCHAR(120) NOT NULL DEFAULT '',
    response_summary VARCHAR(500) NOT NULL DEFAULT '',
    failure_reason VARCHAR(500) NOT NULL DEFAULT '',
    attempted_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY ix_notification_attempts_item (notification_id, attempt_number),
    CONSTRAINT fk_notification_attempts_queue FOREIGN KEY (notification_id) REFERENCES notification_queue (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO company_settings (code, details) VALUES
    ('notifications', '{"global_enabled":false,"in_app_enabled":true,"email_enabled":false,"whatsapp_enabled":false,"sms_enabled":false}'),
    ('email', '{"enabled":false,"host":"","port":587,"encryption":"tls","auth_enabled":true,"username":"","password":"","sender_name":"","sender_email":"","reply_to_name":"","reply_to_email":"","timeout":15,"internal_recipients":""}'),
    ('whatsapp', '{"enabled":false,"provider":"meta_cloud","provider_name":"Meta WhatsApp Cloud API","api_base_url":"https://graph.facebook.com","endpoint_path":"/v21.0","auth_type":"bearer_token","credential":"","verify_token":"","sender_number":"","phone_number_id":"","business_account_id":"","default_calling_code":"+91","default_template_name":"","default_template_lang":"en","timeout":15}');

INSERT IGNORE INTO notification_events (event_key, event_group, label, is_enabled, recipients_json, channels_json, template_ids_json, delivery_timing, delay_minutes) VALUES
    ('booking.requested', 'Bookings', 'New booking request', 1, '["customer","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('quotation.issued', 'Quotations', 'Quotation issued', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0),
    ('quotation.revised', 'Quotations', 'Quotation revised', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0),
    ('quotation.accepted', 'Quotations', 'Quotation accepted', 1, '["customer","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('quotation.rejected', 'Quotations', 'Quotation rejected', 1, '["staff"]', '["in_app","email"]', '{}', 'immediate', 0),
    ('quotation.expired', 'Quotations', 'Quotation expired', 1, '["customer","staff"]', '["in_app","email"]', '{}', 'immediate', 0),
    ('payment.advance_required', 'Payments', 'Advance payment required', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0),
    ('payment.proof_submitted', 'Payments', 'Payment proof submitted', 1, '["staff"]', '["in_app","email"]', '{}', 'immediate', 0),
    ('payment.verified', 'Payments', 'Payment verified', 1, '["customer"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('payment.rejected', 'Payments', 'Payment rejected', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0),
    ('booking.confirmed', 'Bookings', 'Booking confirmed', 1, '["customer","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('driver.assigned', 'Trips', 'Driver assigned', 1, '["customer","driver"]', '["in_app","whatsapp","sms"]', '{}', 'immediate', 0),
    ('trip.upcoming_reminder', 'Trips', 'Upcoming trip reminder', 1, '["customer","driver"]', '["whatsapp","sms","email"]', '{}', 'scheduled', 120),
    ('trip.started', 'Trips', 'Trip started', 1, '["customer","staff"]', '["in_app","whatsapp"]', '{}', 'immediate', 0),
    ('trip.completed', 'Trips', 'Trip completed', 1, '["customer","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('booking.revised', 'Bookings', 'Booking revised or rescheduled', 1, '["customer","driver","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('booking.cancelled', 'Bookings', 'Booking cancelled', 1, '["customer","driver","staff"]', '["in_app","email","whatsapp"]', '{}', 'immediate', 0),
    ('payment.receipt_generated', 'Billing', 'Payment receipt generated', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0),
    ('invoice.generated', 'Billing', 'Invoice generated', 1, '["customer"]', '["email"]', '{}', 'immediate', 0),
    ('refund.requested', 'Refunds', 'Refund requested', 1, '["staff"]', '["in_app","email"]', '{}', 'immediate', 0),
    ('refund.approved', 'Refunds', 'Refund approved', 1, '["customer","staff"]', '["in_app","email"]', '{}', 'immediate', 0),
    ('refund.processed', 'Refunds', 'Refund processed', 1, '["customer"]', '["email","whatsapp"]', '{}', 'immediate', 0);

INSERT IGNORE INTO message_templates (template_code, name, event_key, channel, recipient_type, language, subject, body, body_format, provider_template_name, provider_template_lang, is_active) VALUES
    ('tpl_booking_requested_cust_email_en', 'Booking Request Received — Email (EN)', 'booking.requested', 'email', 'customer', 'en', 'Booking Request Received — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Request Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">We have received your booking request and our team is reviewing availability.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Estimated Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Booking</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_requested_cust_email_hi', 'Booking Request Received — Email (HI)', 'booking.requested', 'email', 'customer', 'hi', 'बुकिंग अनुरोध प्राप्त हुआ — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">बुकिंग अनुरोध प्राप्त हुआ</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपका बुकिंग अनुरोध प्राप्त हो गया है। हमारी टीम उपलब्धता की समीक्षा कर रही है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">अनुमानित किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">बुकिंग ट्रैक करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_requested_cust_wa_en', 'Booking Request Received — WhatsApp (EN)', 'booking.requested', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Booking Request Received*\nHello {{customer_name}},\nWe have received your booking request and our team is reviewing availability.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_booking_requested_en', 'en', 1),
    ('tpl_booking_requested_cust_wa_hi', 'Booking Request Received — WhatsApp (HI)', 'booking.requested', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — बुकिंग अनुरोध प्राप्त हुआ*\nनमस्ते {{customer_name}},\nआपका बुकिंग अनुरोध प्राप्त हो गया है। हमारी टीम उपलब्धता की समीक्षा कर रही है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_booking_requested_hi', 'hi', 1),
    ('tpl_booking_requested_cust_sms_en', 'Booking Request Received — SMS (EN)', 'booking.requested', 'sms', 'customer', 'en', '', '{{company_name}}: Booking Request Received. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_booking_requested_staff_inapp_en', 'Booking Request Received — Staff Alert (In-App EN)', 'booking.requested', 'in_app', 'staff', 'en', '', 'New booking request {{booking_number}} from {{customer_name}} ({{pickup_location}} to {{destination}}) awaits review.', 'text', '', '', 1),
    ('tpl_booking_requested_staff_email_en', 'Booking Request Received — Staff Alert (Email EN)', 'booking.requested', 'email', 'staff', 'en', '[Staff] Booking Request Received — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Request Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">New booking request {{booking_number}} from {{customer_name}} ({{pickup_location}} to {{destination}}) awaits review.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Estimated Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_issued_cust_email_en', 'Your Quotation Is Ready — Email (EN)', 'quotation.issued', 'email', 'customer', 'en', 'Your Quotation Is Ready — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Your Quotation Is Ready</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Please review your personalized travel quotation below.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Required Advance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{quotation_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Quotation</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_issued_cust_email_hi', 'Your Quotation Is Ready — Email (HI)', 'quotation.issued', 'email', 'customer', 'hi', 'आपका कोटेशन तैयार है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">आपका कोटेशन तैयार है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">कृपया नीचे दिया गया अपना यात्रा कोटेशन देखें।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कोटेशन नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">आवश्यक एडवांस</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{quotation_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">कोटेशन देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_issued_cust_wa_en', 'Your Quotation Is Ready — WhatsApp (EN)', 'quotation.issued', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Your Quotation Is Ready*\nHello {{customer_name}},\nPlease review your personalized travel quotation below.\n\nRef: {{quotation_number}}\nLink: {{quotation_url}}\nSupport: {{support_phone}}', 'text', 'vc_quotation_issued_en', 'en', 1),
    ('tpl_quotation_issued_cust_wa_hi', 'Your Quotation Is Ready — WhatsApp (HI)', 'quotation.issued', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — आपका कोटेशन तैयार है*\nनमस्ते {{customer_name}},\nकृपया नीचे दिया गया अपना यात्रा कोटेशन देखें।\n\nसंदर्भ: {{quotation_number}}\nलिंक: {{quotation_url}}\nसहायता: {{support_phone}}', 'text', 'vc_quotation_issued_hi', 'hi', 1),
    ('tpl_quotation_revised_cust_email_en', 'Quotation Revised — Email (EN)', 'quotation.revised', 'email', 'customer', 'en', 'Quotation Revised — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Revised</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your quotation has been updated with the latest trip details and fare.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Revised Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{quotation_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Review Revised Quotation</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_revised_cust_email_hi', 'Quotation Revised — Email (HI)', 'quotation.revised', 'email', 'customer', 'hi', 'कोटेशन संशोधित किया गया — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">कोटेशन संशोधित किया गया</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपके कोटेशन को नई यात्रा जानकारी और किराए के साथ अपडेट कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कोटेशन नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">संशोधित किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{quotation_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">संशोधित कोटेशन देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_revised_cust_wa_en', 'Quotation Revised — WhatsApp (EN)', 'quotation.revised', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Quotation Revised*\nHello {{customer_name}},\nYour quotation has been updated with the latest trip details and fare.\n\nRef: {{quotation_number}}\nLink: {{quotation_url}}\nSupport: {{support_phone}}', 'text', 'vc_quotation_revised_en', 'en', 1),
    ('tpl_quotation_revised_cust_wa_hi', 'Quotation Revised — WhatsApp (HI)', 'quotation.revised', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — कोटेशन संशोधित किया गया*\nनमस्ते {{customer_name}},\nआपके कोटेशन को नई यात्रा जानकारी और किराए के साथ अपडेट कर दिया गया है।\n\nसंदर्भ: {{quotation_number}}\nलिंक: {{quotation_url}}\nसहायता: {{support_phone}}', 'text', 'vc_quotation_revised_hi', 'hi', 1),
    ('tpl_quotation_accepted_cust_email_en', 'Quotation Accepted — Email (EN)', 'quotation.accepted', 'email', 'customer', 'en', 'Quotation Accepted — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Accepted</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Thank you for accepting our quotation. Please complete any required advance to confirm your booking.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Required Advance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Booking</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_accepted_cust_email_hi', 'Quotation Accepted — Email (HI)', 'quotation.accepted', 'email', 'customer', 'hi', 'कोटेशन स्वीकार किया गया — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">कोटेशन स्वीकार किया गया</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">हमारा कोटेशन स्वीकार करने के लिए धन्यवाद। बुकिंग कन्फर्म करने के लिए आवश्यक एडवांस जमा करें।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कोटेशन नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">आवश्यक एडवांस</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">बुकिंग देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_accepted_cust_wa_en', 'Quotation Accepted — WhatsApp (EN)', 'quotation.accepted', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Quotation Accepted*\nHello {{customer_name}},\nThank you for accepting our quotation. Please complete any required advance to confirm your booking.\n\nRef: {{quotation_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_quotation_accepted_en', 'en', 1),
    ('tpl_quotation_accepted_cust_wa_hi', 'Quotation Accepted — WhatsApp (HI)', 'quotation.accepted', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — कोटेशन स्वीकार किया गया*\nनमस्ते {{customer_name}},\nहमारा कोटेशन स्वीकार करने के लिए धन्यवाद। बुकिंग कन्फर्म करने के लिए आवश्यक एडवांस जमा करें।\n\nसंदर्भ: {{quotation_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_quotation_accepted_hi', 'hi', 1),
    ('tpl_quotation_accepted_staff_inapp_en', 'Quotation Accepted — Staff Alert (In-App EN)', 'quotation.accepted', 'in_app', 'staff', 'en', '', 'Quotation {{quotation_number}} accepted by {{customer_name}} (Booking {{booking_number}}).', 'text', '', '', 1),
    ('tpl_quotation_accepted_staff_email_en', 'Quotation Accepted — Staff Alert (Email EN)', 'quotation.accepted', 'email', 'staff', 'en', '[Staff] Quotation Accepted — {{quotation_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Accepted</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Quotation {{quotation_number}} accepted by {{customer_name}} (Booking {{booking_number}}).</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Required Advance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_rejected_cust_email_en', 'Quotation Declined — Email (EN)', 'quotation.rejected', 'email', 'customer', 'en', 'Quotation Declined — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Declined</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">We have recorded your response for this quotation.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_rejected_cust_email_hi', 'Quotation Declined — Email (HI)', 'quotation.rejected', 'email', 'customer', 'hi', 'कोटेशन अस्वीकार किया गया — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">कोटेशन अस्वीकार किया गया</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">इस कोटेशन के लिए आपका उत्तर दर्ज कर लिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कोटेशन नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_rejected_cust_wa_en', 'Quotation Declined — WhatsApp (EN)', 'quotation.rejected', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Quotation Declined*\nHello {{customer_name}},\nWe have recorded your response for this quotation.\n\nRef: {{quotation_number}}\nSupport: {{support_phone}}', 'text', 'vc_quotation_rejected_en', 'en', 1),
    ('tpl_quotation_rejected_cust_wa_hi', 'Quotation Declined — WhatsApp (HI)', 'quotation.rejected', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — कोटेशन अस्वीकार किया गया*\nनमस्ते {{customer_name}},\nइस कोटेशन के लिए आपका उत्तर दर्ज कर लिया गया है।\n\nसंदर्भ: {{quotation_number}}\nसहायता: {{support_phone}}', 'text', 'vc_quotation_rejected_hi', 'hi', 1),
    ('tpl_quotation_rejected_staff_inapp_en', 'Quotation Declined — Staff Alert (In-App EN)', 'quotation.rejected', 'in_app', 'staff', 'en', '', 'Quotation {{quotation_number}} declined by {{customer_name}}.', 'text', '', '', 1),
    ('tpl_quotation_rejected_staff_email_en', 'Quotation Declined — Staff Alert (Email EN)', 'quotation.rejected', 'email', 'staff', 'en', '[Staff] Quotation Declined — {{quotation_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Declined</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Quotation {{quotation_number}} declined by {{customer_name}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_expired_cust_email_en', 'Quotation Expired — Email (EN)', 'quotation.expired', 'email', 'customer', 'en', 'Quotation Expired — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Expired</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">The validity period for your quotation has ended. Contact us anytime for a fresh quote.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_expired_cust_email_hi', 'Quotation Expired — Email (HI)', 'quotation.expired', 'email', 'customer', 'hi', 'कोटेशन की समय-सीमा समाप्त — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">कोटेशन की समय-सीमा समाप्त</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपके कोटेशन की वैधता समाप्त हो गई है। नए कोटेशन के लिए हमसे संपर्क करें।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कोटेशन नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_quotation_expired_cust_wa_en', 'Quotation Expired — WhatsApp (EN)', 'quotation.expired', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Quotation Expired*\nHello {{customer_name}},\nThe validity period for your quotation has ended. Contact us anytime for a fresh quote.\n\nRef: {{quotation_number}}\nSupport: {{support_phone}}', 'text', 'vc_quotation_expired_en', 'en', 1),
    ('tpl_quotation_expired_cust_wa_hi', 'Quotation Expired — WhatsApp (HI)', 'quotation.expired', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — कोटेशन की समय-सीमा समाप्त*\nनमस्ते {{customer_name}},\nआपके कोटेशन की वैधता समाप्त हो गई है। नए कोटेशन के लिए हमसे संपर्क करें।\n\nसंदर्भ: {{quotation_number}}\nसहायता: {{support_phone}}', 'text', 'vc_quotation_expired_hi', 'hi', 1),
    ('tpl_quotation_expired_staff_inapp_en', 'Quotation Expired — Staff Alert (In-App EN)', 'quotation.expired', 'in_app', 'staff', 'en', '', 'Quotation {{quotation_number}} for {{customer_name}} has expired.', 'text', '', '', 1),
    ('tpl_quotation_expired_staff_email_en', 'Quotation Expired — Staff Alert (Email EN)', 'quotation.expired', 'email', 'staff', 'en', '[Staff] Quotation Expired — {{quotation_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Quotation Expired</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Quotation {{quotation_number}} for {{customer_name}} has expired.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Quotation No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{quotation_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_advance_required_cust_email_en', 'Advance Payment Required — Email (EN)', 'payment.advance_required', 'email', 'customer', 'en', 'Advance Payment Required — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Advance Payment Required</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Please complete the advance payment below to confirm your trip.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Required Advance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Submit Payment Details</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_advance_required_cust_email_hi', 'Advance Payment Required — Email (HI)', 'payment.advance_required', 'email', 'customer', 'hi', 'एडवांस भुगतान आवश्यक है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">एडवांस भुगतान आवश्यक है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">अपनी यात्रा कन्फर्म करने के लिए कृपया नीचे दिया गया एडवांस भुगतान पूरा करें।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">आवश्यक एडवांस</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">भुगतान विवरण जमा करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_advance_required_cust_wa_en', 'Advance Payment Required — WhatsApp (EN)', 'payment.advance_required', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Advance Payment Required*\nHello {{customer_name}},\nPlease complete the advance payment below to confirm your trip.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_payment_advance_required_en', 'en', 1),
    ('tpl_payment_advance_required_cust_wa_hi', 'Advance Payment Required — WhatsApp (HI)', 'payment.advance_required', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — एडवांस भुगतान आवश्यक है*\nनमस्ते {{customer_name}},\nअपनी यात्रा कन्फर्म करने के लिए कृपया नीचे दिया गया एडवांस भुगतान पूरा करें।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_payment_advance_required_hi', 'hi', 1),
    ('tpl_payment_advance_required_cust_sms_en', 'Advance Payment Required — SMS (EN)', 'payment.advance_required', 'sms', 'customer', 'en', '', '{{company_name}}: Advance Payment Required. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_payment_proof_submitted_cust_email_en', 'Payment Proof Received — Email (EN)', 'payment.proof_submitted', 'email', 'customer', 'en', 'Payment Proof Received — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Payment Proof Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">We have received your payment proof and our accounts team will verify it shortly.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Verification</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_proof_submitted_cust_email_hi', 'Payment Proof Received — Email (HI)', 'payment.proof_submitted', 'email', 'customer', 'hi', 'भुगतान प्रमाण प्राप्त हुआ — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">भुगतान प्रमाण प्राप्त हुआ</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपका भुगतान प्रमाण प्राप्त हो गया है। हमारी टीम जल्द ही इसका सत्यापन करेगी।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">सत्यापन ट्रैक करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_proof_submitted_cust_wa_en', 'Payment Proof Received — WhatsApp (EN)', 'payment.proof_submitted', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Payment Proof Received*\nHello {{customer_name}},\nWe have received your payment proof and our accounts team will verify it shortly.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_payment_proof_submitted_en', 'en', 1),
    ('tpl_payment_proof_submitted_cust_wa_hi', 'Payment Proof Received — WhatsApp (HI)', 'payment.proof_submitted', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — भुगतान प्रमाण प्राप्त हुआ*\nनमस्ते {{customer_name}},\nआपका भुगतान प्रमाण प्राप्त हो गया है। हमारी टीम जल्द ही इसका सत्यापन करेगी।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_payment_proof_submitted_hi', 'hi', 1),
    ('tpl_payment_proof_submitted_staff_inapp_en', 'Payment Proof Received — Staff Alert (In-App EN)', 'payment.proof_submitted', 'in_app', 'staff', 'en', '', 'Payment proof submitted for booking {{booking_number}} by {{customer_name}}. Review required.', 'text', '', '', 1),
    ('tpl_payment_proof_submitted_staff_email_en', 'Payment Proof Received — Staff Alert (Email EN)', 'payment.proof_submitted', 'email', 'staff', 'en', '[Staff] Payment Proof Received — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Payment Proof Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Payment proof submitted for booking {{booking_number}} by {{customer_name}}. Review required.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_verified_cust_email_en', 'Payment Verified — Email (EN)', 'payment.verified', 'email', 'customer', 'en', 'Payment Verified — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Payment Verified</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Thank you! Your payment has been verified and credited to your booking.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Verified Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{verified_payment_amount}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Payment Status</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_verified_cust_email_hi', 'Payment Verified — Email (HI)', 'payment.verified', 'email', 'customer', 'hi', 'भुगतान सत्यापित हुआ — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">भुगतान सत्यापित हुआ</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">धन्यवाद! आपका भुगतान सत्यापित होकर आपकी बुकिंग में दर्ज कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">सत्यापित राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{verified_payment_amount}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">भुगतान स्थिति देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_verified_cust_wa_en', 'Payment Verified — WhatsApp (EN)', 'payment.verified', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Payment Verified*\nHello {{customer_name}},\nThank you! Your payment has been verified and credited to your booking.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_payment_verified_en', 'en', 1),
    ('tpl_payment_verified_cust_wa_hi', 'Payment Verified — WhatsApp (HI)', 'payment.verified', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — भुगतान सत्यापित हुआ*\nनमस्ते {{customer_name}},\nधन्यवाद! आपका भुगतान सत्यापित होकर आपकी बुकिंग में दर्ज कर दिया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_payment_verified_hi', 'hi', 1),
    ('tpl_payment_verified_cust_sms_en', 'Payment Verified — SMS (EN)', 'payment.verified', 'sms', 'customer', 'en', '', '{{company_name}}: Payment Verified. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_payment_rejected_cust_email_en', 'Payment Proof Needs Attention — Email (EN)', 'payment.rejected', 'email', 'customer', 'en', 'Payment Proof Needs Attention — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Payment Proof Needs Attention</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">We could not verify your recent payment submission. Please upload corrected proof or contact support.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Required Advance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Resubmit Payment Proof</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_rejected_cust_email_hi', 'Payment Proof Needs Attention — Email (HI)', 'payment.rejected', 'email', 'customer', 'hi', 'भुगतान प्रमाण में सुधार आवश्यक — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">भुगतान प्रमाण में सुधार आवश्यक</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपके हालिया भुगतान प्रमाण का सत्यापन नहीं हो सका। कृपया सही विवरण दोबारा अपलोड करें।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">आवश्यक एडवांस</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{required_advance}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">भुगतान प्रमाण दोबारा भेजें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_rejected_cust_wa_en', 'Payment Proof Needs Attention — WhatsApp (EN)', 'payment.rejected', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Payment Proof Needs Attention*\nHello {{customer_name}},\nWe could not verify your recent payment submission. Please upload corrected proof or contact support.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_payment_rejected_en', 'en', 1),
    ('tpl_payment_rejected_cust_wa_hi', 'Payment Proof Needs Attention — WhatsApp (HI)', 'payment.rejected', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — भुगतान प्रमाण में सुधार आवश्यक*\nनमस्ते {{customer_name}},\nआपके हालिया भुगतान प्रमाण का सत्यापन नहीं हो सका। कृपया सही विवरण दोबारा अपलोड करें।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_payment_rejected_hi', 'hi', 1),
    ('tpl_booking_confirmed_cust_email_en', 'Booking Confirmed — Email (EN)', 'booking.confirmed', 'email', 'customer', 'en', 'Booking Confirmed — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Confirmed</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Great news! Your booking is confirmed. We will share driver details before pickup.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Booking</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_confirmed_cust_email_hi', 'Booking Confirmed — Email (HI)', 'booking.confirmed', 'email', 'customer', 'hi', 'बुकिंग कन्फर्म हो गई है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">बुकिंग कन्फर्म हो गई है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी बुकिंग कन्फर्म हो गई है। पिकअप से पहले ड्राइवर का विवरण साझा किया जाएगा।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">बुकिंग ट्रैक करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_confirmed_cust_wa_en', 'Booking Confirmed — WhatsApp (EN)', 'booking.confirmed', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Booking Confirmed*\nHello {{customer_name}},\nGreat news! Your booking is confirmed. We will share driver details before pickup.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_booking_confirmed_en', 'en', 1),
    ('tpl_booking_confirmed_cust_wa_hi', 'Booking Confirmed — WhatsApp (HI)', 'booking.confirmed', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — बुकिंग कन्फर्म हो गई है*\nनमस्ते {{customer_name}},\nआपकी बुकिंग कन्फर्म हो गई है। पिकअप से पहले ड्राइवर का विवरण साझा किया जाएगा।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_booking_confirmed_hi', 'hi', 1),
    ('tpl_booking_confirmed_cust_sms_en', 'Booking Confirmed — SMS (EN)', 'booking.confirmed', 'sms', 'customer', 'en', '', '{{company_name}}: Booking Confirmed. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_booking_confirmed_staff_inapp_en', 'Booking Confirmed — Staff Alert (In-App EN)', 'booking.confirmed', 'in_app', 'staff', 'en', '', 'Booking {{booking_number}} for {{customer_name}} is confirmed for {{travel_datetime}}.', 'text', '', '', 1),
    ('tpl_booking_confirmed_staff_email_en', 'Booking Confirmed — Staff Alert (Email EN)', 'booking.confirmed', 'email', 'staff', 'en', '[Staff] Booking Confirmed — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Confirmed</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Booking {{booking_number}} for {{customer_name}} is confirmed for {{travel_datetime}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_driver_assigned_cust_email_en', 'Driver Assigned for Your Trip — Email (EN)', 'driver.assigned', 'email', 'customer', 'en', 'Driver Assigned for Your Trip — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Driver Assigned for Your Trip</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">A driver has been assigned to your upcoming trip.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Name</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Contact</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Trip Details</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_driver_assigned_cust_email_hi', 'Driver Assigned for Your Trip — Email (HI)', 'driver.assigned', 'email', 'customer', 'hi', 'आपकी यात्रा के लिए ड्राइवर नियुक्त — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">आपकी यात्रा के लिए ड्राइवर नियुक्त</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी आगामी यात्रा के लिए ड्राइवर नियुक्त कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर का नाम</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर संपर्क</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">यात्रा विवरण देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_driver_assigned_cust_wa_en', 'Driver Assigned for Your Trip — WhatsApp (EN)', 'driver.assigned', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Driver Assigned for Your Trip*\nHello {{customer_name}},\nA driver has been assigned to your upcoming trip.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_driver_assigned_en', 'en', 1),
    ('tpl_driver_assigned_cust_wa_hi', 'Driver Assigned for Your Trip — WhatsApp (HI)', 'driver.assigned', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — आपकी यात्रा के लिए ड्राइवर नियुक्त*\nनमस्ते {{customer_name}},\nआपकी आगामी यात्रा के लिए ड्राइवर नियुक्त कर दिया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_driver_assigned_hi', 'hi', 1),
    ('tpl_driver_assigned_cust_sms_en', 'Driver Assigned for Your Trip — SMS (EN)', 'driver.assigned', 'sms', 'customer', 'en', '', '{{company_name}}: Driver Assigned for Your Trip. Ref: {{booking_number}}. Driver: {{driver_name}} ({{driver_phone}}). Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_driver_assigned_drv_wa_en', 'Driver Assigned for Your Trip — Driver WhatsApp (EN)', 'driver.assigned', 'whatsapp', 'driver', 'en', '', '*{{company_name}} — Driver Update*\nHello {{driver_name}},\nTrip assignment update for {{booking_number}}: {{pickup_location}} to {{destination}} on {{travel_datetime}}.\nSupport: {{support_phone}}', 'text', 'vc_drv_driver_assigned_en', 'en', 1),
    ('tpl_driver_assigned_drv_wa_hi', 'Driver Assigned for Your Trip — Driver WhatsApp (HI)', 'driver.assigned', 'whatsapp', 'driver', 'hi', '', '*{{company_name}} — ड्राइवर अपडेट*\nनमस्ते {{driver_name}},\nयात्रा अपडेट {{booking_number}}: {{pickup_location}} से {{destination}}, समय: {{travel_datetime}}।\nसहायता: {{support_phone}}', 'text', 'vc_drv_driver_assigned_hi', 'hi', 1),
    ('tpl_trip_upcoming_reminder_cust_email_en', 'Upcoming Trip Reminder — Email (EN)', 'trip.upcoming_reminder', 'email', 'customer', 'en', 'Upcoming Trip Reminder — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Upcoming Trip Reminder</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">This is a friendly reminder for your upcoming trip.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Name</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Contact</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Trip</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_upcoming_reminder_cust_email_hi', 'Upcoming Trip Reminder — Email (HI)', 'trip.upcoming_reminder', 'email', 'customer', 'hi', 'आगामी यात्रा अनुस्मारक — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">आगामी यात्रा अनुस्मारक</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">यह आपकी आगामी यात्रा के लिए एक अनुस्मारक संदेश है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर का नाम</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर संपर्क</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">यात्रा ट्रैक करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_upcoming_reminder_cust_wa_en', 'Upcoming Trip Reminder — WhatsApp (EN)', 'trip.upcoming_reminder', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Upcoming Trip Reminder*\nHello {{customer_name}},\nThis is a friendly reminder for your upcoming trip.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_trip_upcoming_reminder_en', 'en', 1),
    ('tpl_trip_upcoming_reminder_cust_wa_hi', 'Upcoming Trip Reminder — WhatsApp (HI)', 'trip.upcoming_reminder', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — आगामी यात्रा अनुस्मारक*\nनमस्ते {{customer_name}},\nयह आपकी आगामी यात्रा के लिए एक अनुस्मारक संदेश है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_trip_upcoming_reminder_hi', 'hi', 1),
    ('tpl_trip_upcoming_reminder_cust_sms_en', 'Upcoming Trip Reminder — SMS (EN)', 'trip.upcoming_reminder', 'sms', 'customer', 'en', '', '{{company_name}}: Upcoming Trip Reminder. Ref: {{booking_number}}. Driver: {{driver_name}} ({{driver_phone}}). Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_trip_upcoming_reminder_drv_wa_en', 'Upcoming Trip Reminder — Driver WhatsApp (EN)', 'trip.upcoming_reminder', 'whatsapp', 'driver', 'en', '', '*{{company_name}} — Driver Update*\nHello {{driver_name}},\nTrip assignment update for {{booking_number}}: {{pickup_location}} to {{destination}} on {{travel_datetime}}.\nSupport: {{support_phone}}', 'text', 'vc_drv_trip_upcoming_reminder_en', 'en', 1),
    ('tpl_trip_upcoming_reminder_drv_wa_hi', 'Upcoming Trip Reminder — Driver WhatsApp (HI)', 'trip.upcoming_reminder', 'whatsapp', 'driver', 'hi', '', '*{{company_name}} — ड्राइवर अपडेट*\nनमस्ते {{driver_name}},\nयात्रा अपडेट {{booking_number}}: {{pickup_location}} से {{destination}}, समय: {{travel_datetime}}।\nसहायता: {{support_phone}}', 'text', 'vc_drv_trip_upcoming_reminder_hi', 'hi', 1),
    ('tpl_trip_started_cust_email_en', 'Your Trip Has Started — Email (EN)', 'trip.started', 'email', 'customer', 'en', 'Your Trip Has Started — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Your Trip Has Started</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your trip is now underway. Have a safe and comfortable journey!</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Name</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Contact</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Live Status</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_started_cust_email_hi', 'Your Trip Has Started — Email (HI)', 'trip.started', 'email', 'customer', 'hi', 'आपकी यात्रा शुरू हो गई है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">आपकी यात्रा शुरू हो गई है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी यात्रा शुरू हो गई है। आपकी यात्रा सुरक्षित और सुखद हो!</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर का नाम</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">ड्राइवर संपर्क</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">स्थिति देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_started_cust_wa_en', 'Your Trip Has Started — WhatsApp (EN)', 'trip.started', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Your Trip Has Started*\nHello {{customer_name}},\nYour trip is now underway. Have a safe and comfortable journey!\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_trip_started_en', 'en', 1),
    ('tpl_trip_started_cust_wa_hi', 'Your Trip Has Started — WhatsApp (HI)', 'trip.started', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — आपकी यात्रा शुरू हो गई है*\nनमस्ते {{customer_name}},\nआपकी यात्रा शुरू हो गई है। आपकी यात्रा सुरक्षित और सुखद हो!\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_trip_started_hi', 'hi', 1),
    ('tpl_trip_started_staff_inapp_en', 'Your Trip Has Started — Staff Alert (In-App EN)', 'trip.started', 'in_app', 'staff', 'en', '', 'Trip {{booking_number}} started by driver {{driver_name}}.', 'text', '', '', 1),
    ('tpl_trip_started_staff_email_en', 'Your Trip Has Started — Staff Alert (Email EN)', 'trip.started', 'email', 'staff', 'en', '[Staff] Your Trip Has Started — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Your Trip Has Started</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Trip {{booking_number}} started by driver {{driver_name}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Name</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_name}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Driver Contact</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{driver_phone}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_completed_cust_email_en', 'Trip Completed — Thank You — Email (EN)', 'trip.completed', 'email', 'customer', 'en', 'Trip Completed — Thank You — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Trip Completed — Thank You</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Thank you for travelling with us. We hope you had a pleasant experience.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Booking Summary</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_completed_cust_email_hi', 'Trip Completed — Thank You — Email (HI)', 'trip.completed', 'email', 'customer', 'hi', 'यात्रा पूर्ण हुई — धन्यवाद — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">यात्रा पूर्ण हुई — धन्यवाद</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">हमारे साथ यात्रा करने के लिए धन्यवाद। आशा है आपकी यात्रा सुखद रही होगी।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">यात्रा सारांश देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_trip_completed_cust_wa_en', 'Trip Completed — Thank You — WhatsApp (EN)', 'trip.completed', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Trip Completed — Thank You*\nHello {{customer_name}},\nThank you for travelling with us. We hope you had a pleasant experience.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_trip_completed_en', 'en', 1),
    ('tpl_trip_completed_cust_wa_hi', 'Trip Completed — Thank You — WhatsApp (HI)', 'trip.completed', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — यात्रा पूर्ण हुई — धन्यवाद*\nनमस्ते {{customer_name}},\nहमारे साथ यात्रा करने के लिए धन्यवाद। आशा है आपकी यात्रा सुखद रही होगी।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_trip_completed_hi', 'hi', 1),
    ('tpl_trip_completed_staff_inapp_en', 'Trip Completed — Thank You — Staff Alert (In-App EN)', 'trip.completed', 'in_app', 'staff', 'en', '', 'Trip {{booking_number}} completed. Outstanding balance: {{outstanding_balance}}.', 'text', '', '', 1),
    ('tpl_trip_completed_staff_email_en', 'Trip Completed — Thank You — Staff Alert (Email EN)', 'trip.completed', 'email', 'staff', 'en', '[Staff] Trip Completed — Thank You — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Trip Completed — Thank You</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Trip {{booking_number}} completed. Outstanding balance: {{outstanding_balance}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_revised_cust_email_en', 'Booking Updated / Rescheduled — Email (EN)', 'booking.revised', 'email', 'customer', 'en', 'Booking Updated / Rescheduled — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Updated / Rescheduled</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your booking schedule or trip details have been updated.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Updated Booking</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_revised_cust_email_hi', 'Booking Updated / Rescheduled — Email (HI)', 'booking.revised', 'email', 'customer', 'hi', 'बुकिंग अपडेट / पुनर्निर्धारित — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">बुकिंग अपडेट / पुनर्निर्धारित</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी बुकिंग का समय या यात्रा विवरण अपडेट कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">पिकअप</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">गंतव्य</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">यात्रा समय</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">वाहन श्रेणी</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">अपडेट की गई बुकिंग देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_revised_cust_wa_en', 'Booking Updated / Rescheduled — WhatsApp (EN)', 'booking.revised', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Booking Updated / Rescheduled*\nHello {{customer_name}},\nYour booking schedule or trip details have been updated.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_booking_revised_en', 'en', 1),
    ('tpl_booking_revised_cust_wa_hi', 'Booking Updated / Rescheduled — WhatsApp (HI)', 'booking.revised', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — बुकिंग अपडेट / पुनर्निर्धारित*\nनमस्ते {{customer_name}},\nआपकी बुकिंग का समय या यात्रा विवरण अपडेट कर दिया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_booking_revised_hi', 'hi', 1),
    ('tpl_booking_revised_cust_sms_en', 'Booking Updated / Rescheduled — SMS (EN)', 'booking.revised', 'sms', 'customer', 'en', '', '{{company_name}}: Booking Updated / Rescheduled. Ref: {{booking_number}}. Driver: {{driver_name}} ({{driver_phone}}). Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_booking_revised_staff_inapp_en', 'Booking Updated / Rescheduled — Staff Alert (In-App EN)', 'booking.revised', 'in_app', 'staff', 'en', '', 'Booking {{booking_number}} was revised or rescheduled for {{travel_datetime}}.', 'text', '', '', 1),
    ('tpl_booking_revised_staff_email_en', 'Booking Updated / Rescheduled — Staff Alert (Email EN)', 'booking.revised', 'email', 'staff', 'en', '[Staff] Booking Updated / Rescheduled — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Updated / Rescheduled</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Booking {{booking_number}} was revised or rescheduled for {{travel_datetime}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Pickup</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{pickup_location}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Destination</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{destination}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Travel Date & Time</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{travel_datetime}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Vehicle</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{vehicle_category}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_revised_drv_wa_en', 'Booking Updated / Rescheduled — Driver WhatsApp (EN)', 'booking.revised', 'whatsapp', 'driver', 'en', '', '*{{company_name}} — Driver Update*\nHello {{driver_name}},\nTrip assignment update for {{booking_number}}: {{pickup_location}} to {{destination}} on {{travel_datetime}}.\nSupport: {{support_phone}}', 'text', 'vc_drv_booking_revised_en', 'en', 1),
    ('tpl_booking_revised_drv_wa_hi', 'Booking Updated / Rescheduled — Driver WhatsApp (HI)', 'booking.revised', 'whatsapp', 'driver', 'hi', '', '*{{company_name}} — ड्राइवर अपडेट*\nनमस्ते {{driver_name}},\nयात्रा अपडेट {{booking_number}}: {{pickup_location}} से {{destination}}, समय: {{travel_datetime}}।\nसहायता: {{support_phone}}', 'text', 'vc_drv_booking_revised_hi', 'hi', 1),
    ('tpl_booking_cancelled_cust_email_en', 'Booking Cancelled — Email (EN)', 'booking.cancelled', 'email', 'customer', 'en', 'Booking Cancelled — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Cancelled</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your booking has been cancelled. Applicable charges, if any, are shown below.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Cancellation Charge</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_charge}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Reason</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_reason}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Booking</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_cancelled_cust_email_hi', 'Booking Cancelled — Email (HI)', 'booking.cancelled', 'email', 'customer', 'hi', 'बुकिंग रद्द कर दी गई है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">बुकिंग रद्द कर दी गई है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी बुकिंग रद्द कर दी गई है। यदि कोई शुल्क लागू है तो नीचे दिखाया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">रद्दीकरण शुल्क</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_charge}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कारण</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_reason}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">बुकिंग देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_cancelled_cust_wa_en', 'Booking Cancelled — WhatsApp (EN)', 'booking.cancelled', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Booking Cancelled*\nHello {{customer_name}},\nYour booking has been cancelled. Applicable charges, if any, are shown below.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_booking_cancelled_en', 'en', 1),
    ('tpl_booking_cancelled_cust_wa_hi', 'Booking Cancelled — WhatsApp (HI)', 'booking.cancelled', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — बुकिंग रद्द कर दी गई है*\nनमस्ते {{customer_name}},\nआपकी बुकिंग रद्द कर दी गई है। यदि कोई शुल्क लागू है तो नीचे दिखाया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_booking_cancelled_hi', 'hi', 1),
    ('tpl_booking_cancelled_cust_sms_en', 'Booking Cancelled — SMS (EN)', 'booking.cancelled', 'sms', 'customer', 'en', '', '{{company_name}}: Booking Cancelled. Ref: {{booking_number}}. Driver: {{driver_name}} ({{driver_phone}}). Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_booking_cancelled_staff_inapp_en', 'Booking Cancelled — Staff Alert (In-App EN)', 'booking.cancelled', 'in_app', 'staff', 'en', '', 'Booking {{booking_number}} cancelled. Reason: {{cancellation_reason}}.', 'text', '', '', 1),
    ('tpl_booking_cancelled_staff_email_en', 'Booking Cancelled — Staff Alert (Email EN)', 'booking.cancelled', 'email', 'staff', 'en', '[Staff] Booking Cancelled — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Booking Cancelled</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Booking {{booking_number}} cancelled. Reason: {{cancellation_reason}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Cancellation Charge</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_charge}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Reason</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{cancellation_reason}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_booking_cancelled_drv_wa_en', 'Booking Cancelled — Driver WhatsApp (EN)', 'booking.cancelled', 'whatsapp', 'driver', 'en', '', '*{{company_name}} — Driver Update*\nHello {{driver_name}},\nTrip assignment update for {{booking_number}}: {{pickup_location}} to {{destination}} on {{travel_datetime}}.\nSupport: {{support_phone}}', 'text', 'vc_drv_booking_cancelled_en', 'en', 1),
    ('tpl_booking_cancelled_drv_wa_hi', 'Booking Cancelled — Driver WhatsApp (HI)', 'booking.cancelled', 'whatsapp', 'driver', 'hi', '', '*{{company_name}} — ड्राइवर अपडेट*\nनमस्ते {{driver_name}},\nयात्रा अपडेट {{booking_number}}: {{pickup_location}} से {{destination}}, समय: {{travel_datetime}}।\nसहायता: {{support_phone}}', 'text', 'vc_drv_booking_cancelled_hi', 'hi', 1),
    ('tpl_payment_receipt_generated_cust_email_en', 'Payment Receipt Available — Email (EN)', 'payment.receipt_generated', 'email', 'customer', 'en', 'Payment Receipt Available — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Payment Receipt Available</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your payment receipt has been generated and is ready to download.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Verified Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{verified_payment_amount}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Outstanding Balance</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Download Receipt</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_receipt_generated_cust_email_hi', 'Payment Receipt Available — Email (HI)', 'payment.receipt_generated', 'email', 'customer', 'hi', 'भुगतान रसीद उपलब्ध है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">भुगतान रसीद उपलब्ध है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी भुगतान रसीद तैयार हो गई है और डाउनलोड के लिए उपलब्ध है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">सत्यापित राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{verified_payment_amount}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">शेष राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{outstanding_balance}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">रसीद डाउनलोड करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_payment_receipt_generated_cust_wa_en', 'Payment Receipt Available — WhatsApp (EN)', 'payment.receipt_generated', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Payment Receipt Available*\nHello {{customer_name}},\nYour payment receipt has been generated and is ready to download.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_payment_receipt_generated_en', 'en', 1),
    ('tpl_payment_receipt_generated_cust_wa_hi', 'Payment Receipt Available — WhatsApp (HI)', 'payment.receipt_generated', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — भुगतान रसीद उपलब्ध है*\nनमस्ते {{customer_name}},\nआपकी भुगतान रसीद तैयार हो गई है और डाउनलोड के लिए उपलब्ध है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_payment_receipt_generated_hi', 'hi', 1),
    ('tpl_invoice_generated_cust_email_en', 'Invoice Generated — Email (EN)', 'invoice.generated', 'email', 'customer', 'en', 'Invoice Generated — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Invoice Generated</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your tax/trip invoice has been generated for your completed booking.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Invoice No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{invoice_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Agreed Fare</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{invoice_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Download Invoice</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_invoice_generated_cust_email_hi', 'Invoice Generated — Email (HI)', 'invoice.generated', 'email', 'customer', 'hi', 'इनवॉइस तैयार है — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">इनवॉइस तैयार है</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपकी पूर्ण यात्रा के लिए इनवॉइस तैयार कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">इनवॉइस नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{invoice_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">कुल किराया</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{agreed_fare}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{invoice_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">इनवॉइस डाउनलोड करें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_invoice_generated_cust_wa_en', 'Invoice Generated — WhatsApp (EN)', 'invoice.generated', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Invoice Generated*\nHello {{customer_name}},\nYour tax/trip invoice has been generated for your completed booking.\n\nRef: {{booking_number}}\nLink: {{invoice_url}}\nSupport: {{support_phone}}', 'text', 'vc_invoice_generated_en', 'en', 1),
    ('tpl_invoice_generated_cust_wa_hi', 'Invoice Generated — WhatsApp (HI)', 'invoice.generated', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — इनवॉइस तैयार है*\nनमस्ते {{customer_name}},\nआपकी पूर्ण यात्रा के लिए इनवॉइस तैयार कर दिया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{invoice_url}}\nसहायता: {{support_phone}}', 'text', 'vc_invoice_generated_hi', 'hi', 1),
    ('tpl_invoice_generated_cust_sms_en', 'Invoice Generated — SMS (EN)', 'invoice.generated', 'sms', 'customer', 'en', '', '{{company_name}}: Invoice Generated. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1),
    ('tpl_refund_requested_cust_email_en', 'Refund Request Received — Email (EN)', 'refund.requested', 'email', 'customer', 'en', 'Refund Request Received — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Refund Request Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your refund request has been logged and is awaiting review.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Refund Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Status</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_requested_cust_email_hi', 'Refund Request Received — Email (HI)', 'refund.requested', 'email', 'customer', 'hi', 'रिफंड अनुरोध प्राप्त हुआ — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">रिफंड अनुरोध प्राप्त हुआ</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपका रिफंड अनुरोध दर्ज कर लिया गया है और समीक्षा के लिए लंबित है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">रिफंड राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">स्थिति देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_requested_cust_wa_en', 'Refund Request Received — WhatsApp (EN)', 'refund.requested', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Refund Request Received*\nHello {{customer_name}},\nYour refund request has been logged and is awaiting review.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_refund_requested_en', 'en', 1),
    ('tpl_refund_requested_cust_wa_hi', 'Refund Request Received — WhatsApp (HI)', 'refund.requested', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — रिफंड अनुरोध प्राप्त हुआ*\nनमस्ते {{customer_name}},\nआपका रिफंड अनुरोध दर्ज कर लिया गया है और समीक्षा के लिए लंबित है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_refund_requested_hi', 'hi', 1),
    ('tpl_refund_requested_staff_inapp_en', 'Refund Request Received — Staff Alert (In-App EN)', 'refund.requested', 'in_app', 'staff', 'en', '', 'Refund request of {{refund_amount}} received for booking {{booking_number}}.', 'text', '', '', 1),
    ('tpl_refund_requested_staff_email_en', 'Refund Request Received — Staff Alert (Email EN)', 'refund.requested', 'email', 'staff', 'en', '[Staff] Refund Request Received — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Refund Request Received</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Refund request of {{refund_amount}} received for booking {{booking_number}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Refund Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_approved_cust_email_en', 'Refund Approved — Email (EN)', 'refund.approved', 'email', 'customer', 'en', 'Refund Approved — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Refund Approved</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your refund has been approved and will be processed shortly.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Refund Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">Track Status</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_approved_cust_email_hi', 'Refund Approved — Email (HI)', 'refund.approved', 'email', 'customer', 'hi', 'रिफंड स्वीकृत हुआ — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">रिफंड स्वीकृत हुआ</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">आपका रिफंड स्वीकृत हो गया है और जल्द ही प्रोसेस किया जाएगा।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">रिफंड राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">स्थिति देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_approved_cust_wa_en', 'Refund Approved — WhatsApp (EN)', 'refund.approved', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Refund Approved*\nHello {{customer_name}},\nYour refund has been approved and will be processed shortly.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_refund_approved_en', 'en', 1),
    ('tpl_refund_approved_cust_wa_hi', 'Refund Approved — WhatsApp (HI)', 'refund.approved', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — रिफंड स्वीकृत हुआ*\nनमस्ते {{customer_name}},\nआपका रिफंड स्वीकृत हो गया है और जल्द ही प्रोसेस किया जाएगा।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_refund_approved_hi', 'hi', 1),
    ('tpl_refund_approved_staff_inapp_en', 'Refund Approved — Staff Alert (In-App EN)', 'refund.approved', 'in_app', 'staff', 'en', '', 'Refund of {{refund_amount}} approved for booking {{booking_number}}.', 'text', '', '', 1),
    ('tpl_refund_approved_staff_email_en', 'Refund Approved — Staff Alert (Email EN)', 'refund.approved', 'email', 'staff', 'en', '[Staff] Refund Approved — {{booking_number}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Refund Approved</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{recipient_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Refund of {{refund_amount}} approved for booking {{booking_number}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Refund Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><p style="margin:14px 0 0;font-size:13px;line-height:1.5;color:#5a6b6a;">Internal staff notification.</p></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_processed_cust_email_en', 'Refund Processed — Email (EN)', 'refund.processed', 'email', 'customer', 'en', 'Refund Processed — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">Refund Processed</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Hello {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">Your refund has been processed by our finance team.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Booking No.</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">Refund Amount</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">View Details</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>Need help? Contact us: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">This is an automated service notification from {{company_name}}.</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_processed_cust_email_hi', 'Refund Processed — Email (HI)', 'refund.processed', 'email', 'customer', 'hi', 'रिफंड प्रोसेस किया गया — {{booking_number}} | {{company_name}}', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f6;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8e7;"><tr><td style="background:{{brand_primary_color}};padding:20px 24px;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:middle;"><img src="{{company_logo_url}}" alt="{{company_name}}" style="max-height:34px;max-width:140px;display:block;margin-bottom:8px;"><span style="font-size:18px;font-weight:700;color:#ffffff;">{{company_name}}</span></td></tr></table></td></tr><tr><td style="padding:24px;color:#182423;"><h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;color:{{brand_primary_color}};">रिफंड प्रोसेस किया गया</h1><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">नमस्ते {{customer_name}},</p><p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334140;">हमारी फाइनेंस टीम द्वारा आपका रिफंड प्रोसेस कर दिया गया है।</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:16px 0;background:#f8fbfa;border:1px solid #e6eceb;border-radius:8px;"><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">बुकिंग नंबर</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{booking_number}}</td></tr><tr><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#5a6b6a;font-size:13px;width:42%;vertical-align:top;">रिफंड राशि</td><td style="padding:8px 12px;border-bottom:1px solid #e6eceb;color:#182423;font-size:13px;font-weight:600;vertical-align:top;">{{refund_amount}}</td></tr></table><table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;"><tr><td style="border-radius:8px;background:{{brand_accent_color}};"><a href="{{tracking_url}}" style="display:inline-block;padding:12px 22px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:8px;">विवरण देखें</a></td></tr></table></td></tr><tr><td style="padding:16px 24px;background:#f8fbfa;border-top:1px solid #e6eceb;font-size:12px;line-height:1.5;color:#5a6b6a;text-align:center;"><div>सहायता के लिए संपर्क करें: {{support_phone}} | {{support_email}}</div><div style="margin-top:4px;">यह {{company_name}} द्वारा भेजा गया एक स्वचालित सूचना संदेश है।</div></td></tr></table></td></tr></table>', 'html', '', '', 1),
    ('tpl_refund_processed_cust_wa_en', 'Refund Processed — WhatsApp (EN)', 'refund.processed', 'whatsapp', 'customer', 'en', '', '*{{company_name}} — Refund Processed*\nHello {{customer_name}},\nYour refund has been processed by our finance team.\n\nRef: {{booking_number}}\nLink: {{tracking_url}}\nSupport: {{support_phone}}', 'text', 'vc_refund_processed_en', 'en', 1),
    ('tpl_refund_processed_cust_wa_hi', 'Refund Processed — WhatsApp (HI)', 'refund.processed', 'whatsapp', 'customer', 'hi', '', '*{{company_name}} — रिफंड प्रोसेस किया गया*\nनमस्ते {{customer_name}},\nहमारी फाइनेंस टीम द्वारा आपका रिफंड प्रोसेस कर दिया गया है।\n\nसंदर्भ: {{booking_number}}\nलिंक: {{tracking_url}}\nसहायता: {{support_phone}}', 'text', 'vc_refund_processed_hi', 'hi', 1),
    ('tpl_refund_processed_cust_sms_en', 'Refund Processed — SMS (EN)', 'refund.processed', 'sms', 'customer', 'en', '', '{{company_name}}: Refund Processed. Ref: {{booking_number}}. Help: {{support_phone}}', 'text', '', '', 1);

-- Populate default customer EN template mappings for events whose template_ids_json is still empty '{}'.
UPDATE notification_events e
SET e.template_ids_json = COALESCE((
    SELECT JSON_OBJECTAGG(t.channel, t.id)
    FROM message_templates t
    WHERE t.event_key = e.event_key
      AND t.recipient_type = 'customer'
      AND t.language = 'en'
      AND t.is_active = 1
      AND t.template_code IS NOT NULL
), '{}')
WHERE CAST(e.template_ids_json AS CHAR) = '{}' OR e.template_ids_json IS NULL;

-- Essential Booking Settings & Integration Settings (Google Maps / Distance).
-- Reuses existing company_settings table. No new tables or columns required.
-- External Maps integration defaults to disabled. Preserves existing settings.

INSERT IGNORE INTO company_settings (code, details) VALUES
    ('booking-settings', '{"services":{"one-way":true,"round-trip":true,"in-city":true,"hourly":true,"airport":true},"time_rules":{"min_advance_minutes":120,"max_future_days":90,"same_day_enabled":true,"same_day_notice_minutes":120},"customer_fields":{"name":"required","mobile":"required","email":"optional","pickup_address":"required","drop_address":"required","passengers":"required","luggage":"optional","special_instructions":"optional"},"modification":{"modification_enabled":true,"reschedule_enabled":true,"min_notice_minutes":240},"tracking":{"mobile_reference_enabled":true,"direct_link_enabled":true,"mobile_otp_enabled":false}}'),
    ('integrations', '{"google_maps":{"enabled":false,"browser_api_key":"","autocomplete_enabled":false,"distance_enabled":false,"duration_enabled":false,"country_restriction":"IN"},"distance":{"google_maps_enabled":false,"configured_routes_enabled":true,"manual_entry_enabled":true}}');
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
-- Driver advances and settlement payments. Apply once after e3_cash_collections.sql.
ALTER TABLE trip_expenses
    ADD driver_id BIGINT UNSIGNED DEFAULT NULL,
    ADD funding VARCHAR(16) DEFAULT NULL,
    ADD expense_at DATETIME DEFAULT NULL,
    ADD approved_amount DECIMAL(12,2) DEFAULT NULL,
    ADD review_reason VARCHAR(400) DEFAULT NULL,
    ADD reversed_by BIGINT UNSIGNED DEFAULT NULL,
    ADD reversed_at DATETIME DEFAULT NULL,
    ADD reversal_reason VARCHAR(400) DEFAULT NULL,
    ADD KEY ix_expense_driver (driver_id,status),
    ADD FOREIGN KEY (driver_id) REFERENCES drivers(id),
    ADD FOREIGN KEY (reversed_by) REFERENCES admin_users(id);

CREATE TABLE driver_advances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key BINARY(32) NOT NULL,
    driver_id BIGINT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    advance_at DATETIME NOT NULL,
    purpose VARCHAR(200) NOT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    proof_mime VARCHAR(24) DEFAULT NULL,
    proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    recorded_by BIGINT UNSIGNED NOT NULL,
    reviewed_by BIGINT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    reversed_by BIGINT UNSIGNED DEFAULT NULL,
    reversed_at DATETIME DEFAULT NULL,
    reversal_reason VARCHAR(400) DEFAULT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uq_driver_advance_request(request_key),
    KEY ix_driver_advance_balance(driver_id,currency,status),
    FOREIGN KEY(driver_id) REFERENCES drivers(id),
    FOREIGN KEY(booking_id) REFERENCES bookings(id),
    FOREIGN KEY(recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY(reviewed_by) REFERENCES admin_users(id),
    FOREIGN KEY(reversed_by) REFERENCES admin_users(id),
    CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE driver_settlements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key BINARY(32) NOT NULL,
    driver_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    direction VARCHAR(12) NOT NULL,
    method VARCHAR(32) COLLATE utf8mb4_bin NOT NULL,
    reference VARCHAR(120) DEFAULT NULL,
    settled_at DATETIME NOT NULL,
    remarks VARCHAR(400) DEFAULT NULL,
    proof_mime VARCHAR(24) DEFAULT NULL,
    proof_path VARCHAR(80) COLLATE utf8mb4_bin DEFAULT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    recorded_by BIGINT UNSIGNED NOT NULL,
    reviewed_by BIGINT UNSIGNED DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    reason VARCHAR(400) DEFAULT NULL,
    reversed_by BIGINT UNSIGNED DEFAULT NULL,
    reversed_at DATETIME DEFAULT NULL,
    reversal_reason VARCHAR(400) DEFAULT NULL,
    PRIMARY KEY(id),
    UNIQUE KEY uq_driver_settlement_request(request_key),
    KEY ix_driver_settlement_balance(driver_id,currency,status),
    FOREIGN KEY(driver_id) REFERENCES drivers(id),
    FOREIGN KEY(recorded_by) REFERENCES admin_users(id),
    FOREIGN KEY(reviewed_by) REFERENCES admin_users(id),
    FOREIGN KEY(reversed_by) REFERENCES admin_users(id),
    CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(code,description) VALUES
 ('payments.driver-advances.view','View driver advances and expenses'),
 ('payments.driver-advances.record','Record driver advances'),
 ('payments.driver-advances.verify','Verify driver advances'),
 ('payments.driver-settlements.view','View driver settlements'),
 ('payments.driver-settlements.record','Record driver settlements'),
 ('payments.driver-settlements.verify','Verify driver settlements'),
 ('payments.driver-settlements.reverse','Reverse driver financial records');
INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.code='owner' AND p.code IN
 ('payments.driver-advances.view','payments.driver-advances.record','payments.driver-advances.verify',
 'payments.driver-settlements.view','payments.driver-settlements.record','payments.driver-settlements.verify',
 'payments.driver-settlements.reverse');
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

-- Corporate accounts and billing (incremental source: e3_corporate_billing.sql)
-- E3.4 Part A. Apply manually once after E3.3. Existing financial snapshots and amounts remain unchanged.
ALTER TABLE customers
 ADD company_legal_name VARCHAR(180) DEFAULT NULL,
 ADD gstin VARCHAR(15) DEFAULT NULL,
 ADD pan VARCHAR(10) DEFAULT NULL,
 ADD registered_address VARCHAR(400) DEFAULT NULL,
 ADD billing_address VARCHAR(400) DEFAULT NULL,
 ADD contact_person VARCHAR(120) DEFAULT NULL,
 ADD accounts_email VARCHAR(254) DEFAULT NULL,
 ADD corporate_code VARCHAR(40) DEFAULT NULL,
 ADD payment_terms_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 ADD billing_period VARCHAR(12) NOT NULL DEFAULT 'monthly',
 ADD credit_limit DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD credit_status VARCHAR(12) NOT NULL DEFAULT 'disabled',
 ADD UNIQUE KEY uq_customer_corporate_code(corporate_code),
 ADD CHECK(credit_limit>=0),
 ADD CHECK(credit_status IN ('disabled','enabled','suspended'));
ALTER TABLE bookings
 ADD corporate_snapshot JSON DEFAULT NULL,
 ADD corporate_details JSON DEFAULT NULL,
 ADD payment_arrangement VARCHAR(12) NOT NULL DEFAULT 'immediate',
 ADD corporate_advance DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD credit_exception JSON DEFAULT NULL;
ALTER TABLE invoices
 ADD corporate_customer_id BIGINT UNSIGNED DEFAULT NULL,
 ADD due_date DATE DEFAULT NULL,
 ADD period_start DATE DEFAULT NULL,
 ADD period_end DATE DEFAULT NULL,
 ADD KEY ix_invoice_corporate_due(corporate_customer_id,due_date),
 ADD FOREIGN KEY(corporate_customer_id) REFERENCES customers(id);
ALTER TABLE payments
 ADD corporate_customer_id BIGINT UNSIGNED DEFAULT NULL,
 ADD KEY ix_payment_corporate(corporate_customer_id,status),
 ADD FOREIGN KEY(corporate_customer_id) REFERENCES customers(id);
CREATE TABLE corporate_contacts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 customer_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 employee_id VARCHAR(80) DEFAULT NULL,
 department VARCHAR(120) DEFAULT NULL,
 mobile VARCHAR(16) DEFAULT NULL,
 email VARCHAR(254) DEFAULT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'active',
 PRIMARY KEY(id), KEY ix_corporate_contact(customer_id,status),
 FOREIGN KEY(customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE corporate_invoice_trips (
 invoice_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 active_slot TINYINT UNSIGNED DEFAULT 1,
 PRIMARY KEY(invoice_id,booking_id),
 UNIQUE KEY uq_corporate_billed_trip(booking_id,active_slot),
 FOREIGN KEY(invoice_id) REFERENCES invoices(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE corporate_payment_allocations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 payment_id BIGINT UNSIGNED NOT NULL,
 invoice_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 allocated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 allocated_by BIGINT UNSIGNED NOT NULL,
 reversed_at DATETIME DEFAULT NULL,
 reversed_by BIGINT UNSIGNED DEFAULT NULL,
 reversal_reason VARCHAR(400) DEFAULT NULL,
 PRIMARY KEY(id), KEY ix_corporate_allocation_payment(payment_id,reversed_at),
 KEY ix_corporate_allocation_invoice(invoice_id,booking_id),
 FOREIGN KEY(payment_id) REFERENCES payments(id),
 FOREIGN KEY(invoice_id) REFERENCES invoices(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(allocated_by) REFERENCES admin_users(id),
 FOREIGN KEY(reversed_by) REFERENCES admin_users(id),
 CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Preserve historical corporate invoices, including their existing immutable snapshots.
UPDATE invoices i JOIN bookings b ON b.id=i.booking_id JOIN customers c ON c.id=b.customer_id
 SET i.corporate_customer_id=c.id,i.due_date=DATE(i.issued_at)
 WHERE c.customer_type='corporate';
INSERT INTO corporate_invoice_trips(invoice_id,booking_id,active_slot)
 SELECT id,booking_id,active_slot FROM invoices WHERE corporate_customer_id IS NOT NULL;
INSERT INTO permissions(code,description) VALUES
 ('crm.corporate-accounts.view','View corporate accounts'),
 ('crm.corporate-accounts.edit','Manage corporate accounts and contacts'),
 ('payments.corporate-billing.view','View corporate billing'),
 ('payments.corporate-billing.issue','Issue corporate invoices'),
 ('payments.corporate-billing.credit','Configure corporate credit'),
 ('payments.corporate-billing.exception','Approve corporate credit exceptions'),
 ('payments.corporate-billing.allocate','Allocate verified corporate payments'),
 ('payments.corporate-billing.reverse','Reverse corporate payment allocations'),
 ('payments.corporate-statements.view','View and download corporate statements');
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
 WHERE r.code='owner' AND (p.code LIKE 'crm.corporate-accounts.%' OR p.code LIKE 'payments.corporate-billing.%' OR p.code='payments.corporate-statements.view');

-- E4.2: Secure direct tracking links and automatic final invoice tracking
ALTER TABLE bookings
    ADD COLUMN direct_tracking_hash BINARY(32) DEFAULT NULL AFTER tracking_hash,
    ADD COLUMN direct_tracking_expires_at DATETIME DEFAULT NULL AFTER direct_tracking_hash,
    ADD COLUMN direct_tracking_revoked_at DATETIME DEFAULT NULL AFTER direct_tracking_expires_at,
    ADD COLUMN auto_invoice_status VARCHAR(16) DEFAULT NULL AFTER credit_exception,
    ADD COLUMN auto_invoice_error VARCHAR(255) DEFAULT NULL AFTER auto_invoice_status,
    ADD COLUMN auto_invoice_attempted_at DATETIME DEFAULT NULL AFTER auto_invoice_error,
    ADD UNIQUE KEY uq_booking_direct_tracking (direct_tracking_hash);
