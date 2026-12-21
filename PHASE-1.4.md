# VeloCab Phase 1.4 mobile experience

The mobile and tablet layout uses a compact sticky header, 14–18px page gutters, a booking-first homepage, and a fixed four-action navigation bar. At widths up to 1024px, the right-side version of the existing hero photo frames the vehicle beside shorter copy. The booking form follows immediately below. The desktop hero retains its layered road and vehicle animation.

## Page review

All 22 public templates were reviewed in source and checked over local HTTP. JavaScript initialized on all 22 in jsdom.

| Pages | Mobile changes |
| --- | --- |
| Homepage | Shorter hero and service descriptions, full-width service rows on phones, one complete fleet card per phone slide and two on tablets, compact route visuals, a tighter vertical booking journey, and smaller benefits, travel, FAQ, and CTA sections. |
| Services, One Way, Round Trip, In-City, Hourly Rental, Airport Transfer | Tighter page headers and content, a booking widget before supporting content on phones, readable service options, and compact supporting images. |
| Fleet and vehicle details | Larger complete vehicle photos in consistent frames, 44px fleet filters and actions, a labeled scrollable comparison table, and wrapping fare and detail rows. |
| Routes and route details | Compact city, distance, duration, and fare cards with separate details and booking links. The route detail form retains its prefilled cities. |
| Search results, checkout, and confirmation | Compact result filters and action rows, a mobile estimated total ahead of the checkout form with a link to the breakdown, and tighter confirmation spacing. |
| Track Booking, Contact, and FAQ | Larger form controls, an easier-to-scan tracking grid, compact contact cards with configured phone and WhatsApp links, and full-width FAQ controls. |
| About, Terms, Privacy, Cancellation, and 404 | Shared compact page spacing, wrapping text and actions, and access to the common navigation and footer. |

## Interaction and responsive layout

- All enabled service modes stay visible. The form uses a two-row service selector and full-width city fields on phones, with a separate 44px swap control between the two cities. Date and time stack through 480px and use side-by-side native controls above that width. Return-date validation and all service-specific fields remain in the original flow.
- The city dropdown fits the visual viewport, opens above when the space below is insufficient, and updates after keyboard-driven viewport changes. It supports touch selection, arrow keys, Enter, Escape, and Tab.
- The mobile drawer has a separately scrolling link list and persistent booking, call, and WhatsApp actions. It locks background scrolling and restores focus and scroll position when dismissed. The footer uses collapsible link groups with the same link lists and configured contact details as desktop.
- Home, Book Cab, Track Booking, and Support use route or anchor-based current states. Support leads to the configured contact options. Safe-area spacing keeps the bottom bar clear of the device edge and leaves room below the footer.
- The existing WhatsApp transform and circular rings stay centered on the button. On mobile the button sits above the navigation and yields when its corner would cover a control, while editing a booking, or while the drawer or keyboard is open.
- The journey still uses the local overhead vehicle and the existing off-screen and hidden-tab pausing. Mobile uses the lightweight hero photograph and avoids loading the desktop motion layers or running GSAP entrances. Local Swiper, CSS motion, and reduced-motion handling remain in use. The smaller hero resource is advertised at its mobile display width.

## Verification

- PHP 7.3 lint, JavaScript syntax, and stylesheet parsing passed. HTTP checks covered all 22 pages, including the expected 404 response, 22 internal link or form paths, and 38 same-origin render resources.
- Each of the five modes completed the local demo flow through results, Modify Search, checkout, confirmation POST, and sample tracking. All six homepage route links prefilled the correct cities.
- DOM checks exercised service switching, invalid submission, the city swap, route prefill, drawer focus and dismissal, footer disclosure state, quick navigation state, fleet and search filters, FAQ toggles, and the booking journey observer. A simulated visual viewport checked dropdown placement and resizing, case-insensitive search, no results, and selection. Swiper and the WhatsApp collision observer were checked with stubs.
- Static CSS checks exercised breakpoint selection at 320, 360, 375, 390, 414, 430, 768, and 1024px in portrait and landscape conditions. Responsive desktop rules were compared with the prior revision at 1366, 1440, and 1920px.
- An approved integrated browser was unavailable. Rendered desktop comparison, overflow and clipping, native date and time pickers on actual devices, touch swipe and snap behavior, animation timing and smoothness, and screen-reader operation remain pending.

## Modified files

