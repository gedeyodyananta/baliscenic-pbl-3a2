# DIAGRAM_AUDIT.md — Bali Scenic UML & ERD Documentation

**Generated:** 2026-12 (codebase state at time of audit)
**PlantUML version:** 1.2024.8
**Source of truth:** [System audit](../testing/SYSTEM_AUDIT.md) + live source code (routes, controllers, models, services, migrations)
**Scope:** Documentation only. No application code, migrations, or database records were modified.

---

## 1. Diagram Inventory

| # | File (sans extension) | Type | Description |
|---|----------------------|------|-------------|
| 01 | `01-flowmap-manual` | Flowmap | Proses manual sebelum sistem (swimlane) |
| 02 | `02-flowmap-system` | Flowmap | Proses usulan sistem Bali Scenic (swimlane) |
| 03 | `03-usecase` | Use Case | Semua aktor dan 38 use case (UC-01..UC-38) |
| 04 | `04-activity-login` | Activity | Alur login pelanggan & admin, session snapshot |
| 05 | `05-activity-booking` | Activity | Alur pemesanan tiket, reservasi voucher |
| 06 | `06-activity-payment` | Activity | Alur pembayaran Midtrans Snap end-to-end |
| 07 | `07-activity-review` | Activity | Submit ulasan + auto-moderation + reward |
| 08 | `08-activity-review-admin` | Activity | Moderasi manual ulasan oleh admin |
| 09 | `09-activity-destination` | Activity | CRUD destinasi oleh admin |
| 10 | `10-sequence-login` | Sequence | Login + AuthenticateAccountSession |
| 11 | `11-sequence-booking` | Sequence | Pemesanan + voucher reservation + cancel |
| 12 | `12-sequence-payment` | Sequence | Snap token, webhook, reconciliation, polling |
| 13 | `13-sequence-review` | Sequence | Submit → auto-mod → approve/reward/notify |
| 14 | `14-sequence-destination` | Sequence | Admin CRUD destinasi + file storage |
| 15 | `15-class-diagram` | Class | Models, Services, Controllers, Middleware, Support |
| 16 | `16-erd` | ERD | Semua tabel fisik + kolom + FK + cardinality |
| 17 | `17-state-booking` | State Machine | Siklus hidup booking (6 status + transisi valid) |
| 18 | `18-architecture` | Architecture | Arsitektur sistem (server, DB, Midtrans, scheduler) |
| 19 | `19-navigation` | Navigation | Struktur navigasi (publik, pelanggan, admin) |

---

## 2. Output Files Per Diagram

| Diagram | .puml | .png (KB) | .svg (KB) | Status |
|---------|-------|-----------|-----------|--------|
| 01-flowmap-manual | ✅ | 84.7 | 20.3 | OK |
| 02-flowmap-system | ✅ | 233.2 | 43.9 | OK |
| 03-usecase | ✅ | 453.1 | 48.5 | OK |
| 04-activity-login | ✅ | 60.7 | 17.3 | OK |
| 05-activity-booking | ✅ | 123.9 | 34.7 | OK |
| 06-activity-payment | ✅ | 242.2 | 60.9 | OK |
| 07-activity-review | ✅ | 194.0 | 42.2 | OK (fixed) |
| 08-activity-review-admin | ✅ | 103.5 | 24.4 | OK |
| 09-activity-destination | ✅ | 105.3 | 28.3 | OK |
| 10-sequence-login | ✅ | 126.8 | 27.5 | OK |
| 11-sequence-booking | ✅ | 175.8 | 33.8 | OK |
| 12-sequence-payment | ✅ | 260.1 | 44.2 | OK |
| 13-sequence-review | ✅ | 297.3 | 50.9 | OK |
| 14-sequence-destination | ✅ | 204.2 | 46.4 | OK |
| 15-class-diagram | ✅ | 808.0 | 202.8 | OK (fixed) |
| 16-erd | ✅ | 375.4 | 82.3 | OK |
| 17-state-booking | ✅ | 146.8 | 23.1 | OK |
| 18-architecture | ✅ | 284.4 | 54.5 | OK |
| 19-navigation | ✅ | 194.8 | 45.6 | OK |

Validation method: SVG text scanned for `Syntax Error`, `syntax error`, `PlantUML.*error`, and `From.*\.puml.*line` markers. FAIL count: **0**. OK count: **19/19**.

