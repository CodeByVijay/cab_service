-- =============================================================================
-- VeloCab Optional Demo Data (database/demo_data.sql)
-- =============================================================================
-- WARNING: DO NOT run this file on a clean operational client database!
-- Intended ONLY for a dedicated demonstration installation AFTER:
--   1. Importing database/cab.sql
--   2. Completing initial owner admin setup via admin/setup.php
--   3. Setting 'demo_installation' => true in config/database.local.php
--
-- Compatible with MySQL 8.x and MariaDB 10.11.20.
-- Safe to re-run (uses INSERT IGNORE and existing lookups).
-- =============================================================================

START TRANSACTION;

SET @demo_admin_id = (SELECT id FROM admin_users ORDER BY id ASC LIMIT 1);

-- 1. Vehicle Categories
INSERT IGNORE INTO vehicle_categories (name, seats, luggage, sort_order, visible, status) VALUES
  ('Sedan', 4, 3, 1, 1, 'active'),
  ('SUV',   6, 4, 2, 1, 'active'),
  ('Hatchback', 4, 2, 3, 1, 'active');

SET @cat_sedan = (SELECT id FROM vehicle_categories WHERE name = 'Sedan' LIMIT 1);
SET @cat_suv   = (SELECT id FROM vehicle_categories WHERE name = 'SUV' LIMIT 1);
SET @cat_hatch = (SELECT id FROM vehicle_categories WHERE name = 'Hatchback' LIMIT 1);

-- 2. Locations (Cities)
INSERT IGNORE INTO locations (parent_city_id, scope_key, kind, name, region, coverage, sort_order, status) VALUES
  (NULL, 'city', 'city', 'Mumbai', 'Maharashtra', 'origin-drop', 1, 'active'),
  (NULL, 'city', 'city', 'Pune',   'Maharashtra', 'origin-drop', 2, 'active'),
  (NULL, 'city', 'city', 'Nashik', 'Maharashtra', 'origin-drop', 3, 'active');

SET @loc_mumbai = (SELECT id FROM locations WHERE scope_key = 'city' AND name = 'Mumbai' LIMIT 1);
SET @loc_pune   = (SELECT id FROM locations WHERE scope_key = 'city' AND name = 'Pune' LIMIT 1);
SET @loc_nashik = (SELECT id FROM locations WHERE scope_key = 'city' AND name = 'Nashik' LIMIT 1);

-- 3. Service Areas
INSERT IGNORE INTO service_areas (location_id, one_way, round_trip, local_cab, hourly_rental, airport, status) VALUES
  (@loc_mumbai, 1, 1, 1, 1, 1, 'active'),
  (@loc_pune,   1, 1, 1, 1, 1, 'active'),
  (@loc_nashik, 1, 1, 1, 0, 0, 'active');

SET @area_mumbai = (SELECT id FROM service_areas WHERE location_id = @loc_mumbai LIMIT 1);
SET @area_pune   = (SELECT id FROM service_areas WHERE location_id = @loc_pune LIMIT 1);

-- 4. Airports & Terminals
INSERT IGNORE INTO airports (city_id, code, name, status) VALUES
  (@loc_mumbai, 'BOM', 'Chhatrapati Shivaji Maharaj International Airport', 'active'),
  (@loc_pune,   'PNQ', 'Pune International Airport', 'active');

SET @apt_bom = (SELECT id FROM airports WHERE code = 'BOM' LIMIT 1);
SET @apt_pnq = (SELECT id FROM airports WHERE code = 'PNQ' LIMIT 1);

INSERT IGNORE INTO airport_terminals (airport_id, name, transfers, status) VALUES
  (@apt_bom, 'Terminal 2 (T2)', 'both', 'active'),
  (@apt_pnq, 'Main Terminal',   'both', 'active');

SET @term_bom_t2 = (SELECT id FROM airport_terminals WHERE airport_id = @apt_bom AND name = 'Terminal 2 (T2)' LIMIT 1);
SET @term_pnq    = (SELECT id FROM airport_terminals WHERE airport_id = @apt_pnq AND name = 'Main Terminal' LIMIT 1);

