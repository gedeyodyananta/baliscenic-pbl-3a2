---
name: Bali SCENIC
colors:
  primary: '#17452F'
  primary-dark: '#052F20'
  primary-pressed: '#001D12'
  on-primary: '#FBFBF9'
  background: '#FBFBF9'
  surface: '#FBFBF9'
  surface-raised: '#FFFFFF'
  surface-warm: '#F0EBE3'
  secondary: '#A8B9A3'
  on-surface: '#242923'
  on-surface-variant: '#414943'
  muted: '#5A625C'
  outline: '#717972'
  outline-variant: '#C1C9C1'
  error: '#BA1A1A'
typography:
  editorial-display-family: Playfair Display
  checkout-heading:
    fontFamily: Playfair Display
    fontSize: 40px
    fontWeight: '600'
    lineHeight: 46px
  checkout-heading-mobile:
    fontFamily: Playfair Display
    fontSize: 32px
    fontWeight: '600'
    lineHeight: 37px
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
  button-label:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '700'
    lineHeight: 20px
rounded:
  control: 8px
  status: 6px to 8px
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
  editorial-inset-mobile: 20px
  content-max: 1280px
  space-xs: 0.375rem
  space-sm: 0.75rem
  space-md: 1.25rem
  space-lg: 2rem
  space-xl: 3.5rem
control-size:
  input-min: 48px
  primary-min: 48px
  checkout-primary-min: 52px
  mobile-hit-area-min: 44px
  ordinary-status: 28px to 32px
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

## Design authority and implementation status

The owner-approved consistency roadmap and both measured audits establish this contract. The frontmatter and component rules are the target for the affected public surfaces. Phase 1 records the target and baseline; the application still renders its current styles. See [implementation progress](anti-slop/implementation-progress.md), [audit 001](anti-slop/audit-001-2026-12-03.md), and [audit 002](anti-slop/audit-002-visual-consistency.md).

Public components share six palette values defined in `resources/css/app.css`. Shared CSS and page-level roles reference those values. The admin retains its own token family.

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
    - Bali Scenic's forest green, muted sage, and ivory identity
    - Existing English/Indonesian public experience and online ticket-booking flow
  category_default_declined:
    - Generic travel landing-page hero followed by repeated uniform card grids
    - Generic luxury expressed only through whitespace, serif type, and short fades
  weight_carrier: authentic Bali nature photography and, when approved and available, locally sourced film
  type:
    display: Playfair Display
    interface: Plus Jakarta Sans
    status: approved task sizes are defined in frontmatter; retain the editorial display variants
  color:
    status: homepage content uses Forest Green #17452F and Warm Ivory #F0EBE3; the Welcome intro uses solid Forest Green
    roles: Deep Forest #052F20, Forest Green #17452F, Muted Sage #A8B9A3, Warm Ivory #F0EBE3, Soft Ivory #FBFBF9, and Charcoal #242923
  layout:
    status: existing 1280px max width and responsive grid documented; chapter compositions proposed
    patterns: full-bleed scene, editorial split, layered landscape, horizontal image sequence, task layout
  motion:
    status: implemented; the Welcome/Homepage keeps its signature hero and chapter entrances
    personality: cinematic at Home; precise, reversible, and non-blocking elsewhere
    non_home: no cross-page transitions; keep restrained interaction feedback only, with no curtain, page movement, scroll reveals, or parallax
    reduced_motion: show content immediately; replace page and component motion with a cut or static state
  responsive:
    desktop: expansive image composition with static page imagery outside Home
    tablet: retain chapter hierarchy without scroll-linked movement
    mobile: vertical narrative or user-operated horizontal galleries; no hover dependency or scroll hijacking
  avoid:
    - AYANA branding, exact layouts, text, photography, or proprietary graphics
    - Unverified tourism facts, fabricated media, or unapproved product capabilities
    - Scroll-jacking, forced waits, autoplay with sound, and stacked page transitions
    - Glassmorphism and backdrop blur; persistent controls and surfaces use opaque fills
    - Marketing motion on transactional and administrative tasks
  tradeoffs:
    - Rich imagery and film require careful file-size, loading, and fallback decisions
    - Editorial pacing can lengthen pages; navigation and practical actions must remain easy to reach
    - Horizontal sequences need accessible controls and a vertical mobile alternative