---

## 3. Rendering Errors Found and Corrected

### 3.1 `07-activity-review.puml` — Multi-branch `else` in Activity Diagram

**Error location:** Line 30 (original).
**PlantUML error message:** `Syntax Error? (line N)` — rendered as green error image.

**Root cause:** PlantUML activity diagram `if/else/endif` supports exactly two branches. The original source used three `else` branches on a single `if` block:
```
if (Status = ELIGIBLE?) then (ya)
  ...
else (SUBMITTED)   ← branch 2
  stop
else (UPCOMING)    ← branch 3 — ILLEGAL
  stop
else (UNAVAILABLE) ← branch 4 — ILLEGAL
  stop
endif
```

**Fix applied:** Converted to nested `if/elseif/else/endif`:
```
if (Status = ELIGIBLE?) then (ya)
  ...
else (tidak eligible)
  if (Status = SUBMITTED?) then (ya)
    stop
  elseif (Status = UPCOMING?) then (ya)
    stop
  else (UNAVAILABLE)
    stop
  endif
endif
```
**Source reference:** `app/Models/Booking.php` — `reviewEligibilityState()` returns four states: `eligible`, `submitted`, `upcoming`, `unavailable`.

---

### 3.2 `15-class-diagram.puml` — Missing closing quote in relationship multiplicity

**Error location:** Lines 510–512 (original).
**PlantUML error message:** `[From 15-class-diagram.puml (line 510)] Syntax Error?` — rendered as green error image.

**Root cause:** Three relationship lines had an unclosed `"` in the right-side multiplicity:
```puml
Booking "1" --> "0..1 Review : menghasilkan       ← missing closing "
Booking "1" --> "0..1 SystemFeedback : memiliki   ← missing closing "
Booking "0..1" --> "0..1 Voucher : menggunakan    ← missing closing "
```

**Fix applied:** Added missing closing quotes:
```puml
Booking "1" --> "0..1" Review : menghasilkan
Booking "1" --> "0..1" SystemFeedback : memiliki
Booking "0..1" --> "0..1" Voucher : menggunakan
```
**Source reference:** `app/Models/Booking.php` — `review()` HasOne, `systemFeedback()` HasOne, `voucher()` BelongsTo (nullable).

---

## 4. Source Code References

### Actors
| Actor | Source | Notes |
|-------|--------|-------|
| Tamu (Guest) | `routes/web.php` public group | No DB role; unauthenticated users |
| Pelanggan (Customer) | `User::ROLE_CUSTOMER`, `AuthUserMiddleware` | `role = customer` in `users` table |
| Admin | `User::ROLE_ADMIN`, `AdminMiddleware` | `role = admin` in `users` table |
| Midtrans | `BookingController`, `MidtransPaymentStatus`, `ReconcileMidtransPayment` | External payment gateway |

### Booking Status Machine (diagram 17)
Source: `app/Models/Booking.php` — constants `STATUS_*`, `allowedAdminStatuses()`, `canBeCancelledByCustomer()`.
Key rule: status `paid` can only be set by `ReconcileMidtransPayment::applySettlement()` via verified webhook. `Admin\BookingController::updateStatus()` explicitly blocks the `paid` transition.

### Payment Channels (diagrams 06, 12)
- **Primary:** Midtrans Snap — `PaymentAttempt`, `BookingController::createPaymentToken`, `midtransNotification`, webhook SHA512 verification + Status API double-check. Source: `app/Services/MidtransPaymentStatus.php`, `ReconcileMidtransPayment.php`.
- **Legacy:** Manual bank transfer — `Payment` model, `payment_accounts` table. Still present in schema; admin verifies `verification_status`. Source: `database/migrations/2026_01_01_000006_create_pembayaran_table.php`.

### Voucher Lifecycle (diagrams 05, 11, 12, 13)
Source: `app/Models/Voucher.php`, `BookingController::store`, `ReconcileMidtransPayment::redeemVoucher`, `Booking::releaseVoucherReservation`.
- Reserved at booking creation (`current_booking_id`, `reserved_at`).
- Redeemed at Midtrans settlement (`redeemed_at`).
- Released if booking expires/cancels with no ambiguous pending attempts.
- Discount: 300 basis points (3%) of subtotal. Source: `BookingPriceCalculator.php`.

