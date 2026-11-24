# UI-AUDIT.md — Bali Scenic
**Audit Date:** 2026-11-23  
**Auditor:** Senior UI/UX Design + Code Auditor  
**Visual Benchmark:** AYANA Bali (editorial quality, photography, immersive experience — not a template to copy)  
**AntiSlop:** Active, `during` mode (session override)  
**Design Source of Truth:** `DESIGN.md`

> **IMPORTANT — READ-ONLY AUDIT**  
> No source files were modified. All findings are code-inspection based. PDF references were listed (browser access unavailable at audit time — Chrome not in remote-debug mode). PDF visual content is inferred from design file cross-reference with existing code. Implementation requires separate approval.

---

## 1. Overall Assessment

Bali Scenic has a well-structured backend and a coherent design intention documented in `DESIGN.md`: **Modern Editorial Minimalism + Organic Tactility**, anchored in Deep Forest Green (`#17452F`), Ochre Gold (`#C59B27`), Playfair Display + Plus Jakarta Sans typography, with a 1280px container and 16px card radius.

The gap between intention and execution is **significant**. The CSS architecture has three competing layers that contradict each other on color tokens, fonts, and container widths. At least one foundational CSS rule (`h1-h6` in an unlayered stylesheet) breaks Tailwind utility overrides on every page that lacks a page-scoped override file. The photography library contains only 4 images for an entire tourism platform, severely limiting visual impact. Several pages use inline `<style>` blocks instead of organized CSS files.

**Headline findings:**
- CSS token conflict: `--primary` is `#123C24` in luxury.css vs correct `#17452F` per DESIGN.md
- Font conflict: luxury.css sets `--font-sans: Inter`, spec requires Plus Jakarta Sans
- Global `h1–h6 { color: var(--primary); font-weight: 700 }` in unlayered luxury.css beats all Tailwind layered utilities on pages without a page-level override file
- Only 4 actual photos in `public/images/` for an entire premium tourism site
- 3 pages (About, Contact, Informasi index) use inline `<style>` blocks
- 2 pages (Informasi detail, Booking detail) are 100% inline `style=""` attributes
- `vibe_coding.md` does not exist (referenced in some earlier sessions, absent from project)
- Forgot-password link on login page is a dead route
- Newsletter form in footer has no backend route

**Design system dials (derived from DESIGN.md, inferred from code):**
- ENERGY: 2 (balanced) — calm enough for luxury, present enough to invite
- RHYTHM: 2 (consistent with breaks) — editorial sections should vary more than current implementation
- MOTION: 1 (hover states only) — appropriate for luxury tourism positioning

---

## 2. CSS Architecture Audit (Root Cause Layer)

> **This is the highest-priority structural issue. Everything else cascades from here.**

### 2.1 Three-Layer Conflict System

CSS loads in this order:

```
app.css          → Tailwind v4, @layer theme + components + utilities, @preflight disabled
luxury.css       → Legacy handwritten, UNLAYERED, 2386 lines
stitch-design.css → Unlayered override file, 1155 lines (most recent, most correct)
@yield('styles') → Per-page CSS files
```

**The cascade spec:** Unlayered rules beat `@layer` rules at the same specificity level. luxury.css and stitch-design.css globally win over Tailwind utility classes — including color utilities, text utilities, and anything declared inside `@layer components` or `@layer utilities`.

**Token comparison:**

| Property | app.css (`@layer`) | luxury.css (unlayered) | stitch-design.css (unlayered) | Effective winner |
|---|---|---|---|---|
| `--primary` / `--bs-primary` | `#17452f` | `#123C24` | `#17452F` | `--bs-primary` correct via stitch; but luxury.css components that read `var(--primary)` get wrong shade |
| `--accent` / `--bs-secondary` | `#c59b27` | `#C5A85A` | `#C59B27` | stitch correct; luxury components get wrong gold |
| `--secondary` (plum) | `#4a283d` | `#6B2D5C` | `#4A283D` | stitch correct; luxury components get wrong plum |
| `--font-sans` | `Plus Jakarta Sans` | `Inter` | `Plus Jakarta Sans` | stitch wins at runtime (loads after) |
| Container max-width | 1280px | 1200px | 1280px | stitch wins (correct) |
| `h1–h6` color | Tailwind layered | `var(--primary)` (unlayered) | not set | luxury.css wins globally — overrides Tailwind |
| `a` color | Tailwind layered | `inherit` (unlayered) | not set | luxury.css wins |
| Header position | — | `position: fixed` | `position: sticky !important` | stitch wins (correct) |

