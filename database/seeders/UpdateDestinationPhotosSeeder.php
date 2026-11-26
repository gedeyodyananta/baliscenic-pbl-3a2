# DESIGN.md — Bali SCENIC Architecture & Design System Spec
> Comprehensive Design System, UI/UX Guidelines, Typography, Color Palette, Layout Hierarchy, and Multi-Screen Blueprint for **Bali SCENIC** (Ready for Vibe Coding on Kiro.ai / Claude Code / Cursor / Lovable).

---

## 1. Project Overview & Identity
- **Product Name**: Bali SCENIC
- **Domain**: Bali Nature Tourism Information & E-Ticket Booking Management System
- **Core Value Proposition**: A peaceful, mindful, and high-fidelity nature travel platform connecting mindful travelers with Bali's natural sanctuaries (waterfalls, rice terraces, lakes, and volcanic calderas) featuring transparent capacity tracking, e-ticketing simulation, and an admin audit workflow.
- **Tone & Aesthetic**: Minimalist luxury, serene nature editorial (inspired by Kinfolk and National Geographic), high clarity, structured whitespace, accessible contrast, and zero cluttered or aggressive commercial widgets.

---

## 2. Design Tokens & Visual Specs

### 2.1 Color Palette
Canonical color codes based on Project Perancangan UI/UX & Design Token audit:

| Token Name | Hex Code | Tailwind / CSS Var | Purpose / Usage |
| :--- | :--- | :--- | :--- |
| **Forest Green (Primary)** | `#17452F` | `--primary: #17452F` | Primary CTA buttons, brand badges, active tabs, header highlights |
| **Dark Forest Green** | `#123624` | `--primary-dark: #123624` | Hover states for buttons, admin sidebar background |
| **Deep Charcoal (Text)** | `#1A2421` | `--text-primary: #1A2421` | Headings, primary labels, main body copy (high contrast) |
| **Muted Sage / Text Secondary** | `#5A625C` | `--text-secondary: #5A625C` | Secondary captions, timestamps, descriptions, subtle borders |
| **Mint Tint / Light Container**| `#EBF2EE` | `--surface-mint: #EBF2EE` | Badge backgrounds, active pill selections, notification cards |
| **Warm Sand / Canvas Surface** | `#FBF9F8` | `--surface: #FBF9F8` | Main page background (soft warm off-white, no eye strain) |
| **Pure White** | `#FFFFFF` | `--surface-card: #FFFFFF` | Cards, modals, data tables, form containers, dropdowns |
| **Border Neutral** | `#E5E7EB` / `#E8ECE9` | `--border-subtle: #E8ECE9` | Card outlines, dividers, input borders |
| **Status Success** | `#10B981` / `#17452F` | `--status-success` | Paid status, verified badges, 100% automated match |
| **Status Warning / Pending** | `#D97706` / `#F59E0B` | `--status-pending` | Awaiting confirmation / awaiting payment verification |
| **Status Rejected** | `#DC2626` | `--status-rejected` | Rejected bookings / resubmission requests |

*Note: No loud yellow/amber fills or bright burgundy used in final client-side or admin cards — all neutral and forest greens.*

---

### 2.2 Typography System

* **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`
* **Display Font (Optional Editorial Titles)**: `Playfair Display, Georgia, serif` (or clean serif for hero headlines, with `Inter` for all UI/UX components)
* **Font Scale & Hierarchy Hierarchy**:

| Hierarchy Level | Font Size | Weight | Line Height | Usage Example |
| :--- | :--- | :--- | :--- | :--- |
| **Display / Hero H1** | `36px – 44px` | Bold (`700`) | `1.2` | "Find Your Quiet Place in Bali.", "Satu langkah menuju alam." |
| **Section H2** | `24px – 28px` | Bold / Semibold (`600-700`) | `1.3` | "Places Worth Longing For", "Payment Verification" |
| **Card / Modal H3** | `18px – 20px` | Semibold (`600`) | `1.4` | Destination names, receipt headers, panel titles |
| **Sub-item H4** | `15px – 16px` | Semibold (`600`) | `1.5` | Accordion questions, table column titles, form labels |
| **Body Copy** | `14px – 15px` | Regular (`400`) | `1.6` | Descriptions, FAQ answers, helper guidelines |
| **Small / Badges / Meta**| `11px – 12px` | Medium / Semibold (`500-600`)| `1.4` | Category pills (`AIR TERJUN`), booking codes (`BS-2026-0148`), dates |
| **Button Text** | `14px` | Medium / Semibold (`500-600`)| `1.0` | "Approve Payment", "Search", "Book Sanctuary Ticket" |

---

### 2.3 Spacing, Radius & Shadows
- **Base Grid**: 8px grid system (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`, `80px`).
- **Border Radius**:
  - Small pills / Tags: `rounded-full` or `9999px`
  - Input fields: `rounded-xl` (`10px – 12px`)
  - Content Cards / Summary Cards: `rounded-2xl` (`16px – 20px`)
  - Hero image containers: `rounded-3xl` (`24px`)
- **Shadows**:
  - `shadow-sm`: `0 1px 2px 0 rgb(0 0 0 / 0.04)` for subtle cards
  - `shadow-md`: `0 4px 12px -2px rgb(0 0 0 / 0.06)` for modals and floating nav
  - Avoid harsh, deep drop shadows.

---

## 3. Global Reusable Layout Archetypes

### Archetype A: Public / Customer Shell (`web_standard`)
1. **Header (Persistent Sticky Top Navbar)**:
   - **Left**: Brand wordmark `BALI SCENIC` (Clean serif/sans-serif logo with letter-spacing).
   - **Center**: Navigation Links: `Home`, `Destinations ▾`, `About`, `Informations`, `Contact`.
   - **Right**: User Auth Pill:
     - Guest state: Pill button `Sign In` (`rounded-full border border-[#17452F] text-[#17452F] px-5 py-2 font-medium`).
     - Logged-in state: Compact user badge `[Avatar NP] Nadia Putri ▾` (`rounded-full bg-white border border-[#E8ECE9] px-3 py-1.5 flex items-center gap-2`).
2. **Body**: Centered max-width container (`max-w-7xl mx-auto px-6 py-10`).
3. **Footer (Standard 3-Column Bali SCENIC Sanctuary Footer)**:
   - **Column 1**: Brand logo `BALI SCENIC`, mission statement, `Sustainable Travel Pledge`.
   - **Column 2**: `Explore & Manage` links (`Home`, `Destinations`, `About Us`, `Informations`, `My Bookings`, `Contact`).
   - **Column 3**: `Sanctuary Journal` newsletter input box (`rounded-xl`) + `Subscribe` button (`#17452F`) + social icon links.
   - **Bottom Legal Bar**: `© 2026 BALI SCENIC. All rights reserved.` | `Privacy Policy` · `Terms of Travel` · `Carbon Offsetting`.

### Archetype B: Admin Dashboard Shell (`web_dashboard`)
1. **Left Sidebar (`#123624` Dark Forest Green, w-64, h-screen fixed)**:
   - **Top Brand**: `BALI SCENIC ADMIN CONSOLE` + version tag `v2.4.0`.
   - **Navigation Menu List**:
     - `Dashboard` (Icon: layout-grid)
     - `Destinations` (Icon: map-pin)
     - `Tickets & Quota` (Icon: ticket)
     - `Bookings` (Icon: calendar-check)
     - `Payment Verification` (Icon: document-check + badge `5 Pending`)
     - `Reviews` (Icon: star + badge `5`)
     - `Payment Settings` (Icon: sliders)
   - **Bottom Admin Profile**: Admin avatar `[WS] Wayan Sudirta`, title `Head Conservation Steward`, and Logout icon.
2. **Top Utility Bar**: Search input (`Search booking reference, visitor name...`), `Live Sync: Connected` badge, `View Public Website ↗` external link, notification bell icon.
3. **Admin Main Content Area**: Scrollable canvas (`bg-[#FBF9F8] p-8`).

---

## 4. Complete Screen Specifications & Flows

### 4.1 Screen 1: Home Page (`Home — Bali SCENIC`)
- **Route**: `/`
- **Purpose**: Brand introduction, destination search, curated recommendations, and traveler education.
- **Key Sections**:
  1. **Hero Section**:
     - Background: Full-width cinematic landscape photography of Bali's mist-covered hills/calderas with subtle natural overlay.
     - Headline: *"Find Your Quiet Place in Bali."* (40px, bold).
     - Subtitle: *"Explore hidden lakes, misty forests, cascading waterfalls, and extraordinary landscapes beyond the ordinary."*
     - Search Bar Bar: Centered floating pill search box with destination input, category dropdown, and `Search` CTA button (`#17452F`).
  2. **Category Filter Bar**:
     - Filter pills: `Semua` (All), `Air Terjun` (Waterfalls), `Sawah` (Rice Terraces), `Danau` (Lakes), `Pegunungan` (Mountains).
  3. **Curated Sanctuaries Grid ("Places Worth Longing For")**:
     - 3-column destination cards:
       - Sekumpul Waterfall (Buleleng) — `IDR 25,000 / person`
       - Jatiluwih Rice Terraces (Tabanan) — `IDR 40,000 / person`
       - Danau Beratan / Tamblingan — `IDR 30,000 / person`
     - Each card: Image with category tag, title, region location, starting price, and arrow button.
  4. **Eco-Stewardship Banner**:
     - Forest green container highlighting: `100% Eco-Certified Entry`, `Empowering Local Banjars`, `Carrying Capacity Limits`.
  5. **Frequently Asked Questions (FAQ Accordion)**:
     - 3 clean accordion items (Ticket booking method, payment simulation safety, attire/etiquette).

---

### 4.2 Screen 2: Destinations Catalog (`Destinations — Bali SCENIC`)
- **Route**: `/destinations`
- **Purpose**: Search, filter, and browse all 6 certified sanctuaries.
- **Components**:
  1. Page Header: *"Discover Our Destinations"* with live location query bar.
  2. Region Filter: Sub-filters for `All Regions`, `Buleleng`, `Tabanan`, `Bangli`, `Nusa Penida`.
  3. Destination Grid (6 Items):
     - Air Terjun Sekumpul (Buleleng) — IDR 25,000
     - Sawah Jatiluwih (Tabanan) — IDR 40,000
     - Danau Beratan (Tabanan) — IDR 30,000
     - Gunung Batur (Bangli) — IDR 50,000
     - Kelingking Beach (Nusa Penida) — IDR 25,000
     - Penglipuran Traditional Village (Bangli) — IDR 25,000
  4. Pagination: Compact numbered buttons `[ < ] [ 1 ] [ 2 ] [ > ]`.

---

### 4.3 Screen 3: Destination Detail (`Destination Detail — Sekumpul Waterfall`)
- **Route**: `/destinations/sekumpul-waterfall`
- **Purpose**: Complete sanctuary guide, trail condition, carrying capacity status, and instant booking trigger.
- **Components**:
  1. Breadcrumbs: `Home > Destinations > Sekumpul Waterfall`.
  2. Hero Gallery: 1 large landscape showcase photo + 2 thumbnail views of jungle steps and misty pool.
  3. Sanctuary Overview & Story: Narrative copy on Northern Bali rainforest and sacred water sources.
  4. Practical Essentials Card:
     - Operating hours: `08:00 – 17:00 WITA`
     - Recommended visit duration: `2–3 hours`
     - Trail terrain level: `Stairs & natural dirt path (Moderate)`
  5. Carrying Capacity & Live Quota: Progress indicator showing `Remaining quota: 42 slots today`.
  6. Sticky Right Booking Action Card:
     - Ticket price: `IDR 25,000 / adult pass`
     - Primary Button: `Book Sanctuary Ticket →` (links to `/booking/sekumpul`).

---

### 4.4 Screen 4: Ticket Booking Flow (`Ticket Booking — Bali SCENIC`)
- **Route**: `/booking/:destinationId`
- **Purpose**: Step 1 of reservation — Date selection, visitor details, and quota validation.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan [Active] —— (2) Pembayaran —— (3) E-Tiket`.
  2. Notice Banner: *"Persetujuan dahulu, pembayaran kemudian. Ajukan pemesanan Anda terlebih dahulu."*
  3. Form Layout (2 Columns):
     - Left Column:
       - Destination auto-filled: `Air Terjun Sekumpul`.
       - Visit Date Picker with real-time quota status.
       - Visitor counter: Adults (`Rp25.000`), Children (`Rp15.000`) with increment/decrement steppers.
       - Lead Visitor Details: Full Name, Email Address, WhatsApp Number, Optional Notes.
     - Right Column (Order Summary Card):
       - Destination thumbnail + date.
       - Subtotal breakdown + Service fee (`Rp0` transparent pricing).
       - Grand total: `Rp65,000`.
       - Terms checkbox: *"Saya menyetujui ketentuan kunjungan dan memahami simulasi ini."*
       - Action Button: `Ajukan Pemesanan →` (Generates booking reference `BS-2026-0148`).

---

### 4.5 Screen 5: Payment & Proof Submission (`Payment — Bali SCENIC`)
- **Route**: `/booking/:bookingId/payment`
- **Purpose**: Step 2 of reservation — View bank transfer details, payment countdown, and upload payment slip.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran [Active] —— (3) E-Tiket`.
  2. Status Alert: `BS-2026-0148` · `Menunggu Pembayaran` (Deadline: 12 Nov 2026, 18:00 WITA).
  3. Bank Transfer Details Box:
     - Bank Name: `Bank Mandiri / BCA / QRIS`
     - Virtual Account / Account Number: `0000 0000 0148` with 1-click Copy button.
     - Account Holder: `Bali Scenic Sanctuary Sim`
     - Exact Amount: `Rp65,000`.
  4. Upload Proof Section:
     - Drag & drop upload area (`JPG, PNG, max 5MB`).
     - Button: `Pilih Berkas` (Choose File).
     - Informational card: *"Setelah bukti dikirim, status berubah menjadi Menunggu Verifikasi."*
  5. Action Button: `Kirim Bukti Pembayaran →`.

