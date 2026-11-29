---
name: Bali SCENIC
colors:
  surface: '#fbf9f8'
  surface-dim: '#dcd9d9'
  surface-bright: '#fbf9f8'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f6f3f2'
  surface-container: '#f0eded'
  surface-container-high: '#eae7e7'
  surface-container-highest: '#e4e2e1'
  on-surface: '#1b1c1c'
  on-surface-variant: '#414943'
  inverse-surface: '#303030'
  inverse-on-surface: '#f3f0f0'
  outline: '#717972'
  outline-variant: '#c1c9c1'
  surface-tint: '#3a674f'
  primary: '#002e1b'
  on-primary: '#ffffff'
  primary-container: '#17452f'
  on-primary-container: '#83b296'
  inverse-primary: '#a1d1b4'
  secondary: '#775a00'
  on-secondary: '#ffffff'
  secondary-container: '#fece57'
  on-secondary-container: '#735700'
  tertiary: '#3d1c31'
  on-tertiary: '#ffffff'
  tertiary-container: '#553247'
  on-tertiary-container: '#c99ab4'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#bceecf'
  primary-fixed-dim: '#a1d1b4'
  on-primary-fixed: '#002112'
  on-primary-fixed-variant: '#224f38'
  secondary-fixed: '#ffdf98'
  secondary-fixed-dim: '#eec14b'
  on-secondary-fixed: '#251a00'
  on-secondary-fixed-variant: '#5a4300'
  tertiary-fixed: '#ffd8ec'
  tertiary-fixed-dim: '#eab8d3'
  on-tertiary-fixed: '#2f1125'
  on-tertiary-fixed-variant: '#603b51'
  background: '#fbf9f8'
  on-background: '#1b1c1c'
  surface-variant: '#e4e2e1'
typography:
  display-hero:
    fontFamily: Playfair Display
    fontSize: 56px
    fontWeight: '700'
    lineHeight: 68px
    letterSpacing: -0.02em
  display-hero-mobile:
    fontFamily: Playfair Display
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.01em
  headline-lg:
    fontFamily: Playfair Display
    fontSize: 40px
    fontWeight: '600'
    lineHeight: 48px
    letterSpacing: -0.015em
  headline-lg-mobile:
    fontFamily: Playfair Display
    fontSize: 28px
    fontWeight: '600'
    lineHeight: 36px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Playfair Display
    fontSize: 26px
    fontWeight: '600'
    lineHeight: 34px
  headline-sm:
    fontFamily: Playfair Display
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
  subheading-italic:
    fontFamily: Playfair Display
    fontSize: 22px
    fontWeight: '400'
    lineHeight: 32px
    letterSpacing: 0.01em
  eyebrow:
    fontFamily: Plus Jakarta Sans
    fontSize: 11px
    fontWeight: '700'
    lineHeight: 16px
    letterSpacing: 0.15em
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 17px
    fontWeight: '400'
    lineHeight: 28px
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 15px
    fontWeight: '400'
    lineHeight: 24px
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 20px
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.02em
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 3rem
  margin-mobile: 1.25rem
  space-xs: 0.375rem
  space-sm: 0.75rem
  space-md: 1.25rem
  space-lg: 2rem
  space-xl: 3.5rem
---

## Atmosphere

Bali Scenic is a visual journey through Bali's natural destinations: cinematic in its opening, editorial in its storytelling, and clear when visitors need to choose, book, pay, or use a ticket. The experience should carry the scale, pacing, image-led narrative, and interactive exploration seen on AYANA Bali while expressing Bali Scenic's own places, content, green-and-ivory identity, and ticket-booking product.

The site is not a generic resort template. Its signature comes from authentic destination imagery, dramatic but legible typography, a sequence of distinct visual chapters, deliberate shifts between wide and intimate compositions, and navigation that makes exploration feel connected. Booking and payment retain a distinct task-first mode inside that brand world.

### Direction status

The AYANA-inspired experiential direction is **approved by the project owner**. Existing Bali Scenic implementation values below are **observed**. New numerical motion values are **proposed**, not measured from AYANA or verified as current project tokens. This document describes the target system; it does not assert that every page currently implements it.

### Reference evidence and adaptation boundary

Sources reviewed:

- AYANA Bali public website: <https://www.ayana.com/bali/> — observed as an image- and film-led resort experience, with numbered experience chapters, category navigation, galleries, curated journeys, and booking entry points.
- mount inc. case study: <https://mount.jp/en/projects/ayana/> — describes location-led photography and film, editorially organized experiences, guide-map and model-course work, and multilingual content design.

The reference is used for **experience patterns**: opening with place, sequencing stories into chapters, connecting imagery to useful exploration, and varying visual scale and pace. Do not use AYANA's logo, exact layout, words, photography, proprietary graphics, or resort-specific features. Do not imply Bali Scenic has a guide map, itineraries, live location, or content unless those features exist and are approved separately.