-- 5. Configured Routes (Manual Distances)
INSERT IGNORE INTO routes (from_location_id, to_location_id, distance_km, duration_minutes, display_fare, sort_order, published, status) VALUES
  (@loc_mumbai, @loc_pune,   150.00, 195, 2999.00, 1, 1, 'active'),
  (@loc_pune,   @loc_mumbai, 150.00, 195, 2999.00, 2, 1, 'active'),
  (@loc_mumbai, @loc_nashik, 168.00, 210, 3499.00, 3, 1, 'active');

-- 6. Fare Configurations
INSERT IGNORE INTO fare_rules (name, service, category_id, pickup_id, drop_id, location_id, area_id, airport_id, terminal_id, direction, method, base_amount, km_rate, min_km, included_km, extra_km_rate, min_fare, included_minutes, extra_hour_rate, waiting_hour_rate, starts_on, status) VALUES
  ('Mumbai to Pune Sedan One-Way',  'one-way',    @cat_sedan, @loc_mumbai, @loc_pune, NULL,        NULL,         NULL,     NULL,         NULL,     'fixed',    2999.00, NULL,  NULL, 150.00, 14.00, 2999.00, NULL, NULL,   120.00, '2026-01-01', 'active'),
  ('Mumbai to Pune SUV Round-Trip', 'round-trip', @cat_suv,   @loc_mumbai, @loc_pune, NULL,        NULL,         NULL,     NULL,         NULL,     'per-km',   0.00,    18.00, 300.00, NULL,  18.00, 5400.00, NULL, NULL,   150.00, '2026-01-01', 'active'),
  ('Mumbai 4Hr / 40Km Hourly',      'hourly',     @cat_sedan, NULL,        NULL,      @loc_mumbai, @area_mumbai, NULL,     NULL,         NULL,     'package',  1200.00, NULL,  NULL, 40.00,  14.00, 1200.00, 240,  180.00, 120.00, '2026-01-01', 'active'),
  ('Mumbai Local Cab Base',         'in-city',    @cat_hatch, NULL,        NULL,      @loc_mumbai, @area_mumbai, NULL,     NULL,         NULL,     'per-km',   250.00,  12.00, 10.00, NULL,  12.00, 250.00,  NULL, NULL,   100.00, '2026-01-01', 'active'),
  ('Mumbai Airport T2 Pickup',      'airport',    @cat_sedan, NULL,        NULL,      @loc_mumbai, NULL,         @apt_bom, @term_bom_t2, 'pickup', 'fixed',    850.00,  NULL,  NULL, 25.00,  15.00, 850.00,  NULL, NULL,   150.00, '2026-01-01', 'active');

SET @fare_ow  = (SELECT id FROM fare_rules WHERE name = 'Mumbai to Pune Sedan One-Way' LIMIT 1);
SET @fare_hr  = (SELECT id FROM fare_rules WHERE name = 'Mumbai 4Hr / 40Km Hourly' LIMIT 1);
SET @fare_apt = (SELECT id FROM fare_rules WHERE name = 'Mumbai Airport T2 Pickup' LIMIT 1);

-- 7. Fleet Vehicles
INSERT IGNORE INTO vehicles (category_id, registration, registration_key, name, make, model, model_year, fuel, transmission, seats, luggage, visible, status, availability) VALUES
  (@cat_sedan, 'MH-01-DM-1001', 'MH01DM1001', 'Maruti Dzire (Demo)',   'Maruti', 'Dzire',   2024, 'cng',    'manual',    4, 3, 1, 'active', 'available'),
  (@cat_suv,   'MH-01-DM-1002', 'MH01DM1002', 'Toyota Innova (Demo)',  'Toyota', 'Innova',  2024, 'diesel', 'automatic', 6, 4, 1, 'active', 'available'),
  (@cat_hatch, 'MH-12-DM-1003', 'MH12DM1003', 'Hyundai Grand i10 (Demo)', 'Hyundai', 'i10', 2023, 'petrol', 'manual',   4, 2, 1, 'active', 'maintenance');