---

### 4.6 Screen 6: Booking Detail & Digital E-Ticket (`Booking Detail & E-Ticket`)
- **Route**: `/booking/:bookingId/ticket`
- **Purpose**: Step 3 of reservation — Verified ticket pass with QR code and timeline.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran —— (3) E-Tiket [Active]`.
  2. Booking Progress Timeline (Vertical checklist):
     - ✓ Pemesanan diajukan (10 Nov 2026, 14:30 WITA)
     - ✓ Pemesanan disetujui (11 Nov 2026, 09:00 WITA)
     - ✓ Bukti pembayaran dikirim (12 Nov 2026, 08:45 WITA)
     - ✓ Pembayaran diverifikasi (12 Nov 2026, 10:20 WITA)
     - ⏱ Kunjungan Anda (18 Nov 2026, 08:00–17:00 WITA)
  3. Digital E-Ticket Pass Card (Boarding Pass Style):
     - Brand header: `BALI SCENIC · TIKET MASUK RESMI`
     - Destination: `Air Terjun Sekumpul` (Buleleng, Bali)
     - Badge: `● Dibayar / Verified`
     - Visitor Name: `Nadia Putri` | Visitors: `3 Tiket (2 Dewasa, 1 Anak)`
     - Scheduled Visit Date: `18 November 2026`
     - Large Scannable QR Code simulation with security watermark.
     - Action CTA: `Unduh E-Tiket (PDF) 📥` + Save to Apple/Google Wallet option.

---

### 4.7 Screen 7: My Bookings (`My Bookings — Bali SCENIC`)
- **Route**: `/account/bookings`
- **Purpose**: Customer booking dashboard with filter tabs and status states.
- **Components**:
  1. Header: *"Perjalanan Anda, tertata."*
  2. Notification Banner: Alert indicating latest e-ticket is ready for download.
  3. Status Filter Tabs: `Semua (6)`, `Aktif (4)`, `Selesai (1)`, `Ditolak (1)`.
  4. Search Bar: Search by booking reference code or sanctuary name.
  5. Bookings List / Table:
     - Item row: Code (`BS-2026-0148`), Sanctuary name, Visit date, Total amount, Status pill (`Dibayar`, `Menunggu Konfirmasi`, `Menunggu Pembayaran`, `Menunggu Verifikasi`, `Ditolak`, `Selesai`), Action link (`Lihat e-tiket →` / `Bayar sekarang →` / `Lihat detail →`).

---

### 4.8 Screen 8: Traveler Reviews (`Traveler Reviews — Bali SCENIC`)
- **Route**: `/reviews`
- **Purpose**: Verified visitor testimonials, aggregate star rating breakdown, and review submission modal.
- **Components**:
  1. Header: Community ratings (4.9 / 5.0 based on 420+ verified sanctuary visitors).
  2. Rating Distribution Bars: 5-star to 1-star visual breakdown.
  3. Review Cards:
     - Reviewer avatar, name, verified visit tag (`Visited Sekumpul Waterfall on Oct 2026`), star rating, review text, and helpful button.
  4. Modal trigger button: `Tulis Ulasan (Write a Review)`.

---

### 4.9 Screen 9: Customer Auth (`Sign In & Register — Bali SCENIC`)
- **Route**: `/login` & `/register`
- **Purpose**: Unified 50:50 authentication portal.
- **Layout**:
  - **Left Column**: Full-height scenic photograph of Balinese rice terraces in morning mist + quote *"Bali always holds a story for you. Begin with one mindful step."*
  - **Right Column**: Clean form box with tabs `Masuk (Login)` and `Daftar (Register)`.
    - Fields: Email address, Password with toggle eye icon, Remember me checkbox, `Sign In →` CTA.
    - Quick test credentials banner for mock evaluation.

---

### 4.10 Screen 10: Admin Dashboard & Recap (`Admin: Dashboard & Recap`)
- **Route**: `/admin`
- **Purpose**: Admin overview of visitors, revenue, and daily sanctuary occupancy.
- **Components**:
  1. KPI Metric Cards:
     - Total Visitors Today: `1,248 (+12% vs yesterday)`
     - Ticket Revenue: `IDR 42,650,000`
     - Pending Payment Slips: `5 require review`
     - Average Eco-Rating: `4.9 / 5.0`
  2. Capacity Utilization Bar Charts per Sanctuary.
  3. Recent Bookings Stream with quick action triggers.

---

### 4.11 Screen 11: Admin Payment Verification Queue (`Admin: Payment Verification`)
- **Route**: `/admin/payments`
- **Purpose**: Audit incoming customer transfer slips against reservation details, approve e-tickets or request resubmission.
- **Components**:
  1. Pending Queue Slider (Horizontal cards): Showing 5 pending slips (`BS-2026-0147`, `BS-2026-0155`, etc.).
  2. Side-by-Side Dual Audit Panels:
     - **Left Panel (Uploaded Payment Proof)**:
       - Mobile banking slip rendering (Bank Mandiri / BCA).
       - Transfer amount (`IDR 60,000.00`), Date & Time, Reference number, Sender name (`Bima Wicaksono`), Beneficiary account.
       - High-res image zoom link.
     - **Right Panel (Reservation Summary & Audit Checklist)**:
       - Visitor profile name: `Bima Wicaksono (Verified Resident)`.
       - Destination: `Banyumala Twin Waterfalls`.
       - Expected amount: `IDR 60,000` (`● Exact match`).
       - 3 Checked criteria:
         - [x] Transfer amount matches required total.
         - [x] Payment date & timestamp valid for booking window.
         - [x] Sender name matches registered visitor profile.
  3. Action Decision Bar:
     - Primary Button: `Approve Payment & Issue E-Ticket` (`#17452F` Forest Green).
     - Secondary Button: `Decline / Request Resubmission` (Neutral outline).

---

### 4.12 Screen 12: Admin Manage Destinations & Quota (`Admin: Tickets & Quota`)
- **Route**: `/admin/quota`
- **Purpose**: Adjust daily carrying capacity per sanctuary, set seasonal pricing, and close trails during heavy rains.
- **Components**:
  1. Daily Sanctuary Table: Sanctuary name, Daily max capacity, Booked tickets today, Availability status toggle (Open / Closed for Weather).
  2. Quick Quota Modifier Modal.

---

## 5. Implementation Guidelines for Vibe Coding (Kiro.ai / Claude Code / Cursor)

When prompting your code assistant with this document, use the following directives:
1. **Framework Stack**: Next.js 14 (App Router) or React + Tailwind CSS + Lucide Icons.
2. **Component Library Strategy**: Use pure Tailwind CSS utility classes adhering to the `#17452F`, `#1A2421`, `#FBF9F8`, and `#FFFFFF` token rules.
3. **Responsive Target**: Desktop first (1440px canvas baseline), responsive down to tablet (768px) and mobile (390px).
4. **State Management**:
   - Booking context with mock state for cart, date selection, payment proof upload simulation, and ticket generation.
   - Admin approval toggle switching booking state from `Menunggu Verifikasi` to `Dibayar`.
5. **No Visual Bloat**: Strictly avoid harsh gradients, loud red/yellow banners, or intrusive popups. Keep the atmosphere calm, serene, and grounded in Bali's natural heritage.
# DESIGN.md — Bali SCENIC Architecture & Design System Spec
> Comprehensive Design System, UI/UX Guidelines, Typography, Color Palette, Layout Hierarchy, and Multi-Screen Blueprint for **Bali SCENIC** (Ready for Vibe Coding on Kiro.ai / Claude Code / Cursor / Lovable).

---

## 1. Project Overview & Identity
- **Product Name**: Bali SCENIC
- **Domain**: Bali Nature Tourism Information & E-Ticket Booking Management System
- **Core Value Proposition**: A peaceful, mindful, and high-fidelity nature travel platform connecting mindful travelers with Bali's natural sanctuaries (waterfalls, rice terraces, lakes, and volcanic calderas) featuring transparent capacity tracking, e-ticketing simulation, and an admin audit workflow.
- **Tone & Aesthetic**: Minimalist luxury, serene nature editorial (inspired by Kinfolk and National Geographic), high clarity, structured whitespace, accessible contrast, and zero cluttered or aggressive commercial widgets.

---

## 2. Design Tokens & Visual Specs

### 2.1 Color Palette
Canonical color codes based on Project Perancangan UI/UX & Design Token audit:

| Token Name | Hex Code | Tailwind / CSS Var | Purpose / Usage |
| :--- | :--- | :--- | :--- |
| **Forest Green (Primary)** | `#17452F` | `--primary: #17452F` | Primary CTA buttons, brand badges, active tabs, header highlights |
| **Dark Forest Green** | `#123624` | `--primary-dark: #123624` | Hover states for buttons, admin sidebar background |
| **Deep Charcoal (Text)** | `#1A2421` | `--text-primary: #1A2421` | Headings, primary labels, main body copy (high contrast) |
| **Muted Sage / Text Secondary** | `#5A625C` | `--text-secondary: #5A625C` | Secondary captions, timestamps, descriptions, subtle borders |
| **Mint Tint / Light Container**| `#EBF2EE` | `--surface-mint: #EBF2EE` | Badge backgrounds, active pill selections, notification cards |
| **Warm Sand / Canvas Surface** | `#FBF9F8` | `--surface: #FBF9F8` | Main page background (soft warm off-white, no eye strain) |
| **Pure White** | `#FFFFFF` | `--surface-card: #FFFFFF` | Cards, modals, data tables, form containers, dropdowns |
| **Border Neutral** | `#E5E7EB` / `#E8ECE9` | `--border-subtle: #E8ECE9` | Card outlines, dividers, input borders |
| **Status Success** | `#10B981` / `#17452F` | `--status-success` | Paid status, verified badges, 100% automated match |
| **Status Warning / Pending** | `#D97706` / `#F59E0B` | `--status-pending` | Awaiting confirmation / awaiting payment verification |
| **Status Rejected** | `#DC2626` | `--status-rejected` | Rejected bookings / resubmission requests |

*Note: No loud yellow/amber fills or bright burgundy used in final client-side or admin cards — all neutral and forest greens.*

---

### 2.2 Typography System

* **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`
* **Display Font (Optional Editorial Titles)**: `Playfair Display, Georgia, serif` (or clean serif for hero headlines, with `Inter` for all UI/UX components)
* **Font Scale & Hierarchy Hierarchy**:

| Hierarchy Level | Font Size | Weight | Line Height | Usage Example |
| :--- | :--- | :--- | :--- | :--- |
| **Display / Hero H1** | `36px – 44px` | Bold (`700`) | `1.2` | "Find Your Quiet Place in Bali.", "Satu langkah menuju alam." |
| **Section H2** | `24px – 28px` | Bold / Semibold (`600-700`) | `1.3` | "Places Worth Longing For", "Payment Verification" |
| **Card / Modal H3** | `18px – 20px` | Semibold (`600`) | `1.4` | Destination names, receipt headers, panel titles |
| **Sub-item H4** | `15px – 16px` | Semibold (`600`) | `1.5` | Accordion questions, table column titles, form labels |
| **Body Copy** | `14px – 15px` | Regular (`400`) | `1.6` | Descriptions, FAQ answers, helper guidelines |
| **Small / Badges / Meta**| `11px – 12px` | Medium / Semibold (`500-600`)| `1.4` | Category pills (`AIR TERJUN`), booking codes (`BS-2026-0148`), dates |
| **Button Text** | `14px` | Medium / Semibold (`500-600`)| `1.0` | "Approve Payment", "Search", "Book Sanctuary Ticket" |

---

### 2.3 Spacing, Radius & Shadows
- **Base Grid**: 8px grid system (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`, `80px`).
- **Border Radius**:
  - Small pills / Tags: `rounded-full` or `9999px`
  - Input fields: `rounded-xl` (`10px – 12px`)
  - Content Cards / Summary Cards: `rounded-2xl` (`16px – 20px`)
  - Hero image containers: `rounded-3xl` (`24px`)
- **Shadows**:
  - `shadow-sm`: `0 1px 2px 0 rgb(0 0 0 / 0.04)` for subtle cards
  - `shadow-md`: `0 4px 12px -2px rgb(0 0 0 / 0.06)` for modals and floating nav
  - Avoid harsh, deep drop shadows.

---

## 3. Global Reusable Layout Archetypes