### Review Moderation (diagrams 07, 08, 13)
Source: `app/Services/Moderation/ReviewModeration.php`, `ModerationRules.php`, `ReviewLifecycle.php`, `ReviewRewards.php`.
- Modes: `hybrid` (auto-approve if no rule match) or `manual` (all flagged).
- Rules: profanity, promotion, links, repetition, duplicates.
- Reward: 300bp voucher, 30-day expiry, requires `SystemFeedback` to exist.

### Revenue Split (diagram 15)
Source: `app/Services/BookingPriceCalculator.php` — 90% `destination_revenue_amount`, remainder `commission_amount`.

### Session Security (diagrams 04, 10)
Source: `app/Support/AccountSession.php`, `app/Http/Middleware/AuthenticateAccountSession.php`.
- `auth_version` UUID rotated on credential change (`email`, `username`, `password`, `role`, `is_active`).
- Snapshot stored in session; mismatch forces logout.

---

## 5. Database Schema Verification

Schema verified against all 30 migration files in `database/migrations/`. Key checks:

| Table | Verified Columns / Constraints |
|-------|-------------------------------|
| `users` | PK `id`, `role enum(customer,admin)`, `is_active bool`, `auth_version uuid nullable` (migration 2026_12_04_000008) |
| `destinations` | `availability_status enum(available,temporarily_closed)` (migration 2026_11_27_025731), bilingual fields (_en suffix), `ticket_description_id/en` (2026_12_04_000011), visitor info fields (2026_12_08_000001) |
| `bookings` | `booking_code varchar(20) UNIQUE`, `status varchar(30)` (renamed from enum in 2026_11_26_000002), `voucher_id FK nullable`, `subtotal/discount/revenue/commission` (2026_12_02_000001), `is_demo bool` (2026_12_04_000012) |
| `payment_attempts` | `order_id UNIQUE`, `transaction_id UNIQUE nullable`, `reconciliation_issue varchar(40) nullable` (2026_12_04_000007), financial snapshot columns (2026_12_02_000001) |
| `payments` | Legacy table. `verification_status enum(menunggu,valid,tidak_valid)` |
| `reviews` | `booking_id FK UNIQUE` (one review per booking), `rejection_reason`, `locale`, `unpublished_at`, `is_demo bool`, soft deletes (2026_12_04_000001, 2026_12_04_000012) |
| `vouchers` | `review_id FK UNIQUE`, `source_booking_id FK UNIQUE`, `current_booking_id FK UNIQUE nullable`, `discount_basis_points smallint default 300` |
| `review_moderation_events` | Soft references (no FK constraints) — intentional, allows records to outlive source rows |
| `review_notification_outbox` | `event_id bigint PK`, `translation json nullable` (2026_12_04_000006) |
| `user_notifications` | `completion_booking_id UNIQUE`, `review_invitation_booking_id UNIQUE`, `review_event_id UNIQUE`, `is_duplicate bool`, `translation json` |
| `saved_destinations` | `UNIQUE(user_id, destination_id)` |
| `review_reports` | `UNIQUE(review_id, reporter_id)`, `review_snapshot json nullable` (2026_12_04_000005) |
| `articles` | `is_important bool` (migration 2026_11_27_040000), bilingual title/excerpt/content/category |
| `customer_access_events` | No `updated_at` (append-only audit log) |

---

## 6. Mapping to DPL Figure Numbers

Suggested figure numbers for the Software Design (DPL) document:

