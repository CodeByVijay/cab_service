# VeloCab Phase 1.5 mobile automotive motion

The hero previously loaded its layered SUV only at desktop widths. Mobile CSS then explicitly selected the static image. The vertical journey used the desktop 22-second timing, and its rotated image relied on translation offsets inside a center-aligned grid. The fleet had swipe controls but no motion cue on the active vehicle.

## Mobile motion

- The existing hero image panel now has a mobile crop centered on the complete SUV. The photo remains as a fallback. The original body cutout, front and rear tires, and separately projected wheel faces retain their alignment. Both wheel faces rotate forward, counterclockwise for the left-facing SUV. The body moves subtly in its suspension while the tires remain planted. The headline and booking form stay in their existing layout.
- The mobile scene uses one slowly drifting bridge and sky layer. Asphalt and two projected dashed lanes move opposite the vehicle's heading. The road layers and rims share a 1.7-second cycle. Road transforms travel by one texture or marking period, and background drift and suspension alternate at their endpoints.
- The top-view yellow sedan uses a centered, nose-down rotation. It travels along the clipped vertical road in 14 seconds at constant speed, resetting with the entire car outside the visible road. Each marker pulses as the car's center passes it. The offsets come from the track and marker positions and update on size changes. Markers and copy stay in place.
- The mobile fleet's active slide subtly scales its image up to its normal size. Other slides use a slightly smaller scale, so the effect stays within the image frame. Pagination dots transition in place. The existing touch slider, card sizes, links, and manual controls are retained.

## Local assets and performance

No new binary assets were added. These existing local WebPs are reused. The motion loader fetches the seven hero layers when the mobile hero first enters view in a visible tab. At constrained reported device capacity, under reduced motion, in short landscape viewports, or when an asset fails, the configured photo remains available. Reduced motion also disables the journey animation and fleet transitions. Low-capacity mobile devices can still use the single-image journey animation. The hero and journey pause off-screen and while the tab is hidden. There are no continuous JavaScript position or layout calculations.

| Existing asset | Bytes |
| --- | ---: |
| `hero-bridge.webp` | 82,232 |
| `hero-asphalt.webp` | 11,642 |
| `hero-suv-body.webp` | 27,332 |
| `hero-front-tire.webp` | 8,430 |
| `hero-front-rim.webp` | 6,400 |
| `hero-rear-tire.webp` | 5,574 |
| `hero-rear-rim.webp` | 5,170 |
| Hero motion layer total | 146,780 |
| `journey-sedan.webp` | 8,370 |

The existing asset provenance is recorded in `assets/vendor/VERSIONS.md`.

## Verification

- Static crop calculations covered 320, 360, 375, 390, 414, 430, 480, 600, 768, and 1024px. The desktop view box, 22-second desktop journey, and desktop motion rules were checked at the requested 1366, 1440, and 1920px breakpoints. The desktop breakpoint was aligned to the existing 1025px layout boundary.
- Two non-browser SVG rasterizations at phone and tablet image-panel sizes showed the complete SUV in the new crop. Static rasterization at both ends of one simulated road and wheel period differed by at most one value per RGB channel. These checks cover the composition and endpoint geometry.
- DOM simulations covered visibility-gated loading, all seven local resources, pause states, responsive view changes, measured marker offsets, and photo fallback on load failure, reduced motion, short landscape, custom branding, low capacity, and unavailable observer support.
- PHP 7.3 lint, JavaScript syntax, and stylesheet parsing passed. Local HTTP and DOM initialization checks passed across all 22 public pages. The five demo booking flows completed through results, checkout, confirmation, and tracking. All six route prefills passed.
- No approved browser was available. Actual motion rendering, smoothness, frame rate, scroll behavior, swipe interaction, and layout stability on mobile devices still need browser verification.

Modified files: `index.php`, `assets/css/style.css`, `assets/css/responsive.css`, `assets/js/animations.js`, and this report.
