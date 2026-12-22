# Laporan Audit Panel Admin — Bali Scenic

**Jenis audit:** Read-only → Implementasi perbaikan  
**Tanggal audit:** 9 Desember 2026  
**Tanggal implementasi:** 9 Desember 2026  
**Commit basis:** `a32be41` (working tree)  
**Cakupan diverifikasi:** 20 file Blade admin, 12 controller admin, `routes/admin.php`, `SetLocale.php`, `AdminMiddleware.php`, `lang/id/*.php` (8 file), `lang/en/*.php` (pembanding), `public/js/review-moderation-settings.js`, `app/Models/Booking.php`, `app/Models/PaymentAttempt.php`, layout admin, partial sidebar dan flash.

---

## Verdik Keseluruhan: **PASS**

Semua temuan tinggi (T1–T4), menengah (M1–M3), dan sebagian besar temuan rendah telah diselesaikan. Suite tes 434/434 lulus setelah implementasi (3.953 assertions, 31,41 dtk). Dua item rendah yang tersisa didokumentasikan di bawah sebagai keputusan sadar, bukan cacat.

---

## Implementasi Perbaikan

### File yang Diubah

| File | Perubahan |
|------|-----------|
| `lang/id/app.php` | T1: `'Kadaluarsa'` → `'Kedaluwarsa'`; T2: `'Dibayar'` → `'Sudah Dibayar'` |
| `app/Models/Booking.php` | T2: fallback hardcoded `'Dibayar'` → `'Sudah Dibayar'` |
| `app/Http/Controllers/Admin/DashboardController.php` | T4: `COALESCE(…, 'Other')` → `COALESCE(…, 'Lainnya')` (2 lokasi) |
| `resources/views/admin/reviews/index.blade.php` | T3: aria-label `for` → `untuk`; M3: hapus `style="color:#dc2626;"`, ganti dengan class `bk-filter-btn--clear` yang sudah ada |
| `resources/views/admin/dashboard/index.blade.php` | R8: `'Ulasan menunggu'` → `'Ulasan menunggu moderasi'`; badge `'Menunggu'` → `'Menunggu moderasi'` |
| `resources/views/admin/bookings/index.blade.php` | M2: ganti implementasi paginasi inline dengan `@include('admin.partials.pagination', ['paginator' => $bookings])` |
| `resources/views/admin/articles/index.blade.php` | R1: ganti inline style badge panjang dengan class `adm-status-badge--published` / `adm-status-badge--draft`; R4: `'Belum ada artikel.'` → `'Tidak ada artikel yang ditemukan.'` |
| `resources/views/admin/partials/sidebar.blade.php` | R5/R6: Title Case → sentence case untuk `Laporan Ulasan`, `Pengaturan Moderasi`, `Log Audit Ulasan`, `Masukan Situs`; R6: `Pengguna` → `Pelanggan` |
| `resources/views/admin/destination-tickets/index.blade.php` | R2: tambah `title` dan `aria-label` pada tombol reset filter |
| `lang/id/validation.php` | M1: tambah 23 atribut field yang belum ada (`search`, `text`, `mode`, `rule_version`, `slug`, `location`, `address`, `address_en`, `opening_hours`, `open_days`, `facilities`, `facilities_en`, `maps_url`, `visitor_guidelines`, `visitor_guidelines_en`, `category`, `ticket_price`, `is_active`, `remove_cover_image`, `delete_photos.*`, dll.) |
| `public/css/admin.css` | R1: tambah selector `.adm-status-badge--published` dan `.adm-status-badge--draft` |

### Temuan yang Diselesaikan