```

### Implemented motion levels

These are the current CSS values observed in the project, not measurements from AYANA.

| Motion | Current value | Use |
|---|---:|---|
| Shared control transitions | `180ms` | Color, opacity, transform, and shadow feedback |

| Destination gallery hover | `220ms` | Small image-scale change; gallery controls remain user-operated |
| Homepage hero copy | `700ms` | Existing Welcome/Homepage signature entrance |
| Homepage chapter reveal | `650ms` | Existing Welcome/Homepage scroll reveal only |
| Reduced motion | `0` | Suppress the homepage entrance and component motion; content remains visible and interactive |

Avoid `transition: all`, layout animation, long delays, and large movement. Keep entrances and exits interruptible and never hold back interactive content. The shared dot drawer and account dropdown retain their existing short, reversible interaction transitions.

### Motion patterns and lifecycle

| Pattern | Trigger and behavior | Reduced-motion and fallback |
|---|---|---|
| **Welcome/Homepage entrance** | On eligible top-of-page navigation, play the existing Lottie at its authored speed over solid forest green (`#17452F`). Load the coastal Hero and welcome assets in parallel. Fade the entire intro over the final 400 ms of the animation so it reaches zero opacity at completion; scroll can still dismiss it early. The intro does not intercept input. | Skip the intro and show all content immediately under reduced motion; reveal the Hero if the player or asset fails to load. |
| **Other-page navigation** | Navigate directly with no cross-page transition, including same-origin links and browser back/forward. Do not add a curtain, fade, slide, zoom, delayed entrance, or non-home scroll reveal. | Navigate directly; keep content visible and interactive. |
| **Image depth / parallax** | Keep destination and task imagery static while scrolling. | Static imagery; no parallax or scroll-linked movement. |
| **Horizontal visual sequence** | Visitors use explicit previous/next controls or a naturally scrollable track. Preserve normal page scrolling, captions, keyboard controls, and progress/location. | Scroll directly to the selected item; keep all controls and content available. |
| **Interactive image state** | Hover-capable pointers may receive a small image-scale change over a short transition; do not use image zoom as page entrance. | No movement; keep focus and action states visible. |
| **Navbar state** | Use a brief color/opacity change when the header changes appearance; navigation stays available throughout. | Immediate state change. |
| **Menu open/close** | The floating dot drawer and account dropdown keep their short, reversible opacity/transform transitions; focus, `aria-expanded`, Escape, and close-on-navigation behavior remain functional. | Immediate open/close with the same operable contents. |
| **Button and form states** | Use brief color, border, opacity, or pressed feedback. Form steps do not animate into view; validation remains associated with its field. | Preserve focus, errors, and status without movement. |
| **Loading and status** | Keep progress animation only for work actually in progress, such as contact or payment feedback. | Use the existing static/reduced-motion indicator while preserving status text. |

### Media and performance rules

- Use authentic, approved Bali Scenic imagery. Each image has a purpose, meaningful alternative text when informative, and a crop checked at the target widths.
- Do not copy or hotlink AYANA assets. Do not present generated or illustrative imagery as a real destination photograph.
- Hero media is the primary visual carrier: reserve its layout space, provide a local poster/fallback for film, and avoid lazy-loading the image that carries the first screen.
- Load below-the-fold images responsively and defer nonessential media. Avoid downloading large video on mobile by default; use a poster and user-initiated playback when autoplay would be costly or inaccessible.
- Motion must not trigger continuous expensive repainting, interfere with scrolling, or compromise low-powered mobile devices.