### Archetype A: Public / Customer Shell (`web_standard`)
1. **Header (Persistent Sticky Top Navbar)**:
   - **Left**: Brand wordmark `BALI SCENIC` (Clean serif/sans-serif logo with letter-spacing).
   - **Center**: Navigation Links: `Home`, `Destinations ▾`, `About`, `Informations`, `Contact`.
   - **Right**: User Auth Pill:
     - Guest state: Pill button `Sign In` (`rounded-full border border-[#17452F] text-[#17452F] px-5 py-2 font-medium`).
     - Logged-in state: Compact user badge `[Avatar NP] Nadia Putri ▾` (`rounded-full bg-white border border-[#E8ECE9] px-3 py-1.5 flex items-center gap-2`).
2. **Body**: Centered max-width container (`max-w-7xl mx-auto px-6 py-10`).
3. **Footer (Standard 3-Column Bali SCENIC Sanctuary Footer)**:
   - **Column 1**: Brand logo `BALI SCENIC`, mission statement, `Sustainable Travel Pledge`.
   - **Column 2**: `Explore & Manage` links (`Home`, `Destinations`, `About Us`, `Informations`, `My Bookings`, `Contact`).
   - **Column 3**: `Sanctuary Journal` newsletter input box (`rounded-xl`) + `Subscribe` button (`#17452F`) + social icon links.
   - **Bottom Legal Bar**: `© 2026 BALI SCENIC. All rights reserved.` | `Privacy Policy` · `Terms of Travel` · `Carbon Offsetting`.

### Archetype B: Admin Dashboard Shell (`web_dashboard`)
1. **Left Sidebar (`#123624` Dark Forest Green, w-64, h-screen fixed)**:
   - **Top Brand**: `BALI SCENIC ADMIN CONSOLE` + version tag `v2.4.0`.
   - **Navigation Menu List**:
     - `Dashboard` (Icon: layout-grid)
     - `Destinations` (Icon: map-pin)
     - `Tickets & Quota` (Icon: ticket)
     - `Bookings` (Icon: calendar-check)
     - `Payment Verification` (Icon: document-check + badge `5 Pending`)
     - `Reviews` (Icon: star + badge `5`)
     - `Payment Settings` (Icon: sliders)
   - **Bottom Admin Profile**: Admin avatar `[WS] Wayan Sudirta`, title `Head Conservation Steward`, and Logout icon.
2. **Top Utility Bar**: Search input (`Search booking reference, visitor name...`), `Live Sync: Connected` badge, `View Public Website ↗` external link, notification bell icon.
3. **Admin Main Content Area**: Scrollable canvas (`bg-[#FBF9F8] p-8`).

---

## 4. Complete Screen Specifications & Flows

### 4.1 Screen 1: Home Page (`Home — Bali SCENIC`)
- **Route**: `/`
- **Purpose**: Brand introduction, destination search, curated recommendations, and traveler education.
- **Key Sections**:
  1. **Hero Section**:
     - Background: Full-width cinematic landscape photography of Bali's mist-covered hills/calderas with subtle natural overlay.
     - Headline: *"Find Your Quiet Place in Bali."* (40px, bold).
     - Subtitle: *"Explore hidden lakes, misty forests, cascading waterfalls, and extraordinary landscapes beyond the ordinary."*
     - Search Bar Bar: Centered floating pill search box with destination input, category dropdown, and `Search` CTA button (`#17452F`).
  2. **Category Filter Bar**:
     - Filter pills: `Semua` (All), `Air Terjun` (Waterfalls), `Sawah` (Rice Terraces), `Danau` (Lakes), `Pegunungan` (Mountains).
  3. **Curated Sanctuaries Grid ("Places Worth Longing For")**:
     - 3-column destination cards:
       - Sekumpul Waterfall (Buleleng) — `IDR 25,000 / person`
       - Jatiluwih Rice Terraces (Tabanan) — `IDR 40,000 / person`
       - Danau Beratan / Tamblingan — `IDR 30,000 / person`
     - Each card: Image with category tag, title, region location, starting price, and arrow button.
  4. **Eco-Stewardship Banner**:
     - Forest green container highlighting: `100% Eco-Certified Entry`, `Empowering Local Banjars`, `Carrying Capacity Limits`.
  5. **Frequently Asked Questions (FAQ Accordion)**:
     - 3 clean accordion items (Ticket booking method, payment simulation safety, attire/etiquette).

---

### 4.2 Screen 2: Destinations Catalog (`Destinations — Bali SCENIC`)
- **Route**: `/destinations`
- **Purpose**: Search, filter, and browse all 6 certified sanctuaries.
- **Components**:
  1. Page Header: *"Discover Our Destinations"* with live location query bar.
  2. Region Filter: Sub-filters for `All Regions`, `Buleleng`, `Tabanan`, `Bangli`, `Nusa Penida`.
  3. Destination Grid (6 Items):
     - Air Terjun Sekumpul (Buleleng) — IDR 25,000
     - Sawah Jatiluwih (Tabanan) — IDR 40,000
     - Danau Beratan (Tabanan) — IDR 30,000
     - Gunung Batur (Bangli) — IDR 50,000
     - Kelingking Beach (Nusa Penida) — IDR 25,000
     - Penglipuran Traditional Village (Bangli) — IDR 25,000
  4. Pagination: Compact numbered buttons `[ < ] [ 1 ] [ 2 ] [ > ]`.

---

### 4.3 Screen 3: Destination Detail (`Destination Detail — Sekumpul Waterfall`)
- **Route**: `/destinations/sekumpul-waterfall`
- **Purpose**: Complete sanctuary guide, trail condition, carrying capacity status, and instant booking trigger.
- **Components**:
  1. Breadcrumbs: `Home > Destinations > Sekumpul Waterfall`.
  2. Hero Gallery: 1 large landscape showcase photo + 2 thumbnail views of jungle steps and misty pool.
  3. Sanctuary Overview & Story: Narrative copy on Northern Bali rainforest and sacred water sources.
  4. Practical Essentials Card:
     - Operating hours: `08:00 – 17:00 WITA`
     - Recommended visit duration: `2–3 hours`
     - Trail terrain level: `Stairs & natural dirt path (Moderate)`
  5. Carrying Capacity & Live Quota: Progress indicator showing `Remaining quota: 42 slots today`.
  6. Sticky Right Booking Action Card:
     - Ticket price: `IDR 25,000 / adult pass`
     - Primary Button: `Book Sanctuary Ticket →` (links to `/booking/sekumpul`).

---

### 4.4 Screen 4: Ticket Booking Flow (`Ticket Booking — Bali SCENIC`)
- **Route**: `/booking/:destinationId`
- **Purpose**: Step 1 of reservation — Date selection, visitor details, and quota validation.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan [Active] —— (2) Pembayaran —— (3) E-Tiket`.
  2. Notice Banner: *"Persetujuan dahulu, pembayaran kemudian. Ajukan pemesanan Anda terlebih dahulu."*
  3. Form Layout (2 Columns):
     - Left Column:
       - Destination auto-filled: `Air Terjun Sekumpul`.
       - Visit Date Picker with real-time quota status.
       - Visitor counter: Adults (`Rp25.000`), Children (`Rp15.000`) with increment/decrement steppers.
       - Lead Visitor Details: Full Name, Email Address, WhatsApp Number, Optional Notes.
     - Right Column (Order Summary Card):
       - Destination thumbnail + date.
       - Subtotal breakdown + Service fee (`Rp0` transparent pricing).
       - Grand total: `Rp65,000`.
       - Terms checkbox: *"Saya menyetujui ketentuan kunjungan dan memahami simulasi ini."*
       - Action Button: `Ajukan Pemesanan →` (Generates booking reference `BS-2026-0148`).

---

### 4.5 Screen 5: Payment & Proof Submission (`Payment — Bali SCENIC`)
- **Route**: `/booking/:bookingId/payment`
- **Purpose**: Step 2 of reservation — View bank transfer details, payment countdown, and upload payment slip.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran [Active] —— (3) E-Tiket`.
  2. Status Alert: `BS-2026-0148` · `Menunggu Pembayaran` (Deadline: 12 Nov 2026, 18:00 WITA).
  3. Bank Transfer Details Box:
     - Bank Name: `Bank Mandiri / BCA / QRIS`
     - Virtual Account / Account Number: `0000 0000 0148` with 1-click Copy button.
     - Account Holder: `Bali Scenic Sanctuary Sim`
     - Exact Amount: `Rp65,000`.
  4. Upload Proof Section:
     - Drag & drop upload area (`JPG, PNG, max 5MB`).
     - Button: `Pilih Berkas` (Choose File).
     - Informational card: *"Setelah bukti dikirim, status berubah menjadi Menunggu Verifikasi."*
  5. Action Button: `Kirim Bukti Pembayaran →`.

---

### 4.6 Screen 6: Booking Detail & Digital E-Ticket (`Booking Detail & E-Ticket`)
- **Route**: `/booking/:bookingId/ticket`
- **Purpose**: Step 3 of reservation — Verified ticket pass with QR code and timeline.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran —— (3) E-Tiket [Active]`.
  2. Booking Progress Timeline (Vertical checklist):
     - ✓ Pemesanan diajukan (10 Nov 2026, 14:30 WITA)
     - ✓ Pemesanan disetujui (11 Nov 2026, 09:00 WITA)
     - ✓ Bukti pembayaran dikirim (12 Nov 2026, 08:45 WITA)
     - ✓ Pembayaran diverifikasi (12 Nov 2026, 10:20 WITA)
     - ⏱ Kunjungan Anda (18 Nov 2026, 08:00–17:00 WITA)
  3. Digital E-Ticket Pass Card (Boarding Pass Style):
     - Brand header: `BALI SCENIC · TIKET MASUK RESMI`
     - Destination: `Air Terjun Sekumpul` (Buleleng, Bali)
     - Badge: `● Dibayar / Verified`
     - Visitor Name: `Nadia Putri` | Visitors: `3 Tiket (2 Dewasa, 1 Anak)`
     - Scheduled Visit Date: `18 November 2026`
     - Large Scannable QR Code simulation with security watermark.
     - Action CTA: `Unduh E-Tiket (PDF) 📥` + Save to Apple/Google Wallet option.

---

### 4.7 Screen 7: My Bookings (`My Bookings — Bali SCENIC`)
- **Route**: `/account/bookings`
- **Purpose**: Customer booking dashboard with filter tabs and status states.
- **Components**:
  1. Header: *"Perjalanan Anda, tertata."*
  2. Notification Banner: Alert indicating latest e-ticket is ready for download.
  3. Status Filter Tabs: `Semua (6)`, `Aktif (4)`, `Selesai (1)`, `Ditolak (1)`.
  4. Search Bar: Search by booking reference code or sanctuary name.
  5. Bookings List / Table:
     - Item row: Code (`BS-2026-0148`), Sanctuary name, Visit date, Total amount, Status pill (`Dibayar`, `Menunggu Konfirmasi`, `Menunggu Pembayaran`, `Menunggu Verifikasi`, `Ditolak`, `Selesai`), Action link (`Lihat e-tiket →` / `Bayar sekarang →` / `Lihat detail →`).

---

### 4.8 Screen 8: Traveler Reviews (`Traveler Reviews — Bali SCENIC`)
- **Route**: `/reviews`
- **Purpose**: Verified visitor testimonials, aggregate star rating breakdown, and review submission modal.
- **Components**:
  1. Header: Community ratings (4.9 / 5.0 based on 420+ verified sanctuary visitors).
  2. Rating Distribution Bars: 5-star to 1-star visual breakdown.
  3. Review Cards:
     - Reviewer avatar, name, verified visit tag (`Visited Sekumpul Waterfall on Oct 2026`), star rating, review text, and helpful button.
  4. Modal trigger button: `Tulis Ulasan (Write a Review)`.

---

### 4.9 Screen 9: Customer Auth (`Sign In & Register — Bali SCENIC`)
- **Route**: `/login` & `/register`
- **Purpose**: Unified 50:50 authentication portal.
- **Layout**:
  - **Left Column**: Full-height scenic photograph of Balinese rice terraces in morning mist + quote *"Bali always holds a story for you. Begin with one mindful step."*
  - **Right Column**: Clean form box with tabs `Masuk (Login)` and `Daftar (Register)`.
    - Fields: Email address, Password with toggle eye icon, Remember me checkbox, `Sign In →` CTA.
    - Quick test credentials banner for mock evaluation.

---

### 4.10 Screen 10: Admin Dashboard & Recap (`Admin: Dashboard & Recap`)
- **Route**: `/admin`
- **Purpose**: Admin overview of visitors, revenue, and daily sanctuary occupancy.
- **Components**:
  1. KPI Metric Cards:
     - Total Visitors Today: `1,248 (+12% vs yesterday)`
     - Ticket Revenue: `IDR 42,650,000`
     - Pending Payment Slips: `5 require review`
     - Average Eco-Rating: `4.9 / 5.0`
  2. Capacity Utilization Bar Charts per Sanctuary.
  3. Recent Bookings Stream with quick action triggers.

---

### 4.11 Screen 11: Admin Payment Verification Queue (`Admin: Payment Verification`)
- **Route**: `/admin/payments`
- **Purpose**: Audit incoming customer transfer slips against reservation details, approve e-tickets or request resubmission.
- **Components**:
  1. Pending Queue Slider (Horizontal cards): Showing 5 pending slips (`BS-2026-0147`, `BS-2026-0155`, etc.).
  2. Side-by-Side Dual Audit Panels:
     - **Left Panel (Uploaded Payment Proof)**:
       - Mobile banking slip rendering (Bank Mandiri / BCA).
       - Transfer amount (`IDR 60,000.00`), Date & Time, Reference number, Sender name (`Bima Wicaksono`), Beneficiary account.
       - High-res image zoom link.
     - **Right Panel (Reservation Summary & Audit Checklist)**:
       - Visitor profile name: `Bima Wicaksono (Verified Resident)`.
       - Destination: `Banyumala Twin Waterfalls`.
       - Expected amount: `IDR 60,000` (`● Exact match`).
       - 3 Checked criteria:
         - [x] Transfer amount matches required total.
         - [x] Payment date & timestamp valid for booking window.
         - [x] Sender name matches registered visitor profile.
  3. Action Decision Bar:
     - Primary Button: `Approve Payment & Issue E-Ticket` (`#17452F` Forest Green).
     - Secondary Button: `Decline / Request Resubmission` (Neutral outline).