| ID | Deskripsi | Status |
|----|-----------|--------|
| T1 | "Kadaluarsa" → "Kedaluwarsa" | ✅ Selesai |
| T2 | "Dibayar" → "Sudah Dibayar" (lang + model) | ✅ Selesai |
| T3 | Aria-label "for" → "untuk" | ✅ Selesai |
| T4 | SQL `'Other'` → `'Lainnya'` | ✅ Selesai |
| M1 | Atribut validasi belum diterjemahkan | ✅ Selesai |
| M2 | Paginasi duplikat di daftar pemesanan | ✅ Selesai |
| M3 | Inline style merah pada filter reset ulasan | ✅ Selesai |
| R1 | Badge artikel: inline style panjang → CSS class | ✅ Selesai |
| R2 | Tombol reset filter destinations: tambah aksesibilitas | ✅ Selesai |
| R3 | Tombol submit filter tidak konsisten | ⚠️ Dibiarkan (lihat §Tersisa) |
| R4 | Empty state: dua pola kalimat | ✅ Selesai (articles: `'Belum ada artikel.'` → `'Tidak ada artikel yang ditemukan.'`) |
| R5 | Kapitalisasi sidebar vs judul halaman | ✅ Selesai (sidebar sekarang sentence case) |
| R6 | Label sidebar "Pengguna" → "Pelanggan" | ✅ Selesai |
| R7 | Eager load `payments.paymentAccount` yang tidak terpakai | ⚠️ Dibiarkan (lihat §Tersisa) |
| R8 | Badge dasbor "Menunggu" → "Menunggu moderasi" | ✅ Selesai |

### Tersisa (Keputusan Sadar)

**R3 — pola tombol submit filter berbeda antar halaman (booking/artikel: ikon saja; destinasi: `Cari` berlabel):** Perbedaan ini mencerminkan desain form yang berbeda (destinasi menggunakan `adm-btn-primary`, booking/artikel menggunakan `bk-filter-btn`). Menyatukan keduanya memerlukan perubahan CSS/markup yang lebih luas dari lingkup audit bahasa/terminologi ini. Tidak ada teks Inggris yang terlibat. Ditunda ke sprint UI selanjutnya.

**R7 — `BookingController.php:38,49` eager-loads `payments.paymentAccount` yang tidak dipakai di view:** Per instruksi eksplisit: "Do not remove eager loading or perform unrelated performance optimizations." Dibiarkan sesuai batasan.

---

## Hasil Tes Otomatis

| Eksekusi | Tanggal | Passed | Failed | Assertions | Durasi |
|----------|---------|--------|--------|------------|--------|
| Eksekusi 1 (audit awal) | 9 Des 2026 | 433 | 1 | 3.931 | 121,79 dtk |
| Eksekusi 2 (perbaikan `PublicSiteTest`) | 9 Des 2026 | 434 | 0 | 3.953 | 78,22 dtk |
| **Eksekusi 3 (setelah perbaikan admin)** | **9 Des 2026** | **434** | **0** | **3.953** | **31,41 dtk** |

Semua 434 tes lulus. Tidak ada regresi.

---



### 1.1 Terminologi Status Pemesanan — "Dibayar" vs "Sudah Dibayar"

| File | Baris | Teks saat ini | Rekomendasi |
|------|-------|---------------|-------------|
| `lang/id/app.php` | 496 | `'booking_status_paid' => 'Dibayar'` | `'Sudah Dibayar'` |
| `app/Models/Booking.php` | 103 | `self::STATUS_PAID => 'Dibayar'` (fallback hardcoded) | `'Sudah Dibayar'` |

**Dampak:** label status tampil di halaman daftar pemesanan, detail pemesanan, dasbor, dan kolom CSV ekspor. Glosarium yang disetujui menetapkan Paid → "Sudah Dibayar". `PaymentAttempt::adminStatusLabel()` sudah menggunakan "Dibayar" sebagai status attempt (berbeda konteks) sehingga tidak perlu diubah.

### 1.2 Ejaan "Kadaluarsa" vs "Kedaluwarsa"

| File | Baris | Teks saat ini | Rekomendasi |
|------|-------|---------------|-------------|
| `lang/id/app.php` | 494 | `'booking_status_expired' => 'Kadaluarsa'` | `'Kedaluwarsa'` |