### 2.2 Key Structural Problems

1. **Wrong `--primary` in luxury.css** (`#123C24` vs `#17452F`). luxury.css components that reference `var(--primary)` (all card titles, nav, stats bar, trust items, footer brand text, etc.) use the wrong shade — a noticeably different, darker green.

2. **Global `h1-h6` rule in unlayered luxury.css** beats Tailwind utilities on every page. Root cause of the original Destinations page break — fixed with page-scoped `destinations.css`, but the underlying problem persists for any new page built with Tailwind utility heading classes.

3. **Variable namespace mismatch:** luxury.css uses `--primary`, `--secondary`, `--accent`. stitch-design.css defines `--bs-primary`, `--bs-secondary`, `--bs-secondary`. Blade templates mix both namespaces inconsistently.

4. **Wrong `--accent` gold value:** luxury.css defines `--accent: #C5A85A` (brassy, oversaturated). stitch-design.css defines `--bs-secondary: #C59B27` (correct, warmer). The `btn-gold` button class in luxury.css reads `var(--accent)` — so every gold button renders slightly off-brand.

5. **No CSS reset coordination:** Tailwind v4 `@preflight: false` removes Tailwind's browser reset. luxury.css has its own minimal reset. Browser defaults are not fully controlled, creating cross-browser baseline variance.

---

## 3. Design System Audit

### 3.1 Color Tokens

DESIGN.md specifies:
```
primary:   #17452F (Deep Forest Green)
secondary: #C59B27 (Ochre Gold)  
tertiary:  #4A283D (Deep Plum)
neutral:   #303030 (Soft Charcoal)
canvas:    #FBFBF9 (Off-White)
```

**Actual runtime token values:**

| Token | DESIGN.md | luxury.css | stitch-design.css | Accurate? |
|---|---|---|---|---|
| Primary green | `#17452F` | `#123C24` | `#17452F` | luxury.css components wrong |
| Gold accent | `#C59B27` | `#C5A85A` | `#C59B27` | btn-gold wrong |
| Plum | `#4A283D` | `#6B2D5C` | `#4A283D` | luxury.css secondary wrong |
| Canvas | `#FBFBF9` | not defined (uses `#FAF6F0` for footer) | `#FBFBF9` | footer background off |

### 3.2 Typography

**DESIGN.md spec:**
- Headlines: Playfair Display (serif), 700 weight
- UI/Body: Plus Jakarta Sans (sans-serif)
- Max line length: 65ch (not enforced anywhere in current CSS)

**Current execution:**

| Context | Font | Correct? |
|---|---|---|
| stitch-design.css `--font-sans` | Plus Jakarta Sans | ✓ |
| stitch-design.css `--font-serif` | Playfair Display | ✓ |
| luxury.css `--font-sans` | Inter | ✗ |
| Homepage hero title (`.bs-hero-title`) | `var(--font-sans)` = Plus Jakarta Sans | Partial — spec says serif for page-level headlines |
| Destinations page section heading | `var(--font-sans)` | Same concern |
| Auth card title (`.auth-title`) | `var(--font-serif)` = Playfair Display | ✓ |
| User card heading (`.usr-card-head h2`) | `var(--font-serif)` = Playfair Display | ✓ |
| Booking detail `h1` | `var(--font-serif)` | ✓ |

**Key gap:** Hero headings (the most visually prominent type on every page) use `Plus Jakarta Sans` instead of `Playfair Display`. This directly undermines the editorial identity defined in DESIGN.md.

### 3.3 Spacing System

No CSS custom property spacing tokens exist. The project mixes:
- Tailwind utility classes (`gap-4`, `p-6`, `m-8`) in some templates
- Arbitrary pixel values in CSS files (`padding: 24px`, `gap: 16px`)
- Arbitrary inline `style=""` values (`padding:48px 24px`, `margin-bottom:32px`)

No single source of truth for spacing decisions.

### 3.4 Component Standards

**Border radius:**
- DESIGN.md spec: cards `16px`, pill `9999px`, icon `10–12px`
- stitch-design.css: `--bs-radius-card: 16px` ✓, `--bs-radius-pill: 9999px` ✓
- luxury.css cards (`.tour-card`, `.dest-card`, `.journey-card`): `border-radius: 8px` ✗ (half spec)
- auth.css + user.css: use `var(--bs-radius-card)` ✓

