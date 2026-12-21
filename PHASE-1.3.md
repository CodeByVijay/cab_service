# VeloCab Phase 1.3 completion report

Preview at `http://localhost/cab/`.

## Experience

The old shared shell capped desktop content at 1280px before padding. The hero let the booking card cover part of the SUV and used a uniformly dark overlay across the photo. Several homepage sections repeated the same card grid, and unrelated photos appeared on multiple route cards. Motion ran continuously on the hero image and floating WhatsApp button.

The redesign keeps the configured navy and amber palette, with white and pale neutral surfaces for comparison and booking. The homepage now alternates a full-width cinematic hero, service tiles, automotive catalogue, route cards, a dark benefits panel, a road-based booking journey, travel stories, a two-column FAQ, and a booking and support CTA.

| Area | What changed |
| --- | --- |
| Header and footer | Wider alignment, active navigation underline, keyboard-accessible desktop dropdown, a mobile drawer with focus management, and a clearer distribution of service, support, tracking, and policy links. The footer shows configured social destinations when they have real links. |
| Hero and booking | The layered dusk SUV scene has its own area beside the booking card on desktop. The wheel faces rotate while the asphalt and lane markings pass beneath the car. The headline and accent text retain a brief entrance. The form has five visible service choices, a sliding indicator, keyboard navigation, mode-specific validation, and clearer pickup, date, time, and swap controls. |
| Services and travel | Service tiles offer booking and details actions, with individual icon effects. Service detail pages put the reusable form beside the configured service image on desktop. The homepage uses a large outstation feature and a compact stack of airport, city, and rental stories. |
| Fleet | Six categories use a normalized 1000×625 local WebP studio canvas with the whole vehicle visible. Cards list example models, AC, seats, bags, trip types, and sample starting fares. The local Swiper has touch support, navigation, and pagination with one to four cards visible depending on width. The fallback is a static grid. |
| Routes | Shared route cards show the cities, approximate distance and duration, sample starting fare, and booking and details actions. Two cards use general travel photos. Four use schematic route art. Hover or focus moves a dot between city markers. Homepage booking links prefill both cities. |
| Benefits and journey | A dark editorial panel lists fare clarity, fleet choices, simple booking, and support access. The three-step journey has a horizontal road on desktop and a vertical road on mobile. The car and lane markings loop continuously while all step markers remain stationary and readable. |
| FAQ and support | Native accordions work with the keyboard and without JavaScript. Supporting browsers animate expansion and collapse. The final CTA offers booking, a support call, and WhatsApp. On mobile the WhatsApp action sits inside the quick navigation, and the bar yields to a focused booking form or checkout. |
| Results, checkout, and confirmation | Results make category, seats, luggage, rate, and selection easier to compare. Modify Search restores trip inputs. The selected route or service details carry through to the fare summary and demo confirmation. Checkout retains the original traveller fields and terms acceptance. Confirmation shows the reference and links to sample tracking. |
| Other public pages | About, contact, tracking, FAQ, policies, and the custom 404 use the shared typography, surfaces, controls, and navigation. Policy reading widths stay compact. |

## Responsive layout

These are widths calculated from the CSS, measured in pixels. They are not browser-rendered measurements.

| Viewport | Shell | Viewport | Shell |
| ---: | ---: | ---: | ---: |
| 320 | 288 | 1024 | 992 |
| 360 | 328 | 1280 | 1146 |
| 375 | 343 | 1366 | 1223 |
| 390 | 358 | 1440 | 1288 |
| 414 | 382 | 1920 | 1600 |
| 768 | 736 | 2560 | 1800 |

Desktop reserves a compact hero row for the complete default booking form and its primary action. Small screens stack the hero and form, use full-size inputs and visible service tabs, and switch the booking road to a vertical layout. Browser confirmation of above-the-fold placement and overflow across the specified sizes remains pending.

## Motion and performance

- Intersection Observer gates the hero road, final CTA decoration, and booking journey. The hidden-tab state halts decorative animation. Reduced motion disables animation and smooth scrolling. Devices reporting at most two logical processors or 2 GB of memory receive the static decorative layout. The booking journey uses a local overhead WebP sedan on a 22-second linear loop. It exits the clipped road before restarting outside the entry boundary. The dashed lane marking repeats independently in 3.2 seconds. The step markers sit outside the roadway. On mobile, the sedan faces down the vertical road.
- GSAP runs short homepage entrances on supported desktop setups. All content is visible by default. Swiper and GSAP are requested on the homepage only. ScrollTrigger remains in the local vendor directory and is no longer requested by page templates. No carousel autoplays.
- The desktop hero WebP is 55,134 bytes and the mobile variant is 18,248 bytes. The original JPEG was 523,176 bytes. Vehicle and below-the-fold travel images use local WebP derivatives and lazy loading. Image frames reserve space before the images load.
- The raw markup and resource counts below exclude HTTP compression, images, fonts, and caches. HTTP timings used PHP 7.3's local development server on loopback, with five warm-up requests followed by 30 measured requests per version. They measure server delivery only.

| Local homepage measurement | Before | After |
| --- | ---: | ---: |
| HTML | 108,562 bytes | 71,350 bytes |
| Referenced CSS and JavaScript | 786,543 bytes in 13 files | 773,639 bytes in 12 files |
| Median time to headers | 0.33 ms | 0.33 ms |
| Median HTTP response completion | 0.78 ms | 0.71 ms |

LCP, CLS, INP, FPS, stuttering, swipe feel, and visual layout require a browser or field instrumentation. They were not measured.

## Verification