| DPL Figure | Diagram File | Description |
|-----------|--------------|-------------|
| Gambar 3.1 | `01-flowmap-manual` | Flowmap proses manual (eksisting) |
| Gambar 3.2 | `02-flowmap-system` | Flowmap proses usulan sistem |
| Gambar 3.3 | `03-usecase` | Use Case Diagram |
| Gambar 3.4 | `04-activity-login` | Activity Diagram — Login |
| Gambar 3.5 | `05-activity-booking` | Activity Diagram — Pemesanan |
| Gambar 3.6 | `06-activity-payment` | Activity Diagram — Pembayaran |
| Gambar 3.7 | `07-activity-review` | Activity Diagram — Ulasan & Auto-Moderasi |
| Gambar 3.8 | `08-activity-review-admin` | Activity Diagram — Moderasi Manual Admin |
| Gambar 3.9 | `09-activity-destination` | Activity Diagram — Manajemen Destinasi |
| Gambar 3.10 | `10-sequence-login` | Sequence Diagram — Login |
| Gambar 3.11 | `11-sequence-booking` | Sequence Diagram — Pemesanan |
| Gambar 3.12 | `12-sequence-payment` | Sequence Diagram — Pembayaran |
| Gambar 3.13 | `13-sequence-review` | Sequence Diagram — Ulasan |
| Gambar 3.14 | `14-sequence-destination` | Sequence Diagram — Manajemen Destinasi |
| Gambar 3.15 | `15-class-diagram` | Class Diagram |
| Gambar 3.16 | `16-erd` | Entity Relationship Diagram |
| Gambar 3.17 | `17-state-booking` | State Machine — Siklus Pemesanan |
| Gambar 3.18 | `18-architecture` | Diagram Arsitektur Sistem |
| Gambar 3.19 | `19-navigation` | Diagram Struktur Navigasi |

---

## 7. Consistency Decisions

| Decision | Rationale |
|----------|-----------|
| Tiga aktor manusia: Tamu, Pelanggan, Admin | Tamu = unauthenticated; Pelanggan/Admin = dua role DB. Konsisten dengan `users.role enum`. |
| Midtrans sebagai aktor sistem eksternal | Memiliki Snap API, Status API, dan webhook — tiga interaksi terpisah dengan sistem. |
| Tidak ada aktor "e-ticket" atau QR code | Tidak diimplementasikan dalam kode. Halaman `/pesan/{code}` adalah bukti pemesanan digital. |
| `awaiting_verification` dipertahankan di state machine | Jalur legacy manual masih ada di skema (`payments` table) meski jarang dipakai. |
| Voucher reward tidak diterbitkan tanpa `SystemFeedback` | Dikonfirmasi dari `ReviewRewards::issueForApproval()` — `SystemFeedback::where('booking_id')->exists()` wajib true. |
| `is_demo` global scope pada Booking dan Review | `ExcludeDemoRecords` scope aktif secara default; diagram tidak menampilkan data demo. |
| Legacy Indonesian column names tidak tampil di ERD | Skema sudah di-rename ke English oleh migration 2026_11_26_000002; ERD menggunakan nama kolom fisik saat ini. |

---

## 8. Unresolved Discrepancies

| # | Item | Note |
|---|------|------|
| 1 | `page_contents` table (migration 2026_11_26_000004) | Tabel dibuat oleh migrasi tetapi tidak ada model, controller, atau route yang menggunakannya. Dicantumkan dalam ERD sebagai entitas tanpa relasi. |
| 2 | `TourPackageSeeder` | Seeder ada tetapi tidak ada tabel, model, atau rute tour packages. Bukan fitur aktif. |
| 3 | `review_notification_outbox` tidak memiliki model Eloquent | Diakses langsung via `DB::table()` di `ReviewNotifications` service. ERD mencantumkan kolom fisik dari migrasi. |
| 4 | `review_reward_issuances` tidak memiliki model Eloquent | Diakses via `DB::table()`. ERD mencantumkan kolom fisik dari migrasi 2026_12_04_000002. |
| 5 | `customer_access_events` tidak memiliki model Eloquent | Diakses via `DB::table()` di `UserController`. |
| 6 | Admin panel tidak mendukung pengelolaan `payment_accounts` via UI | Tabel ada dan ada seeder (`PaymentAccountSeeder`), tetapi tidak ada route admin untuk CRUD rekening pembayaran. |

---

## 9. Rendering Validation Results

**Tool:** PlantUML 1.2024.8, Java HotSpot 64-bit, Windows
**Method:** Rendered each `.puml` to `.png` and `.svg`. SVG text searched for error markers: `Syntax Error`, `syntax error`, `PlantUML.*error`, `From.*\.puml.*line`.

| Result | Count |
|--------|-------|
| OK (valid diagram) | **19** |
| FAIL (syntax error image) | **0** |
| EMPTY (zero-byte output) | **0** |

All 19 diagrams rendered successfully in both PNG and SVG formats.

---

## 10. Simplified Diagrams (docs/diagrams/simplified/)

Created for academic PBL report per lecturer preference: clarity over completeness, Indonesian labels, monochrome, A4-optimised.

### Inventory