The website and case study were reviewed through their published content. No live browser motion capture was available for this document, so detailed scroll timing, touch behavior, and current responsive implementation on AYANA are **not verified**. Where this document proposes those behaviors, they are Bali Scenic design proposals informed by the reference, not claims about AYANA's measured implementation.

## Users and needs

- **Observed product context:** Bali Scenic provides information about natural tourism destinations in Bali and online entrance-ticket booking.
- **Observed main tasks:** discover destinations; understand destination details and availability; book tickets, complete payment, and access an e-ticket after verified payment.
- **Observed locale context:** the application supports English (`en`) and Indonesian (`id`), with English as the default.
- **Unknown:** audience segments, analytics, research findings, and user-tested preferences. Do not describe visitors as affluent, luxury travelers, or another segment without evidence.

## Jobs to be done

1. Find a Bali nature destination that fits the visitor's interests.
2. Understand the destination, its practical details, and whether it is available.
3. Book and pay with confidence, then retrieve the e-ticket when payment is verified.
4. Find useful project, tourism, and customer-service information in the selected language.

The visual journey may enrich discovery, but it must not obscure the practical information needed to complete these jobs.

## Design principles

These principles are approved direction, not research claims:

- **Place before interface:** let real destination imagery establish the experience; UI supports rather than competes with it.
- **Story with orientation:** use editorial pacing and numbered chapters, while keeping navigation, location, and next actions understandable.
- **Immersion without captivity:** visual movement invites exploration but never traps, scroll-jacks, delays essential content, or blocks a task.
- **Clarity at commitment:** dates, availability, ticket quantities, total price, payment state, and ticket details remain explicit and stable.
- **One brand, different densities:** public discovery can be expressive; forms and transactional pages use the same brand with a calmer task-first hierarchy; admin remains operational.
- **English and Indonesian are equal layouts:** neither language is an afterthought; content wraps and compositions adapt without clipping or shrinking meaningful text.

## Evidence and token status

### Observed in the repository

These are values found in the current files, not a declaration that there is already one consistent public token source:

| Role or value | Observed value | Source and note |
|---|---|---|
| Display font | Playfair Display | `DESIGN.md` typography and `resources/css/app.css`; loaded in `resources/views/layouts/app.blade.php` |
| UI/body font | Plus Jakarta Sans | `DESIGN.md`, `resources/css/app.css`, and public layout |
| Green | `#17452F` | `DESIGN.md` prose and `resources/css/app.css` as `--color-primary`; homepage CSS also uses `--bs-primary` |
| Deep green | `#002E1B` | `DESIGN.md` token frontmatter and `resources/css/app.css` as `--color-primary-dark` |
| Gold | `#C59B27` | `DESIGN.md` prose and `resources/css/app.css`; homepage CSS defines `--bs-secondary` |
| Plum | `#4A283D` / `#3D1C31` | Existing tertiary values in `DESIGN.md` and `resources/css/app.css`; no new public use is implied |
| Warm surfaces | `#FBF9F8`, `#F6F3F2`, `#F0EDED` | `DESIGN.md` frontmatter and `resources/css/app.css` surface tokens |
| Text roles | `#1B1C1C`, `#414943`, `#303030` | Existing frontmatter and `resources/css/app.css`; exact role mapping differs by file |
| Content width | `1280px` | `DESIGN.md`, `resources/css/app.css`, and public CSS conventions |
| Spacing | `24px` gutter, `16px` mobile gutter, `48px` outer desktop margin, `20px` mobile margin | Existing `DESIGN.md` / `resources/css/app.css` values; individual pages may differ |
| Card radius | `16px` | Existing `DESIGN.md` and `resources/css/app.css` token |
| Hero imagery | Full-viewport homepage image with dark overlay | `resources/views/home.blade.php` and `public/css/home.css` |
| Scroll reveal | `opacity`, `translateY(32px)`, `750ms`, with `80ms` stagger increments | `public/css/home.css`; this is an existing value, not the proposed target |
| Hero image scaling | `scale(1.04)` to `scale(1)` over `8s` on hover | `public/css/home.css` |
| Page transition | View-transition rules of `400ms` / `420ms` | `public/css/public-theme.css`; browser support and user experience require runtime verification |
| Intro curtain | First-visit curtain with a `600ms` hold and `1100ms` exit | `resources/views/layouts/app.blade.php`, `public/js/site.js`, and `public/css/public-theme.css`; it skips for reduced motion and after recorded visit |
| Navbar | Homepage header begins transparent and changes after scroll | `resources/views/layouts/app.blade.php`, `public/js/site.js`, and `public/css/public-base.css` |
| Reduced motion | Existing handling for page intro, view transitions, and homepage reveal | Found across `public/js/site.js`, `public/css/public-theme.css`, and `resources/views/home.blade.php`; coverage across all pages is not verified |

### Existing conflicts to resolve during implementation

There is no single, fully consistent public token layer yet. For example:

