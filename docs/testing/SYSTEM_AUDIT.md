# BaliScenic Codebase Audit Report

**Purpose:** Technical reference for academic documents: IMK (User Research, Persona, Scenario, Journey), SRS, Software Design (DPL), and Wireframe/Prototype documentation.

**Source of truth:** Actual source code, migrations, and seeders as found in this repository. No fabricated data, survey results, or interview content is included.

**Stack:** Laravel 12 (PHP 8.2), Blade templating, SQLite (dev) / MySQL, Vite, Tailwind CSS.

**Timezone:** Asia/Makassar (WITA) for all business logic.

---

## 1. Actors, Roles, and Access Control

### 1.1 Roles

The `users` table contains two roles defined in `app/Models/User.php`:

| Role | Constant | Description |
|------|----------|-------------|
| `customer` | `User::ROLE_CUSTOMER` | Registered site user; can book, review, save destinations |
| `admin` | `User::ROLE_ADMIN` | Back-office operator; manages all system data |

There is no guest (unauthenticated) role in the database. Guests access only public-facing pages.

### 1.2 Middleware Enforcement

| Middleware | File | Enforces |
|------------|------|----------|
| `auth.user` | `AuthUserMiddleware.php` | User must be authenticated **and** `role = customer`. Admins hitting customer routes receive `HTTP 403`. |
| `admin` | `AdminMiddleware.php` | User must be authenticated **and** `role = admin`. |
| `guest` | Laravel built-in | Redirects authenticated users away from login/register. |
| `AuthenticateAccountSession` | `AuthenticateAccountSession.php` | Per-request snapshot validation invalidates sessions on credential change (`email`, `username`, `password`, `role`, `is_active`). |

### 1.3 Account State

- `is_active` flag on `users`. Inactive accounts cannot log in; active sessions are invalidated on the next request.
- `auth_version` UUID (added migration `2026_12_04_000008`): rotated whenever credential-sensitive fields change, ensuring stale remember-tokens are rejected.
- Admin cannot deactivate their own account or change their own role (enforced in `UserController.update`).

### 1.4 Admin Provisioning

Administrators are created either via:
- The `admin:provision` Artisan command (`ProvisionAdministrator.php`) — CLI-only, requires a password of at least 16 characters.
- The admin web UI (`/admin/users/tambah`) — only accessible to existing admins.

Customer accounts are self-registered through `/daftar`.

---

## 2. Database Entities and Relationships

### 2.1 Core Tables

| Table | Primary Model | Purpose |
|-------|---------------|---------|
| `users` | `User` | All accounts (customers and admins) |
| `destinations` | `Destination` | Tourist destination catalog |
| `destination_photos` | `DestinationPhoto` | Gallery images per destination |
| `bookings` | `Booking` | Ticket reservations |
| `payment_accounts` | `PaymentAccount` | Manual transfer recipients (bank / QRIS) |
| `payments` | `Payment` | Manual bank-transfer proof uploads (legacy path) |
| `payment_attempts` | `PaymentAttempt` | Midtrans Snap payment sessions |
| `reviews` | `Review` | Customer reviews (1 per booking) |
| `review_reports` | `ReviewReport` | Customer reports on published reviews |
| `review_moderation_events` | *(raw table)* | Immutable audit log of all moderation actions |
| `review_moderation_settings` | *(singleton row, id=1)* | Mode + rules for auto-moderation |
| `review_reward_issuances` | *(raw table)* | Ledger of issued and revoked review vouchers |
| `vouchers` | `Voucher` | Discount vouchers earned by writing a review |
| `saved_destinations` | *(pivot)* | Customer-saved destinations (many-to-many) |
| `system_feedback` | `SystemFeedback` | Website satisfaction rating submitted with a review |
| `user_notifications` | `UserNotification` | In-app notifications for customers |
| `articles` | `Article` | Bilingual information/blog articles |
| `customer_access_events` | *(raw table)* | Audit log of admin suspend/reactivate actions |
| `password_reset_tokens` | *(Laravel)* | Tokens for the forgot-password flow |
| `sessions` | *(Laravel)* | Server-side sessions |

### 2.2 Key Relationships