| # | File | Type | Replaces / Merges |
|---|------|------|-------------------|
| S01 | `S01-flowmap-manual` | Flowmap | `01-flowmap-manual` (trimmed) |
| S02 | `S02-flowmap-system` | Flowmap | `02-flowmap-system` (trimmed) |
| S03 | `S03-usecase` | Use Case | `03-usecase` (38 UC → 7 UC) |
| S04 | `S04-activity-booking-payment` | Activity | `05-activity-booking` + `06-activity-payment` merged |
| S05 | `S05-activity-review` | Activity | `07-activity-review` + `08-activity-review-admin` merged |
| S06 | `S06-sequence-booking-payment` | Sequence | `11-sequence-booking` + `12-sequence-payment` merged |
| S07 | `S07-sequence-review` | Sequence | `13-sequence-review` simplified |
| S08 | `S08-class` | Class | `15-class-diagram` (core domain only) |
| S09 | `S09-erd-core` | ERD | `16-erd` (core tables only; full ERD retained as supplement) |
| S10 | `S10-architecture` | Architecture | `18-architecture` simplified |
| S11 | `S11-navigation` | Navigation | `19-navigation` simplified |

Omitted from simplified set (retained as supplementary reference in `docs/diagrams/`):
- `04-activity-login` → login detail not required at PBL level
- `09-activity-destination` → admin CRUD detail
- `10-sequence-login` → login sequence detail
- `14-sequence-destination` → admin CRUD sequence
- `17-state-booking` → state machine retained as Gambar A.1

### Simplified Rendering Validation

| Diagram | SvgKB | PngKB | Status |
|---------|-------|-------|--------|
| S01-flowmap-manual | 15.2 | 57.3 | OK |
| S02-flowmap-system | 15.7 | 68.4 | OK |
| S03-usecase | 20.0 | 110.5 | OK |
| S04-activity-booking-payment | 17.0 | 62.1 | OK |
| S05-activity-review | 13.3 | 44.9 | OK |
| S06-sequence-booking-payment | 14.6 | 52.8 | OK |
| S07-sequence-review | 15.0 | 54.5 | OK |
| S08-class | 29.7 | 62.3 | OK |
| S09-erd-core | 30.2 | 82.8 | OK |
| S10-architecture | 15.9 | 63.6 | OK |
| S11-navigation | 21.0 | 87.5 | OK |

FAIL count: **0**. OK count: **11/11**.

### Use Case Mapping

Full 38-to-7 mapping with functional requirements: `docs/diagrams/simplified/UC_MAPPING.md`

### DPL Figure Numbers (Simplified)

| Gambar DPL | File |
|------------|------|
| Gambar 3.1 | S01-flowmap-manual |
| Gambar 3.2 | S02-flowmap-system |
| Gambar 3.3 | S03-usecase |
| Gambar 3.4 | S04-activity-booking-payment |
| Gambar 3.5 | S05-activity-review |
| Gambar 3.6 | S06-sequence-booking-payment |
| Gambar 3.7 | S07-sequence-review |
| Gambar 3.8 | S08-class |
| Gambar 3.9 | S09-erd-core |
| Gambar 3.10 | S10-architecture |
| Gambar 3.11 | S11-navigation |
| Gambar A.1 | 17-state-booking (suplemen) |
| Gambar A.2 | 16-erd (suplemen, skema fisik lengkap) |
| Gambar A.3 | 15-class-diagram (suplemen, detail teknis) |

### Accuracy Checks

| Item | Verification |
|------|-------------|
| Primary payment = Midtrans Snap | Confirmed. Manual transfer not shown as primary in S04/S06. |
| No dedicated e-ticket or QR code | Confirmed. Not in source code; not in diagrams. |
| No daily ticket quota / capacity limit | Confirmed. Not implemented in source. |
| Booking status transitions | S04 shows awaiting_payment → paid → completed + expired/cancelled paths. Source: `Booking::STATUS_*` constants. |
| Payment double-verification | S06 shows Midtrans webhook + Status API double-check. Source: `BookingController::midtransNotification`. |
| Voucher reward note | S08 class diagram includes note: 3% discount, 30 days. Source: `Voucher::DISCOUNT_BASIS_POINTS = 300`, `ReviewRewards::issueForApproval`. |
| Three actors + Midtrans external | S03 uses Wisatawan (Guest), Customer, Admin, Midtrans. Consistent with `users.role` values. |