SET @veh_sedan = (SELECT id FROM vehicles WHERE registration_key = 'MH01DM1001' LIMIT 1);
SET @veh_suv   = (SELECT id FROM vehicles WHERE registration_key = 'MH01DM1002' LIMIT 1);

-- 8. Drivers
INSERT IGNORE INTO drivers (name, phone, licence, licence_key, licence_expiry, experience, status, availability) VALUES
  ('Ramesh Patil (Demo)',  '+919820000101', 'MH01-2020-000101', 'MH012020000101', '2029-12-31', 8, 'active', 'available'),
  ('Suresh Jadhav (Demo)', '+919820000102', 'MH12-2019-000102', 'MH122019000102', '2028-06-30', 10, 'active', 'available');

SET @drv_1 = (SELECT id FROM drivers WHERE licence_key = 'MH012020000101' LIMIT 1);
SET @drv_2 = (SELECT id FROM drivers WHERE licence_key = 'MH122019000102' LIMIT 1);

-- 9. Customers (Individual & Corporate)
INSERT IGNORE INTO customers (reference, name, mobile, email, city_id, customer_type, source, status) VALUES
  ('CUST-DEMO-0001', 'Ananya Deshmukh (Demo)', '+919811000001', 'ananya.demo@example.com', @loc_mumbai, 'individual', 'web', 'active'),
  ('CUST-DEMO-0002', 'Rohan Kulkarni (Demo)',  '+919811000002', 'rohan.demo@example.com',  @loc_pune,   'individual', 'phone', 'active'),
  ('CUST-DEMO-0003', 'Apex Corp Travel (Demo)','+919811000003', 'travel.demo@example.com', @loc_mumbai, 'corporate',  'walk-in', 'active');

SET @cust_1 = (SELECT id FROM customers WHERE reference = 'CUST-DEMO-0001' LIMIT 1);
SET @cust_2 = (SELECT id FROM customers WHERE reference = 'CUST-DEMO-0002' LIMIT 1);
SET @cust_3 = (SELECT id FROM customers WHERE reference = 'CUST-DEMO-0003' LIMIT 1);

-- 10. Enquiries & Follow-ups
INSERT IGNORE INTO enquiries (reference, customer_id, name, mobile, email, source, service, pickup_id, drop_id, category_id, estimated_fare, subject, requirements, priority, status, created_at) VALUES
  ('ENQ-DEMO-0001', @cust_1, 'Ananya Deshmukh (Demo)', '+919811000001', 'ananya.demo@example.com', 'web', 'one-way', @loc_mumbai, @loc_pune, @cat_sedan, 2999.00, 'Mumbai-Pune trip', 'Demo enquiry converted to booking.', 'normal', 'converted', UTC_TIMESTAMP() - INTERVAL 10 DAY),
  ('ENQ-DEMO-0002', @cust_2, 'Rohan Kulkarni (Demo)',  '+919811000002', 'rohan.demo@example.com',  'phone', 'airport', @loc_pune, NULL, @cat_sedan, 850.00, 'Airport transfer quote', 'Early morning pickup requested.', 'high', 'quoted', UTC_TIMESTAMP() - INTERVAL 3 DAY),
  ('ENQ-DEMO-0003', @cust_3, 'Apex Corp Travel (Demo)','+919811000003', 'travel.demo@example.com', 'walk-in', 'hourly', @loc_mumbai, NULL, @cat_suv, 2400.00, 'Corporate roadshow', 'Need 8hr SUV package quote.', 'normal', 'new', UTC_TIMESTAMP() - INTERVAL 1 DAY);

SET @enq_1 = (SELECT id FROM enquiries WHERE reference = 'ENQ-DEMO-0001' LIMIT 1);
SET @enq_2 = (SELECT id FROM enquiries WHERE reference = 'ENQ-DEMO-0002' LIMIT 1);