```
User (customer)
  ├── hasMany Bookings
  │     ├── belongsTo Destination
  │     ├── belongsTo Voucher (nullable, applied discount)
  │     ├── hasMany Payments (manual transfer proofs)
  │     ├── hasMany PaymentAttempts (Midtrans sessions)
  │     ├── hasOne Review
  │     │     ├── hasOne Voucher (reward earned)
  │     │     └── hasMany ReviewReports
  │     ├── hasOne SystemFeedback
  │     ├── hasOne earnedVoucher (Voucher.source_booking_id)
  │     └── hasMany UserNotifications
  ├── belongsToMany Destinations (saved_destinations pivot)
  ├── hasMany Vouchers
  └── hasMany UserNotifications

Destination
  ├── hasMany DestinationPhotos
  ├── hasMany Bookings
  ├── hasMany Reviews (approved/verified)
  └── belongsToMany Users (saved_destinations)

Admin User
  ├── hasMany (created) Articles
  └── appears as actor_id in audit tables
```

### 2.3 Destination Fields (full schema)

| Field | Type | Notes |
|-------|------|-------|
| `name` / `name_en` | string | Bilingual name |
| `description` / `description_en` | text | Bilingual description |
| `location` | string | Location text; `Indonesia` suffix stripped for display |
| `category` | string | e.g., Pantai, Air Terjun, Gunung, Sawah Terasering, Danau, Hutan |
| `additional_information` / `_en` | text | Bilingual tips |
| `ticket_price` | decimal(12,2) | Price per ticket in IDR |
| `ticket_description_id` / `_en` | text | What the ticket includes |
| `slug` | string unique | URL path segment |
| `is_active` | boolean | Whether listed publicly |
| `availability_status` | enum | `available` or `temporarily_closed` |
| `cover_image` | string | Storage path for main photo |
| `sort_order` | integer | Manual listing order |
| `opening_hours` | string | e.g., `08.00–17.00 WITA` or canonical key `24h` |
| `open_days` | string | e.g., `daily` (translated) |
| `address` / `address_en` | string | Bilingual physical address |
| `maps_url` | string | Google Maps URL |
| `facilities` / `facilities_en` | text | Bilingual facility list |
| `visitor_guidelines` / `_en` | text | Bilingual rules/tips |

### 2.4 Booking Status Lifecycle

```
awaiting_payment
    │
    ├─► expired          (payment_deadline passed; auto or on access)
    ├─► cancelled        (customer self-cancel while awaiting_payment only;
    │                    or admin cancel at any stage except terminal)
    │
    ▼
awaiting_verification    [legacy manual path only; Midtrans bypasses this]
    │
    ▼
paid                     (Midtrans settlement confirmed by webhook + Status API)
    │
    ▼
completed                (auto-complete after visit_date passes; triggers review invitation)
    │
    └─► cancelled        (admin only, with optional refund flag)
```

**Status constants** (from `Booking.php`):
- `awaiting_payment`, `awaiting_verification`, `paid`, `completed`, `expired`, `cancelled`

**Admin-allowed transitions:**
- `paid` → `completed`, `cancelled`
- `completed` → `cancelled`
- `cancelled` → (terminal, no further transitions)
- `awaiting_*` / `expired` → any (admin override)
- Setting status to `paid` via admin is blocked; it can only be set by a verified Midtrans notification.

### 2.5 Payment Channels

**Channel A — Midtrans Snap (primary):**
- Customer requests a Snap token (`POST /pesan/{code}/payment/token`).
- Midtrans returns `snap_token` + `snap_redirect_url`; customer pays in Midtrans UI.
- Midtrans sends a webhook to `POST /midtrans/notification` (signature verified with `sha512(order_id+status_code+gross_amount+signature_secret_key)`).
- Webhook verified by Midtrans Status API before state transition.
- Multiple payment methods: bank transfer, credit card, GoPay, QRIS, ShopeePay, virtual accounts, Akulaku, convenience stores.

**Channel B — Manual bank transfer (legacy):**
- Customer uploads a photo of their bank transfer (`payments` table).
- Admin manually sets `verification_status` on the `Payment` record.
- Status remains `awaiting_verification` until manually set.
- This path is still supported in the data model but the primary UI flow uses Midtrans.

### 2.6 Revenue Calculation

From `BookingPriceCalculator.php`:
```
subtotal = round(ticket_price) × ticket_quantity
discount = round(subtotal × (discount_basis_points / 10000))   // vouchers are 300bp = 3%
total    = subtotal − discount

destination_revenue = round(subtotal × 0.90)   // 90% to destination
commission          = total − destination_revenue   // remainder to Bali Scenic
```