- `DESIGN.md` frontmatter identifies `#002E1B` as `primary`, while its prose and `resources/css/app.css` use `#17452F` for the primary brand role and `#002E1B` as the darker green.
- `public/css/public-base.css` has separate root values including `#123C24`, `#C5A85A`, and a violet secondary. These differ from the forest/gold values in `resources/css/app.css` and homepage CSS.
- `public/css/public-theme.css` contains additional transition, hero, and motion declarations.
- Per-page CSS can add further values and effects.

The Field Notes prototype defines page-scoped semantic values in `public/css/field-notes.css` for the homepage and destination-detail view only. It does not rename or replace global token definitions. A site-wide migration remains open until each stylesheet's usage and intentional exceptions are reviewed.

## Visual and motion language

```yaml
direction:
  id: bali-scenic-immersive-editorial
  name: A living journey through Bali's natural places
  status: chosen
  philosophy: >-
    Carry the cinematic, image-led, chapter-based experience of AYANA Bali
    into Bali Scenic's own nature destinations and verified ticket-booking flow.
  grammar:
    - Place-led opening media and dramatic, legible editorial typography
    - Numbered storytelling chapters used for orientation, not decoration or ranking
    - Alternation between panoramic imagery, intimate details, text, and practical facts
    - Image-led exploration connected to real destination routes and actions
    - A clear task-first mode for authentication, booking, payment, and e-ticket
  answers_it_rests_on:
    - Owner-approved AYANA Bali reference and immersive direction
    - Existing Bali Scenic forest-green, ivory, warm-neutral, and gold identity
    - Existing English/Indonesian public experience and online ticket-booking flow
  category_default_declined:
    - Generic travel landing-page hero followed by repeated uniform card grids
    - Generic luxury expressed only through whitespace, serif type, and short fades
  weight_carrier: authentic Bali nature photography and, when approved and available, locally sourced film
  type:
    display: Playfair Display
    interface: Plus Jakarta Sans
    status: existing families; scale remains the documented system unless implementation verifies otherwise
  color:
    status: existing colors observed; the Field Notes prototype uses page-scoped semantic roles; global role mapping remains unresolved
    roles: forest green, deep forest, ivory/warm neutral, charcoal, restrained gold
  layout:
    status: existing 1280px max width and responsive grid documented; chapter compositions proposed
    patterns: full-bleed scene, editorial split, layered landscape, horizontal image sequence, task layout
  motion:
    status: proposed tokens below; current code has separate and conflicting motion values
    personality: cinematic, precise, spatial, reversible, non-blocking
    reduced_motion: remove parallax and large movement; retain stable content and use static or short fade states
  responsive:
    desktop: expansive image composition and optional bounded scroll-linked movement
    tablet: retain chapter hierarchy while reducing parallel image tracks and motion distance
    mobile: vertical narrative or user-operated horizontal galleries; no hover dependency or scroll hijacking
  avoid:
    - AYANA branding, exact layouts, text, photography, or proprietary graphics
    - Unverified tourism facts, fabricated media, or unapproved product capabilities
    - Scroll-jacking, forced waits, autoplay with sound, and stacked page transitions
    - Marketing motion on transactional and administrative tasks
  tradeoffs:
    - Rich imagery and film require careful file-size, loading, and fallback decisions
    - Editorial pacing can lengthen pages; navigation and practical actions must remain easy to reach
    - Horizontal sequences need accessible controls and a vertical mobile alternative
```

### Proposed motion tokens

The following values are **proposed**, pending implementation measurement and visual QA. They are not existing CSS values and are not measurements from AYANA.

| Token | Proposed value | Use |
|---|---:|---|
| `--motion-feedback` | `140ms` | Pressed and small control feedback |
| `--motion-ui` | `220ms` | Header, menu, dropdown, and component state transitions |
| `--motion-gallery` | `320ms` | User-triggered gallery and horizontal-track movement |
| `--motion-chapter` | `650ms` | Occasional section/image reveal |
| `--motion-hero` | `900ms` | Initial hero reveal only; content stays available immediately |
| `--ease-enter` | `cubic-bezier(0.16, 1, 0.3, 1)` | Image and chapter entrance |
| `--ease-standard` | `cubic-bezier(0.4, 0, 0.2, 1)` | Reversible interface state |
| `--ease-exit` | `cubic-bezier(0.4, 0, 1, 1)` | Exit motion shorter than entrance |
| `--motion-distance-small` | `8px` | Small text or control movement |
| `--motion-distance-story` | `16px` | Chapter entrance; not for data or task-critical content |
| `--motion-stagger` | `45ms` | Related elements entering together |
| `--motion-image-scale` | `1.03` to `1` | Subtle image settling or hover, where crop permits |
| `--motion-parallax-range` | `0` on mobile; bounded to `12px` on larger screens | Optional low-amplitude scroll relationship, disabled for reduced motion |