INSERT IGNORE INTO follow_ups (customer_id, enquiry_id, assigned_to, purpose, scheduled_at, channel, priority, notes, status) VALUES
  (@cust_2, @enq_2, @demo_admin_id, 'Quote confirmation call', UTC_TIMESTAMP() + INTERVAL 1 DAY, 'phone', 'high', 'Confirm flight time.', 'pending');

-- 11. Bookings (Completed, Confirmed, New, Cancelled)
INSERT IGNORE INTO bookings (reference, request_key, tracking_hash, customer_id, enquiry_id, source, created_by, status, service, category_id, pickup_id, drop_id, location_id, area_id, airport_id, terminal_id, package_id, direction, starts_at, quoted_end_at, customer_name, customer_mobile, customer_email, pickup_address, drop_address, passengers, luggage, terms_accepted_at, created_at) VALUES
  ('VC-DEMO00000000000000000001', UNHEX(SHA2('demo-req-1', 256)), UNHEX(SHA2('demo-trk-1', 256)), @cust_1, @enq_1, 'web', @demo_admin_id, 'completed', 'one-way', @cat_sedan, @loc_mumbai, @loc_pune, NULL, NULL, NULL, NULL, NULL, NULL, UTC_TIMESTAMP() - INTERVAL 5 DAY, UTC_TIMESTAMP() - INTERVAL 5 DAY + INTERVAL 3 HOUR, 'Ananya Deshmukh (Demo)', '+919811000001', 'ananya.demo@example.com', 'Bandra West, Mumbai', 'Koregaon Park, Pune', 2, 2, UTC_TIMESTAMP() - INTERVAL 10 DAY, UTC_TIMESTAMP() - INTERVAL 10 DAY),
  ('VC-DEMO00000000000000000002', UNHEX(SHA2('demo-req-2', 256)), UNHEX(SHA2('demo-trk-2', 256)), @cust_1, NULL, 'admin', @demo_admin_id, 'confirmed', 'airport', @cat_sedan, NULL, NULL, @loc_mumbai, NULL, @apt_bom, @term_bom_t2, NULL, 'pickup', UTC_TIMESTAMP() + INTERVAL 2 DAY, UTC_TIMESTAMP() + INTERVAL 2 DAY + INTERVAL 1 HOUR, 'Ananya Deshmukh (Demo)', '+919811000001', 'ananya.demo@example.com', 'Mumbai Airport T2', 'Powai, Mumbai', 1, 1, UTC_TIMESTAMP() - INTERVAL 2 DAY, UTC_TIMESTAMP() - INTERVAL 2 DAY),
  ('VC-DEMO00000000000000000003', UNHEX(SHA2('demo-req-3', 256)), UNHEX(SHA2('demo-trk-3', 256)), @cust_2, NULL, 'web', NULL, 'new', 'hourly', @cat_sedan, NULL, NULL, @loc_mumbai, @area_mumbai, NULL, NULL, @fare_hr, NULL, UTC_TIMESTAMP() + INTERVAL 4 DAY, UTC_TIMESTAMP() + INTERVAL 4 DAY + INTERVAL 4 HOUR, 'Rohan Kulkarni (Demo)', '+919811000002', 'rohan.demo@example.com', 'Dadar, Mumbai', '', 2, 1, UTC_TIMESTAMP() - INTERVAL 1 DAY, UTC_TIMESTAMP() - INTERVAL 1 DAY),
  ('VC-DEMO00000000000000000004', UNHEX(SHA2('demo-req-4', 256)), UNHEX(SHA2('demo-trk-4', 256)), @cust_3, NULL, 'admin', @demo_admin_id, 'completed', 'one-way', @cat_sedan, @loc_mumbai, @loc_pune, NULL, NULL, NULL, NULL, NULL, NULL, UTC_TIMESTAMP() - INTERVAL 3 DAY, UTC_TIMESTAMP() - INTERVAL 3 DAY + INTERVAL 3 HOUR, 'Apex Corp Travel (Demo)', '+919811000003', 'travel.demo@example.com', 'Lower Parel, Mumbai', 'Hinjewadi, Pune', 3, 2, UTC_TIMESTAMP() - INTERVAL 6 DAY, UTC_TIMESTAMP() - INTERVAL 6 DAY);