- Shared shell and page templates: `includes/header.php`, `includes/footer.php`, `index.php`, `fleet.php`, `search-results.php`, `booking.php`, and `track-booking.php`.
- Frontend styles and scripts: `assets/css/responsive.css`, `assets/js/main.js`, `assets/js/booking.js`, and `assets/js/animations.js`.
- Completion report: `PHASE-1.4.md`.

## Phase 1.4.1 corrections

The floating WhatsApp button previously disappeared because a corner observer treated a booking form or other intersecting control as a reason to hide it. Separate CSS rules also hid it on checkout, FAQ focus, and individual form-field focus. A fixed right-side clearance now keeps mobile and tablet content out of the button and ripple area. The official SVG, circular rings, 2.5-second breathing cycle, fixed positioning, and configured link remain in use. The mobile button yields to the open drawer and a measured software keyboard.

| Area | Correction |
| --- | --- |
| Header and hero | A 62px sticky header gives the existing logo box 40px of height to account for its SVG margins. The hero puts the headline and photo in separate cells on phones, and uses the photo and copy beside the form on tablets. |
| Booking | Five services use a single touch-scrollable chip row when there is insufficient width. It shows a swipe hint and brings the selected chip into view. In compact widgets the 44px swap control shares the space beside the destination label. The schedule uses two columns when the widget is at least 356px wide and otherwise stacks. All mode fields, validation and the full-width fare action remain available. |
| Services and fleet | Phone service highlights use landscape images. Wider layouts pair a proportionate image with the description and action. Fleet keeps whole cards in the viewport, with two slides from 720px on mobile and tablet, and the existing desktop slide counts. |
| Routes, journey and FAQ | Route cities have wrapping space on both ends of the connector. The vertical journey uses shorter descriptions and the same sedan and off-screen pause. FAQ links wrap, and the accordion sits clear of fixed support. |
| Shared navigation and footer | The four bottom actions retain their current states. The Book Cab action now uses a filled selected state with a separate keyboard focus outline. The drawer and collapsible footer retain their configured links and contact information. |

All 22 templates were reviewed through the shared content layout, local HTTP, and DOM initialization. This covers the homepage, all six service pages, fleet and vehicle details, routes and route details, results, checkout, confirmation, tracking, contact, FAQ, about, the three policy pages, and the 404 page.

Local HTTP verified all five complete demo flows, including result editing, checkout, confirmation, and sample tracking. All six homepage route links prefilled the correct cities. DOM checks exercised swipe-row overflow state, the selected service on a prefilled airport booking, keyboard tab navigation, city search, drawer state, and the simulated software keyboard. Static checks covered the requested widths of 320, 360, 375, 390, 414, 430, 480, 768, and 1024px, and checked that the mobile rules stay scoped away from desktop at 1366, 1440, and 1920px. PHP 7.3 lint, JavaScript syntax, and stylesheet parsing passed.

No approved integrated browser was available. On-device layout, clipping and hit targets, actual date and time picker rendering, touch scrolling, image framing, animation smoothness, and desktop visual comparison remain pending.

Phase 1.4.1 changed `assets/css/responsive.css`, `assets/js/main.js`, `assets/js/booking.js`, `includes/booking-form.php`, `index.php`, and this report.

## Critical mobile layout regression fix

The 80px right margin reserved for WhatsApp narrowed the whole page. Within the mobile media query in `assets/css/responsive.css`, `:root` set `--wa-rail: calc(80px + env(safe-area-inset-right))`. The selectors `#main-content > section:not(.hero-section) > div:first-child` and `.site-footer > .site-shell` then replaced the ordinary right gutter with `margin-right: var(--wa-rail)`. The homepage `.hero-booking` applied `margin-right: calc(var(--wa-rail) - max(var(--mobile-gutter), env(safe-area-inset-right)))`, and the tablet `.hero-grid` also used `margin-right: var(--wa-rail)`. At the reported 327px viewport, 327 − 14 − 80 gives exactly 233px. Swiper was sized to its narrowed parent.

The fix removes the clearance variable and those margin declarations. Main sections and the footer use balanced 14–16px gutters, with extra room on both sides when device safe areas require it. The homepage booking card spans its whole container on phones and tablets. The service selector wraps into three options followed by two equal options when space is limited, then fits on one row when the widget is wide enough. The date/time grid and compact swap remain responsive to the widget width.