Use these as CSS custom properties only after the current values and page-specific interactions have been inventoried. Animate `transform` and `opacity`; avoid `transition: all` and layout animation. Keep exits no slower than entrances. Menus and galleries must reverse smoothly when closed or operated again.

### Motion patterns and lifecycle

| Pattern | Trigger and behavior | Reduced-motion and fallback |
|---|---|---|
| **Cinematic hero reveal** | On first paint, image/video poster is already present. A restrained opacity reveal and small scale settle may run once. Text enters in a short sequence after or with the image; CTA is available without waiting. No animation may conceal the hero until a timer completes. | Show the final image and text immediately; no scale or parallax. If video is unavailable or slow, show the local poster image. |
| **Image depth / parallax** | On scroll, image position shifts only slightly relative to the surrounding chapter. Apply only to selected large landscape images where the focal subject and text remain clear. | Disable completely. On mobile, default to a static crop unless tested performance and touch behavior support a bounded alternative. |
| **Numbered chapter entrance** | When a chapter first enters the viewport, number/eyebrow, heading, and image reveal as one coordinated group. Stagger only a small number of dependent elements; content is never hidden awaiting observer activation. | Render all chapter content in its final position. |
| **Horizontal visual sequence** | Visitor uses explicit previous/next controls, drag/swipe with a control alternative, or a naturally scrollable track. Keep progress/location understandable and preserve normal page scrolling. | Keep the content in a vertical sequence or static grid; preserve all captions and destinations. |
| **Image transition / gallery** | User selects a new image; update the image with a short crossfade or directional transition matching previous/next. Keep focus and caption context stable. | Change immediately or use a minimal fade; native keyboard/touch controls remain functional. |
| **Navbar state** | Scroll past the hero threshold: transparent-on-image changes to a solid warm surface, with logo/navigation contrast updated together. Avoid separate animations that make parts of the header disagree. | Immediate state change or a brief opacity transition; always preserve contrast and access to navigation. |
| **Page transition** | If native View Transitions are supported, use one restrained transition between public pages. It must not interrupt form submission, payment callbacks, language switching, or browser back/forward. | Normal navigation with no dependency on the API. Do not combine with a universal curtain or duplicate entrance reveal. |
| **Menu open/close** | Mobile menu opens from its trigger with a short, reversible opacity/transform transition; focus, `aria-expanded`, Escape, and close-on-navigation behavior stay correct. | Immediate open/close. Menu contents remain operable without animation. |
| **Destination card interaction** | Hover-capable pointers may receive a subtle image crop/scale and clear link state. Focus-visible has an equally clear non-motion indicator; active state acknowledges a tap. | No scale or movement. Destination name and action remain available. |
| **Button states** | Hover changes color or underline where appropriate; pressed feedback is brief; focus-visible is distinct and high contrast. No movement suggests a different action. | Preserve visible focus and pressed states without animation. |
| **Loading and status** | Use an inline status that explains the active task. Use progress motion only when the underlying process is actually ongoing; do not add a branded wait screen. | Static status text or indicator. Errors and results remain perceivable without motion. |

### Media and performance rules

- Use authentic, approved Bali Scenic imagery. Each image has a purpose, meaningful alternative text when informative, and a crop checked at the target widths.
- Do not copy or hotlink AYANA assets. Do not present generated or illustrative imagery as a real destination photograph.
- Hero media is the primary visual carrier: reserve its layout space, provide a local poster/fallback for film, and avoid lazy-loading the image that carries the first screen.
- Load below-the-fold images responsively and defer nonessential media. Avoid downloading large video on mobile by default; use a poster and user-initiated playback when autoplay would be costly or inaccessible.
- Motion must not trigger continuous expensive repainting, interfere with scrolling, or compromise low-powered mobile devices.

## Layout, color, type, and component rules

### Color roles

Use the existing forest green, ivory/warm beige, charcoal, and restrained gold identity. Forest green carries primary identity and actions; deep green is for dark emphasis; warm light surfaces support reading; charcoal carries body text; gold is a selective accent, not the primary text color on pale surfaces. Image overlays exist to maintain legibility and must be measured against the rendered image. Preserve red/green-independent status cues.

Do not use plum as a new dominant public color without a named product reason. The repository currently defines plum/tertiary values; their public role is not consistently evidenced. Keep them as observed legacy tokens pending a deliberate component-level decision.

#### Field Notes prototype palette and audit

The values below are semantic roles for the prototype, not approval to recolor other public pages. Existing values remain unchanged in global CSS. `#FBF9F6` and `#E9E1D3` are new proposed surface values, used only by the homepage and destination-detail prototype. The remaining values are already present in project CSS or tokens.