SET @bk_1 = (SELECT id FROM bookings WHERE reference = 'VC-DEMO00000000000000000001' LIMIT 1);
SET @bk_2 = (SELECT id FROM bookings WHERE reference = 'VC-DEMO00000000000000000002' LIMIT 1);
SET @bk_3 = (SELECT id FROM bookings WHERE reference = 'VC-DEMO00000000000000000003' LIMIT 1);
SET @bk_4 = (SELECT id FROM bookings WHERE reference = 'VC-DEMO00000000000000000004' LIMIT 1);

-- 12. Booking Fare Snapshots (only inserted if missing for each booking)
INSERT INTO booking_fare_snapshots (booking_id, fare_rule_id, approved_by, kind, reason, currency, payable, breakdown, quote_input, agreed_rates)
SELECT @bk_1, @fare_ow, @demo_admin_id, 'original', 'Demo snapshot', 'INR', 2999.00, JSON_OBJECT('currency','INR','payable','2999.00'), JSON_OBJECT('service','one-way'), JSON_OBJECT()
WHERE NOT EXISTS (SELECT 1 FROM booking_fare_snapshots WHERE booking_id = @bk_1);

INSERT INTO booking_fare_snapshots (booking_id, fare_rule_id, approved_by, kind, reason, currency, payable, breakdown, quote_input, agreed_rates)
SELECT @bk_2, @fare_apt, @demo_admin_id, 'original', 'Demo snapshot', 'INR', 850.00, JSON_OBJECT('currency','INR','payable','850.00'), JSON_OBJECT('service','airport'), JSON_OBJECT()
WHERE NOT EXISTS (SELECT 1 FROM booking_fare_snapshots WHERE booking_id = @bk_2);

INSERT INTO booking_fare_snapshots (booking_id, fare_rule_id, approved_by, kind, reason, currency, payable, breakdown, quote_input, agreed_rates)
SELECT @bk_3, @fare_hr, NULL, 'original', 'Demo snapshot', 'INR', 1200.00, JSON_OBJECT('currency','INR','payable','1200.00'), JSON_OBJECT('service','hourly'), JSON_OBJECT()
WHERE NOT EXISTS (SELECT 1 FROM booking_fare_snapshots WHERE booking_id = @bk_3);

INSERT INTO booking_fare_snapshots (booking_id, fare_rule_id, approved_by, kind, reason, currency, payable, breakdown, quote_input, agreed_rates)
SELECT @bk_4, @fare_ow, @demo_admin_id, 'original', 'Demo snapshot', 'INR', 2999.00, JSON_OBJECT('currency','INR','payable','2999.00'), JSON_OBJECT('service','one-way'), JSON_OBJECT()
WHERE NOT EXISTS (SELECT 1 FROM booking_fare_snapshots WHERE booking_id = @bk_4);

-- 13. Trip Assignments & Actuals (for completed bookings)
INSERT IGNORE INTO trip_assignments (booking_id, vehicle_id, driver_id, assigned_by, starts_at, ends_at, status, active_slot, remarks) VALUES
  (@bk_1, @veh_sedan, @drv_1, @demo_admin_id, UTC_TIMESTAMP() - INTERVAL 5 DAY, UTC_TIMESTAMP() - INTERVAL 5 DAY + INTERVAL 3 HOUR, 'completed', NULL, 'Demo completed trip 1'),
  (@bk_4, @veh_suv,   @drv_2, @demo_admin_id, UTC_TIMESTAMP() - INTERVAL 3 DAY, UTC_TIMESTAMP() - INTERVAL 3 DAY + INTERVAL 3 HOUR, 'completed', NULL, 'Demo completed trip 2');