---

### 4.12 Screen 12: Admin Manage Destinations & Quota (`Admin: Tickets & Quota`)
- **Route**: `/admin/quota`
- **Purpose**: Adjust daily carrying capacity per sanctuary, set seasonal pricing, and close trails during heavy rains.
- **Components**:
  1. Daily Sanctuary Table: Sanctuary name, Daily max capacity, Booked tickets today, Availability status toggle (Open / Closed for Weather).
  2. Quick Quota Modifier Modal.

---

## 5. Implementation Guidelines for Vibe Coding (Kiro.ai / Claude Code / Cursor)

When prompting your code assistant with this document, use the following directives:
1. **Framework Stack**: Next.js 14 (App Router) or React + Tailwind CSS + Lucide Icons.
2. **Component Library Strategy**: Use pure Tailwind CSS utility classes adhering to the `#17452F`, `#1A2421`, `#FBF9F8`, and `#FFFFFF` token rules.
3. **Responsive Target**: Desktop first (1440px canvas baseline), responsive down to tablet (768px) and mobile (390px).
4. **State Management**:
   - Booking context with mock state for cart, date selection, payment proof upload simulation, and ticket generation.
   - Admin approval toggle switching booking state from `Menunggu Verifikasi` to `Dibayar`.
5. **No Visual Bloat**: Strictly avoid harsh gradients, loud red/yellow banners, or intrusive popups. Keep the atmosphere calm, serene, and grounded in Bali's natural heritage.
# DESIGN.md — Bali SCENIC Architecture & Design System Spec
> Comprehensive Design System, UI/UX Guidelines, Typography, Color Palette, Layout Hierarchy, and Multi-Screen Blueprint for **Bali SCENIC** (Ready for Vibe Coding on Kiro.ai / Claude Code / Cursor / Lovable).

---

## 1. Project Overview & Identity
- **Product Name**: Bali SCENIC
- **Domain**: Bali Nature Tourism Information & E-Ticket Booking Management System
- **Core Value Proposition**: A peaceful, mindful, and high-fidelity nature travel platform connecting mindful travelers with Bali's natural sanctuaries (waterfalls, rice terraces, lakes, and volcanic calderas) featuring transparent capacity tracking, e-ticketing simulation, and an admin audit workflow.
- **Tone & Aesthetic**: Minimalist luxury, serene nature editorial (inspired by Kinfolk and National Geographic), high clarity, structured whitespace, accessible contrast, and zero cluttered or aggressive commercial widgets.

---

## 2. Design Tokens & Visual Specs

### 2.1 Color Palette
Canonical color codes based on Project Perancangan UI/UX & Design Token audit:

| Token Name | Hex Code | Tailwind / CSS Var | Purpose / Usage |
| :--- | :--- | :--- | :--- |
| **Forest Green (Primary)** | `#17452F` | `--primary: #17452F` | Primary CTA buttons, brand badges, active tabs, header highlights |
| **Dark Forest Green** | `#123624` | `--primary-dark: #123624` | Hover states for buttons, admin sidebar background |
| **Deep Charcoal (Text)** | `#1A2421` | `--text-primary: #1A2421` | Headings, primary labels, main body copy (high contrast) |
| **Muted Sage / Text Secondary** | `#5A625C` | `--text-secondary: #5A625C` | Secondary captions, timestamps, descriptions, subtle borders |
| **Mint Tint / Light Container**| `#EBF2EE` | `--surface-mint: #EBF2EE` | Badge backgrounds, active pill selections, notification cards |
| **Warm Sand / Canvas Surface** | `#FBF9F8` | `--surface: #FBF9F8` | Main page background (soft warm off-white, no eye strain) |
| **Pure White** | `#FFFFFF` | `--surface-card: #FFFFFF` | Cards, modals, data tables, form containers, dropdowns |
| **Border Neutral** | `#E5E7EB` / `#E8ECE9` | `--border-subtle: #E8ECE9` | Card outlines, dividers, input borders |
| **Status Success** | `#10B981` / `#17452F` | `--status-success` | Paid status, verified badges, 100% automated match |
| **Status Warning / Pending** | `#D97706` / `#F59E0B` | `--status-pending` | Awaiting confirmation / awaiting payment verification |
| **Status Rejected** | `#DC2626` | `--status-rejected` | Rejected bookings / resubmission requests |

*Note: No loud yellow/amber fills or bright burgundy used in final client-side or admin cards — all neutral and forest greens.*

---

### 2.2 Typography System

* **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`
* **Display Font (Optional Editorial Titles)**: `Playfair Display, Georgia, serif` (or clean serif for hero headlines, with `Inter` for all UI/UX components)
* **Font Scale & Hierarchy Hierarchy**:

| Hierarchy Level | Font Size | Weight | Line Height | Usage Example |
| :--- | :--- | :--- | :--- | :--- |
| **Display / Hero H1** | `36px – 44px` | Bold (`700`) | `1.2` | "Find Your Quiet Place in Bali.", "Satu langkah menuju alam." |
| **Section H2** | `24px – 28px` | Bold / Semibold (`600-700`) | `1.3` | "Places Worth Longing For", "Payment Verification" |
| **Card / Modal H3** | `18px – 20px` | Semibold (`600`) | `1.4` | Destination names, receipt headers, panel titles |
| **Sub-item H4** | `15px – 16px` | Semibold (`600`) | `1.5` | Accordion questions, table column titles, form labels |
| **Body Copy** | `14px – 15px` | Regular (`400`) | `1.6` | Descriptions, FAQ answers, helper guidelines |
| **Small / Badges / Meta**| `11px – 12px` | Medium / Semibold (`500-600`)| `1.4` | Category pills (`AIR TERJUN`), booking codes (`BS-2026-0148`), dates |
| **Button Text** | `14px` | Medium / Semibold (`500-600`)| `1.0` | "Approve Payment", "Search", "Book Sanctuary Ticket" |

---

### 2.3 Spacing, Radius & Shadows
- **Base Grid**: 8px grid system (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`, `80px`).
- **Border Radius**:
  - Small pills / Tags: `rounded-full` or `9999px`
  - Input fields: `rounded-xl` (`10px – 12px`)
  - Content Cards / Summary Cards: `rounded-2xl` (`16px – 20px`)
  - Hero image containers: `rounded-3xl` (`24px`)
- **Shadows**:
  - `shadow-sm`: `0 1px 2px 0 rgb(0 0 0 / 0.04)` for subtle cards
  - `shadow-md`: `0 4px 12px -2px rgb(0 0 0 / 0.06)` for modals and floating nav
  - Avoid harsh, deep drop shadows.

---

## 3. Global Reusable Layout Archetypes

### Archetype A: Public / Customer Shell (`web_standard`)
1. **Header (Persistent Sticky Top Navbar)**:
   - **Left**: Brand wordmark `BALI SCENIC` (Clean serif/sans-serif logo with letter-spacing).
   - **Center**: Navigation Links: `Home`, `Destinations ▾`, `About`, `Informations`, `Contact`.
   - **Right**: User Auth Pill:
     - Guest state: Pill button `Sign In` (`rounded-full border border-[#17452F] text-[#17452F] px-5 py-2 font-medium`).
     - Logged-in state: Compact user badge `[Avatar NP] Nadia Putri ▾` (`rounded-full bg-white border border-[#E8ECE9] px-3 py-1.5 flex items-center gap-2`).
2. **Body**: Centered max-width container (`max-w-7xl mx-auto px-6 py-10`).
3. **Footer (Standard 3-Column Bali SCENIC Sanctuary Footer)**:
   - **Column 1**: Brand logo `BALI SCENIC`, mission statement, `Sustainable Travel Pledge`.
   - **Column 2**: `Explore & Manage` links (`Home`, `Destinations`, `About Us`, `Informations`, `My Bookings`, `Contact`).
   - **Column 3**: `Sanctuary Journal` newsletter input box (`rounded-xl`) + `Subscribe` button (`#17452F`) + social icon links.
   - **Bottom Legal Bar**: `© 2026 BALI SCENIC. All rights reserved.` | `Privacy Policy` · `Terms of Travel` · `Carbon Offsetting`.

### Archetype B: Admin Dashboard Shell (`web_dashboard`)
1. **Left Sidebar (`#123624` Dark Forest Green, w-64, h-screen fixed)**:
   - **Top Brand**: `BALI SCENIC ADMIN CONSOLE` + version tag `v2.4.0`.
   - **Navigation Menu List**:
     - `Dashboard` (Icon: layout-grid)
     - `Destinations` (Icon: map-pin)
     - `Tickets & Quota` (Icon: ticket)
     - `Bookings` (Icon: calendar-check)
     - `Payment Verification` (Icon: document-check + badge `5 Pending`)
     - `Reviews` (Icon: star + badge `5`)
     - `Payment Settings` (Icon: sliders)
   - **Bottom Admin Profile**: Admin avatar `[WS] Wayan Sudirta`, title `Head Conservation Steward`, and Logout icon.
2. **Top Utility Bar**: Search input (`Search booking reference, visitor name...`), `Live Sync: Connected` badge, `View Public Website ↗` external link, notification bell icon.
3. **Admin Main Content Area**: Scrollable canvas (`bg-[#FBF9F8] p-8`).

---

## 4. Complete Screen Specifications & Flows

### 4.1 Screen 1: Home Page (`Home — Bali SCENIC`)
- **Route**: `/`
- **Purpose**: Brand introduction, destination search, curated recommendations, and traveler education.
- **Key Sections**:
  1. **Hero Section**:
     - Background: Full-width cinematic landscape photography of Bali's mist-covered hills/calderas with subtle natural overlay.
     - Headline: *"Find Your Quiet Place in Bali."* (40px, bold).
     - Subtitle: *"Explore hidden lakes, misty forests, cascading waterfalls, and extraordinary landscapes beyond the ordinary."*
     - Search Bar Bar: Centered floating pill search box with destination input, category dropdown, and `Search` CTA button (`#17452F`).
  2. **Category Filter Bar**:
     - Filter pills: `Semua` (All), `Air Terjun` (Waterfalls), `Sawah` (Rice Terraces), `Danau` (Lakes), `Pegunungan` (Mountains).
  3. **Curated Sanctuaries Grid ("Places Worth Longing For")**:
     - 3-column destination cards:
       - Sekumpul Waterfall (Buleleng) — `IDR 25,000 / person`
       - Jatiluwih Rice Terraces (Tabanan) — `IDR 40,000 / person`
       - Danau Beratan / Tamblingan — `IDR 30,000 / person`
     - Each card: Image with category tag, title, region location, starting price, and arrow button.
  4. **Eco-Stewardship Banner**:
     - Forest green container highlighting: `100% Eco-Certified Entry`, `Empowering Local Banjars`, `Carrying Capacity Limits`.
  5. **Frequently Asked Questions (FAQ Accordion)**:
     - 3 clean accordion items (Ticket booking method, payment simulation safety, attire/etiquette).

---

### 4.2 Screen 2: Destinations Catalog (`Destinations — Bali SCENIC`)
- **Route**: `/destinations`
- **Purpose**: Search, filter, and browse all 6 certified sanctuaries.
- **Components**:
  1. Page Header: *"Discover Our Destinations"* with live location query bar.
  2. Region Filter: Sub-filters for `All Regions`, `Buleleng`, `Tabanan`, `Bangli`, `Nusa Penida`.
  3. Destination Grid (6 Items):
     - Air Terjun Sekumpul (Buleleng) — IDR 25,000
     - Sawah Jatiluwih (Tabanan) — IDR 40,000
     - Danau Beratan (Tabanan) — IDR 30,000
     - Gunung Batur (Bangli) — IDR 50,000
     - Kelingking Beach (Nusa Penida) — IDR 25,000
     - Penglipuran Traditional Village (Bangli) — IDR 25,000
  4. Pagination: Compact numbered buttons `[ < ] [ 1 ] [ 2 ] [ > ]`.

---

