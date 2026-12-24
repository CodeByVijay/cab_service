-- Essential Booking Settings & Integration Settings (Google Maps / Distance).
-- Reuses existing company_settings table. No new tables or columns required.
-- External Maps integration defaults to disabled. Preserves existing settings.

INSERT IGNORE INTO company_settings (code, details) VALUES
    ('booking-settings', '{"services":{"one-way":true,"round-trip":true,"in-city":true,"hourly":true,"airport":true},"time_rules":{"min_advance_minutes":120,"max_future_days":90,"same_day_enabled":true,"same_day_notice_minutes":120},"customer_fields":{"name":"required","mobile":"required","email":"optional","pickup_address":"required","drop_address":"required","passengers":"required","luggage":"optional","special_instructions":"optional"},"modification":{"modification_enabled":true,"reschedule_enabled":true,"min_notice_minutes":240}}'),
    ('integrations', '{"google_maps":{"enabled":false,"browser_api_key":"","autocomplete_enabled":false,"distance_enabled":false,"duration_enabled":false,"country_restriction":"IN"},"distance":{"google_maps_enabled":false,"configured_routes_enabled":true,"manual_entry_enabled":true}}');