SET @asgn_1 = (SELECT id FROM trip_assignments WHERE booking_id = @bk_1 LIMIT 1);
SET @asgn_4 = (SELECT id FROM trip_assignments WHERE booking_id = @bk_4 LIMIT 1);

INSERT IGNORE INTO trip_actuals (booking_id, assignment_id, started_at, ended_at, odometer_start, odometer_end, actual_km, minutes_total, final_payable, started_by, completed_by, remarks) VALUES
  (@bk_1, @asgn_1, UTC_TIMESTAMP() - INTERVAL 5 DAY, UTC_TIMESTAMP() - INTERVAL 5 DAY + INTERVAL 3 HOUR + INTERVAL 15 MINUTE, 12000.00, 12152.00, 152.00, 195, 2999.00, @demo_admin_id, @demo_admin_id, 'Demo actuals'),
  (@bk_4, @asgn_4, UTC_TIMESTAMP() - INTERVAL 3 DAY, UTC_TIMESTAMP() - INTERVAL 3 DAY + INTERVAL 3 HOUR + INTERVAL 20 MINUTE, 24000.00, 24155.00, 155.00, 200, 2999.00, @demo_admin_id, @demo_admin_id, 'Demo actuals');

-- 14. Consistent Financial Demo Records (Invoices, Verified Payments, 1 Pending Payment)
INSERT IGNORE INTO invoices (booking_id, request_key, number, active_slot, snapshot, total, currency, issued_at, issued_by) VALUES
  (@bk_1, UNHEX(SHA2('demo-inv-1', 256)), 'DEMO-INV-2026-0001', 1, JSON_OBJECT('reference','VC-DEMO00000000000000000001','total','2999.00','currency','INR'), 2999.00, 'INR', UTC_TIMESTAMP() - INTERVAL 5 DAY, @demo_admin_id),
  (@bk_4, UNHEX(SHA2('demo-inv-4', 256)), 'DEMO-INV-2026-0002', 1, JSON_OBJECT('reference','VC-DEMO00000000000000000004','total','2999.00','currency','INR'), 2999.00, 'INR', UTC_TIMESTAMP() - INTERVAL 3 DAY, @demo_admin_id);

-- Verified payment for bk_1 (full 2999.00), Pending payment for bk_2 (500.00 - NOT counted as collected!), Verified partial payment for bk_4 (1500.00 -> 1499.00 outstanding!)
INSERT IGNORE INTO payments (booking_id, request_key, amount, currency, method, reference, status, purpose, paid_at, credited_at, recorded_by, verified_by, verified_at, channel, reference_checked) VALUES
  (@bk_1, UNHEX(SHA2('demo-pay-1', 256)), 2999.00, 'INR', 'upi',  'DEMO-UPI-0001', 'successful', 'final',   UTC_TIMESTAMP() - INTERVAL 5 DAY, UTC_TIMESTAMP() - INTERVAL 5 DAY, @demo_admin_id, @demo_admin_id, UTC_TIMESTAMP() - INTERVAL 5 DAY, 'staff', 1),
  (@bk_2, UNHEX(SHA2('demo-pay-2', 256)), 500.00,  'INR', 'upi',  'DEMO-UPI-0002', 'pending',    'advance', UTC_TIMESTAMP() - INTERVAL 1 DAY, NULL,                                @demo_admin_id, NULL,           NULL,                                'staff', 0),
  (@bk_4, UNHEX(SHA2('demo-pay-4', 256)), 1500.00, 'INR', 'bank', 'DEMO-NEFT-0001','successful', 'advance', UTC_TIMESTAMP() - INTERVAL 3 DAY, UTC_TIMESTAMP() - INTERVAL 3 DAY, @demo_admin_id, @demo_admin_id, UTC_TIMESTAMP() - INTERVAL 3 DAY, 'staff', 1);

COMMIT;