| Semantic role | Prototype value | Status and use |
|---|---|---|
| Primary brand | `#17452F` | Existing, verified in `resources/css/app.css`, `public/css/public-theme.css`, and `public/css/home.css`; forest identity, links, and actions |
| Primary hover | `#002E1B` | Existing, verified; deeper green for hover and dark emphasis |
| Primary active | `#001D12` | Existing in homepage CSS; darkest pressed state |
| Deep background | `#002E1B` | Existing; use for dark editorial bands |
| Main background | `#FBF9F6` | Proposed; scoped warm ivory replacing `#FBF9F8` only on prototype pages |
| Secondary background | `#E9E1D3` | Proposed; warm beige for quieter reading sections |
| Main text | `#303030` | Existing in app tokens and inverse surface; charcoal text |
| Secondary text | `#414943` | Existing; supporting copy |
| Muted text | `#5A625C` | Existing; subdued metadata where contrast remains sufficient |
| Accent | `#C59B27` | Existing; restrained gold, never small text over pale surfaces |
| Border | `#C1C9C1` | Existing; quiet structural border only, not a sole control boundary |
| Divider | `#717972` | Existing; fine-line ornament on light surfaces |
| Focus | `#17452F` | Existing; paired with an ivory ring on prototype links and buttons |

**Observed color audit:** `#17452F` and `#002E1B` recur across public theme, home, authentication, customer-area, and destination styles. `#C59B27` is the repeated gold in the active design tokens and newer public styles. Older `public/css/public-base.css` still defines and uses `#123C24`, `#C5A85A`, and `#6B2D5C`, as well as `#FDFBF7`, `#1A1E1B`, `#4A504B`, `#F4F2EE`, and `#E2DFD8`. These are conflicting legacy values, not consolidated by this prototype. Admin colors remain outside this public palette. `#1B1C1C` is also an existing text value; the prototype uses `#303030` for its scoped body text. Repeated definitions of the same HEX across files are intentional duplicate values, while the similar gold and green values above are actual conflicts.

**Documented but not referenced in the scanned public CSS or Blade utility classes:** `--color-plum`, `--color-primary-container`, `--color-on-primary-container`, `--color-primary-fixed-dim`, `--color-on-primary-fixed-variant`, `--color-inverse-primary`, `--color-secondary-fixed`, `--color-secondary-fixed-dim`, `--color-on-secondary-fixed`, `--color-on-secondary-fixed-variant`, the `--color-tertiary*` ramp, `--color-error-container`, `--color-on-error-container`, `--color-surface-dim`, `--color-surface-bright`, `--color-surface-container*`, `--color-on-surface`, `--color-on-surface-variant`, `--color-surface-variant`, `--color-inverse-surface`, `--color-inverse-on-surface`, `--color-surface-tint`, and `--color-whatsapp`. This is a code-reference audit, not proof that each value is unused at runtime through generated utilities or external content. They remain available tokens, not evidence that those colors are in active page use. `#4A283D` and `#3D1C31` remain legacy tertiary values with no new public role.

**Contrast rules:** WCAG AA normal text requires 4.5:1; large text and meaningful non-text boundaries require 3:1. Computed prototype pairings: primary on ivory 10.36:1, deep forest on ivory 14.21:1, charcoal on ivory 12.56:1, secondary text on ivory 8.85:1, muted text on ivory 5.99:1, charcoal on beige 10.17:1, gold on deep forest 5.75:1, and gold on ivory 2.47:1. Do not use gold for text or meaningful symbols on pale surfaces. Use forest on light surfaces and ivory or gold marks on dark surfaces. Photo overlays require a rendered worst-area contrast check before claiming a pass. The double focus ring uses ivory and forest so the indicator remains visible across light and dark areas.

#### Field Notes signature symbols

The **Field Notes** system is original Bali Scenic vector artwork, not copied from AYANA. SVG files live in `public/images/field-notes/`: `mountain-contour.svg`, `ocean-wave.svg`, `flowing-water.svg`, and `editorial-divider.svg`. All use a `0 0 160 56` viewBox, a 1.35-unit round stroke, open linework, and no gradients or filled badge backgrounds. Blade components in `resources/views/components/field-notes/` apply CSS-mask color variants: forest, gold, and ivory. The chapter marker remains live HTML: `N°` with a tabular, two-digit Playfair Display number; its small sans prefix uses Plus Jakarta Sans. SVGs contain no embedded text.

Use contour lines for mountains, terraces, or broad landscape chapters; wave lines for coastal destinations; flowing water for waterfalls. Numbers identify sequence, never rank. On the homepage, numbers sequence the featured chapters. On a destination detail, `N° 01` marks the opening chapter of that destination story and does not rank the destination. Use one contextual motif near the chapter number and a divider only at a major narrative transition. Marks are decorative and hidden from assistive technology; destination names and categories remain live text. Keep functional icons in the existing library. On pale surfaces, prefer forest; use gold or ivory only on dark, reliably contrasted grounds. Do not add ornaments to booking, payment, authentication, or admin tasks.

#### Typography and color pairing

Playfair Display carries destination titles and chapter numerals; Plus Jakarta Sans carries the `N°` prefix, category, metadata, body copy, and actions. Chapter numbers use forest on ivory/beige and ivory on the dark hero. A gold motif may accompany the ivory chapter marker on the dark photographic hero, but gold is not used as small text. Preserve the existing type ramp and allow English and Indonesian line wrapping to differ naturally.