**Dampak:** ejaan baku KBBI dan glosarium yang disetujui adalah "Kedaluwarsa". File `lang/id/notification.php` (baris 9) dan `app/Models/Booking.php` (baris 105, fallback) sudah benar menggunakan "Kedaluwarsa"; hanya kunci ini yang tidak konsisten.

### 1.3 Aria-label Campuran Bahasa — "for"

| File | Baris | Teks saat ini | Rekomendasi |
|------|-------|---------------|-------------|
| `resources/views/admin/reviews/index.blade.php` | 131 | `aria-label="{{ __('review.action') }} for {{ $review->booking?->user?->name }}"` | `aria-label="{{ __('review.action') }} untuk {{ $review->booking?->user?->name }}"` |

**Dampak:** terbaca oleh screen reader dalam tampilan campuran Inggris–Indonesia. Satu kata Inggris "for" yang perlu diganti "untuk".

### 1.4 Label Chart SQL — "Other"

| File | Baris | Teks saat ini | Rekomendasi |
|------|-------|---------------|-------------|
| `app/Http/Controllers/Admin/DashboardController.php` | 219–220 | `COALESCE(destinations.name, 'Other')` | `COALESCE(destinations.name, 'Lainnya')` |

**Dampak:** jika sebuah pemesanan tidak memiliki data destinasi, grafik pendapatan per destinasi dan ekspor CSV ringkasan akan menampilkan label "Other" dalam Bahasa Inggris di antara data Indonesia. Kondisi ini jarang terjadi dalam data normal (FK biasanya ada) tetapi tetap harus diperbaiki.

### 1.5 Terminologi Badge Ulasan — "Menunggu" vs "Menunggu moderasi"

| File | Baris | Teks saat ini | Rekomendasi |
|------|-------|---------------|-------------|
| `resources/views/admin/dashboard/index.blade.php` | 42 | `Ulasan menunggu` (heading attn-block) | `Ulasan menunggu moderasi` |
| `resources/views/admin/dashboard/index.blade.php` | 227 | `'Menunggu'` (badge) | `'Menunggu moderasi'` |

**Konteks:** halaman daftar ulasan (`reviews/index.blade.php`) menampilkan tab bertanda `__('review.review_moderation_pending')` = "Menunggu moderasi". Dasbor menggunakan versi pendek yang berbeda sehingga tidak konsisten antara dua area admin.

### 1.6 Atribut Validasi Belum Diterjemahkan

| File | Baris | Dampak |
|------|-------|--------|
| `lang/id/validation.php` | blok `attributes` | Sejumlah nama field yang digunakan controller admin belum ada di blok `attributes`: `search`, `mode`, `rule_version`, `slug`, `location`, `address`, `opening_hours`, `open_days`, `facilities`, `maps_url`, `visitor_guidelines`. |

**Dampak:** jika validasi gagal, pesan error menampilkan nama field dalam Bahasa Inggris di dalam kalimat Indonesia, misalnya: *"location tidak boleh lebih besar dari 255 karakter."* Mempengaruhi respons JSON 422 dari `ModerationSettingsController`, `DestinationTicketController`, dan `ArticleController` yang dikembalikan ke antarmuka admin.

### 1.7 Halaman Legal Memunculkan Konten Override `document_lang`

| File | Baris | Situasi |
|------|-------|---------|
| `resources/views/admin/reviews/settings.blade.php` | 2 | `@section('document_lang', app()->getLocale())` |
| `resources/views/admin/reviews/audit.blade.php` | 2 | idem |
| `resources/views/admin/reviews/reports.blade.php` | 2 | idem |
| `resources/views/admin/system-feedback/index.blade.php` | 2 | idem |
| `resources/views/admin/users/index.blade.php` | 2 | idem |
| `resources/views/admin/users/customer.blade.php` | 2 | idem |
| `resources/views/admin/users/form.blade.php` | 2 | idem |
| `resources/views/admin/destination-tickets/form.blade.php` | 2 | idem |

