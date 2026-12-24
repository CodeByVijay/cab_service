-- =============================================================================
-- VeloCab Demo-Only Correction SQL: Hourly Rental Packages
-- =============================================================================
-- WARNING: Run ONLY on an already-installed DEDICATED DEMO database.
-- Do NOT run on a clean client database.
-- Ensures the three standard demo hourly rental packages exist with valid
-- package fare rules: 4 Hours / 40 km, 8 Hours / 80 km, 12 Hours / 120 km.
-- Compatible with MySQL 8.x and MariaDB 10.11.20. Safe to re-run (idempotent).
-- =============================================================================

START TRANSACTION;

SET @cat_sedan   = (SELECT id FROM vehicle_categories WHERE name = 'Sedan' LIMIT 1);
SET @loc_mumbai  = (SELECT id FROM locations WHERE scope_key = 'city' AND name = 'Mumbai' LIMIT 1);
SET @area_mumbai = (SELECT id FROM service_areas WHERE location_id = @loc_mumbai LIMIT 1);

INSERT INTO fare_rules (name, service, category_id, pickup_id, drop_id, location_id, area_id, airport_id, terminal_id, direction, method, base_amount, km_rate, min_km, included_km, extra_km_rate, min_fare, included_minutes, extra_hour_rate, waiting_hour_rate, starts_on, status)
SELECT 'Mumbai 4Hr / 40Km Hourly', 'hourly', @cat_sedan, NULL, NULL, @loc_mumbai, @area_mumbai, NULL, NULL, NULL, 'package', 1200.00, NULL, NULL, 40.00, 14.00, 1200.00, 240, 180.00, 120.00, '2026-01-01', 'active'
WHERE @cat_sedan IS NOT NULL AND @loc_mumbai IS NOT NULL AND @area_mumbai IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM fare_rules WHERE name = 'Mumbai 4Hr / 40Km Hourly' AND service = 'hourly');

INSERT INTO fare_rules (name, service, category_id, pickup_id, drop_id, location_id, area_id, airport_id, terminal_id, direction, method, base_amount, km_rate, min_km, included_km, extra_km_rate, min_fare, included_minutes, extra_hour_rate, waiting_hour_rate, starts_on, status)
SELECT 'Mumbai 8Hr / 80Km Hourly', 'hourly', @cat_sedan, NULL, NULL, @loc_mumbai, @area_mumbai, NULL, NULL, NULL, 'package', 2200.00, NULL, NULL, 80.00, 14.00, 2200.00, 480, 180.00, 120.00, '2026-01-01', 'active'
WHERE @cat_sedan IS NOT NULL AND @loc_mumbai IS NOT NULL AND @area_mumbai IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM fare_rules WHERE name = 'Mumbai 8Hr / 80Km Hourly' AND service = 'hourly');

INSERT INTO fare_rules (name, service, category_id, pickup_id, drop_id, location_id, area_id, airport_id, terminal_id, direction, method, base_amount, km_rate, min_km, included_km, extra_km_rate, min_fare, included_minutes, extra_hour_rate, waiting_hour_rate, starts_on, status)
SELECT 'Mumbai 12Hr / 120Km Hourly', 'hourly', @cat_sedan, NULL, NULL, @loc_mumbai, @area_mumbai, NULL, NULL, NULL, 'package', 3000.00, NULL, NULL, 120.00, 14.00, 3000.00, 720, 180.00, 120.00, '2026-01-01', 'active'
WHERE @cat_sedan IS NOT NULL AND @loc_mumbai IS NOT NULL AND @area_mumbai IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM fare_rules WHERE name = 'Mumbai 12Hr / 120Km Hourly' AND service = 'hourly');

COMMIT;