**Shadows:**
- DESIGN.md: ambient fog `0 16px 36px -8px rgba(23,69,47,0.08)`
- stitch-design.css `--bs-shadow-ambient`: `0 1px 4px rgba(0,0,0,0.04)` — far too subtle
- stitch-design.css `--bs-shadow-hover`: `0 8px 28px rgba(23,69,47,0.1)` — closer
- luxury.css `--shadow`: `0 4px 20px rgba(18,60,36,0.08)` — close to spec

**Button system:**
- luxury.css: `.btn-gold`, `.btn-primary`, `.btn-outline`, `.btn-white`
- stitch-design.css: `.bs-btn-primary-hero`, `.bs-btn-ghost-hero`, `.bs-btn-cta`
- Templates use: `btn btn-gold` (luxury), `btn btn-outline` (luxury), `bs-btn-cta` (stitch), `auth-btn` (auth.css)
- 4+ parallel button declaration contexts with no single canonical system

---

## 4. Page-by-Page Audit

### 4.1 Home Page

**File:** [`home.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/home.blade.php)  
**CSS:** [`homepage.css`](file:///c:/laragon/www/BaliScenic/public/css/homepage.css) + stitch-design.css  
**Language:** Full `__()` coverage ✓

**Strengths:**
- Well-structured hero with search bar, badge, title, subtitle, CTA buttons
- Destinations section uses correct `.bs-dest-grid` stitch-design tokens (3-col responsive)
- Story/ethos section with 2-col grid + feature mini-cards
- FAQ uses native `<details>` correctly, accessible
- Footer uses `.bs-footer` with correct brand, newsletter, social links
- Keyboard focus states defined in stitch-design.css (R-32)
- Hero image has `fetchpriority="high"` (R-40)

**Problems:**
- **Fabricated statistics** (R-17): `15+ Destinations`, `98% Satisfaction`, `50K+ Visitors`, `4.9/5 Rating` — these are displayed as fact but have no verified source. Must be replaced with real data or removed.
- **Hero heading font:** `.bs-hero-title` uses `var(--font-sans)` (Plus Jakarta Sans). DESIGN.md specifies serif (Playfair Display) for headline-level headings.
- **Image scarcity:** Hero uses 1 of 4 available images. Featured destination cards repeat the same 4 images.
- **Section rhythm:** Hero → Destinations grid → Story → FAQ → Footer. All content sections use the same centered header + grid pattern. RHYTHM 2 target needs at least one compositionally different section.
- **Hero badge above H1** (R-09): pill badge "Natural Wonders of Bali" with dot sits above the H1. This is contextually specific enough for the product that it passes the purpose test, but watch the dose.

### 4.2 Destinations Index Page

**File:** [`destinations/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/destinations/index.blade.php)  
**CSS:** [`destinations.css`](file:///c:/laragon/www/BaliScenic/public/css/destinations.css)

**Strengths:**
- Page-scoped `dest-*` classes prevent luxury.css `h1-h6` override from breaking headings
- 3-col → 2-col → 1-col responsive grid
- Filter chips for category filtering
- Empty state exists
- Language fully translated

**Problems:**
- **Two competing card systems:** This page uses `dest-*` Tailwind-scoped classes; home page featured section uses `.bs-dest-card` stitch-design classes. Same content type, two different components.
- **Fixed card image height:** luxury.css `.dest-card-image` sets `height: 200px` (fixed px) instead of aspect ratio. At narrow viewports, images can appear over-cropped.
- **No result count or sort controls.**
- **Pagination links** use Laravel default Tailwind pagination CSS which may conflict with unlayered scope.

### 4.3 Destination Detail Page

**File:** [`destinations/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/destinations/show.blade.php)  
**CSS:** [`destinations.css`](file:///c:/laragon/www/BaliScenic/public/css/destinations.css)

**Strengths:**
- Hero with full-bleed image, overlay gradient, title, description, meta badges
- Photo gallery section
- Review section with star ratings and aria-labels
- Booking CTA links to real route

**Problems:**
- **Hero is a CSS `background-image`** — R-40 (LCP) violation. Hero image must be an `<img>` element with `fetchpriority="high"`. As a CSS background, the browser cannot preload it, hurting LCP.
- **Gallery images likely missing `width`/`height` attributes** — causes CLS during load.
- **No loading/error state** for gallery if photos are absent.

### 4.4 About Page

**File:** [`about.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/about.blade.php)  
**CSS:** Inline `<style>` block (~80 lines inside the blade file)

**Strengths:**
- English throughout
- Two-column story layout, feature mini-cards, team section

**Problems:**
- **Inline `<style>` block** — not cacheable, not maintainable, cannot be overridden.
- **Broken color variable references:** Inline styles reference `var(--color-gold-dark)` and `var(--color-plum)` — defined in Tailwind's `@layer theme` in app.css. Because unlayered luxury.css and stitch-design.css win over `@layer`, these variables may not be accessible by name in elements that parse inline styles, depending on cascade resolution. If they fail, element colors will fall back to browser defaults.
- **Overlay badge positioning bug:** `.about-sanctuary-image` uses absolute children for overlay badges, but its parent context may lack the required `position: relative`. Badges can escape the card boundary.
- **Hero section uses CSS `background-image`** — same LCP concern as destinations/show.

### 4.5 Contact Page

**File:** [`contact.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/contact.blade.php)  
**CSS:** Inline `<style>` block (~70 lines)

**Strengths:**
- Complete form with labeled fields
- English throughout
- Form POSTs to real route

**Problems:**
- **Inline `<style>` block.**
- **Google Maps iframe missing `title` attribute** (R-39).
- **No client-side validation feedback** — server-side only.

### 4.6 Information Index Page

**File:** [`informasi/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/index.blade.php)  
**CSS:** Inline `<style>` block

**Strengths:**
- Article cards with category, title, summary, date
- English via `__()` calls
- Responsive grid

**Problems:**
- **Inline `<style>` block.**
- **Article data is a static PHP array** — not CMS/database-driven. New articles require code deployment.
- **"Read More" CTA** — R-15 concern (too generic).
- **No pagination** for future growth.

### 4.7 Information Article Detail

**File:** [`informasi/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/show.blade.php)  
**CSS:** 100% inline `style=""` attributes on every element

**Strengths:**
- Clean single-column layout (720px max)
- Both locale patterns present

**Problems:**
- **100% inline styling** — no class system at all. Every `<p>`, `<h1>`, `<span>`, `<a>` has individual `style=""` attributes. Impossible to maintain or theme.
- No estimated read time, no related articles.

### 4.8 Login Page

**File:** [`auth/login.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/auth/login.blade.php)  
**CSS:** [`auth.css`](file:///c:/laragon/www/BaliScenic/public/css/auth.css) — 224 lines, uses `var(--bs-*)` namespace ✓

**Strengths:**
- Consistent with stitch-design.css token system
- Labeled fields with icon wrappers
- Focus states defined
- Error display styled

**Problems:**
- **Forgot password link** (`auth-forgot` class) has no corresponding route in `routes/web.php` — dead interactive element, R-26 violation.
- **Button uses `btn btn-gold`** which reads from luxury.css's wrong `--accent: #C5A85A`.

### 4.9 Register Page

**File:** [`auth/register.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/auth/register.blade.php)  
**CSS:** `auth.css`

**Strengths:** Consistent with login page.

**Problems:**
- Same `btn-gold` wrong color issue.
- No password strength indicator.
- No terms/privacy acceptance checkbox.

### 4.10 Booking Create Page

**File:** [`pemesanan/create.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/create.blade.php)  
**CSS:** `user.css`

**Strengths:**
- Real-time price calculation via inline JS
- All form fields have labels
- Destination selector with price hints

**Problems:**
- **`<select>` missing `usr-select` class** — defined in user.css for select styling; the actual select element has no class applied.
- **Mixed class systems:** `usr-form-group` (user.css) + `btn btn-gold` (luxury.css) + `grid grid-cols-1 md:grid-cols-2` (Tailwind layered). Tailwind grid utilities will be overridden by unlayered legacy CSS in some contexts.

### 4.11 Booking Detail Page

**File:** [`pemesanan/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/show.blade.php)  
**CSS:** `user.css` + heavy inline styles

**Strengths:**
- Booking status displayed with colored badges
- Payment upload form for pending bookings
- Review prompt/display for completed bookings
- Cancel booking with confirmation dialog

**Problems:**
- **Predominantly inline styling** after the outer section. All booking detail rows, payment deadline warning, payment history, review section use `style=""` attributes.
- **Status color system** (`statusBg()`, `statusColor()`) returns hardcoded hex strings from PHP — entirely outside the CSS design system.
- **Payment proof link** opens `_blank` without `rel="noopener noreferrer"` (security).

### 4.12 User Profile Pages

**Files:** [`user/profile/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/user/profile/index.blade.php), [`_sidebar.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/user/profile/_sidebar.blade.php), [`notifikasi/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/user/notifikasi/index.blade.php)  
**CSS:** [`user.css`](file:///c:/laragon/www/BaliScenic/public/css/user.css) — 345 lines, uses `var(--bs-*)` namespace ✓

**Strengths:**
- user.css consistently uses correct token namespace
- Sidebar collapses to single column on mobile
- Avatar initials placeholder is clean
- Notification unread indicator (amber dot + bold text) is clear
- Nav active state visually distinct

**Problems:**
- **`.usr-empty` class is undefined in user.css** — empty state template elements (icon, heading, paragraph, CTA) reference this class but no styles exist for it. Empty states render with browser defaults.
- **Notifications view is 100% inline styles.**
- **Notification badge** in sidebar uses `background: var(--accent)` (gold `#C59B27`) with white text at 10px — this combination likely fails WCAG AA contrast at small text sizes.

---

## 5. Navigation Audit

**All nav links point to real routes** — R-24 compliant.

**Problems:**
- Duplicate nav definitions: luxury.css defines full nav styles; stitch-design.css redefines with overrides. Maintenance liability.
- Mobile nav (hamburger animation, `.nav-menu.active`) defined in luxury.css — not updated to stitch-design.css token system.
- Active nav link uses `color: var(--secondary) !important` from luxury.css where `--secondary: #6B2D5C` (wrong plum) — active state uses wrong color.

---

## 6. Footer Audit

**stitch-design.css footer** (`.bs-footer`, 3-column grid: brand | nav | newsletter) overrides luxury.css footer.

**Problems:**
- **Newsletter form is non-functional** — no backend route. The form `action=""` submits to nothing. R-26 / R-38 violation.
- **Social links** — if social accounts do not exist, the links should not be present (R-26, R-24).
- **Footer copyright year** is static — should use `{{ date('Y') }}`.

---

## 7. Image Quality Audit

**Images in `public/images/`:**
- `batur.webp` — Mount Batur
- `home.webp` — General Bali nature
- `jatiluwih.webp` — Rice terraces
- `sekumpul.webp` — Sekumpul Waterfall

**4 images total** for a premium tourism platform targeting AYANA Bali visual quality. This is the single most limiting factor in the entire project. No CSS or layout improvement can compensate for the same 4 photos repeated across every card, hero, gallery, and section.

Additional concerns:
- No srcset for responsive image loading
- No explicit `width`/`height` attributes on most image elements (CLS risk)
- No image CDN or optimization pipeline beyond the WebP format itself

**Minimum photography needed to reach AYANA Bali quality:**
- 15–20 high-quality, diverse WebP images
- 5–8 unique photos per destination for gallery
- Distinct hero images per page
- Atmospheric/seasonal shots for storytelling sections

---

## 8. Responsive Audit

| Breakpoint | Home | Destinations | About | Contact | Auth | User/Booking |
|---|---|---|---|---|---|---|
| 1280px | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| 1024px | ✓ | ✓ | Likely OK | Likely OK | ✓ | ✓ |
| 768px | Likely OK | ✓ | Needs verify | Needs verify | ✓ | Collapses ✓ |
| 375px | Needs verify | ✓ | Needs verify | Needs verify | ✓ | ✓ |

Known responsive concerns:
- **About page sanctuary image:** Fixed `height: 420px` with absolute overlay badges — badges may overflow on narrow screens.
- **Booking create form:** Tailwind grid utilities may be overridden by unlayered CSS in certain layout contexts.
- **Mobile nav:** Relies on luxury.css rules not updated to stitch-design.css token system.

---

## 9. Accessibility Audit

| Check | Status | Notes |
|---|---|---|
| All interactive elements have accessible names | Partial | Icon-only buttons need `aria-label` audit |
| Focus indicators (R-32) | ✓ | stitch-design.css defines `:focus-visible` for all major elements |
| Visible labels on all form fields | ✓ | Confirmed in auth, user, booking pages |
| `cursor: pointer` on interactive elements | Partial | Defined in stitch-design.css for some; not universal |
| `alt` text on images | Partial | Most images have descriptive alt; needs complete audit |
| `<html lang>` renders current locale | Needs verify | Should be `lang="{{ app()->getLocale() }}"` |
| Heading hierarchy | Partial | Some pages may skip heading levels |
| Color contrast (R-25) | Needs WCAG test | `--bs-charcoal-muted` on canvas white needs ratio check |
| `user-scalable=no` absent | Likely OK | Not seen in layouts/app.blade.php |

Specific contrast concern: notification badge uses `background: var(--bs-secondary)` (gold `#C59B27`) with white text at 10px. Gold-on-white at small text sizes typically fails WCAG AA (requires 4.5:1 ratio for normal text, 3:1 for large text).

---

## 10. Language Consistency Audit

| Template | Coverage | Notes |
|---|---|---|
| `home.blade.php` | Full `__()` ✓ | |
| `destinations/index.blade.php` | Full `__()` ✓ | |
| `destinations/show.blade.php` | Full `__()` ✓ | |
| `about.blade.php` | Full `__()` ✓ | |
| `contact.blade.php` | Full `__()` ✓ | |
| `informasi/index.blade.php` | Full `__()` ✓ | |
| `informasi/show.blade.php` | Mixed — article content uses `$article['judul'][$locale]` array | Different pattern, not broken |
| `auth/login.blade.php` | Full `__()` ✓ | |
| `auth/register.blade.php` | Full `__()` ✓ | |
| `user/profile/index.blade.php` | Full `__()` ✓ | |
| `pemesanan/create.blade.php` | Full `__()` ✓ | |
| `pemesanan/show.blade.php` | Full `__()` ✓ | |

Language coverage is good across all primary templates. The informasi article content uses a custom locale array pattern (`$article['judul']['en']`) rather than Laravel translation keys — not broken, but inconsistent with the rest of the system.

---

## 11. Antislop Pattern Analysis

| Pattern | Detected | Assessment |
|---|---|---|
| Fabricated statistics (R-17) | Home page: `15+`, `98%`, `50K+`, `4.9/5` | **VIOLATION** — must be sourced from real data or removed |
| Dead interactive elements (R-26) | Forgot password link, newsletter form | **VIOLATION** — fix or remove |
| Generic "Explore / Discover" CTAs (R-15) | "Browse Destinations", "View All" — borderline | Low concern: contextually grounded |
| Generic "Read More" CTA (R-15) | Informasi card CTA | Concern — too generic |
| Hero badge above H1 (R-09) | "Natural Wonders of Bali" pill + dot | Passes purpose test for this product |
| Glassmorphism (R-10) | Search bar + hero badge `backdrop-filter: blur(8px)` | Within dose cap (2 elements max) ✓ |
| Pill shapes everywhere (R-11) | Buttons, search, lang switcher, badges | Multiple — consistent with design system intent, not pathological |
| Uniform section rhythm (R-05) | Home: Hero → grid → 2-col → FAQ → footer — same centered header + grid pattern | Concern — RHYTHM 2 target needs more compositional variety |
| Background gradient on hero (R-01) | `linear-gradient(to top, rgba(16,46,32,0.9)...)` | Purpose-driven (readability) — acceptable |
| Em dash (R-02) | Not detected in UI text | ✓ Compliant |
| Non-functional newsletter form (R-38) | Footer newsletter form with no backend | **VIOLATION** |
| Lucide/thin-stroke icons (R-04) | Font Awesome used throughout | FA is purposeful if contextually relevant ✓ |

---

## 12. Prioritized Issue List

### Critical — fix before visual refinement

| # | Issue | Rule | Location |
|---|---|---|---|
| C-1 | Only 4 photos in `public/images/` — entire premium tourism site | C-3 | `public/images/` |
| C-2 | `.usr-empty` CSS class undefined — empty states render unstyled | R-27 | [`user.css`](file:///c:/laragon/www/BaliScenic/public/css/user.css) |
| C-3 | Destination detail + About hero use CSS `background-image` instead of `<img>` — LCP regression | R-40 | [`destinations/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/destinations/show.blade.php), [`about.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/about.blade.php) |
| C-4 | Forgot password link goes to undefined route — dead interactive element | R-26 | [`auth/login.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/auth/login.blade.php) |
| C-5 | CSS token conflict: `--primary: #123C24` in luxury.css vs correct `#17452F` | C-1 | [`luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) |
| C-6 | Newsletter form in footer has no backend route — dead interactive element | R-26, R-38 | [`layouts/app.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/layouts/app.blade.php) |

### High — impair design quality significantly

| # | Issue | Rule | Location |
|---|---|---|---|
| H-1 | Hero headings use Plus Jakarta Sans instead of Playfair Display (spec says serif for headlines) | R-37 | [`stitch-design.css`](file:///c:/laragon/www/BaliScenic/public/css/stitch-design.css) `.bs-hero-title` |
| H-2 | Fabricated statistics on home page (`15+`, `98%`, `50K+`, `4.9/5`) | R-17 | [`home.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/home.blade.php) |
| H-3 | About page color variables (`--color-gold-dark`, `--color-plum`) may not resolve in unlayered context | C-1 | [`about.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/about.blade.php) |
| H-4 | About page overlay badge positioning bug — absolute children may escape container | C-4 | [`about.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/about.blade.php) |
| H-5 | `btn-gold` class uses wrong accent color (`#C5A85A` vs `#C59B27`) | C-1 | [`luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) `--accent` |
| H-6 | Informasi article detail is 100% inline `style=""` attributes — zero maintainability | C-4 | [`informasi/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/show.blade.php) |
| H-7 | Booking detail page is predominantly inline styling | C-4 | [`pemesanan/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/show.blade.php) |
| H-8 | CSS `--accent` wrong value in luxury.css: `#C5A85A` vs spec `#C59B27` | C-1 | [`luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) |

### Medium — impair visual consistency

| # | Issue | Rule | Location |
|---|---|---|---|
| M-1 | Three pages use inline `<style>` blocks (About, Contact, Informasi index) | C-4 | Respective blade files |
| M-2 | Two competing destination card components (`dest-*` and `.bs-dest-card`) | C-1 | `home.blade.php`, `destinations/index.blade.php` |
| M-3 | `<select>` in booking create missing `usr-select` styling class | C-4 | [`pemesanan/create.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/create.blade.php) |
| M-4 | Active nav link color uses wrong `--secondary` (#6B2D5C plum via luxury.css) | C-1 | [`luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) |
| M-5 | Gold-on-white notification badge likely fails WCAG AA at 10px | R-25 | [`_sidebar.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/user/profile/_sidebar.blade.php) |
| M-6 | `--bs-charcoal-muted` on canvas background needs WCAG AA contrast verification | R-25 | Multiple pages |
| M-7 | Card border-radius: luxury.css cards use 8px, spec says 16px | C-1 | [`luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) `.tour-card`, `.dest-card`, `.journey-card` |
| M-8 | No CSS spacing token system — arbitrary px values everywhere | C-1 | All CSS files |
| M-9 | Footer copyright year is static (not `{{ date('Y') }}`) | C-5 | [`layouts/app.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/layouts/app.blade.php) |
| M-10 | 65ch max line length not enforced anywhere | C-1 | All CSS files |

### Low — polish and refinement

| # | Issue | Rule | Location |
|---|---|---|---|
| L-1 | Generic "Read More" CTA in informasi cards | R-15 | [`informasi/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/index.blade.php) |
| L-2 | No result count or sort controls on destinations index | C-3 | `destinations/index.blade.php` |
| L-3 | Map iframe missing `title` attribute | R-39 | [`contact.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/contact.blade.php) |
| L-4 | No estimated read time on article detail | C-3 | `informasi/show.blade.php` |
| L-5 | No related articles section | C-3 | `informasi/show.blade.php` |
| L-6 | No password strength indicator on register | C-4 | `auth/register.blade.php` |
| L-7 | Missing `rel="noopener noreferrer"` on payment proof `_blank` link | Security | `pemesanan/show.blade.php` |
| L-8 | Section rhythm on home page needs at least one varied composition (R-05) | R-05 | `home.blade.php` |
| L-9 | Static article data in Informasi (PHP array, not DB/CMS) | C-3 | Informasi controller |

---

## 13. Data Task (not UI code)

**4 destinations to remove per user request:**
- Lake Beratan Bedugul
- Nunung Nung Waterfall
- Virgin Beach
- Ngurah Rai Forest

These are **database records**, not hardcoded in view files. Remove them via the admin panel at `/admin/destinasi` (set to inactive or delete), or via a database migration/seeder. No UI code changes are required.

---

## 14. Recommended Implementation Sequence

### Phase 1 — Foundation (CSS Architecture)

1. Fix `--primary: #123C24` → `#17452F` in `luxury.css`
2. Fix `--accent: #C5A85A` → `#C59B27` in `luxury.css`
3. Fix `--secondary: #6B2D5C` → `#4A283D` in `luxury.css`
4. Define `.usr-empty` in `user.css` with icon, heading, paragraph, CTA styles

### Phase 2 — Critical Functional Fixes

5. Fix forgot-password: add route or remove the dead link from login page
6. Fix newsletter form: add backend handler or remove from footer
7. Convert destination detail hero `background-image` to `<img fetchpriority="high">`
8. Remove fabricated statistics from home page, or replace with sourced real data

### Phase 3 — Typography Hierarchy

9. Apply Playfair Display to hero headings — update `.bs-hero-title` in stitch-design.css to use `var(--font-serif)` for page-level headings
10. Audit heading hierarchy across all pages for `h1 → h2 → h3` level skips

### Phase 4 — Page-Level Consistency

11. Extract About page inline `<style>` block to `public/css/about.css`
12. Fix About page color variable references (`--color-gold-dark` → `var(--bs-secondary)` etc.)
13. Fix About page overlay badge positioning (add `position: relative; overflow: hidden` to parent)
14. Extract Contact page inline `<style>` block to `public/css/contact.css`, add `title` to map iframe
15. Extract Informasi index inline `<style>` block to `public/css/blog.css`
16. Refactor `informasi/show.blade.php` to class-based styling using blog.css
17. Refactor `pemesanan/show.blade.php` inline styles to `user.css` classes

### Phase 5 — Image Acquisition

18. Acquire and add minimum 20 high-quality WebP images
19. Add `width`, `height` attributes to all `<img>` tags
20. Add `srcset` for responsive image sizes

### Phase 6 — Component Unification

21. Choose one canonical destination card component (recommend `.bs-dest-card` from stitch-design.css)
22. Update `home.blade.php` featured destinations to use the same card as `destinations/index.blade.php`
23. Add `usr-select` class to `<select>` in `pemesanan/create.blade.php`

### Phase 7 — Accessibility + Polish

24. Verify WCAG AA contrast for `--bs-charcoal-muted` on canvas background
25. Fix gold-on-white notification badge at 10px (use darker text, or use a colored background that passes contrast)
26. Add `prefers-reduced-motion` guards to CSS animations in luxury.css
27. Update footer copyright to `{{ date('Y') }}`

---

## 15. Files Requiring Modification

| Priority | File | Change |
|---|---|---|
| Critical | [`public/css/luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) | Fix `--primary`, `--accent`, `--secondary` wrong values |
| Critical | [`public/css/user.css`](file:///c:/laragon/www/BaliScenic/public/css/user.css) | Add `.usr-empty` empty state styles |
| Critical | [`resources/views/destinations/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/destinations/show.blade.php) | Convert hero CSS background to `<img>` |
| Critical | [`resources/views/auth/login.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/auth/login.blade.php) | Fix forgot-password dead link |
| Critical | [`resources/views/layouts/app.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/layouts/app.blade.php) | Fix newsletter form or remove it |
| High | [`public/css/stitch-design.css`](file:///c:/laragon/www/BaliScenic/public/css/stitch-design.css) | Update `.bs-hero-title` to Playfair Display |
| High | [`resources/views/home.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/home.blade.php) | Remove/source fabricated statistics |
| High | [`resources/views/about.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/about.blade.php) | Extract inline styles, fix color vars, fix hero image, fix overlay bug |
| High | [`resources/views/informasi/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/show.blade.php) | Refactor inline styles to class-based system |
| High | [`resources/views/pemesanan/show.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/show.blade.php) | Refactor inline styles to user.css classes |
| Medium | [`resources/views/contact.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/contact.blade.php) | Extract inline styles, add iframe `title` |
| Medium | [`resources/views/informasi/index.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/informasi/index.blade.php) | Extract inline styles to blog.css |
| Medium | [`resources/views/pemesanan/create.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/pemesanan/create.blade.php) | Add `usr-select` class to `<select>` |
| Medium | [`public/css/luxury.css`](file:///c:/laragon/www/BaliScenic/public/css/luxury.css) | Update card border-radius to 16px per spec |
| Low | [`resources/views/layouts/app.blade.php`](file:///c:/laragon/www/BaliScenic/resources/views/layouts/app.blade.php) | Update copyright to `{{ date('Y') }}` |

---

*UI-AUDIT.md v1.0 — Generated 2026-11-23. Awaiting user approval before any implementation begins.*