- The preview responded on Apache with PHP 7.3.33 through `apache2handler`. All 31 PHP files passed PHP 7.3 syntax checks. All three project JavaScript files passed Node syntax checks and both custom stylesheets parsed.
- All 22 public pages returned the expected status, including HTTP 404 from the custom 404 endpoint. Every page had a main heading, unique IDs, and valid checked label targets. All 22 discovered internal link and form paths and 37 discovered rendering resources resolved. Declared page and CSS rendering resources were same-origin. WhatsApp and contact actions remain customer-initiated links.
- Each of the five service modes passed a localhost HTTP flow from fare results through checkout and confirmation POST to sample tracking. The checks verified trip data in the edited search, confirmation, and route prefill. All six route links populated the correct cities.
- Node and jsdom initialized the frontend scripts on all 22 pages. DOM tests exercised keyboard tab selection, mode-specific validation, swapping, form restore, route filling, mobile drawer focus and dismissal, native FAQ toggling, search filtering and sorting, fleet filtering, and motion observer state. The harness used a Swiper stub to confirm initialization and a visibility stub to check motion state.
- Navy and mint and plum and coral palettes both rendered the expected CSS properties and five booking tabs in isolated PHP copies. The default palette was preserved.
- The approved testing path for this task was non-browser validation. No browser session or device was used. Before-and-after screenshots, actual viewport rendering, carousel gestures, browser console verification, and browser animation profiling remain pending.

## Files and assets

- New PHP partials are `includes/faq-list.php`, `includes/route-card.php`, and `includes/service-booking.php`.
- Updated shared PHP templates are `includes/header.php`, `includes/footer.php`, `includes/booking-form.php`, and `includes/vehicle-card.php`. Configuration updates are in `config/site.php` and `config/demo-data.php`. Existing shared utility functions were preserved.
- Updated page templates are `index.php`, `services.php`, `outstation-one-way.php`, `outstation-round-trip.php`, `local-cab.php`, `local-rental.php`, `airport-transfer.php`, `fleet.php`, `vehicle-details.php`, `routes.php`, `route-details.php`, `search-results.php`, `booking.php`, `booking-confirmation.php`, `track-booking.php`, `about.php`, `contact.php`, and `faq.php`.
- Updated frontend files are `assets/css/style.css`, `assets/css/responsive.css`, `assets/js/main.js`, `assets/js/booking.js`, and `assets/js/animations.js`. The existing static Tailwind build covers the utilities in use. The new styles use custom CSS, so recompilation was unnecessary.
- The initial 11 WebP files derive from the project's existing, project-owned JPEGs. They include `hero-bg.webp`, `hero-bg-720.webp`, three destination images, and six normalized vehicle images. The later road animation assets are listed below. Source and licensing details are in `assets/vendor/VERSIONS.md`.
- Scope added for database, booking storage, admin portal, CRM, and live backend integrations: none. Phase 1.3 remains a demo frontend.

## Realistic car and road animation correction

The earlier hero moved decorative stripes under wheels baked into a static photo. The three-step journey used a stylized SVG, and the car and step icons shared the same road area.

- The hero uses a stationary sky, a masked bridge and city layer that drifts on a 28-second alternating leg, and a seamless asphalt tile plus two projected lane-marking tracks. The SUV uses a separate transparent body, two tire silhouettes, and two photographed wheel faces. Each face rotates counterclockwise on a circular plane before a transform restores its original angle. The wheels, asphalt, and both lane-marking tracks share a 1.5-second cycle. The road moves right, opposite the SUV's heading. Static contact shadows anchor the tires to the asphalt.
- The overhead sedan shows the hood, windshields, roof, wheels, mirrors, headlights, and tail lights. It travels horizontally on desktop and vertically on mobile. The 22-second loop uses linear movement and restarts beyond the clipped road. The road markings travel opposite the sedan on a 3.2-second cycle.
- The hero loads its motion assets in the desktop layout at widths of 1024px and above with standard motion preferences. The configured photo also provides the static fallback for smaller screens, reduced motion, devices with limited reported resources, and failed layer loads. Continuous motion uses CSS transforms with viewport and tab visibility controls. The booking form renders at its normal position and opacity.

| New local asset | Role | Bytes |
| --- | --- | ---: |
| `assets/images/banners/hero-bridge.webp` | Clean sky and bridge photo | 82,232 |
| `assets/images/banners/hero-asphalt.webp` | Seamless road texture | 11,642 |
| `assets/images/banners/hero-suv-body.webp` | Transparent SUV body | 27,332 |
| `assets/images/banners/hero-front-tire.webp` | Front tire silhouette | 8,430 |
| `assets/images/banners/hero-rear-tire.webp` | Rear tire silhouette | 5,574 |
| `assets/images/banners/hero-front-rim.webp` | Front wheel face | 6,400 |
| `assets/images/banners/hero-rear-rim.webp` | Rear wheel face | 5,170 |
| `assets/images/icons/journey-sedan.webp` | Overhead sedan | 8,370 |
| Total | Eight WebP files | 155,150 |

The correction modified `index.php`, `assets/css/style.css`, `assets/css/responsive.css`, `assets/js/animations.js`, `assets/vendor/VERSIONS.md`, and this report. The asset inventory includes the two ImageGen prompts and source terms.

PHP 7.3 lint, JavaScript syntax, CSS parsing, HTTP checks across 22 public pages, and the five demo booking flows passed. A DOM harness verified successful and failed hero layer loads, the reduced-motion and small-screen fallbacks, and the journey's viewport state. Two still composites were inspected with an SVG rasterizer. Browser-rendered crop, loop smoothness, and frame rate remain for manual verification under the approved-browser restriction.