### Typography

- Use Playfair Display for hero, chapter, and destination display headings. Dramatic scale and line breaks are editorial tools, but must not compromise localization or reading order.
- Use Plus Jakarta Sans for navigation, body copy, metadata, forms, prices, and transactional instructions.
- Keep the existing documented type ramp as the starting point. Scale display type responsively; do not reduce meaningful text to preserve a desktop composition.
- Use italics or letter-spaced overlines sparingly and only when they clarify hierarchy. Avoid long all-caps labels and tiny meaningful metadata.
- English and Indonesian copy retain the same hierarchy, but not necessarily identical line breaks. Allow the layout to adapt rather than clipping or shrinking.

### Grid, spacing, and composition

- Retain the existing 1280px content maximum and documented desktop/tablet/mobile grid as the baseline, subject to rendered-page verification.
- Use full-bleed scenes, asymmetric image/text pairings, layered landscape compositions, and horizontal image sequences as intentional chapter patterns—not as a repeated template on every page.
- Alternate cinematic scale with quieter reading and utility sections so that each visual peak has space around it.
- Keep destination cards at the existing radius unless their use changes; avoid rounding every image, field, and panel alike.
- On narrow layouts, reflow composition deliberately: reduce image tracks, stack content, reposition chapter labels, and preserve useful text and actions. Never solve mobile layout by hiding essential destination or booking information.

### Buttons and links

- One primary action per task, visually distinct from secondary links.
- Primary actions use a semantic link for navigation and a button for an in-place action.
- Preserve existing forest-green and ivory contrast roles; avoid assuming the gold fill is suitable for small white text.
- Provide default, hover, focus-visible, active, disabled, loading, and error states where relevant. Interactive elements keep a visible focus indicator and adequate touch target.
- Avoid excessive pill buttons, decorative arrows, or hover-only functionality.

### Navigation

- Public pages retain the functional desktop and mobile navigation for Destinations, About, Information, Contact, and language controls; the BALI SCENIC wordmark links to `/`.
- The homepage replaces the conventional header row with an upper-left Field Notes dot trigger. Its expanded Forest Green panel contains Destinations, About, Information, Contact, language controls, and sign-in/account access; it intentionally has no Home item because the wordmark returns home.
- The homepage trigger is an unframed 3×3 dot mark directly over the hero. Ivory dots with a fine Deep Forest edge retain definition across light and dark photography without adding a button background, border, or shadow.
- The expanded menu stays near the trigger as a compact Deep Forest surface with restrained translucency and blur. Warm Ivory carries navigation text, warm beige marks hover, and antique gold is limited to selected/focus states. Prefer a solid Deep Forest fallback when reduced transparency or increased contrast is requested.
- Menu motion is short, reversible opacity and transform feedback that originates at the dot mark; the dots resolve into a small dotted close cross while links enter with a restrained stagger. Reduced motion removes travel. Focus enters the panel, remains contained while open, Escape and outside click close it, and focus returns to the trigger when appropriate.
- Use section/chapter navigation only when it provides genuine orientation on a long page. Current location and way back must remain clear.
- Language switching preserves current context where the existing route/middleware supports it. Labels and active locale state must be explicit.

### Hero sections

- A hero is an opening scene, not a generic banner. Use a destination-appropriate image or approved film, strong display typography, and a clear primary next step.
- The focal subject, headline, and action must have distinct visual space. Use a scrim only where necessary and verify contrast at desktop and mobile crops.
- Avoid autoplay with sound, mandatory playback, a loading curtain, and a hero search unless product requirements specifically call for it.
- Inner pages may use shorter editorial hero treatments; transactional pages should not inherit a full-screen marketing hero by default.

### Destination cards and image sequences

- Each destination card has a real destination image, name, useful location/category context, and a direct detail route. Availability remains `available` or `temporarily_closed`; do not add a sold-out state without approval.
- Keep core information visible without hover. Hover/focus may enhance the image but cannot be the sole route to detail.
- A horizontal image story has visible controls, keyboard access, touch support, a clear selected/current item, and a mobile fallback. Do not make a noninteractive row look draggable.
- Keep image captions and text tied to the actual place; do not invent ratings, visitor counts, or claims.

### Information, forms, and task interfaces

- Information pages use editorial chapter hierarchy where it improves scanning; long-form text remains comfortable to read and navigation remains predictable.
- Forms use persistent labels, clear required/optional cues, field-associated validation, and preserved input on recoverable errors. Focus and error announcement are part of the interaction design.
- Booking shows destination, date, quantity, pricing, and validation together in a comprehensible flow. Do not add motion that changes the perceived amount or obscures the next step.
- Payment explains the gateway and status in plain language; only verified server state determines successful payment and e-ticket access. Keep all existing payment and Midtrans behavior unchanged during visual work.
- E-ticket prioritizes the verified ticket identity, visit details, and scannable output; code/barcode contrast and print layout take precedence over decorative backgrounds.
- Admin retains efficient tables, forms, and navigation. Apply shared brand tokens carefully, but do not add marketing-style chapter animation to admin workflows.