The 90/10 revenue split is applied to `subtotal` (pre-discount), not `total`.

---

## 3. User Workflows

### 3.1 Guest Workflow

Guests (unauthenticated users) can:
- Browse home page (`/`) with featured destinations and reviews.
- Browse destination listing (`/destinations`) with search, category filter, and sort options.
- View individual destination detail pages (`/destinations/{slug}`) with photos, description, facilities, visitor info, pricing, and approved reviews.
- Browse information/articles (`/information`, `/information/{slug}`).
- Read About page (`/about`) with team information.
- Submit contact form (`/contact`) to send a message to the configured support inbox.
- View Terms (`/terms`) and Privacy Policy (`/privacy`).
- Register (`/daftar`) or log in (`/login`).
- Request a password reset (`/forgot-password`).

Guests **cannot** book, save destinations, write reviews, or view notifications.

### 3.2 Customer Workflow

Authenticated customers (`role = customer`) can do everything guests can, plus:

**Account:**
- View profile (`/profile`): name, email, photo, unread notification count.
- Edit profile (`/profile/edit`): update name, upload photo (jpg/jpeg/png/webp, max 2 MB).
- Change password (`/profile/change-password`): requires current password verification.
- View booking history (`/profile/bookings`): paginated list with status badges.

**Booking:**
1. Navigate to `/pesan` (from destination detail or direct link with `destination_id` query param).
2. Fill form: destination, name, address, phone, visit date (today or future, WITA), ticket quantity (1–20), optionally apply a review-reward voucher.
3. Submit → `awaiting_payment` booking created with 24-hour payment deadline (shortened if voucher expires sooner).
4. On booking detail (`/pesan/{code}`): request a Midtrans Snap token and complete payment in Midtrans UI.
5. Poll `/pesan/{code}/status` for real-time payment status updates.
6. Cancel while `awaiting_payment` via `/pesan/{code}/batalkan`.

**Reviews:**
- Eligibility: booking must be `completed`, visit date in the past, payment verified, not refunded, not demo.
- Navigate to `/ulasan/tulis` (or from notification invite) with `booking_code` query param.
- Submit rating (1–5), comment (max 2000 chars), and a website satisfaction score (1–5) + optional comment.
- If auto-moderation finds no flags → review is immediately `approved`.
- If moderation flags the review → status is `pending` (awaiting manual admin review).
- If a prior review was rejected → customer may resubmit.
- After approval, a voucher reward may be issued (see § 5.3).

**Saved Destinations:**
- Save/unsave any active destination from listing or detail page (toggle button).
- View saved list at `/saved-destinations`.

**Vouchers:**
- View all earned vouchers at `/my-vouchers`.
- Apply a single voucher at checkout (oldest expiring first; 3% discount = 300 basis points).

**Notifications:**
- View in-app notifications at `/notifications` (auto-marks visible ones as read).
- Poll `/notifications/unread-count` for badge count.

**Review Reporting:**
- Report any approved review visible on a destination page (categories: spam, offensive, irrelevant, fraud, other).

### 3.3 Admin Workflow

Authenticated admins (`role = admin`) access `/admin/*`:

**Dashboard (`/admin/dashboard`):**
- Monthly summary: total bookings, revenue, commission, destination revenue, voucher discounts, ticket count.
- Day-by-day trend chart for the selected month.
- Top 5 destinations by revenue.
- Latest 6 bookings.
- Bookings awaiting verification.
- Pending review count.
- Filter by month, destination, booking status.
- Export summary as CSV.

**Destination Management (`/admin/destinasi`):**
- List destinations with booking/review counts, search.
- Create/edit: all fields including bilingual content, ticket price, ticket description, photos (cover + gallery), visitor information, availability status.
- Delete (blocked if any bookings exist).
- Toggle active/inactive status.

**Booking Management (`/admin/pemesanan`):**
- List all bookings with filters (status, payment reconciliation flag, search by code/name/email/phone).
- View full booking detail including payment attempts and legacy payments.
- Update status (with restrictions; see § 2.4).
- Verify a Midtrans payment attempt (calls Status API).
- Resolve a tokenless pending payment attempt (marks as failed, releases voucher).
- Export bookings as CSV.