### 4.3 Screen 3: Destination Detail (`Destination Detail — Sekumpul Waterfall`)
- **Route**: `/destinations/sekumpul-waterfall`
- **Purpose**: Complete sanctuary guide, trail condition, carrying capacity status, and instant booking trigger.
- **Components**:
  1. Breadcrumbs: `Home > Destinations > Sekumpul Waterfall`.
  2. Hero Gallery: 1 large landscape showcase photo + 2 thumbnail views of jungle steps and misty pool.
  3. Sanctuary Overview & Story: Narrative copy on Northern Bali rainforest and sacred water sources.
  4. Practical Essentials Card:
     - Operating hours: `08:00 – 17:00 WITA`
     - Recommended visit duration: `2–3 hours`
     - Trail terrain level: `Stairs & natural dirt path (Moderate)`
  5. Carrying Capacity & Live Quota: Progress indicator showing `Remaining quota: 42 slots today`.
  6. Sticky Right Booking Action Card:
     - Ticket price: `IDR 25,000 / adult pass`
     - Primary Button: `Book Sanctuary Ticket →` (links to `/booking/sekumpul`).

---

### 4.4 Screen 4: Ticket Booking Flow (`Ticket Booking — Bali SCENIC`)
- **Route**: `/booking/:destinationId`
- **Purpose**: Step 1 of reservation — Date selection, visitor details, and quota validation.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan [Active] —— (2) Pembayaran —— (3) E-Tiket`.
  2. Notice Banner: *"Persetujuan dahulu, pembayaran kemudian. Ajukan pemesanan Anda terlebih dahulu."*
  3. Form Layout (2 Columns):
     - Left Column:
       - Destination auto-filled: `Air Terjun Sekumpul`.
       - Visit Date Picker with real-time quota status.
       - Visitor counter: Adults (`Rp25.000`), Children (`Rp15.000`) with increment/decrement steppers.
       - Lead Visitor Details: Full Name, Email Address, WhatsApp Number, Optional Notes.
     - Right Column (Order Summary Card):
       - Destination thumbnail + date.
       - Subtotal breakdown + Service fee (`Rp0` transparent pricing).
       - Grand total: `Rp65,000`.
       - Terms checkbox: *"Saya menyetujui ketentuan kunjungan dan memahami simulasi ini."*
       - Action Button: `Ajukan Pemesanan →` (Generates booking reference `BS-2026-0148`).

---

### 4.5 Screen 5: Payment & Proof Submission (`Payment — Bali SCENIC`)
- **Route**: `/booking/:bookingId/payment`
- **Purpose**: Step 2 of reservation — View bank transfer details, payment countdown, and upload payment slip.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran [Active] —— (3) E-Tiket`.
  2. Status Alert: `BS-2026-0148` · `Menunggu Pembayaran` (Deadline: 12 Nov 2026, 18:00 WITA).
  3. Bank Transfer Details Box:
     - Bank Name: `Bank Mandiri / BCA / QRIS`
     - Virtual Account / Account Number: `0000 0000 0148` with 1-click Copy button.
     - Account Holder: `Bali Scenic Sanctuary Sim`
     - Exact Amount: `Rp65,000`.
  4. Upload Proof Section:
     - Drag & drop upload area (`JPG, PNG, max 5MB`).
     - Button: `Pilih Berkas` (Choose File).
     - Informational card: *"Setelah bukti dikirim, status berubah menjadi Menunggu Verifikasi."*
  5. Action Button: `Kirim Bukti Pembayaran →`.

---

### 4.6 Screen 6: Booking Detail & Digital E-Ticket (`Booking Detail & E-Ticket`)
- **Route**: `/booking/:bookingId/ticket`
- **Purpose**: Step 3 of reservation — Verified ticket pass with QR code and timeline.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran —— (3) E-Tiket [Active]`.
  2. Booking Progress Timeline (Vertical checklist):
     - ✓ Pemesanan diajukan (10 Nov 2026, 14:30 WITA)
     - ✓ Pemesanan disetujui (11 Nov 2026, 09:00 WITA)
     - ✓ Bukti pembayaran dikirim (12 Nov 2026, 08:45 WITA)
     - ✓ Pembayaran diverifikasi (12 Nov 2026, 10:20 WITA)
     - ⏱ Kunjungan Anda (18 Nov 2026, 08:00–17:00 WITA)
  3. Digital E-Ticket Pass Card (Boarding Pass Style):
     - Brand header: `BALI SCENIC · TIKET MASUK RESMI`
     - Destination: `Air Terjun Sekumpul` (Buleleng, Bali)
     - Badge: `● Dibayar / Verified`
     - Visitor Name: `Nadia Putri` | Visitors: `3 Tiket (2 Dewasa, 1 Anak)`
     - Scheduled Visit Date: `18 November 2026`
     - Large Scannable QR Code simulation with security watermark.
     - Action CTA: `Unduh E-Tiket (PDF) 📥` + Save to Apple/Google Wallet option.

---

### 4.7 Screen 7: My Bookings (`My Bookings — Bali SCENIC`)
- **Route**: `/account/bookings`
- **Purpose**: Customer booking dashboard with filter tabs and status states.
- **Components**:
  1. Header: *"Perjalanan Anda, tertata."*
  2. Notification Banner: Alert indicating latest e-ticket is ready for download.
  3. Status Filter Tabs: `Semua (6)`, `Aktif (4)`, `Selesai (1)`, `Ditolak (1)`.
  4. Search Bar: Search by booking reference code or sanctuary name.
  5. Bookings List / Table:
     - Item row: Code (`BS-2026-0148`), Sanctuary name, Visit date, Total amount, Status pill (`Dibayar`, `Menunggu Konfirmasi`, `Menunggu Pembayaran`, `Menunggu Verifikasi`, `Ditolak`, `Selesai`), Action link (`Lihat e-tiket →` / `Bayar sekarang →` / `Lihat detail →`).

---

### 4.8 Screen 8: Traveler Reviews (`Traveler Reviews — Bali SCENIC`)
- **Route**: `/reviews`
- **Purpose**: Verified visitor testimonials, aggregate star rating breakdown, and review submission modal.
- **Components**:
  1. Header: Community ratings (4.9 / 5.0 based on 420+ verified sanctuary visitors).
  2. Rating Distribution Bars: 5-star to 1-star visual breakdown.
  3. Review Cards:
     - Reviewer avatar, name, verified visit tag (`Visited Sekumpul Waterfall on Oct 2026`), star rating, review text, and helpful button.
  4. Modal trigger button: `Tulis Ulasan (Write a Review)`.

---

### 4.9 Screen 9: Customer Auth (`Sign In & Register — Bali SCENIC`)
- **Route**: `/login` & `/register`
- **Purpose**: Unified 50:50 authentication portal.
- **Layout**:
  - **Left Column**: Full-height scenic photograph of Balinese rice terraces in morning mist + quote *"Bali always holds a story for you. Begin with one mindful step."*
  - **Right Column**: Clean form box with tabs `Masuk (Login)` and `Daftar (Register)`.
    - Fields: Email address, Password with toggle eye icon, Remember me checkbox, `Sign In →` CTA.
    - Quick test credentials banner for mock evaluation.

---

### 4.10 Screen 10: Admin Dashboard & Recap (`Admin: Dashboard & Recap`)
- **Route**: `/admin`
- **Purpose**: Admin overview of visitors, revenue, and daily sanctuary occupancy.
- **Components**:
  1. KPI Metric Cards:
     - Total Visitors Today: `1,248 (+12% vs yesterday)`
     - Ticket Revenue: `IDR 42,650,000`
     - Pending Payment Slips: `5 require review`
     - Average Eco-Rating: `4.9 / 5.0`
  2. Capacity Utilization Bar Charts per Sanctuary.
  3. Recent Bookings Stream with quick action triggers.

---

### 4.11 Screen 11: Admin Payment Verification Queue (`Admin: Payment Verification`)
- **Route**: `/admin/payments`
- **Purpose**: Audit incoming customer transfer slips against reservation details, approve e-tickets or request resubmission.
- **Components**:
  1. Pending Queue Slider (Horizontal cards): Showing 5 pending slips (`BS-2026-0147`, `BS-2026-0155`, etc.).
  2. Side-by-Side Dual Audit Panels:
     - **Left Panel (Uploaded Payment Proof)**:
       - Mobile banking slip rendering (Bank Mandiri / BCA).
       - Transfer amount (`IDR 60,000.00`), Date & Time, Reference number, Sender name (`Bima Wicaksono`), Beneficiary account.
       - High-res image zoom link.
     - **Right Panel (Reservation Summary & Audit Checklist)**:
       - Visitor profile name: `Bima Wicaksono (Verified Resident)`.
       - Destination: `Banyumala Twin Waterfalls`.
       - Expected amount: `IDR 60,000` (`● Exact match`).
       - 3 Checked criteria:
         - [x] Transfer amount matches required total.
         - [x] Payment date & timestamp valid for booking window.
         - [x] Sender name matches registered visitor profile.
  3. Action Decision Bar:
     - Primary Button: `Approve Payment & Issue E-Ticket` (`#17452F` Forest Green).
     - Secondary Button: `Decline / Request Resubmission` (Neutral outline).

---

### 4.12 Screen 12: Admin Manage Destinations & Quota (`Admin: Tickets & Quota`)
- **Route**: `/admin/quota`
- **Purpose**: Adjust daily carrying capacity per sanctuary, set seasonal pricing, and close trails during heavy rains.
- **Components**:
  1. Daily Sanctuary Table: Sanctuary name, Daily max capacity, Booked tickets today, Availability status toggle (Open / Closed for Weather).
  2. Quick Quota Modifier Modal.

---

## 5. Implementation Guidelines for Vibe Coding (Kiro.ai / Claude Code / Cursor)

When prompting your code assistant with this document, use the following directives:
1. **Framework Stack**: Next.js 14 (App Router) or React + Tailwind CSS + Lucide Icons.
2. **Component Library Strategy**: Use pure Tailwind CSS utility classes adhering to the `#17452F`, `#1A2421`, `#FBF9F8`, and `#FFFFFF` token rules.
3. **Responsive Target**: Desktop first (1440px canvas baseline), responsive down to tablet (768px) and mobile (390px).
4. **State Management**:
   - Booking context with mock state for cart, date selection, payment proof upload simulation, and ticket generation.
   - Admin approval toggle switching booking state from `Menunggu Verifikasi` to `Dibayar`.
5. **No Visual Bloat**: Strictly avoid harsh gradients, loud red/yellow banners, or intrusive popups. Keep the atmosphere calm, serene, and grounded in Bali's natural heritage.
# DESIGN.md — Bali SCENIC Architecture & Design System Spec
> Comprehensive Design System, UI/UX Guidelines, Typography, Color Palette, Layout Hierarchy, and Multi-Screen Blueprint for **Bali SCENIC** (Ready for Vibe Coding on Kiro.ai / Claude Code / Cursor / Lovable).

---

## 1. Project Overview & Identity
- **Product Name**: Bali SCENIC
- **Domain**: Bali Nature Tourism Information & E-Ticket Booking Management System
- **Core Value Proposition**: A peaceful, mindful, and high-fidelity nature travel platform connecting mindful travelers with Bali's natural sanctuaries (waterfalls, rice terraces, lakes, and volcanic calderas) featuring transparent capacity tracking, e-ticketing simulation, and an admin audit workflow.
- **Tone & Aesthetic**: Minimalist luxury, serene nature editorial (inspired by Kinfolk and National Geographic), high clarity, structured whitespace, accessible contrast, and zero cluttered or aggressive commercial widgets.

---

## 2. Design Tokens & Visual Specs

### 2.1 Color Palette
Canonical color codes based on Project Perancangan UI/UX & Design Token audit:

| Token Name | Hex Code | Tailwind / CSS Var | Purpose / Usage |
| :--- | :--- | :--- | :--- |
| **Forest Green (Primary)** | `#17452F` | `--primary: #17452F` | Primary CTA buttons, brand badges, active tabs, header highlights |
| **Dark Forest Green** | `#123624` | `--primary-dark: #123624` | Hover states for buttons, admin sidebar background |
| **Deep Charcoal (Text)** | `#1A2421` | `--text-primary: #1A2421` | Headings, primary labels, main body copy (high contrast) |
| **Muted Sage / Text Secondary** | `#5A625C` | `--text-secondary: #5A625C` | Secondary captions, timestamps, descriptions, subtle borders |
| **Mint Tint / Light Container**| `#EBF2EE` | `--surface-mint: #EBF2EE` | Badge backgrounds, active pill selections, notification cards |
| **Warm Sand / Canvas Surface** | `#FBF9F8` | `--surface: #FBF9F8` | Main page background (soft warm off-white, no eye strain) |
| **Pure White** | `#FFFFFF` | `--surface-card: #FFFFFF` | Cards, modals, data tables, form containers, dropdowns |
| **Border Neutral** | `#E5E7EB` / `#E8ECE9` | `--border-subtle: #E8ECE9` | Card outlines, dividers, input borders |
| **Status Success** | `#10B981` / `#17452F` | `--status-success` | Paid status, verified badges, 100% automated match |
| **Status Warning / Pending** | `#D97706` / `#F59E0B` | `--status-pending` | Awaiting confirmation / awaiting payment verification |
| **Status Rejected** | `#DC2626` | `--status-rejected` | Rejected bookings / resubmission requests |

*Note: No loud yellow/amber fills or bright burgundy used in final client-side or admin cards — all neutral and forest greens.*

---

### 2.2 Typography System

