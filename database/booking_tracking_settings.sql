-- Customer Booking Tracking defaults inside existing company_settings ('booking-settings').
-- Safe to execute multiple times: preserves all existing booking and tracking preferences
-- and only adds missing keys. Compatible with MySQL 8+ and MariaDB 10.5+.
-- Apply once after database/booking_integration_settings.sql.
-- Fresh installations import database/cab.sql only.

UPDATE company_settings
SET details = JSON_SET(
    details,
    '$.tracking',
    COALESCE(JSON_EXTRACT(details, '$.tracking'), JSON_OBJECT()),
    '$.tracking.mobile_reference_enabled',
    COALESCE(JSON_EXTRACT(details, '$.tracking.mobile_reference_enabled'), JSON_EXTRACT('true', '$')),
    '$.tracking.direct_link_enabled',
    COALESCE(JSON_EXTRACT(details, '$.tracking.direct_link_enabled'), JSON_EXTRACT('true', '$')),
    '$.tracking.mobile_otp_enabled',
    COALESCE(JSON_EXTRACT(details, '$.tracking.mobile_otp_enabled'), JSON_EXTRACT('false', '$'))
)
WHERE code = 'booking-settings'
  AND JSON_VALID(details);