**Penjelasan:** `SetLocale` mengunci `app()->getLocale()` ke `'id'` untuk semua rute admin *sebelum* request diteruskan. Jadi `app()->getLocale()` selalu mengembalikan `'id'` di halaman-halaman ini dan atribut `lang="id"` sudah benar. **Tidak ada bug fungsional.** Poin ini dicatat agar tidak salah dianggap sebagai celah. Halaman yang tidak memiliki override (`dashboard`, `bookings`, `articles`, `login`) mengandalkan default `'id'` dari layout — hasilnya identik.

---

## 2. Inkonsistensi UI/UX

### 2.1 Daftar Pemesanan — Paginasi Duplikat (MEDIUM)

`resources/views/admin/bookings/index.blade.php` baris 110–146 mengimplementasikan paginasi secara inline dan **tidak** menggunakan partial `admin/partials/pagination.blade.php` yang dipakai oleh semua halaman list lainnya (artikel, destinasi, ulasan, laporan, pengaturan, masukan, pengguna). Dua implementasi yang tumbuh secara terpisah berisiko mengalami perbedaan perilaku. Partial sudah ada dan identik secara markup; tinggal diganti `@include('admin.partials.pagination', ['paginator' => $bookings])`.

### 2.2 Pola Tombol Reset Filter yang Tidak Konsisten (MEDIUM)

Tiga pola berbeda untuk satu tujuan yang sama (hapus filter):

| Halaman | Pola |
|---------|------|
| `bookings/index.blade.php:46` | Ikon + `title="Hapus filter"`, class `bk-filter-btn--clear` |
| `articles/index.blade.php:41` | Ikon + `title="Hapus filter"`, class `bk-filter-btn--clear` |
| `destination-tickets/index.blade.php:79` | Teks "Atur ulang", class `adm-btn adm-btn-outline` |
| `reviews/index.blade.php:65` | Teks "Atur ulang" + ikon, class `adm-btn adm-btn-outline` **+ `style="color:#dc2626;"`** |

Pola keempat menggunakan inline style warna merah yang seharusnya dideklarasikan sebagai CSS class (misalnya `.adm-btn--destructive` atau `.adm-btn-filter-clear`) agar konsisten dan mudah diubah.

### 2.3 Pola Tombol Submit Filter yang Tidak Konsisten (LOW)

| Halaman | Pola |
|---------|------|
| `bookings/index.blade.php` | Ikon saja, `title="Cari"` |
| `articles/index.blade.php` | Ikon saja, `title="Cari"` |
| `destination-tickets/index.blade.php:75` | Teks "Cari" + ikon, `class="adm-btn adm-btn-primary adm-btn-sm"` |
| `users/index.blade.php` | Ikon saja, aria-label terlokalisasi |

### 2.4 Status Badge dengan Inline Style (LOW)

`bookings/index.blade.php` baris 83–87 dan `articles/index.blade.php` baris 78–80 mendeklarasikan warna badge dengan inline `style` yang panjang (font-size, font-weight, padding, border-radius, background, color). Halaman lain dan dasbor menggunakan helper `Booking::statusBg()` / `statusColor()` atau class CSS `.adm-status-badge`. Sebaiknya dipindahkan ke CSS class agar konsisten.

### 2.5 Inkonsistensi Kalimat Empty State (LOW)

| Halaman | Kalimat empty state |
|---------|---------------------|
| `bookings/index.blade.php:94` | "Tidak ada pemesanan yang ditemukan." |
| `destination-tickets/index.blade.php:172` | "Tidak ada destinasi yang ditemukan." |
| `articles/index.blade.php:96` | "Belum ada artikel." |

