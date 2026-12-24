-- Website publishing and public media. Apply once after b6_billing.sql.
-- Existing installations move the media bytes to files with cms_media_files.sql.
SET NAMES utf8mb4;
CREATE TABLE cms_media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_key CHAR(32) COLLATE utf8mb4_bin NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    mime VARCHAR(24) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    image_data MEDIUMBLOB NOT NULL,
    alt VARCHAR(180) NOT NULL DEFAULT '',
    caption VARCHAR(400) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_cms_media_key (public_key),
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