### Footer

Use a clear close to the visual journey: a warm or dark forest-toned footer with legible site navigation, customer-service route, language continuity, and project identity. Include only real, maintained links and contact details; do not add resort-style directory content or unsupported claims.

## Public page experience map

| Public surface | Experience and hierarchy | Interaction and motion boundary |
|---|---|---|
| **Home** | Cinematic Bali nature opening; clear Explore Destinations action; paced featured destinations; project story; approved reviews when present. Keep exactly three featured destinations as established project preference. | One hero reveal; deliberate chapter entrances; subtle image depth only when performance and contrast pass. CTA and navigation are available immediately. |
| **Destinations listing** | Visitors scan and compare real destinations; category, availability, useful location, and detail action remain clear. | Filters/search remain functional and understandable; image hover is enhancement only; cards and results adapt to mobile without horizontal page overflow. |
| **Destination detail** | Opening image/story establishes place; practical description and details follow; availability, ticket price, and booking action are easy to find. | Gallery controls are user-driven; any sticky booking action must not cover content or obscure price/availability. |
| **Information listing** | Editorial publication rhythm; category/title/date information supports selection; FAQ belongs here where currently implemented. | Scroll reveals must not hide article links if JavaScript fails; avoid carousel unless it serves real content navigation. |
| **Information detail** | A readable article with a strong title, relevant media, and clear body hierarchy. | Preserve reading position and link behavior; motion does not move text while being read. |
| **About** | Explain Bali Scenic's actual purpose with a narrative sequence and authentic images. | Chapter treatment is allowed where it aids comprehension; no invented history, team claims, or impact metrics. |
| **Contact / customer service** | Customer-service options and contact form are prominent and straightforward. | Validation, sending, success, and failure states are clear; no cinematic wait between submit and result. |
| **Login** | Brand context remains secondary to the sign-in task. | Keyboard, password, error, and recovery behavior take priority; no mandatory intro animation. |
| **Register** | Clear account creation and what happens next, using existing project copy and rules. | Field errors, password requirements, and submission state remain clear and accessible. |
| **Booking** | Destination context and the booking steps are visible; data entry and total cost are understandable. | Short progress/state feedback only; errors preserve user input; no scroll effects that compete with fields. |
| **Payment** | Payment instructions, amount, payment status, and next step take precedence. | Status is driven by existing verified server flow; loading/retry states are informative; no decorative motion around payment state. |
| **E-ticket** | Ticket details and scannable content form a stable, high-contrast document. | Print/save access works without animation; reduced motion and visual effects never alter scannable content. |

## Responsive behavior

Responsive design is a composition change, not just a smaller desktop layout:

- **Wide desktop:** use broad image fields, editorial asymmetry, chapter numbers, and limited scroll-linked movement where supported.
- **Tablet/small laptop:** preserve chapter identity while reducing parallel columns and image-track length; prevent awkward single-column stretches or dense desktop grids.
- **Mobile:** move the story into a vertical sequence or a user-operated, contained gallery. Keep the primary action reachable; avoid hover assumptions, scroll-jacking, and full-screen overlays that hide task content.
- Check at `320px`, `390px`, tablet, and desktop widths. Verify image crop, English and Indonesian line wrapping, no horizontal page overflow, focus order, and touch targets.
- At browser zoom, text resizing, and reduced-motion settings, content remains available and does not clip.

## Accessibility and motion safety

- Meet WCAG contrast requirements for text and interactive boundaries; measure text over the weakest image region, not a representative average.
- Ensure all navigation and gallery controls work with keyboard and touch; focus-visible is clear and follows reading order.
- Use semantic headings and landmarks; provide meaningful image alternatives and hide decorative images from assistive technology.
- Respect `prefers-reduced-motion`: remove parallax, large transforms, and nonessential motion; do not delay content. Provide a static hero/poster and nonanimated page transition.
- Do not flash, continuously loop decorative motion, move task data, or make scrolling itself the only way to control a visual story.
- Test status announcements, error association, and focus behavior on contact, auth, booking, and payment flows.
- Do not claim full accessibility conformance without a rendered audit.

## Interaction patterns and business rules

### Established product rules

- English is the default language; Indonesian remains available.
- Destination availability values are `available` and `temporarily_closed`. Do not introduce `sold out` without explicit approval.
- The homepage features exactly three destinations under the established preference.
- The public Information routes are `/information` and `/information/{slug}`; existing legacy redirects may remain.
- An e-ticket is accessible only after verified successful payment. Payment status is not trusted from the frontend alone.
- The website's 10% commission on paid ticket revenue is net income earmarked for website operating costs.
- An admin may mark a booking completed only after its payment is verified.
- Preserve current booking, payment, Midtrans, webhook, admin, and bilingual architectures during design-only implementation.