* **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`
* **Display Font (Optional Editorial Titles)**: `Playfair Display, Georgia, serif` (or clean serif for hero headlines, with `Inter` for all UI/UX components)
* **Font Scale & Hierarchy Hierarchy**:

| Hierarchy Level | Font Size | Weight | Line Height | Usage Example |
| :--- | :--- | :--- | :--- | :--- |
| **Display / Hero H1** | `36px – 44px` | Bold (`700`) | `1.2` | "Find Your Quiet Place in Bali.", "Satu langkah menuju alam." |
| **Section H2** | `24px – 28px` | Bold / Semibold (`600-700`) | `1.3` | "Places Worth Longing For", "Payment Verification" |
| **Card / Modal H3** | `18px – 20px` | Semibold (`600`) | `1.4` | Destination names, receipt headers, panel titles |
| **Sub-item H4** | `15px – 16px` | Semibold (`600`) | `1.5` | Accordion questions, table column titles, form labels |
| **Body Copy** | `14px – 15px` | Regular (`400`) | `1.6` | Descriptions, FAQ answers, helper guidelines |
| **Small / Badges / Meta**| `11px – 12px` | Medium / Semibold (`500-600`)| `1.4` | Category pills (`AIR TERJUN`), booking codes (`BS-2026-0148`), dates |
| **Button Text** | `14px` | Medium / Semibold (`500-600`)| `1.0` | "Approve Payment", "Search", "Book Sanctuary Ticket" |

---

### 2.3 Spacing, Radius & Shadows
- **Base Grid**: 8px grid system (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`, `80px`).
- **Border Radius**:
  - Small pills / Tags: `rounded-full` or `9999px`
  - Input fields: `rounded-xl` (`10px – 12px`)
  - Content Cards / Summary Cards: `rounded-2xl` (`16px – 20px`)
  - Hero image containers: `rounded-3xl` (`24px`)
- **Shadows**:
  - `shadow-sm`: `0 1px 2px 0 rgb(0 0 0 / 0.04)` for subtle cards
  - `shadow-md`: `0 4px 12px -2px rgb(0 0 0 / 0.06)` for modals and floating nav
  - Avoid harsh, deep drop shadows.

---

## 3. Global Reusable Layout Archetypes

### Archetype A: Public / Customer Shell (`web_standard`)
1. **Header (Persistent Sticky Top Navbar)**:
   - **Left**: Brand wordmark `BALI SCENIC` (Clean serif/sans-serif logo with letter-spacing).
   - **Center**: Navigation Links: `Home`, `Destinations ▾`, `About`, `Informations`, `Contact`.
   - **Right**: User Auth Pill:
     - Guest state: Pill button `Sign In` (`rounded-full border border-[#17452F] text-[#17452F] px-5 py-2 font-medium`).
     - Logged-in state: Compact user badge `[Avatar NP] Nadia Putri ▾` (`rounded-full bg-white border border-[#E8ECE9] px-3 py-1.5 flex items-center gap-2`).
2. **Body**: Centered max-width container (`max-w-7xl mx-auto px-6 py-10`).
3. **Footer (Standard 3-Column Bali SCENIC Sanctuary Footer)**:
   - **Column 1**: Brand logo `BALI SCENIC`, mission statement, `Sustainable Travel Pledge`.
   - **Column 2**: `Explore & Manage` links (`Home`, `Destinations`, `About Us`, `Informations`, `My Bookings`, `Contact`).
   - **Column 3**: `Sanctuary Journal` newsletter input box (`rounded-xl`) + `Subscribe` button (`#17452F`) + social icon links.
   - **Bottom Legal Bar**: `© 2026 BALI SCENIC. All rights reserved.` | `Privacy Policy` · `Terms of Travel` · `Carbon Offsetting`.

### Archetype B: Admin Dashboard Shell (`web_dashboard`)
1. **Left Sidebar (`#123624` Dark Forest Green, w-64, h-screen fixed)**:
   - **Top Brand**: `BALI SCENIC ADMIN CONSOLE` + version tag `v2.4.0`.
   - **Navigation Menu List**:
     - `Dashboard` (Icon: layout-grid)
     - `Destinations` (Icon: map-pin)
     - `Tickets & Quota` (Icon: ticket)
     - `Bookings` (Icon: calendar-check)
     - `Payment Verification` (Icon: document-check + badge `5 Pending`)
     - `Reviews` (Icon: star + badge `5`)
     - `Payment Settings` (Icon: sliders)
   - **Bottom Admin Profile**: Admin avatar `[WS] Wayan Sudirta`, title `Head Conservation Steward`, and Logout icon.
2. **Top Utility Bar**: Search input (`Search booking reference, visitor name...`), `Live Sync: Connected` badge, `View Public Website ↗` external link, notification bell icon.
3. **Admin Main Content Area**: Scrollable canvas (`bg-[#FBF9F8] p-8`).

---

## 4. Complete Screen Specifications & Flows

### 4.1 Screen 1: Home Page (`Home — Bali SCENIC`)
- **Route**: `/`
- **Purpose**: Brand introduction, destination search, curated recommendations, and traveler education.
- **Key Sections**:
  1. **Hero Section**:
     - Background: Full-width cinematic landscape photography of Bali's mist-covered hills/calderas with subtle natural overlay.
     - Headline: *"Find Your Quiet Place in Bali."* (40px, bold).
     - Subtitle: *"Explore hidden lakes, misty forests, cascading waterfalls, and extraordinary landscapes beyond the ordinary."*
     - Search Bar Bar: Centered floating pill search box with destination input, category dropdown, and `Search` CTA button (`#17452F`).
  2. **Category Filter Bar**:
     - Filter pills: `Semua` (All), `Air Terjun` (Waterfalls), `Sawah` (Rice Terraces), `Danau` (Lakes), `Pegunungan` (Mountains).
  3. **Curated Sanctuaries Grid ("Places Worth Longing For")**:
     - 3-column destination cards:
       - Sekumpul Waterfall (Buleleng) — `IDR 25,000 / person`
       - Jatiluwih Rice Terraces (Tabanan) — `IDR 40,000 / person`
       - Danau Beratan / Tamblingan — `IDR 30,000 / person`
     - Each card: Image with category tag, title, region location, starting price, and arrow button.
  4. **Eco-Stewardship Banner**:
     - Forest green container highlighting: `100% Eco-Certified Entry`, `Empowering Local Banjars`, `Carrying Capacity Limits`.
  5. **Frequently Asked Questions (FAQ Accordion)**:
     - 3 clean accordion items (Ticket booking method, payment simulation safety, attire/etiquette).

---

### 4.2 Screen 2: Destinations Catalog (`Destinations — Bali SCENIC`)
- **Route**: `/destinations`
- **Purpose**: Search, filter, and browse all 6 certified sanctuaries.
- **Components**:
  1. Page Header: *"Discover Our Destinations"* with live location query bar.
  2. Region Filter: Sub-filters for `All Regions`, `Buleleng`, `Tabanan`, `Bangli`, `Nusa Penida`.
  3. Destination Grid (6 Items):
     - Air Terjun Sekumpul (Buleleng) — IDR 25,000
     - Sawah Jatiluwih (Tabanan) — IDR 40,000
     - Danau Beratan (Tabanan) — IDR 30,000
     - Gunung Batur (Bangli) — IDR 50,000
     - Kelingking Beach (Nusa Penida) — IDR 25,000
     - Penglipuran Traditional Village (Bangli) — IDR 25,000
  4. Pagination: Compact numbered buttons `[ < ] [ 1 ] [ 2 ] [ > ]`.

---

### 4.3 Screen 3: Destination Detail (`Destination Detail — Sekumpul Waterfall`)
- **Route**: `/destinations/sekumpul-waterfall`
- **Purpose**: Complete sanctuary guide, trail condition, carrying capacity status, and instant booking trigger.
- **Components**:
  1. Breadcrumbs: `Home > Destinations > Sekumpul Waterfall`.
  2. Hero Gallery: 1 large landscape showcase photo + 2 thumbnail views of jungle steps and misty pool.
  3. Sanctuary Overview & Story: Narrative copy on Northern Bali rainforest and sacred water sources.
  4. Practical Essentials Card:
     - Operating hours: `08:00 – 17:00 WITA`
     - Recommended visit duration: `2–3 hours`
     - Trail terrain level: `Stairs & natural dirt path (Moderate)`
  5. Carrying Capacity & Live Quota: Progress indicator showing `Remaining quota: 42 slots today`.
  6. Sticky Right Booking Action Card:
     - Ticket price: `IDR 25,000 / adult pass`
     - Primary Button: `Book Sanctuary Ticket →` (links to `/booking/sekumpul`).

---

### 4.4 Screen 4: Ticket Booking Flow (`Ticket Booking — Bali SCENIC`)
- **Route**: `/booking/:destinationId`
- **Purpose**: Step 1 of reservation — Date selection, visitor details, and quota validation.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan [Active] —— (2) Pembayaran —— (3) E-Tiket`.
  2. Notice Banner: *"Persetujuan dahulu, pembayaran kemudian. Ajukan pemesanan Anda terlebih dahulu."*
  3. Form Layout (2 Columns):
     - Left Column:
       - Destination auto-filled: `Air Terjun Sekumpul`.
       - Visit Date Picker with real-time quota status.
       - Visitor counter: Adults (`Rp25.000`), Children (`Rp15.000`) with increment/decrement steppers.
       - Lead Visitor Details: Full Name, Email Address, WhatsApp Number, Optional Notes.
     - Right Column (Order Summary Card):
       - Destination thumbnail + date.
       - Subtotal breakdown + Service fee (`Rp0` transparent pricing).
       - Grand total: `Rp65,000`.
       - Terms checkbox: *"Saya menyetujui ketentuan kunjungan dan memahami simulasi ini."*
       - Action Button: `Ajukan Pemesanan →` (Generates booking reference `BS-2026-0148`).

---

### 4.5 Screen 5: Payment & Proof Submission (`Payment — Bali SCENIC`)
- **Route**: `/booking/:bookingId/payment`
- **Purpose**: Step 2 of reservation — View bank transfer details, payment countdown, and upload payment slip.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran [Active] —— (3) E-Tiket`.
  2. Status Alert: `BS-2026-0148` · `Menunggu Pembayaran` (Deadline: 12 Nov 2026, 18:00 WITA).
  3. Bank Transfer Details Box:
     - Bank Name: `Bank Mandiri / BCA / QRIS`
     - Virtual Account / Account Number: `0000 0000 0148` with 1-click Copy button.
     - Account Holder: `Bali Scenic Sanctuary Sim`
     - Exact Amount: `Rp65,000`.
  4. Upload Proof Section:
     - Drag & drop upload area (`JPG, PNG, max 5MB`).
     - Button: `Pilih Berkas` (Choose File).
     - Informational card: *"Setelah bukti dikirim, status berubah menjadi Menunggu Verifikasi."*
  5. Action Button: `Kirim Bukti Pembayaran →`.

---