## Layout, color, type, and component rules

### Color roles

Deep Forest `#052F20` supports inverse panels, drawers, and the footer. Forest Green `#17452F` carries primary actions, links, and focus rings on light surfaces. Muted Sage `#A8B9A3` supports subdued text on Deep Forest and secondary fills with dark text. Warm Ivory `#F0EBE3` marks editorial transitions. Soft Ivory `#FBFBF9` is the default surface and inverse foreground. Charcoal `#242923` carries body text. White remains available for raised form surfaces. Rating, warning, error, and success colors retain their functional meanings. Admin retains Inter and its own `--adm-*` palette: deep forest `#142A1E` / `#1B3B2B`, Warm Cream `#F7F5F0`, white raised surfaces, and amber `#C89D54`.

Normal text requires 4.5:1 contrast. Large text and meaningful control boundaries require 3:1. Use Forest Green focus rings on ivory, Soft Ivory on dark sections, and a two-tone ring where controls cross photography and plain surfaces. Verify text and focus over the rendered crop. Pair status colors with text or icons.

#### Field Notes signature symbols

The **Field Notes** vector artwork lives in `public/images/field-notes/`. The mountain, wave, waterfall, and divider marks share a `0 0 160 56` viewBox, a 1.35-unit round stroke, and open linework. The Blade components apply Forest Green, Muted Sage, or Soft Ivory to the marks as appropriate to the surface. The chapter marker uses a live `N°` prefix in Plus Jakarta Sans and a tabular, two-digit Playfair Display number.

Use contour lines for mountains or terraces, wave lines for coastal destinations, and flowing water for waterfalls. Chapter numbers identify sequence. Use one contextual motif near the chapter number and a divider at a major transition. Keep decorative marks hidden from assistive technology and render destination names and categories as live text. Use Forest Green on pale surfaces and Soft Ivory or Muted Sage on dark surfaces. Keep functional icons in the existing library and reserve editorial marks for discovery pages.

#### Typography and color pairing

Playfair Display carries destination titles and chapter numerals. Plus Jakarta Sans carries the `N°` prefix, category, metadata, body copy, and actions. Chapter numbers use Forest Green on ivory and Soft Ivory on dark heroes. Keep the existing type ramp and accommodate natural wrapping in English and Indonesian.

### Typography

- Use Playfair Display for editorial, reading, and task headings. Preserve expressive hero scale, chapter hierarchy, and natural EN/ID line wrapping.
- Use Plus Jakarta Sans for the public interface: body 15px / 24px, supporting text 13px / 20px, form labels 14px / 20px at 600, button labels 14px / 20px at 700.
- Checkout H1s use Playfair Display 600 at 32px / 37px on mobile and 40px / 46px on wider layouts. Use the mobile checkout scale through 760px and verify the transition at 768px and 820px.
- Keep functional prices, states, errors and disclosures upright. Review disclosures use 13px / 20px with 8px separation. Preserve meaningful block quotations and semantic article emphasis. Omit decorative auth quotations and redundant overlines.

### Grid, spacing, and composition

- Standard content maximum is 1280px. Use a 16px mobile grid gutter and 20px mobile editorial inset. Desktop starts from a 24px grid gap and a 48px editorial margin, with scoped exceptions for tighter listings, account columns, and checkout shells.
- Preserve full-bleed imagery, asymmetric editorial layouts, and galleries. Reduce parallel columns on tablets and stack on mobile. Allow natural wrapping for long names and bilingual labels.
- Preserve the compact account grid, Saved Destinations desktop layout, mobile heart beside the title, and unobstructed 4:3 imagery.
- Align checkout progress across stages while retaining the existing dot clearance. Preserve the mobile E-ticket heading-to-card alignment and the centered, narrower desktop ticket. Heading metadata can take a larger spacing tier than a heading alone.

### Component recipes