Narrow service and route cards fill their container and keep aligned actions. The fleet carousel uses the entire container, including its full-width slide on narrow screens, with pagination enabled. Tablet service and route grids still use two equal cards. The fixed WhatsApp button keeps the same circular artwork and animation. During a collision with a nearby control it uses the nearest free position above its resting position. When no higher slot fits, the button stays at its resting position and the control can be scrolled clear. The page no longer gives up horizontal space for it.

### CSS width estimates

All numbers are pixels, calculated from the rules with a 16px root font size and zero horizontal safe-area inset. Arrows show previous → corrected width. Card and carousel widths are outer widths. The last column shows the corrected slide width, which differs from the carousel at tablet widths. Values are rounded to one decimal.

| Viewport | Left / right gutters | Main container | Booking card | Service card | Fleet carousel | Route card | Fleet slide |
| ---: | --- | --- | --- | --- | --- | --- | ---: |
| 320 | 14 / 80 → 14 / 14 | 226 → 292 | 226 → 292 | 226 → 292 | 226 → 292 | 226 → 292 | 292 |
| 327 | 14 / 80 → 14 / 14 | 233 → 299 | 233 → 299 | 233 → 299 | 233 → 299 | 233 → 299 | 299 |
| 360 | 14.4 / 80 → 14.4 / 14.4 | 265.6 → 331.2 | 265.6 → 331.2 | 265.6 → 331.2 | 265.6 → 331.2 | 265.6 → 331.2 | 331.2 |
| 375 | 15 / 80 → 15 / 15 | 280 → 345 | 280 → 345 | 280 → 345 | 280 → 345 | 280 → 345 | 345 |
| 390 | 15.6 / 80 → 15.6 / 15.6 | 294.4 → 358.8 | 294.4 → 358.8 | 294.4 → 358.8 | 294.4 → 358.8 | 294.4 → 358.8 | 358.8 |
| 414 | 16.6 / 80 → 16 / 16 | 317.4 → 382 | 317.4 → 382 | 317.4 → 382 | 317.4 → 382 | 317.4 → 382 | 382 |
| 430 | 17.2 / 80 → 16 / 16 | 332.8 → 398 | 332.8 → 398 | 332.8 → 398 | 332.8 → 398 | 332.8 → 398 | 398 |
| 768 | 18 / 80 → 16 / 16 | 670 → 736 | 395.3 → 736 | 330.2 → 363.2 | 670 → 736 | 329.4 → 362.4 | 361 |
| 1024 | 18 / 80 → 16 / 16 | 926 → 992 | 548.9 → 992 | 458.2 → 491.2 | 926 → 992 | 457.4 → 490.4 | 489 |

### Verification

- Static width checks passed at all listed widths. The shared layout fits the viewport by calculation. Actual document horizontal overflow requires a browser measurement.
- The pre-fix desktop CSS and Swiper configuration matched after excluding the mobile-only rules. The global stylesheet, logo, bottom navigation, drawer markup, hero and journey assets, and WhatsApp keyframes were untouched in this correction.
- Local HTTP and DOM initialization passed on all 22 pages, including the expected 404 response. All five demo booking flows and all six route prefills passed. DOM checks also covered the five rendered tabs, keyboard selection, the Swiper configuration, and WhatsApp moving clear of simulated controls and returning to its normal position.
- PHP 7.3 lint, JavaScript syntax, CSS parsing, and whitespace checks passed.
- No approved integrated or managed browser was available. Rendered width and overflow, actual native picker fit, touch swiping and pagination, WhatsApp overlap at real scroll positions, and desktop visual comparison remain pending.

This correction modified `assets/css/responsive.css`, `assets/js/booking.js`, `assets/js/main.js`, `includes/booking-form.php`, and this report.

## Phase 1.4.3 mobile polish

The previous collision handler in `assets/js/main.js` observed controls near the right edge and ran a scroll-frame calculation that changed `--wa-lift`. That value was part of the button's CSS bottom offset. The observer, scroll and resize handlers for this calculation, and dynamic offset were removed. The 48px mobile button now sits 16px from the right safe area and 16px above the bottom navigation. Its circular breathing, outline rings, local SVG, and configured link are preserved. Scroll-to-view and footer clearance are vertical, so page gutters remain balanced and controls can be scrolled clear of the overlay.

