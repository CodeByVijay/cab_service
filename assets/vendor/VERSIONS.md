# Local Frontend Libraries & Assets Inventory

All third-party libraries, web fonts, and visual assets are stored locally inside `assets/`. No external CDN links are used at runtime.

| Library / Asset | Version | Local Path | Official Source | License |
| --- | --- | --- | --- | --- |
| Tailwind CSS (static compiled) | v3.4.x | `assets/vendor/tailwind/tailwind.min.css` | https://tailwindcss.com | MIT |
| jQuery | 3.7.1 | `assets/vendor/jquery/jquery-3.7.1.min.js` | https://code.jquery.com/jquery-3.7.1.min.js | MIT |
| GSAP | 3.12.7 | `assets/vendor/gsap/gsap.min.js` | https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js | GreenSock Standard License |
| GSAP ScrollTrigger | 3.12.7 | `assets/vendor/gsap/ScrollTrigger.min.js` | https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js | GreenSock Standard License |
| Swiper.js | 11.2.6 | `assets/vendor/swiper/swiper-bundle.min.js`, `swiper-bundle.min.css` | https://cdn.jsdelivr.net/npm/swiper@11.2.6/ | MIT |
| Lucide Icons | 0.475.0 | `assets/vendor/lucide/lucide.min.js` | https://cdn.jsdelivr.net/npm/lucide@0.475.0/dist/umd/lucide.min.js | ISC |
| Plus Jakarta Sans (latin 400–800) | 5.1.1 | `assets/fonts/plus-jakarta-sans-*.woff2` | `@fontsource/plus-jakarta-sans` | SIL OFL 1.1 |
| Inter (latin 400–700) | 5.1.1 | `assets/fonts/inter-*.woff2` | `@fontsource/inter` | SIL OFL 1.1 |
| Vehicle, Banner & Destination Imagery | Local | `assets/images/` | Custom generated locally for this project | Project-owned |

## Notes

- Third-party library files are stored unmodified.
- Tailwind CSS is compiled statically during development so the deployed PHP project requires no Node.js, npm, or runtime build step.
- Relative asset paths are resolved via `asset_url()` in `config/site.php` so the site works on both root domains and subdirectories.

## Phase 1.3 imagery

- The hero, six fleet images, and three travel photos are WebP derivatives of the project-owned JPEGs listed above. The hero has 720px and 1344px variants. Fleet and travel derivatives are 1000px wide.
- The route cards use the existing road and city photos as general travel illustrations. The other cards use inline SVG schematics drawn for this project, rather than photos of unrelated destinations.
- The CSS road markings and booking journey are project-authored. The earlier project SVG remains at `assets/images/icons/car-top-view.svg`. The road now uses `assets/images/icons/journey-sedan.webp`.

## Layered vehicle animation assets

The transparent SUV body, tire silhouettes, and wheel faces were extracted from the original project-owned `assets/images/banners/hero-bg.jpg`. See the [motion correction report](../../PHASE-1.3.md#realistic-car-and-road-animation-correction) for the saved assets and byte counts.

The built-in OpenAI ImageGen tool created the clean bridge plate from that same source photo and generated the overhead sedan on a transparent background. The asphalt texture is a tile made from the generated plate. The generated imagery follows the OpenAI terms applicable to the account. [OpenAI Terms of Use](https://openai.com/policies/terms-of-use/)

- **Bridge plate prompt.** Use case: precise-object-edit. Website hero clean background plate for a rolling automotive shot. Image 1 is the edit target. Remove the entire SUV and its cast shadow. Preserve the camera angle, horizon height, sunset sky, bridge rail, distant city and grey freeway lighting and perspective. Continue the unbroken textured asphalt and bridge rail through the area hidden by the vehicle. Remove the painted foreground road stripes to yield a separate clean asphalt surface for separate animated lane paint. Wide landscape framing, photographic quality, no vehicles or objects on the road, no text or logos.
- **Journey sedan prompt.** Use case: product-mockup. Photorealistic isolated true overhead sedan sprite for a small booking-road animation. One premium modern four-door taxi sedan, warm golden-yellow paint, facing right (hood, white headlights, front bumper at right, red tail lamps and trunk at left). Real-world 2.45:1 length-to-width body proportions, rounded rectangular sedan silhouette, long distinct hood, roof, and trunk, black tinted front windshield and rear windshield, side mirrors near the front doors, subtle side windows, four black rubber tire edges visible at their correct positions. Straight down orthographic view, centered, full car intact with modest outer padding, wide landscape composition. Realistic automotive materials and studio lighting. Transparent alpha background, no pavement, lettering, signage, taxi roof sign, plate text, brands, or cast shadow.