| Role | Standard | Intentional variants |
| --- | --- | --- |
| Form control | Single-line minimum 48px, 8px radius, 1px boundary, upright text, persistent label and associated feedback | Preserve select, date, currency and textarea behavior. Password visibility has one localized, keyboard-operable state contract. |
| Destination search | The `/destinations` hero search stays in normal document flow with a thin underline, Soft Ivory text, a small left search icon, and its existing clear control. The fixed dot-navigation drawer has the same localized search above Home on Home, Destinations, Destination Detail, About, Information and Article Detail, and Contact. | On Destinations, both inputs share one query and use the existing 300ms live-search and category-filter path. On other allowed pages, submit to `/destinations?search=…`. No docking, surrounding box, right arrow, submit button, glass, backdrop blur, gradient, or shadow. |
| Homepage visitor reviews | Show up to three approved reviews with verified booking-payment evidence; rank higher ratings and more substantive comments first, then prefer distinct destinations and reviewers among equally ranked reviews. Keep incentive disclosures and the existing responsive review-card layout. | Show fewer when fewer reviews qualify. Keep all approved reviews, including negative reviews, available on their destination detail pages. |
| Primary action | Minimum 48px, 8px radius, forest fill, ivory label, no resting shadow | Checkout primary is 52px high with 8px radius. Inverse checkout actions use a light surface and deep forest text. Retain secondary outlined, text-link and ticket document variants with meaningful icons. |
| Ordinary status | 28–32px height, 6–8px radius, 12–13px upright text, semantic colors | Keep the document-specific verified E-ticket badge intact. Active, completed, upcoming and ended progress are distinct. Ended bookings do not present Payment as active. |
| Destination card | 4:3 square imagery, Playfair title, shared 13px / 20px location style at 600 (city/district/regency without redundant "Indonesia" suffix), verified rating summary (one Forest Green star + average + review count, or localized "No reviews yet" / "Belum ada ulasan" without gold or badges), and one currency formatter | Discovery and compact account variants retain different widths and title sizes. Unit copy owns one slash. |
| Article card | One cover resolver and one category/date formatter | Preserve Contact's compact story and Information's feature, listing and reading variants. Keep stacked mobile metadata and purpose-specific crops. |
| Standalone mobile control | Minimum 44px hit area in both dimensions | Preserve the 40px visible Saved heart and extend its hit area without obscuring the image or title. Keep the existing dot control untouched. |

Use links for navigation and buttons for in-place actions. Define hover, focus-visible, pressed, disabled, loading and error treatments where relevant. Keep geometry stable across states and provide meaningful text for errors and status. Form errors must stay associated with the field.

### Navigation