- **Booking.** The five enabled services use an equal-height three-plus-two grid that fills both rows. Other enabled-service counts still fit the selector. A shared outline and divider visually connect the full-width city fields, and the 44px swap button sits beside the destination label. Native date and time controls stay side by side once the card has enough width. The fare action remains full-width and uses the configured orange accent.
- **Cards.** Service tiles align their icon, copy, and two actions and use a restrained border and shadow. Fleet cards retain their complete 8:5 vehicle images, with aligned title, fare, specifications and paired actions. Narrow screens retain a single full slide and pagination. Route cards use a consistent, taller visual area. The fare badge has its own space below the image, and city names, journey metadata, and paired actions can wrap.
- **Navigation and footer.** Home, Book Cab, Track Booking, and Support now use four equal columns. The footer retains the brand description, both accordions, configured contacts and social links, and legal links. Contact rows use a shared icon column, with compact spacing and a two-column contact layout on tablets. Legal links wrap above the copyright. Bottom clearance keeps the final footer controls above the fixed actions when the page is fully scrolled.

Static breakpoint checks covered 320, 360, 375, 390, 414, 430, 480, 768, and 1024px. The pre-change desktop CSS, Swiper settings, shared stylesheet, and footer output matched after accounting for the mobile-only rules and the two footer class hooks. Local HTTP and DOM initialization passed across all 22 public pages, including the expected 404 status. All five demo modes completed fare search, checkout, confirmation, and sample tracking. All six route prefills passed. DOM checks also exercised the five booking panels, footer accordion controls, and the absence of WhatsApp layout calculations when scrolling or resizing.

PHP 7.3 lint, JavaScript syntax, and CSS parsing passed. No approved integrated or managed browser was available. Actual rendering, footer height, scroll-position overlap and tap targets, native picker fit, touch gestures, and animation smoothness remain pending.

Phase 1.4.3 changed `assets/css/responsive.css`, `assets/js/main.js`, `includes/footer.php`, and this report.

## Final responsive and bottom navigation correction

The previous bottom bar combined a 46px minimum on its links with separate padding and a 59px clearance estimate. Its height could grow if a label wrapped. Book Cab also received a current state on the homepage booking anchor and in checkout even though the action is a shortcut. The mobile bar now has one explicit 66px base height, plus the device safe-area inset. Four equal columns center 21px icons over 11–12px labels. Book Cab has an orange button surface and tap feedback. Home, Track Booking, and Support indicate their matching pages. The booking anchor remains available without taking over Home's current-page state.

The bar is available through 1024px. The same height token positions WhatsApp and provides bottom clearance for scrolling and the footer. The fixed 48px WhatsApp button sits 19px above the bar. The approved ring and breathing scales can extend it about 16.3px from its resting bounds, leaving clearance above the navigation. No scroll-based positioning or horizontal WhatsApp clearance is used.

The review covered the shared header, drawer, hero, booking form, service and route cards, fleet, animated journey, highlights, FAQ, final CTA, footer, and all public page templates. The drawer retains an outside-tap area on narrow screens. Native date and time fields share a row once the booking container has enough width. Fleet pagination has 44px tap areas. Mid-width travel highlights use their horizontal image layout, and the narrow final CTA separates booking from the two support actions. Search filters fit in two rows on phones, and mid-width results align the vehicle image and details. The checkout form uses spacing between visible fields, and tracking references can wrap. The vehicle and road animation code and assets were preserved.

### Verification

- Static checks covered 320, 360, 375, 390, 414, 430, 480, 600, 768, and 1024px. They checked gutter calculations, the 66px base height, four equal columns, label fit estimates from local font metrics, and the ring-to-bar clearance calculation. The existing desktop rules and keyframes were compared with the previous version at 1366, 1440, and 1920px.
- HTTP and DOM checks passed across all 22 public pages, including the expected 404 status. All pages exposed the four intended navigation links and only the matching current-page state. The homepage booking hash, drawer focus return, and unchanged WhatsApp offsets after simulated scroll and resize events passed.
- All five demo booking modes completed results, Modify Search, checkout, confirmation, and tracking. All six homepage route prefills passed. PHP 7.3 lint, JavaScript syntax, stylesheet parsing, and diff whitespace checks also passed.
- An approved browser was unavailable. Rendered alignment, overflow, control overlap, native picker fit, actual device safe-area behavior, footer clearance, swipe behavior, and animation smoothness remain pending.

Modified files: `assets/css/responsive.css`, `assets/js/main.js`, `includes/footer.php`, `search-results.php`, `track-booking.php`, and this report.