**Review Management (`/admin/ulasan`):**
- List reviews with filters (status, destination).
- Approve, reject (with reason), unpublish, or delete reviews.
- Each action triggers a customer notification.
- Reject triggers `rejection_reason`; customer can then resubmit.

**Review Rewards (`/admin/review-rewards`):**
- Revoke an issued voucher (blocked if the voucher is already reserved or redeemed).

**Review Reports (`/admin/review-reports`):**
- List customer-submitted reports; update status (pending → resolved with reason).

**Review Audit (`/admin/review-audit`):**
- Read-only event log from `review_moderation_events`.

**Review Moderation Settings (`/admin/review-moderation`):**
- View current settings (mode: `manual` or `hybrid`; rules).
- Update mode and rule parameters with preview endpoint.
- View settings change history.

**System Feedback (`/admin/system-feedback`):**
- View website satisfaction ratings submitted with reviews.
- Filter by status, rating, keyword, date range.
- Update status (new → in_progress → resolved → archived).
- Export as CSV.

**User Management:**
- List customers (`/admin/users`) and admins (`/admin/users/administrators`).
- View customer detail including access event history.
- Suspend or reactivate customer accounts (with mandatory reason).
- Create/edit/delete admin accounts.
- Toggle admin active/inactive.

**Articles (`/admin/articles`):**
- Full CRUD for bilingual articles (title, excerpt, content, category, cover image, status: draft/published, `is_important` flag).

---

## 4. Features — Verified vs. Unimplemented

### 4.1 Verified Implemented Features

| Feature | Evidence |
|---------|----------|
| Public destination catalog with bilingual content (ID/EN) | `DestinationsController`, `Destination` model, migrations |
| Destination search, category filter, 5 sort modes | `DestinationsController::index` |
| Destination detail with photos, reviews, visitor info | `DestinationsController::show`, migrations |
| Related destinations on detail page | `DestinationsController::show` |
| Sitemap.xml and robots.txt | `web.php` inline routes |
| Customer registration and login | `RegisterController`, `LoginController` |
| Password reset by email | `PasswordResetController` |
| Session invalidation on credential change | `AuthenticateAccountSession`, `AccountSession` |
| Booking creation with optional voucher discount | `BookingController::store` |
| Payment deadline (24h, shortened for expiring vouchers) | `BookingController::store` |
| Midtrans Snap integration | `BookingController::createPaymentToken`, `midtransNotification` |
| Midtrans webhook verification (SHA512 signature + Status API double-check) | `BookingController::midtransNotification` |
| Payment status polling endpoint | `BookingController::status` |
| Auto-expire bookings after payment deadline | `BookingController::expireBookingIfNeeded`, `AutoCompleteBookings` |
| Auto-complete bookings after visit date | `CompleteEligibleBookings` |
| Customer self-cancellation (awaiting_payment only) | `BookingController::cancel` |
| Legacy manual bank transfer proof upload | `payments` table, `Payment` model |
| Admin booking status management | `Admin\BookingController::updateStatus` |
| Admin verify/resolve Midtrans payment attempts | `Admin\BookingController::verifyAttempt`, `resolveAttempt` |
| Tokenless payment recovery (scheduled) | `ReconcileMidtransPayment::recoverTokenlessPendingAttempts` |
| Voucher release on booking expiry/cancellation | `Booking::releaseVoucherReservation` |
| Voucher redemption on payment settlement | `ReconcileMidtransPayment::redeemVoucher` |
| Review submission with auto-moderation | `User\ReviewController::store`, `ReviewModeration` |
| Review moderation (approve/reject/unpublish/remove) | `ReviewLifecycle`, `Admin\ReviewController` |
| Review-reward voucher issuance on approval | `ReviewRewards::issueForApproval` |
| Voucher reward revocation by admin | `ReviewRewards::revoke` |
| Review reporting by customers | `User\ReviewReportController` |
| Moderation event audit log | `review_moderation_events` table, `ReviewAudit` service |
| Configurable auto-moderation rules (profanity, promotion, links, repetition, duplicates) | `ReviewModeration`, `ModerationRules`, `ModerationSettings` |
| Moderation preview endpoint | `Admin\ModerationSettingsController::preview` |
| System feedback (website satisfaction) collected with review | `SystemFeedback` model, `User\ReviewController::store` |
| In-app notifications for customers | `UserNotification`, `NotificationController` |
| Notification delivery queue (scheduled, 5-minute interval) | `ReviewNotifications`, `console.php` schedule |
| Review invitation notification after booking completion | `CompleteEligibleBookings::process`, `UserNotification::inviteForReview` |
| Save/unsave destinations | `SavedDestinationController` |
| Saved destinations listing | `SavedDestinationController::index` |
| Voucher listing page | `VoucherController` |
| Profile edit (name, photo) | `ProfileController::update` |
| Password change | `ProfileController::changePassword` |
| Admin dashboard with monthly analytics and charts | `DashboardController` |
| Dashboard CSV export | `DashboardController::exportSummary` |
| Booking CSV export | `Admin\BookingController::export` |
| System feedback CSV export | `SystemFeedbackController::export` |
| Article/information management (bilingual) | `Article` model, `Admin\ArticleController`, `InformationController` |
| Destination active toggle | `Admin\DestinationTicketController::toggleActive` |
| Customer suspend/reactivate with audit log | `UserController::updateCustomerAccess`, `customer_access_events` |
| Admin CRUD | `UserController` |
| Language switching (ID/EN) | `LangController`, session + cookie |
| 301 redirects for legacy Indonesian URL paths | `web.php` |
| Demo data isolation (global scope `ExcludeDemoRecords`) | `Booking`, `Review` models |
| Revenue split tracking (90% destination / 10% platform) | `BookingPriceCalculator`, `PaymentAttempt` |
| Bilingual review writing form | `user.reviews.create` view, `locale` column on `reviews` |
| Contact form with email dispatch | `ContactController`, `ContactInquiryMail` |