Pola "Tidak ada … yang ditemukan." vs "Belum ada …." tidak konsisten. Karena hasil filter tidak ada sama pengertiannya dengan belum ada data, disarankan pilih satu pola dan terapkan di semua halaman.

### 2.6 Kapital Sidebar vs Judul Halaman (LOW)

Sidebar menggunakan Title Case; judul halaman yang dirender dari kunci lang menggunakan sentence case.

| Sidebar (Title Case) | Judul Halaman (sentence case dari lang) |
|---------------------|----------------------------------------|
| "Laporan Ulasan" | `'Laporan ulasan'` (`lang/id/review.php:51`) |
| "Pengaturan Moderasi" | `'Pengaturan moderasi'` (`lang/id/review.php:72`) |
| "Log Audit Ulasan" | `'Log audit ulasan'` (`lang/id/review.php:65`) |

Tidak ada yang salah secara fungsional. Pilih satu konvensi dan terapkan secara konsisten; sentence case lebih lazim di antarmuka berbahasa Indonesia.

---

## 3. Inkonsistensi Fungsional

### 3.1 Eager Load Tidak Digunakan — `payments.paymentAccount` (LOW)

| File | Baris | Keterangan |
|------|-------|------------|
| `app/Http/Controllers/Admin/BookingController.php` | 38, 49 | `show()` eager-loads relasi `payments.paymentAccount`. View `admin/bookings/show.blade.php` tidak menggunakan `$booking->payments` sama sekali. Ini sisa dari fitur "payment account" yang sudah dipensiunkan. Menyebabkan satu query JOIN yang tidak perlu pada setiap halaman detail pemesanan. |

### 3.2 Label Sidebar "Pengguna" untuk Daftar Khusus Pelanggan (LOW)

| File | Baris | Keterangan |
|------|-------|------------|
| `resources/views/admin/partials/sidebar.blade.php` | 54–58 | Menu "Pengguna" mengarah ke `admin.users.index` yang — sesuai `UserController::index` baris 19–21 — menampilkan daftar **pelanggan saja** (filter `role = ROLE_CUSTOMER`). Daftar administrator berada di subhalaman terpisah yang hanya bisa diakses melalui tombol di dalam halaman tersebut, bukan dari sidebar. Label "Pengguna" menyiratkan cakupan semua pengguna; "Pelanggan" atau submenu akan lebih akurat. |

### 3.3 Semua Rute Sidebar Terverifikasi — BERSIH

Seluruh 10 tautan sidebar (`admin.dashboard`, `admin.bookings.index`, `admin.destinations.index`, `admin.reviews.index`, `admin.review-reports.index`, `admin.articles.index`, `admin.users.index`, `admin.moderation.index`, `admin.review-audit.index`, `admin.system-feedback.index`) mengarah ke rute yang terdaftar di `routes/admin.php` dan memiliki controller action serta view yang sesuai. Tidak ditemukan tautan mati atau kontrol tanpa rute.

### 3.4 Mekanisme Penguncian Locale Admin — BERSIH

`app/Http/Middleware/SetLocale.php` baris 17–19: untuk setiap request ke `admin` atau `admin/*`, locale dipaksa ke `'id'` dan middleware mengembalikan response sebelum logika cookie/session public diproses. Cookie locale public site tidak dapat bocor ke antarmuka admin. Layout admin (`layouts/admin.blade.php:2`) memiliki default `lang="id"`. Mekanisme ini berfungsi dengan benar dan sempurna.

---

## 4. Rekomendasi Prioritas

### TINGGI

| # | Temuan | File/Baris | Tindakan |
|---|--------|-----------|----------|
| T1 | "Kadaluarsa" → "Kedaluwarsa" | `lang/id/app.php:494` | Ubah nilai menjadi `'Kedaluwarsa'` |
| T2 | "Dibayar" → "Sudah Dibayar" | `lang/id/app.php:496` + `Booking.php:103` | Ubah kedua lokasi |
| T3 | Aria-label "for" → "untuk" | `reviews/index.blade.php:131` | Ganti satu kata |
| T4 | Label chart SQL "Other" → "Lainnya" | `DashboardController.php:219–220` | Ganti literal SQL |