These rules come from the owner-provided Bali Scenic project context and must remain independent of visual inspiration.

### Interaction state contract

Every interactive element has a real action and states appropriate to its job: idle, hover (where pointer hover exists), focus, pressed, disabled, loading, success, and error. Not every component needs every state; do not display invented states or promises. Transitions are reversible when a control opens and closes. Users can leave a flow or recover from an error without losing unrelated input where the existing application supports recovery.

## Voice and tone

Use clear, specific, welcoming English and natural Indonesian. Destination storytelling may be evocative, but practical labels, availability, prices, payment instructions, errors, and success messages use direct language. Avoid unsupported superlatives, invented visitor outcomes, and resort-specific claims.

## How we evaluate

For each implementation slice:

1. Compare the rendered page against this direction and the existing Bali Scenic identity; treat AYANA as an experience reference, not a pixel target.
2. Verify local page and asset loading, then inspect the actual browser rendering at 320px, 390px, tablet, and desktop.
3. Test normal and reduced-motion settings; verify hero/reveal behavior, menu reversibility, horizontal stories, galleries, and page-transition fallback.
4. Check both English and Indonesian, keyboard/focus, contrast over media, page overflow, and task completion for the affected route.
5. Run the installed RYUX scan/QA when available, plus relevant frontend checks. Record unavailable browser/tool checks as not verified; never infer visual correctness from source alone.
6. Keep implementation slices independent and preserve existing application behavior. Changes to booking/payment state, schema, or Midtrans are out of scope for design work unless separately authorized.

**Success criteria:** the public pages feel like one Bali Scenic experience; destination exploration is image-led and navigable; the visual narrative is expressive without obscuring practical information; motion is purposeful and optional; English and Indonesian layouts remain usable; booking, payment, and ticket tasks stay clear and accessible.

## Open questions

- Which destination imagery and video are cleared for public use, and what source/production plan exists for gaps?
- Which pages currently have complete English and Indonesian content, and who owns translation review?
- Which gallery, category-navigation, map, or itinerary features are implemented and approved beyond the routes and behavior already observed? Do not imply absent features until confirmed.
- What local browser/device set is available for ongoing visual QA?
- Which existing public CSS token source should become canonical after an implementation inventory? This document deliberately records conflicts without silently resolving them.

<!-- ryux-context:start -->
## RYUX project context

RYUX reads this block before any design task. These answers are the team's context and direction,
not evidence or verified facts: RYUX follows them and still backs its decisions with evidence.
Blanks stay unknown. UI direction describes character, not colors, fonts, or spacing.

- **Product**: Tourism information and online entrance-ticket booking for natural destinations in Bali (owner-provided project context).
- **Current work**: Establish the public visual and motion system, then implement it in verified slices.
- **Audience**: Visitors exploring Bali nature destinations; detailed segments and research are unknown.
- **Market and locale**: Bali, Indonesia; English (`en`) default and Indonesian (`id`) supported; Rupiah prices are used in the application.
- **Why choose it**: Unknown; do not invent differentiators beyond the site's verified destination information and booking functionality.
- **Taste references**: AYANA Bali website and mount inc. AYANA case study; adapt experience patterns, never assets, branding, exact layouts, or copy.
- **What people do in it**: Discover destinations; read destination/information content; register, book tickets, pay, and access verified e-tickets.
- **Numbers that may be shown**: Actual destination prices and verified ticket data only; no invented metrics or claims.
- **Brand and design system**: Existing Bali Scenic forest green, ivory/warm neutrals, subtle gold, Playfair Display, Plus Jakarta Sans; implementation token conflicts are documented above.
- **Product docs**: Owner-provided Bali Scenic project context; implementation evidence is cited by path in this file.
- **Evidence sources**: Existing `DESIGN.md`, `resources/css/app.css`, public CSS/JS and Blade views; AYANA Bali public site and mount inc. case study; RYUX MCP was not available for this review.
- **Constraints**: Laravel/Blade public web application; preserve current architecture and functionality; English/Indonesian; accessibility and reduced motion; local-first visual verification.
- **Design intent**: Help visitors feel immersed in Bali's natural places, understand destination choices, and move clearly into a ticket booking.
- **UX direction**: Image-led destination discovery followed by explicit practical details and a clear booking/payment/ticket path.
- **UI direction**: AYANA-inspired immersive editorial storytelling adapted to Bali Scenic's nature-tourism identity and verified features.
- **Voice and tone**: Evocative for destination stories; direct, clear, and calm for navigation, forms, prices, errors, payment, and tickets.
- **Motion direction**: Cinematic, spatial, chapter-based, and image-led; scroll-linked effects are restrained and optional; no scroll-jacking, forced waits, stacked transitions, or essential motion; respect reduced motion.
<!-- ryux-context:end -->