### 4.2 Limitations and Absent Features

| Item | Observation |
|------|-------------|
| **Email verification** | No email confirmation on registration. Accounts are active immediately. |
| **Social/OAuth login** | Not implemented. Email + password only. |
| **Payment account management UI** | `payment_accounts` table seeded via `PaymentAccountSeeder`; no admin UI for managing bank accounts found in routes. |
| **Multiple simultaneous bookings** | A customer can have multiple active (awaiting_payment) bookings, but only one voucher reservation per booking. |
| **Ticket inventory / capacity limits** | No per-destination ticket cap beyond `max:20` per booking. |
| **E-ticket / QR code generation** | No dedicated e-ticket page or QR code output. The booking detail page (`/pesan/{code}`) serves as the confirmation record. |
| **Search for bookings by customer** | No customer-facing booking search; profile page shows all bookings paginated. |
| **Admin-initiated refund processing** | The `refund_issued` / `refunded_at` fields exist and can be set via admin; there is no automated payment gateway refund — it is recorded manually. |
| **Notification read status for individual items** | All notifications visible on the page are batch-marked as read on visit. No single-mark endpoint. |
| **Review editing** | Customers cannot edit a submitted review; they can only resubmit after a rejection. |
| **Review likes / helpfulness voting** | Not implemented. |
| **Multi-language admin panel** | Admin panel is Indonesian only. |
| **Tour packages** | A `TourPackageSeeder` exists in `/database/seeders/` but there is no `tour_packages` table migration, no `TourPackage` model, and no routes for tour packages. This is a placeholder only. |
| **Destination availability calendar** | No date-specific availability; `availability_status` is a simple `available` / `temporarily_closed` toggle. |
| **Real-time notifications (WebSockets)** | Notifications are polled via `/notifications/unread-count`; no WebSocket/broadcasting. |

---

## 5. Business Rules

### 5.1 Booking Rules

1. Visit date must be today or in the future (WITA timezone).
2. Ticket quantity: 1–20 per booking.
3. Payment deadline is 24 hours from booking creation, reduced to voucher expiry if applicable.
4. Only one voucher may be applied per booking.
5. Voucher is locked (reserved) at booking creation and released if the booking expires, is cancelled, or if no ambiguous payment attempts remain.
6. Customer may cancel only while status is `awaiting_payment`.
7. Admin cannot set status to `paid` directly; it is set only by a verified Midtrans notification.
8. Admin can mark a booking `completed` only if payment evidence exists and visit date has passed.
9. Temporarily closed destinations block new bookings (UI redirect + server validation).
10. Inactive destinations (`is_active = false`) are not bookable.

### 5.2 Review Eligibility Rules