### 4.6 Screen 6: Booking Detail & Digital E-Ticket (`Booking Detail & E-Ticket`)
- **Route**: `/booking/:bookingId/ticket`
- **Purpose**: Step 3 of reservation — Verified ticket pass with QR code and timeline.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran —— (3) E-Tiket [Active]`.
  2. Booking Progress Timeline (Vertical checklist):
     - ✓ Pemesanan diajukan (10 Nov 2026, 14:30 WITA)
     - ✓ Pemesanan disetujui (11 Nov 2026, 09:00 WITA)
     - ✓ Bukti pembayaran dikirim (12 Nov 2026, 08:45 WITA)
     - ✓ Pembayaran diverifikasi (12 Nov 2026, 10:20 WITA)
     - ⏱ Kunjungan Anda (18 Nov 2026, 08:00–17:00 WITA)
  3. Digital E-Ticket Pass Card (Boarding Pass Style):
     - Brand header: `BALI SCENIC · TIKET MASUK RESMI`
     - Destination: `Air Terjun Sekumpul` (Buleleng, Bali)
     - Badge: `● Dibayar / Verified`
     - Visitor Name: `Nadia Putri` | Visitors: `3 Tiket (2 Dewasa, 1 Anak)`
     - Scheduled Visit Date: `18 November 2026`
     - Large Scannable QR Code simulation with security watermark.
     - Action CTA: `Unduh E-Tiket (PDF) 📥` + Save to Apple/Google Wallet option.

---

### 4.7 Screen 7: My Bookings (`My Bookings — Bali SCENIC`)
- **Route**: `/account/bookings`
- **Purpose**: Customer booking dashboard with filter tabs and status states.
- **Components**:
  1. Header: *"Perjalanan Anda, tertata."*
  2. Notification Banner: Alert indicating latest e-ticket is ready for download.
  3. Status Filter Tabs: `Semua (6)`, `Aktif (4)`, `Selesai (1)`, `Ditolak (1)`.
  4. Search Bar: Search by booking reference code or sanctuary name.
  5. Bookings List / Table:
     - Item row: Code (`BS-2026-0148`), Sanctuary name, Visit date, Total amount, Status pill (`Dibayar`, `Menunggu Konfirmasi`, `Menunggu Pembayaran`, `Menunggu Verifikasi`, `Ditolak`, `Selesai`), Action link (`Lihat e-tiket →` / `Bayar sekarang →` / `Lihat detail →`).

---

### 4.8 Screen 8: Traveler Reviews (`Traveler Reviews — Bali SCENIC`)
- **Route**: `/reviews`
- **Purpose**: Verified visitor testimonials, aggregate star rating breakdown, and review submission modal.
- **Components**:
  1. Header: Community ratings (4.9 / 5.0 based on 420+ verified sanctuary visitors).
  2. Rating Distribution Bars: 5-star to 1-star visual breakdown.
  3. Review Cards:
     - Reviewer avatar, name, verified visit tag (`Visited Sekumpul Waterfall on Oct 2026`), star rating, review text, and helpful button.
  4. Modal trigger button: `Tulis Ulasan (Write a Review)`.

---

### 4.9 Screen 9: Customer Auth (`Sign In & Register — Bali SCENIC`)
- **Route**: `/login` & `/register`
- **Purpose**: Unified 50:50 authentication portal.
- **Layout**:
  - **Left Column**: Full-height scenic photograph of Balinese rice terraces in morning mist + quote *"Bali always holds a story for you. Begin with one mindful step."*
  - **Right Column**: Clean form box with tabs `Masuk (Login)` and `Daftar (Register)`.
    - Fields: Email address, Password with toggle eye icon, Remember me checkbox, `Sign In →` CTA.
    - Quick test credentials banner for mock evaluation.

---

### 4.10 Screen 10: Admin Dashboard & Recap (`Admin: Dashboard & Recap`)
- **Route**: `/admin`
- **Purpose**: Admin overview of visitors, revenue, and daily sanctuary occupancy.
- **Components**:
  1. KPI Metric Cards:
     - Total Visitors Today: `1,248 (+12% vs yesterday)`
     - Ticket Revenue: `IDR 42,650,000`
     - Pending Payment Slips: `5 require review`
     - Average Eco-Rating: `4.9 / 5.0`
  2. Capacity Utilization Bar Charts per Sanctuary.
  3. Recent Bookings Stream with quick action triggers.

---

### 4.11 Screen 11: Admin Payment Verification Queue (`Admin: Payment Verification`)
- **Route**: `/admin/payments`
- **Purpose**: Audit incoming customer transfer slips against reservation details, approve e-tickets or request resubmission.
- **Components**:
  1. Pending Queue Slider (Horizontal cards): Showing 5 pending slips (`BS-2026-0147`, `BS-2026-0155`, etc.).
  2. Side-by-Side Dual Audit Panels:
     - **Left Panel (Uploaded Payment Proof)**:
       - Mobile banking slip rendering (Bank Mandiri / BCA).
       - Transfer amount (`IDR 60,000.00`), Date & Time, Reference number, Sender name (`Bima Wicaksono`), Beneficiary account.
       - High-res image zoom link.
     - **Right Panel (Reservation Summary & Audit Checklist)**:
       - Visitor profile name: `Bima Wicaksono (Verified Resident)`.
       - Destination: `Banyumala Twin Waterfalls`.
       - Expected amount: `IDR 60,000` (`● Exact match`).
       - 3 Checked criteria:
         - [x] Transfer amount matches required total.
         - [x] Payment date & timestamp valid for booking window.
         - [x] Sender name matches registered visitor profile.
  3. Action Decision Bar:
     - Primary Button: `Approve Payment & Issue E-Ticket` (`#17452F` Forest Green).
     - Secondary Button: `Decline / Request Resubmission` (Neutral outline).

---

### 4.12 Screen 12: Admin Manage Destinations & Quota (`Admin: Tickets & Quota`)
- **Route**: `/admin/quota`
- **Purpose**: Adjust daily carrying capacity per sanctuary, set seasonal pricing, and close trails during heavy rains.
- **Components**:
  1. Daily Sanctuary Table: Sanctuary name, Daily max capacity, Booked tickets today, Availability status toggle (Open / Closed for Weather).
  2. Quick Quota Modifier Modal.

---

## 5. Implementation Guidelines for Vibe Coding (Kiro.ai / Claude Code / Cursor)

When prompting your code assistant with this document, use the following directives:
1. **Framework Stack**: Next.js 14 (App Router) or React + Tailwind CSS + Lucide Icons.
2. **Component Library Strategy**: Use pure Tailwind CSS utility classes adhering to the `#17452F`, `#1A2421`, `#FBF9F8`, and `#FFFFFF` token rules.
3. **Responsive Target**: Desktop first (1440px canvas baseline), responsive down to tablet (768px) and mobile (390px).
4. **State Management**:
   - Booking context with mock state for cart, date selection, payment proof upload simulation, and ticket generation.
   - Admin approval toggle switching booking state from `Menunggu Verifikasi` to `Dibayar`.
5. **No Visual Bloat**: Strictly avoid harsh gradients, loud red/yellow banners, or intrusive popups. Keep the atmosphere calm, serene, and grounded in Bali's natural heritage.
# DESIGN.md — Bali SCENIC Architecture & Design System Spec
> Comprehensive Design System, UI/UX Guidelines, Typography, Color Palette, Layout Hierarchy, and Multi-Screen Blueprint for **Bali SCENIC** (Ready for Vibe Coding on Kiro.ai / Claude Code / Cursor / Lovable).

---

## 1. Project Overview & Identity
- **Product Name**: Bali SCENIC
- **Domain**: Bali Nature Tourism Information & E-Ticket Booking Management System
- **Core Value Proposition**: A peaceful, mindful, and high-fidelity nature travel platform connecting mindful travelers with Bali's natural sanctuaries (waterfalls, rice terraces, lakes, and volcanic calderas) featuring transparent capacity tracking, e-ticketing simulation, and an admin audit workflow.
- **Tone & Aesthetic**: Minimalist luxury, serene nature editorial (inspired by Kinfolk and National Geographic), high clarity, structured whitespace, accessible contrast, and zero cluttered or aggressive commercial widgets.

---

## 2. Design Tokens & Visual Specs

### 2.1 Color Palette
Canonical color codes based on Project Perancangan UI/UX & Design Token audit:

| Token Name | Hex Code | Tailwind / CSS Var | Purpose / Usage |
| :--- | :--- | :--- | :--- |
| **Forest Green (Primary)** | `#17452F` | `--primary: #17452F` | Primary CTA buttons, brand badges, active tabs, header highlights |
| **Dark Forest Green** | `#123624` | `--primary-dark: #123624` | Hover states for buttons, admin sidebar background |
| **Deep Charcoal (Text)** | `#1A2421` | `--text-primary: #1A2421` | Headings, primary labels, main body copy (high contrast) |
| **Muted Sage / Text Secondary** | `#5A625C` | `--text-secondary: #5A625C` | Secondary captions, timestamps, descriptions, subtle borders |
| **Mint Tint / Light Container**| `#EBF2EE` | `--surface-mint: #EBF2EE` | Badge backgrounds, active pill selections, notification cards |
| **Warm Sand / Canvas Surface** | `#FBF9F8` | `--surface: #FBF9F8` | Main page background (soft warm off-white, no eye strain) |
| **Pure White** | `#FFFFFF` | `--surface-card: #FFFFFF` | Cards, modals, data tables, form containers, dropdowns |
| **Border Neutral** | `#E5E7EB` / `#E8ECE9` | `--border-subtle: #E8ECE9` | Card outlines, dividers, input borders |
| **Status Success** | `#10B981` / `#17452F` | `--status-success` | Paid status, verified badges, 100% automated match |
| **Status Warning / Pending** | `#D97706` / `#F59E0B` | `--status-pending` | Awaiting confirmation / awaiting payment verification |
| **Status Rejected** | `#DC2626` | `--status-rejected` | Rejected bookings / resubmission requests |

*Note: No loud yellow/amber fills or bright burgundy used in final client-side or admin cards — all neutral and forest greens.*

---

### 2.2 Typography System

* **Primary Font Family**: `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`
* **Display Font (Optional Editorial Titles)**: `Playfair Display, Georgia, serif` (or clean serif for hero headlines, with `Inter` for all UI/UX components)
* **Font Scale & Hierarchy Hierarchy**:

| Hierarchy Level | Font Size | Weight | Line Height | Usage Example |
| :--- | :--- | :--- | :--- | :--- |
| **Display / Hero H1** | `36px – 44px` | Bold (`700`) | `1.2` | "Find Your Quiet Place in Bali.", "Satu langkah menuju alam." |
| **Section H2** | `24px – 28px` | Bold / Semibold (`600-700`) | `1.3` | "Places Worth Longing For", "Payment Verification" |
| **Card / Modal H3** | `18px – 20px` | Semibold (`600`) | `1.4` | Destination names, receipt headers, panel titles |
| **Sub-item H4** | `15px – 16px` | Semibold (`600`) | `1.5` | Accordion questions, table column titles, form labels |
| **Body Copy** | `14px – 15px` | Regular (`400`) | `1.6` | Descriptions, FAQ answers, helper guidelines |
| **Small / Badges / Meta**| `11px – 12px` | Medium / Semibold (`500-600`)| `1.4` | Category pills (`AIR TERJUN`), booking codes (`BS-2026-0148`), dates |
| **Button Text** | `14px` | Medium / Semibold (`500-600`)| `1.0` | "Approve Payment", "Search", "Book Sanctuary Ticket" |

---