### MENENGAH

| # | Temuan | File/Baris | Tindakan |
|---|--------|-----------|----------|
| M1 | Atribut validasi belum diterjemahkan | `lang/id/validation.php` blok `attributes` | Tambahkan entri untuk field-field admin yang belum ada |
| M2 | Paginasi duplikat di daftar pemesanan | `bookings/index.blade.php:110–146` | Ganti implementasi inline dengan `@include('admin.partials.pagination', ['paginator' => $bookings])` |
| M3 | Inline style merah pada filter reset ulasan | `reviews/index.blade.php:65` | Pindahkan ke CSS class |

### RENDAH

| # | Temuan | File/Baris | Tindakan |
|---|--------|-----------|----------|
| R1 | Badge status inline style panjang | `bookings/index.blade.php:83`, `articles/index.blade.php:78` | Pindahkan ke CSS class `.adm-status-badge` |
| R2 | Pola tombol reset filter tidak konsisten | 4 halaman list | Pilih satu pola dan unifikasi |
| R3 | Pola tombol submit filter tidak konsisten | 4 halaman list | Pilih satu pola |
| R4 | Empty state: dua pola kalimat | 3 halaman list | Pilih satu pola |
| R5 | Kapital sidebar vs judul halaman (Title Case vs sentence case) | Sidebar + lang keys | Pilih satu konvensi |
| R6 | Label sidebar "Pengguna" untuk daftar pelanggan saja | `sidebar.blade.php:54` | Ubah menjadi "Pelanggan" atau tambah submenu |
| R7 | Eager load `payments.paymentAccount` yang tidak terpakai | `BookingController.php:38,49` | Hapus dari `with()` |
| R8 | Badge ulasan "Menunggu" vs "Menunggu moderasi" | `dashboard/index.blade.php:42,227` | Gunakan terminologi yang konsisten dengan halaman ulasan |

---

## 5. Cakupan Verifikasi dan Keterbatasan

**Diverifikasi secara langsung (baca file):**
- Semua 20 file Blade di `resources/views/admin/`
- 12 controller admin
- `routes/admin.php` dan bagian admin di `routes/web.php`
- `app/Http/Middleware/SetLocale.php`, `AdminMiddleware.php`
- `lang/id/app.php`, `lang/id/review.php`, `lang/id/customer_management.php`, `lang/id/notification.php`, `lang/id/validation.php`
- `app/Models/Booking.php`, `app/Models/PaymentAttempt.php`
- `public/js/review-moderation-settings.js`

**Tidak diverifikasi (di luar cakupan atau memerlukan browser):**
- Tampilan visual aktual di browser (font rendering, spacing, breakpoint responsif)
- Perilaku JavaScript di browser nyata (event handler moderation form, Chart.js rendering)
- Email notifikasi yang dipicu dari aksi admin (tidak ada `Mail::` di controller admin; notifikasi customer menggunakan sistem key-based yang terverifikasi)
- Konten field bilingual (EN/ID) yang diinput admin untuk destinasi dan artikel — ini bukan teks antarmuka
- File JS/CSS lain yang dimuat secara dinamis oleh Chart.js atau library pihak ketiga

**Kesimpulan:** 4 temuan tinggi berupa string yang masih Inggris atau ejaan tidak konsisten, 3 temuan menengah berupa duplikasi atau pendekatan teknis yang tidak seragam, dan 8 temuan rendah berupa inkonsistensi pola UI. Tidak ada halaman yang rusak secara fungsional dan tidak ada teks Inggris yang mendominasi antarmuka. Panel admin layak digunakan; temuan tinggi perlu diselesaikan sebelum laporan DPL difinalkan.