A review can be written when **all** of the following are true:
1. Booking status is `completed`.
2. Visit date is in the past (WITA).
3. The booking has verified payment evidence (a `PaymentAttempt` with `status = paid`, `transaction_id NOT NULL`, `reconciliation_issue IS NULL`, **or** a legacy `Payment` with `verification_status = valid`).
4. The booking is not refunded (`refund_issued = false` AND `refunded_at IS NULL`).
5. The booking is not a demo record.
6. No prior review exists that is not `rejected`.

**Review reward eligibility** requires, additionally:
- No prior reward issuance for the booking.
- A `SystemFeedback` record exists for the booking (the customer submitted a website satisfaction score).
- The review event history for the booking shows no prior approval or unpublish event.

### 5.3 Review Reward Vouchers

- Issued automatically when a review is approved and reward conditions are met.
- One voucher per booking.
- Discount: 300 basis points (3%) off a future booking subtotal.
- Validity: 30 days from issuance.
- Code format: `REVIEW-XXXXXXXXXX` (10 random uppercase chars).
- Revocable by admin if not yet reserved or redeemed.
- Revocation sends a customer notification.

### 5.4 Auto-Moderation Rules (Hybrid Mode)

| Rule | Default Threshold | Description |
|------|-------------------|-------------|
| `profanity` | word list | Detects Indonesian and English profanity with leet-speak substitution variants |
| `promotion` | 2 keywords | Detects promotional phrases (ID + EN keyword lists) |
| `links` | 2 links | Detects external URLs including shorteners; own domain excluded |
| `repetition` | 6 repetitions | Detects word/phrase repetition and character spam |
| `duplicates` | 2 matches | Same comment text across recent reviews (requires a co-occurring promo/link signal) |

In `hybrid` mode: no matches → automatic approval; any match → flagged for manual admin review.
In `manual` mode: all reviews are queued for manual review.

### 5.5 Revenue Split