### 2.3 Spacing, Radius & Shadows
- **Base Grid**: 8px grid system (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`, `80px`).
- **Border Radius**:
  - Small pills / Tags: `rounded-full` or `9999px`
  - Input fields: `rounded-xl` (`10px – 12px`)
  - Content Cards / Summary Cards: `rounded-2xl` (`16px – 20px`)
  - Hero image containers: `rounded-3xl` (`24px`)
- **Shadows**:
  - `shadow-sm`: `0 1px 2px 0 rgb(0 0 0 / 0.04)` for subtle cards
  - `shadow-md`: `0 4px 12px -2px rgb(0 0 0 / 0.06)` for modals and floating nav
  - Avoid harsh, deep drop shadows.

---

## 3. Global Reusable Layout Archetypes

### Archetype A: Public / Customer Shell (`web_standard`)
1. **Header (Persistent Sticky Top Navbar)**:
   - **Left**: Brand wordmark `BALI SCENIC` (Clean serif/sans-serif logo with letter-spacing).
   - **Center**: Navigation Links: `Home`, `Destinations ▾`, `About`, `Informations`, `Contact`.
   - **Right**: User Auth Pill:
     - Guest state: Pill button `Sign In` (`rounded-full border border-[#17452F] text-[#17452F] px-5 py-2 font-medium`).
     - Logged-in state: Compact user badge `[Avatar NP] Nadia Putri ▾` (`rounded-full bg-white border border-[#E8ECE9] px-3 py-1.5 flex items-center gap-2`).
2. **Body**: Centered max-width container (`max-w-7xl mx-auto px-6 py-10`).
3. **Footer (Standard 3-Column Bali SCENIC Sanctuary Footer)**:
   - **Column 1**: Brand logo `BALI SCENIC`, mission statement, `Sustainable Travel Pledge`.
   - **Column 2**: `Explore & Manage` links (`Home`, `Destinations`, `About Us`, `Informations`, `My Bookings`, `Contact`).
   - **Column 3**: `Sanctuary Journal` newsletter input box (`rounded-xl`) + `Subscribe` button (`#17452F`) + social icon links.
   - **Bottom Legal Bar**: `© 2026 BALI SCENIC. All rights reserved.` | `Privacy Policy` · `Terms of Travel` · `Carbon Offsetting`.

### Archetype B: Admin Dashboard Shell (`web_dashboard`)
1. **Left Sidebar (`#123624` Dark Forest Green, w-64, h-screen fixed)**:
   - **Top Brand**: `BALI SCENIC ADMIN CONSOLE` + version tag `v2.4.0`.
   - **Navigation Menu List**:
     - `Dashboard` (Icon: layout-grid)
     - `Destinations` (Icon: map-pin)
     - `Tickets & Quota` (Icon: ticket)
     - `Bookings` (Icon: calendar-check)
     - `Payment Verification` (Icon: document-check + badge `5 Pending`)
     - `Reviews` (Icon: star + badge `5`)
     - `Payment Settings` (Icon: sliders)
   - **Bottom Admin Profile**: Admin avatar `[WS] Wayan Sudirta`, title `Head Conservation Steward`, and Logout icon.
2. **Top Utility Bar**: Search input (`Search booking reference, visitor name...`), `Live Sync: Connected` badge, `View Public Website ↗` external link, notification bell icon.
3. **Admin Main Content Area**: Scrollable canvas (`bg-[#FBF9F8] p-8`).

---

## 4. Complete Screen Specifications & Flows

### 4.1 Screen 1: Home Page (`Home — Bali SCENIC`)
- **Route**: `/`
- **Purpose**: Brand introduction, destination search, curated recommendations, and traveler education.
- **Key Sections**:
  1. **Hero Section**:
     - Background: Full-width cinematic landscape photography of Bali's mist-covered hills/calderas with subtle natural overlay.
     - Headline: *"Find Your Quiet Place in Bali."* (40px, bold).
     - Subtitle: *"Explore hidden lakes, misty forests, cascading waterfalls, and extraordinary landscapes beyond the ordinary."*
     - Search Bar Bar: Centered floating pill search box with destination input, category dropdown, and `Search` CTA button (`#17452F`).
  2. **Category Filter Bar**:
     - Filter pills: `Semua` (All), `Air Terjun` (Waterfalls), `Sawah` (Rice Terraces), `Danau` (Lakes), `Pegunungan` (Mountains).
  3. **Curated Sanctuaries Grid ("Places Worth Longing For")**:
     - 3-column destination cards:
       - Sekumpul Waterfall (Buleleng) — `IDR 25,000 / person`
       - Jatiluwih Rice Terraces (Tabanan) — `IDR 40,000 / person`
       - Danau Beratan / Tamblingan — `IDR 30,000 / person`
     - Each card: Image with category tag, title, region location, starting price, and arrow button.
  4. **Eco-Stewardship Banner**:
     - Forest green container highlighting: `100% Eco-Certified Entry`, `Empowering Local Banjars`, `Carrying Capacity Limits`.
  5. **Frequently Asked Questions (FAQ Accordion)**:
     - 3 clean accordion items (Ticket booking method, payment simulation safety, attire/etiquette).

---

### 4.2 Screen 2: Destinations Catalog (`Destinations — Bali SCENIC`)
- **Route**: `/destinations`
- **Purpose**: Search, filter, and browse all 6 certified sanctuaries.
- **Components**:
  1. Page Header: *"Discover Our Destinations"* with live location query bar.
  2. Region Filter: Sub-filters for `All Regions`, `Buleleng`, `Tabanan`, `Bangli`, `Nusa Penida`.
  3. Destination Grid (6 Items):
     - Air Terjun Sekumpul (Buleleng) — IDR 25,000
     - Sawah Jatiluwih (Tabanan) — IDR 40,000
     - Danau Beratan (Tabanan) — IDR 30,000
     - Gunung Batur (Bangli) — IDR 50,000
     - Kelingking Beach (Nusa Penida) — IDR 25,000
     - Penglipuran Traditional Village (Bangli) — IDR 25,000
  4. Pagination: Compact numbered buttons `[ < ] [ 1 ] [ 2 ] [ > ]`.

---

### 4.3 Screen 3: Destination Detail (`Destination Detail — Sekumpul Waterfall`)
- **Route**: `/destinations/sekumpul-waterfall`
- **Purpose**: Complete sanctuary guide, trail condition, carrying capacity status, and instant booking trigger.
- **Components**:
  1. Breadcrumbs: `Home > Destinations > Sekumpul Waterfall`.
  2. Hero Gallery: 1 large landscape showcase photo + 2 thumbnail views of jungle steps and misty pool.
  3. Sanctuary Overview & Story: Narrative copy on Northern Bali rainforest and sacred water sources.
  4. Practical Essentials Card:
     - Operating hours: `08:00 – 17:00 WITA`
     - Recommended visit duration: `2–3 hours`
     - Trail terrain level: `Stairs & natural dirt path (Moderate)`
  5. Carrying Capacity & Live Quota: Progress indicator showing `Remaining quota: 42 slots today`.
  6. Sticky Right Booking Action Card:
     - Ticket price: `IDR 25,000 / adult pass`
     - Primary Button: `Book Sanctuary Ticket →` (links to `/booking/sekumpul`).

---

### 4.4 Screen 4: Ticket Booking Flow (`Ticket Booking — Bali SCENIC`)
- **Route**: `/booking/:destinationId`
- **Purpose**: Step 1 of reservation — Date selection, visitor details, and quota validation.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan [Active] —— (2) Pembayaran —— (3) E-Tiket`.
  2. Notice Banner: *"Persetujuan dahulu, pembayaran kemudian. Ajukan pemesanan Anda terlebih dahulu."*
  3. Form Layout (2 Columns):
     - Left Column:
       - Destination auto-filled: `Air Terjun Sekumpul`.
       - Visit Date Picker with real-time quota status.
       - Visitor counter: Adults (`Rp25.000`), Children (`Rp15.000`) with increment/decrement steppers.
       - Lead Visitor Details: Full Name, Email Address, WhatsApp Number, Optional Notes.
     - Right Column (Order Summary Card):
       - Destination thumbnail + date.
       - Subtotal breakdown + Service fee (`Rp0` transparent pricing).
       - Grand total: `Rp65,000`.
       - Terms checkbox: *"Saya menyetujui ketentuan kunjungan dan memahami simulasi ini."*
       - Action Button: `Ajukan Pemesanan →` (Generates booking reference `BS-2026-0148`).

---

### 4.5 Screen 5: Payment & Proof Submission (`Payment — Bali SCENIC`)
- **Route**: `/booking/:bookingId/payment`
- **Purpose**: Step 2 of reservation — View bank transfer details, payment countdown, and upload payment slip.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran [Active] —— (3) E-Tiket`.
  2. Status Alert: `BS-2026-0148` · `Menunggu Pembayaran` (Deadline: 12 Nov 2026, 18:00 WITA).
  3. Bank Transfer Details Box:
     - Bank Name: `Bank Mandiri / BCA / QRIS`
     - Virtual Account / Account Number: `0000 0000 0148` with 1-click Copy button.
     - Account Holder: `Bali Scenic Sanctuary Sim`
     - Exact Amount: `Rp65,000`.
  4. Upload Proof Section:
     - Drag & drop upload area (`JPG, PNG, max 5MB`).
     - Button: `Pilih Berkas` (Choose File).
     - Informational card: *"Setelah bukti dikirim, status berubah menjadi Menunggu Verifikasi."*
  5. Action Button: `Kirim Bukti Pembayaran →`.

---

### 4.6 Screen 6: Booking Detail & Digital E-Ticket (`Booking Detail & E-Ticket`)
- **Route**: `/booking/:bookingId/ticket`
- **Purpose**: Step 3 of reservation — Verified ticket pass with QR code and timeline.
- **Components**:
  1. Stepper Indicator: `(1) Pemesanan —— (2) Pembayaran —— (3) E-Tiket [Active]`.
  2. Booking Progress Timeline (Vertical checklist):
     - ✓ Pemesanan diajukan (10 Nov 2026, 14:30 WITA)
     - ✓ Pemesanan disetujui (11 Nov 2026, 09:00 WITA)
     - ✓ Bukti pembayaran dikirim (12 Nov 2026, 08:45 WITA)
     - ✓ Pembayaran diverifikasi (12 Nov 2026, 10:20 WITA)
     - ⏱ Kunjungan Anda (18 Nov 2026, 08:00–17:00 WITA)
  3. Digital E-Ticket Pass Card (Boarding Pass Style):
     - Brand header: `BALI SCENIC · TIKET MASUK RESMI`
     - Destination: `Air Terjun Sekumpul` (Buleleng, Bali)
     - Badge: `● Dibayar / Verified`
     - Visitor Name: `Nadia Putri` | Visitors: `3 Tiket (2 Dewasa, 1 Anak)`
     - Scheduled Visit Date: `18 November 2026`
     - Large Scannable QR Code simulation with security watermark.
     - Action CTA: `Unduh E-Tiket (PDF) 📥` + Save to Apple/Google Wallet option.

---

### 4.7 Screen 7: My Bookings (`My Bookings — Bali SCENIC`)
- **Route**: `/account/bookings`
- **Purpose**: Customer booking dashboard with filter tabs and status states.
- **Components**:
  1. Header: *"Perjalanan Anda, tertata."*
  2. Notification Banner: Alert indicating latest e-ticket is ready for download.
  3. Status Filter Tabs: `Semua (6)`, `Aktif (4)`, `Selesai (1)`, `Ditolak (1)`.
  4. Search Bar: Search by booking reference code or sanctuary name.
  5. Bookings List / Table:
     - Item row: Code (`BS-2026-0148`), Sanctuary name, Visit date, Total amount, Status pill (`Dibayar`, `Menunggu Konfirmasi`, `Menunggu Pembayaran`, `Menunggu Verifikasi`, `Ditolak`, `Selesai`), Action link (`Lihat e-tiket →` / `Bayar sekarang →` / `Lihat detail →`).

---

### 4.8 Screen 8: Traveler Reviews (`Traveler Reviews — Bali SCENIC`)
- **Route**: `/reviews`
- **Purpose**: Verified visitor testimonials, aggregate star rating breakdown, and review submission modal.
- **Components**:
  1. Header: Community ratings (4.9 / 5.0 based on 420+ verified sanctuary visitors).
  2. Rating Distribution Bars: 5-star to 1-star visual breakdown.
  3. Review Cards:
     - Reviewer avatar, name, verified visit tag (`Visited Sekumpul Waterfall on Oct 2026`), star rating, review text, and helpful button.
  4. Modal trigger button: `Tulis Ulasan (Write a Review)`.

---

### 4.9 Screen 9: Customer Auth (`Sign In & Register — Bali SCENIC`)
- **Route**: `/login` & `/register`
- **Purpose**: Unified 50:50 authentication portal.
- **Layout**:
  - **Left Column**: Full-height scenic photograph of Balinese rice terraces in morning mist + quote *"Bali always holds a story for you. Begin with one mindful step."*
  - **Right Column**: Clean form box with tabs `Masuk (Login)` and `Daftar (Register)`.
    - Fields: Email address, Password with toggle eye icon, Remember me checkbox, `Sign In →` CTA.
    - Quick test credentials banner for mock evaluation.

---

### 4.10 Screen 10: Admin Dashboard & Recap (`Admin: Dashboard & Recap`)
- **Route**: `/admin`
- **Purpose**: Admin overview of visitors, revenue, and daily sanctuary occupancy.
- **Components**:
  1. KPI Metric Cards:
     - Total Visitors Today: `1,248 (+12% vs yesterday)`
     - Ticket Revenue: `IDR 42,650,000`
     - Pending Payment Slips: `5 require review`
     - Average Eco-Rating: `4.9 / 5.0`
  2. Capacity Utilization Bar Charts per Sanctuary.
  3. Recent Bookings Stream with quick action triggers.

---

### 4.11 Screen 11: Admin Payment Verification Queue (`Admin: Payment Verification`)
- **Route**: `/admin/payments`
- **Purpose**: Audit incoming customer transfer slips against reservation details, approve e-tickets or request resubmission.
- **Components**:
  1. Pending Queue Slider (Horizontal cards): Showing 5 pending slips (`BS-2026-0147`, `BS-2026-0155`, etc.).
  2. Side-by-Side Dual Audit Panels:
     - **Left Panel (Uploaded Payment Proof)**:
       - Mobile banking slip rendering (Bank Mandiri / BCA).
       - Transfer amount (`IDR 60,000.00`), Date & Time, Reference number, Sender name (`Bima Wicaksono`), Beneficiary account.
       - High-res image zoom link.
     - **Right Panel (Reservation Summary & Audit Checklist)**:
       - Visitor profile name: `Bima Wicaksono (Verified Resident)`.
       - Destination: `Banyumala Twin Waterfalls`.
       - Expected amount: `IDR 60,000` (`● Exact match`).
       - 3 Checked criteria:
         - [x] Transfer amount matches required total.
         - [x] Payment date & timestamp valid for booking window.
         - [x] Sender name matches registered visitor profile.
  3. Action Decision Bar:
     - Primary Button: `Approve Payment & Issue E-Ticket` (`#17452F` Forest Green).
     - Secondary Button: `Decline / Request Resubmission` (Neutral outline).

---

### 4.12 Screen 12: Admin Manage Destinations & Quota (`Admin: Tickets & Quota`)
- **Route**: `/admin/quota`
- **Purpose**: Adjust daily carrying capacity per sanctuary, set seasonal pricing, and close trails during heavy rains.
- **Components**:
  1. Daily Sanctuary Table: Sanctuary name, Daily max capacity, Booked tickets today, Availability status toggle (Open / Closed for Weather).
  2. Quick Quota Modifier Modal.

---

## 5. Implementation Guidelines for Vibe Coding (Kiro.ai / Claude Code / Cursor)

When prompting your code assistant with this document, use the following directives:
1. **Framework Stack**: Next.js 14 (App Router) or React + Tailwind CSS + Lucide Icons.
2. **Component Library Strategy**: Use pure Tailwind CSS utility classes adhering to the `#17452F`, `#1A2421`, `#FBF9F8`, and `#FFFFFF` token rules.
3. **Responsive Target**: Desktop first (1440px canvas baseline), responsive down to tablet (768px) and mobile (390px).
4. **State Management**:
   - Booking context with mock state for cart, date selection, payment proof upload simulation, and ticket generation.
   - Admin approval toggle switching booking state from `Menunggu Verifikasi` to `Dibayar`.
5. **No Visual Bloat**: Strictly avoid harsh gradients, loud red/yellow banners, or intrusive popups. Keep the atmosphere calm, serene, and grounded in Bali's natural heritage.
<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\DestinationPhoto;
use Illuminate\Database\Seeder;

class UpdateDestinationPhotosSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'gunung-batur'               => 'batur.webp',
            'sawah-terasering-jatiluwih' => 'jatiluwih.webp',
            'air-terjun-sekumpul'        => 'sekumpul.webp',
        ];

        foreach ($map as $slug => $file) {
            $destination = Destination::where('slug', $slug)->first();
            if (! $destination) {
                $this->command->warn("Skip: $slug tidak ditemukan");
                continue;
            }

            // Hapus foto lama
            DestinationPhoto::where('destination_id', $destination->id)->delete();

            // Simpan path relatif ke public/images/ — diakses via asset('images/xxx.webp')
            DestinationPhoto::create([
                'destination_id' => $destination->id,
                'image_path'    => "images/$file",   // path dari public/
                'sort_order'       => 1,
            ]);

            $this->command->info("✅ $slug → images/$file");
        }
    }
}