- Public pages retain the functional desktop and mobile navigation for Destinations, About, Information, Contact, and language controls; the BALI SCENIC wordmark links to `/`.
- Home replaces the conventional header row with the existing upper-left Field Notes dot trigger. Preserve all drawer links, guest navigation, language controls and account access.
- The compact signed-in name trigger appears on eligible public pages. Home, customer account pages, and all booking stages omit it and its wrapper. Preserve its text, chevron, behavior and mobile touch area.
- The homepage trigger is an unframed 3×3 dot mark directly over the hero. Ivory dots with a fine Deep Forest edge retain definition across light and dark photography without adding a button background, border, or shadow.
- The drawer uses Deep Forest. On desktop and mobile, a 1px vertical Soft Ivory line marks the current section without moving the text. Current and focused links use Soft Ivory, and inactive links use Muted Sage. English and Indonesian sit side by side without boxes, with 44px touch targets and an underline for the selected language. Keep the existing trigger and drawer motion.
- On Home, Destinations, Destination Detail, About, Information and Article Detail, and Contact, place the minimal destination search above Home: left search icon, Soft Ivory text, underline only. Keep the fixed drawer available throughout scrolling; do not show it on authentication, booking, payment, profile, transaction, or admin pages.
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
| **Home** | Cinematic Bali nature opening; clear Explore Destinations action; paced featured destinations; project story; approved reviews when present. Keep exactly three featured destinations as established project preference. | One hero reveal; deliberate chapter entrances; subtle image depth only when performance and contrast pass. CTA and navigation are available immediately; destination search is in the fixed dot drawer above Home. |
| **Destinations listing** | Visitors scan and compare real destinations by name, location, and category in English or Indonesian. | The hero search remains a natural-flow editorial underline; it never docks or sticks. The fixed dot drawer keeps a matching query input accessible above Home. Typing in either field uses the same 300ms live-search path; category filters and the clear action preserve their existing query/category behavior. Both fields use 16px text and a 44px interaction area. |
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
- Final review widths in CSS pixels: mobile 320, 375, 390, 393, 430; tablet 768, 820; desktop 1024, 1280, 1440. Verify imagery, EN/ID reflow, overflow, focus order and touch targets.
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
- Which legacy CSS declarations can be retired after equivalent rendering is demonstrated? See the ownership inventory and migration sequence in [implementation progress](anti-slop/implementation-progress.md).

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
- **Brand and design system**: Forest green, sage, and ivory with Playfair Display and Plus Jakarta Sans.
- **Product docs**: Owner-provided Bali Scenic project context; implementation evidence is cited by path in this file.
- **Evidence sources**: Existing `DESIGN.md`, `resources/css/app.css`, public CSS/JS and Blade views; AYANA Bali public site and mount inc. case study; RYUX MCP was not available for this review.
- **Constraints**: Laravel/Blade public web application; preserve current architecture and functionality; English/Indonesian; accessibility and reduced motion; local-first visual verification.
- **Design intent**: Help visitors feel immersed in Bali's natural places, understand destination choices, and move clearly into a ticket booking.
- **UX direction**: Image-led destination discovery followed by explicit practical details and a clear booking/payment/ticket path.
- **UI direction (public)**: AYANA-inspired immersive editorial storytelling adapted to Bali Scenic's nature-tourism identity and verified features.
- **Admin UI direction**: Operational Simplicity. Usability-first, professional, minimal, task-oriented. New employees can orient and act without training. The dashboard starts with monthly metrics, followed by sales and operational previews. The sidebar shows compact queue counts beside Ulasan, Laporan ulasan, and Masukan situs. Sidebar organizes features into three logical groups (Operations, Content, System) with clear labels, consistent icons, and an immediately recognizable active state.
- **Admin UI dials (decided)**: ENERGY 1 (quiet task surface), RHYTHM 2 (distinct sections: attention, metrics, charts, tables), MOTION 1 (hover/focus feedback only, no decorative animation).
- **Admin palette (decided)**: Deep Forest `#052F20` sidebar background; Forest Green `#17452F` primary actions, active state borders, and links; Soft Ivory `#FBFBF9` sidebar text; `#F5F6F3` page background; white card surfaces; `#E0E5DD` borders. No amber accent. No gradients.
- **Admin typography (decided)**: Plus Jakarta Sans for all admin UI text. Playfair Display for page-level headings only. Sizes: 24px KPI values, 13.5–14px body, 11–12px labels and metadata.
- **Admin sidebar (decided)**: 240px fixed, Deep Forest background, three labeled groups (Operations: Dashboard + Bookings; Content: Destinations + Reviews + Review Reports + Articles; System: Users + Moderation Settings + Review Audit Log + System Feedback). Active link: Soft Ivory left border + text + slightly raised background. Initial letter avatar in footer instead of icon.
- **Voice and tone**: Evocative for destination stories; direct, clear, and calm for navigation, forms, prices, errors, payment, and tickets.
- **Motion direction**: Cinematic, spatial, chapter-based, and image-led; scroll-linked effects are restrained and optional; no scroll-jacking, forced waits, stacked transitions, or essential motion; respect reduced motion.
<!-- ryux-context:end -->