- 90% of `subtotal_amount` goes to `destination_revenue_amount`.
- Remainder of `total_amount` minus `destination_revenue_amount` = `commission_amount` (Bali Scenic's net).
- Split is applied at booking creation and copied to each `PaymentAttempt`.

---

## 6. Pages, Interfaces, and Navigation

### 6.1 Public Pages (Guest + Customer)

| URL | View | Description |
|-----|------|-------------|
| `/` | `home.blade.php` | Homepage: featured destinations (up to 3, varied category), discover more (up to 3), latest visitor reviews |
| `/destinations` | `destinations/index.blade.php` | Destination catalog with search, category filter, sort (recommended, highest rated, most popular, price asc/desc), save-button for logged-in customers |
| `/destinations/{slug}` | `destinations/show.blade.php` | Destination detail: cover photo + gallery, bilingual content, ticket price, ticket description, visitor info (hours, days, address, map, facilities, guidelines), approved reviews with rating breakdown, related destinations, booking CTA |
| `/about` | `about.blade.php` | Team/project information |
| `/information` | `information/index.blade.php` | Article listing (important articles separated) |
| `/information/{slug}` | `information/show.blade.php` | Single article |
| `/contact` | `contact.blade.php` | Contact form + support email/phone |
| `/terms` | `legal/terms.blade.php` | Terms of service |
| `/privacy` | `legal/privacy.blade.php` | Privacy policy |
| `/login` | `auth/login.blade.php` | Customer login (email + password) |
| `/daftar` | `auth/register.blade.php` | Customer registration |
| `/forgot-password` | `auth/forgot-password.blade.php` | Password reset request |
| `/reset-password/{token}` | `auth/reset-password.blade.php` | Password reset form |

### 6.2 Customer-Only Pages (require `auth.user`)

| URL | View | Description |
|-----|------|-------------|
| `/profile` | `user/profile/index.blade.php` | Profile overview: name, photo, unread notification count |
| `/profile/edit` | `user/profile/edit.blade.php` | Edit name and profile photo |
| `/profile/bookings` | `user/profile/bookings.blade.php` | Paginated booking history with status, review state, earned voucher |
| `/profile/change-password` | `user/profile/change-password.blade.php` | Change password form |
| `/pesan` | `bookings/create.blade.php` | Booking creation form |
| `/pesan/{code}` | `bookings/show.blade.php` | Booking detail + payment UI (Midtrans Snap widget) |
| `/saved-destinations` | `user/saved-destinations/index.blade.php` | Saved destination list |
| `/my-vouchers` | `user/vouchers/index.blade.php` | Voucher wallet |
| `/ulasan/tulis` | `user/reviews/create.blade.php` | Write review form (with website feedback section) |
| `/notifications` | `user/notifications/index.blade.php` | Notification inbox |

### 6.3 Admin Pages (require `admin` middleware)

| URL | View | Description |
|-----|------|-------------|
| `/admin/login` | `admin/auth/login.blade.php` | Admin login |
| `/admin/dashboard` | `admin/dashboard/index.blade.php` | Analytics dashboard |
| `/admin/destinasi` | `admin/destination-tickets/index.blade.php` | Destination list |
| `/admin/destinasi/tambah` | `admin/destination-tickets/form.blade.php` | Create destination |
| `/admin/destinasi/{id}/edit` | `admin/destination-tickets/form.blade.php` | Edit destination |
| `/admin/pemesanan` | `admin/bookings/index.blade.php` | Booking list |
| `/admin/pemesanan/{id}` | `admin/bookings/show.blade.php` | Booking detail |
| `/admin/ulasan` | `admin/reviews/index.blade.php` | Review list + moderation actions |
| `/admin/review-reports` | `admin/reviews/reports.blade.php` | Customer reports |
| `/admin/review-audit` | `admin/reviews/audit.blade.php` | Moderation event log |
| `/admin/review-moderation` | `admin/reviews/settings.blade.php` | Moderation settings |
| `/admin/system-feedback` | `admin/system-feedback/index.blade.php` | Website feedback |
| `/admin/users` | `admin/users/index.blade.php` | Customer list |
| `/admin/users/administrators` | `admin/users/index.blade.php` | Admin list |
| `/admin/users/{id}/details` | `admin/users/customer.blade.php` | Customer detail + access events |
| `/admin/users/tambah` | `admin/users/form.blade.php` | Create admin |
| `/admin/users/{id}/edit` | `admin/users/form.blade.php` | Edit admin |
| `/admin/articles` | `admin/articles/index.blade.php` | Article list |
| `/admin/articles/create` | `admin/articles/form.blade.php` | Create article |
| `/admin/articles/{id}/edit` | `admin/articles/form.blade.php` | Edit article |

### 6.4 JSON API Endpoints

| Method + URL | Purpose | Auth |
|---|---|---|
| `POST /bahasa/{id\|en}` | Switch language | None |
| `GET /pesan/{code}/status` | Poll booking/payment status | Customer |
| `POST /pesan/{code}/payment/token` | Request Midtrans Snap token | Customer |
| `POST /midtrans/notification` | Midtrans webhook | None (signature-verified) |
| `GET /notifications/unread-count` | Notification badge count | Customer |
| `POST /saved-destinations/{id}` | Save destination | Customer (JSON if `Accept: application/json`) |
| `DELETE /saved-destinations/{id}` | Unsave destination | Customer (JSON if `Accept: application/json`) |
| `GET /admin/review-moderation/settings` | Get current moderation settings | Admin |
| `PATCH /admin/review-moderation/settings` | Update moderation settings | Admin |
| `POST /admin/review-moderation/settings/preview` | Preview moderation decision | Admin |
| `GET /admin/review-moderation/settings/history` | Moderation change history | Admin |

### 6.5 Navigation Structure

**Public header navigation:** Home, Destinations, Information, About, Contact; Login / Register (guest) or Profile dropdown + Notifications (customer).

**Customer sidebar (`_sidebar.blade.php`):** Profile, Bookings, Saved Destinations, Vouchers, Change Password.

**Admin sidebar:** Dashboard, Destinations, Bookings, Reviews (with sub-items: Review List, Reports, Audit, Moderation), System Feedback, Users (Customers / Admins), Articles.

---

## 7. Scheduled Tasks

| Schedule | Command / Closure | Purpose |
|----------|------------------|---------|
| Every minute | `bookings:auto-complete` | Complete `paid` bookings past their visit date; send review invitations |
| Every 5 minutes | `review-notifications` | Deliver pending review notifications from outbox |
| Every 5 minutes | `midtrans-reconcile-released-vouchers` | Re-attempt reconciliation for `paid` attempts with `voucher_unavailable` issue |
| Every 5 minutes | `midtrans-recover-tokenless-attempts` | Recover pending payment attempts with no Snap token (up to 3 retries, 300 s cooldown) |

---

## 8. Localization

- Languages: Indonesian (`id`, default) and English (`en`).
- Stored: session key `locale` + `app_locale` cookie (1-year expiry).
- Language files: `lang/id/*.php`, `lang/en/*.php`, `lang/id.json`.
- Destination and article content is bilingual with fallback to the other language.
- Notifications store a `translation` JSON payload rendered at display time.
- Admin panel is Indonesian only.

---

## 9. File Structure Summary

```
app/
  Actions/                 — CompleteEligibleBookings
  Console/Commands/        — AutoCompleteBookings, ProvisionAdministrator
  Http/
    Controllers/
      Admin/               — AuthController, BookingController, DashboardController,
                             DestinationTicketController, ModerationSettingsController,
                             ReviewController, ReviewAuditController, ReviewReportController,
                             ReviewRewardController, SystemFeedbackController, UserController,
                             ArticleController
      Auth/                — LoginController, RegisterController, PasswordResetController
      User/                — NotificationController, ProfileController, ReviewController,
                             ReviewReportController, SavedDestinationController, VoucherController
      (root)               — AboutController, BookingController, ContactController,
                             DestinationsController, HomeController, InformationController,
                             LangController
    Middleware/            — AdminMiddleware, AuthUserMiddleware, AuthenticateAccountSession,
                             SetLocale, SetPublicCacheHeaders
  Models/                  — Article, Booking, Destination, DestinationPhoto, Payment,
                             PaymentAccount, PaymentAttempt, Review, ReviewReport,
                             SavedDestination, SystemFeedback, User, UserNotification, Voucher
  Services/
    Moderation/            — ModerationRules, ModerationSettings, ReviewAudit,
                             ReviewLifecycle, ReviewModeration, ReviewNotifications, ReviewRewards
    BookingPriceCalculator, MidtransPaymentStatus, ReconcileMidtransPayment
  Support/                 — AccountSession, BaliTime, CsvCell, CustomerAuthenticationRedirect,
                             HtmlSanitizer, Media, NotificationText, PhotoUpload,
                             ReviewAuditText, Rupiah
database/
  migrations/              — 30 migration files (chronological schema history)
  seeders/                 — DestinationSeeder, DestinationTicketSeeder, ArticleSeeder,
                             PaymentAccountSeeder, DemoReviewSeeder, etc.
resources/views/           — Blade templates per module
routes/
  web.php                  — Public + customer routes
  admin.php                — Admin routes (prefixed /admin, included from web.php)
  console.php              — Scheduled tasks
lang/
  id/ + en/                — Translation files
```

---

## 10. Seed Data — Destinations

From `DestinationTicketSeeder.php`, the following destinations are defined (not all active by default):

| Name | Slug | Category | Price (IDR) | Active |
|------|------|----------|-------------|--------|
| Pantai Kelingking | `pantai-kelingking` | Pantai | 15,000 | ❌ |
| Sawah Terasering Jatiluwih | `sawah-terasering-jatiluwih` | Sawah Terasering | 20,000 | ✅ |
| Gunung Batur | `gunung-batur` | Gunung | 50,000 | ✅ |
| Air Terjun Sekumpul | `air-terjun-sekumpul` | Air Terjun | 20,000 | ✅ |
| Danau Beratan Bedugul | `danau-beratan-bedugul` | Danau | 30,000 | ❌ |
| Air Terjun Nungnung | `air-terjun-nungnung` | Air Terjun | 15,000 | ❌ |
| Pantai Pasir Putih Candidasa | `pantai-pasir-putih-candidasa` | Pantai | 15,000 | ❌ |
| Hutan Mangrove Ngurah Rai | `hutan-mangrove-ngurah-rai` | Hutan | 15,000 | ❌ |

Additional destinations and enrichment data may be seeded via `ContentEnrichmentSeeder`, `DestinationContentRefinementSeeder`, `DestinationPhotographySeeder`, and `DestinationVisitorInfoSeeder`.

---

## 11. Team

Defined in `AboutController.php`:

| Name | Role |
|------|------|
| Gede Yodyananta | Project Lead & Backend |
| I Ketut Ari Sudiantara | Backend Developer |
| I Komang Panji Maha Wiryantha | Frontend Developer |
| I Wayan Gede Andhika Iswayana | UI/UX & Frontend |


---

*This report reflects the state of the codebase as found in the workspace. No application code, database, or configuration was modified.*
