# Laporan Audit Database, Migrasi & ERD — Bali Scenic

**Tanggal:** 9 Desember 2026 | **Mode:** Read-only | **Commit basis:** `a32be41`
**Sumber data primer:** Live MySQL `PencarianWisata`, `information_schema`, semua file migrasi, model Eloquent, controller, service, jadwal terjadwal, dan tes.

---

## 1. Audit Database

### 1.1 Klasifikasi Tabel

| Tabel | Baris | Klasifikasi | Alasan |
|-------|------:|-------------|--------|
| `users` | 12 | ✅ KEEP | Inti: autentikasi customer & admin, FK ke hampir semua tabel |
| `destinations` | 8 | ✅ KEEP | Inti: produk utama, FK ke `bookings`, `reviews`, `saved_destinations`, `destination_photos` |
| `destination_photos` | 7 | ✅ KEEP | Konten esensial, direferensi resolver gambar di front-end |
| `bookings` | 61 | ✅ KEEP | Inti: seluruh alur bisnis bergantung padanya |
| `payment_attempts` | 39 | ✅ KEEP | Midtrans Snap: token, status, webhook, rekonsiliasi |
| `vouchers` | 5 | ✅ KEEP | Reward aktif; banyak FK dan logika bisnis |
| `reviews` | 21 | ✅ KEEP | Konten ulasan + moderasi |
| `review_reports` | 0 | ✅ KEEP | Fitur aktif (pelaporan ulasan oleh customer); 0 baris karena belum ada laporan masuk |
| `review_reward_issuances` | 5 | ✅ KEEP | Jembatan audit antara `booking`, `voucher`, dan `review` |
| `review_moderation_settings` | 0 | ✅ KEEP | Singleton (ID=1 di-seed oleh migrasi); dibaca setiap moderasi |
| `review_moderation_events` | 29 | ✅ KEEP | Audit log moderasi; digunakan controller & UI audit log |
| `review_notification_outbox` | 11 | ✅ KEEP | Digunakan scheduled task `ReviewNotifications::deliverPending()` |
| `system_feedback` | 4 | ✅ KEEP | Penilaian kepuasan situs per booking; fitur aktif |
| `saved_destinations` | 7 | ✅ KEEP | Fitur simpan destinasi; aktif di front-end & customer controller |
| `user_notifications` | 112 | ✅ KEEP | Notifikasi in-app; banyak logika (duplikasi, lokalisasi) |
| `articles` | 3 | ✅ KEEP | Konten informasi bilingual; CMS sederhana |
| `customer_access_events` | 0 | ✅ KEEP | Audit log akses akun customer; digunakan `UserController` |
| `sessions` | 0 | ✅ KEEP | Laravel session driver; kosong di luar browser session |
| `cache` / `cache_locks` | 57 / 0 | ✅ KEEP | Infrastructure Laravel (array driver saat tes) |
| `jobs` / `job_batches` / `failed_jobs` | 0 / 0 / 0 | ✅ KEEP | Infrastructure Laravel queue |
| `password_reset_tokens` | 1 | ✅ KEEP | Alur reset password aktif (ada token) |
| **`payments`** | **0** | ⚠️ **REVIEW** | Nol data. Jalur pembayaran manual legacy. Model & relasi masih ada di kode, dipakai oleh 4 file tes sebagai helper bukti pembayaran untuk ulasan. Lihat §1.2. |
| **`payment_accounts`** | **2** | ⚠️ **REVIEW** | 2 baris data seeder dev (BCA & Mandiri dummy). Rute admin sudah retired (assertNotFound dalam tes). Hanya tersisa sebagai dependensi `payments`. |
| **`page_contents`** | **0** | ⚠️ **REVIEW** | Nol data, nol referensi di seluruh kode app, model, controller, maupun view. Lihat §1.3. |
| `migrations` | 29 | ✅ KEEP | Infrastructure Laravel |

### 1.2 Detail Temuan: `payments` dan `payment_accounts`

**Status:** Jalur pembayaran manual transfer (legacy). Tidak ada transaksi live dalam tabel `payments`. Rute admin untuk manajemen rekening (`/admin/rekening`) sudah dihapus dan dikonfirmasi oleh tes `test_payment_account_routes_are_retired` (assertNotFound).

**Referensi yang masih ada di kode:**
- `app/Models/Booking.php` — `hasReviewPaymentEvidence()` dan `scopeWithReviewPaymentEvidence()`: query ke `payments` sebagai fallback ketika `payment_attempts` tidak ada. Ini adalah jalur legacy yang sengaja dipertahankan untuk backward-compatibility data lama.
- `app/Http/Controllers/Admin/BookingController.php` baris 38, 43, 154 — eager-load `payments.paymentAccount` (tidak dirender di view — temuan audit sebelumnya; sudah didokumentasikan).
- 4 file tes: `HomepageVisitorReviewsTest`, `SavedDestinationAndRewardTest`, `EnglishNamingStandardizationTest`, `BookingFlowTest` — menggunakan `PaymentAccount` dan `payments()` untuk membuat bukti pembayaran pada booking tertentu (mensimulasikan jalur legacy agar `hasReviewPaymentEvidence()` return `true`).

**Kesimpulan:** Tabel tidak bisa dihapus tanpa memutus backward-compatibility `hasReviewPaymentEvidence()` dan 4 tes yang bergantung padanya. Namun tabel ini **tidak menghasilkan data baru** di deployment aktif; seluruh pembayaran baru melewati `payment_attempts`.

### 1.3 Detail Temuan: `page_contents`

**Status:** Tabel dibuat oleh migrasi `2026_11_26_000004`, berisi 0 baris. Tidak ditemukan referensi di seluruh kode app (model, controller, service, route, view Blade). Tes juga tidak menggunakannya.

**Kesimpulan:** Tabel ini adalah sisa rencana CMS yang tidak pernah diimplementasikan. Tidak ada fitur apapun yang bergantung padanya.

### 1.4 Indeks — Verifikasi

Semua indeks yang ada terdokumentasi dan terverifikasi memiliki justifikasi:
- `bookings`: 2 indeks komposit operasional (ditambahkan migrasi `2026_12_07_000002`), FK indexes. Semua dipakai oleh query filter, `auto-complete`, dan ekspor CSV.
- `payment_attempts`: composite `(booking_id, status)` — dipakai polling status dan rekonsiliasi.
- `review_notification_outbox`: `delivered_at` index — dipakai query `whereNull('delivered_at')` pada scheduled task.
- `review_reports`: composite `(review_id, reporter_id)` UNIQUE — mencegah laporan ganda per pelapor.
- `reviews`: composite `(destination_id, is_demo, status)` — dipakai query halaman publik dan dashboard.

Tidak ditemukan indeks duplikat atau indeks yang tidak terpakai.

---

## 2. Audit Migrasi

### 2.1 Status Eksekusi

Semua **33 migrasi** telah dijalankan (`Ran`). Tidak ada migrasi pending. Migrasi terbagi dalam 19 batch.

### 2.2 Kategori Migrasi

#### Kelompok A — Initial Schema (Batch 1): 10 file

| File | Isi | Catatan |
|------|-----|---------|
| `2026_01_01_000001_create_users_table` | Tabel users dengan kolom Indonesia | Nama kolom berganti di migration 000002 |
| `2026_01_01_000002_create_cache_jobs_table` | Cache, jobs, sessions, failed_jobs, job_batches, password_reset_tokens | Infrastructure standard |
| `2026_01_01_000003_create_destinasi_table` | destinasi + foto_destinasi | Nama Indonesia, berganti di 000002 |
| `2026_01_01_000004_create_rekening_pembayaran_table` | rekening_pembayaran | Nama Indonesia |
| `2026_01_01_000005_create_pemesanan_table` | pemesanan | Nama Indonesia |
| `2026_01_01_000006_create_pembayaran_table` | pembayaran | Nama Indonesia |
| `2026_01_01_000007_create_ulasan_table` | ulasan | Nama Indonesia |
| `2026_01_01_000008_create_notifikasi_table` | notifikasi | Nama Indonesia |
| `2026_01_01_000009_seed_admin_user` | INSERT admin user via migrasi | ⚠️ Data dalam migrasi (lihat §2.3) |
| `2026_11_26_000001_create_payment_attempts_table` | payment_attempts awal | Dibuat baru langsung dalam English |

#### Kelompok B — Transformasi Kritis (Batch 2–4): 3 file

| File | Isi | Catatan |
|------|-----|---------|
| `2026_11_26_000002_standardize_public_schema_to_english` | Rename semua tabel dan kolom ke English + migrate status values | **237 baris. Migrasi transformasi data kritis.** Memiliki guard `if (!Schema::hasTable('pemesanan')) { return; }` agar idempotent untuk fresh install. |
| `2026_11_26_000003_create_articles_table` | articles | Skema baru langsung English |
| `2026_11_26_000004_create_page_contents_table` | page_contents | Tabel tidak terpakai (§1.3) |

#### Kelompok C — Penambahan Fitur (Batch 5–19): 20 file

Semua adalah `ALTER TABLE` / `CREATE TABLE` incremental. Semua memiliki `down()` yang dapat dieksekusi. Beberapa berisi transformasi data kecil:

| File | Transformasi data penting | SQLite-compatible? |
|------|--------------------------|-------------------|
| `2026_12_02_000001` | Hitung ulang `subtotal_amount` dan amount lain di `bookings` & `payment_attempts` | ✅ (via PHP chunk) |
| `2026_12_04_000002` | INSERT singleton `review_moderation_settings`; migrasikan data ke `review_reward_issuances` | ✅ |
| `2026_12_04_000006` | Migrasi notifikasi lama ke format lokalisasi (`completion_booking_id`) | ✅ (via PHP lazy) |
| `2026_12_04_000012` | Tandai demo records; `down()` memiliki guard mencegah rollback jika demo records masih ada | ✅ |
| `2026_12_07_000001` | UPDATE teks deskripsi `destinations` yang salah ("menuju location" → "menuju lokasi") | ✅ (guard `hasTable`) |

### 2.3 Temuan Khusus

#### T1: Data seeder dalam migrasi
`2026_01_01_000009_seed_admin_user.php` melakukan INSERT admin user langsung dalam `up()`. Ini adalah anti-pattern — seeder data sebaiknya ada di `DatabaseSeeder` atau `Seeder` class. Namun migrasi ini sudah berjalan di production dan tidak menyebabkan masalah. Mengubahnya berisiko tanpa manfaat nyata.

#### T2: Migrasi transformasi kritis yang bergantung kelas PHP
`2026_12_04_000006_localize_customer_notifications.php` menggunakan `App\Support\NotificationText`. Jika kelas ini dihapus atau di-rename di masa depan, migrasi ini akan gagal saat `migrate:fresh`. Ini adalah coupling yang perlu dicatat.

#### T3: Tabel `page_contents` dibuat tapi tidak terpakai
Migrasi `2026_11_26_000004` menciptakan tabel yang tidak pernah digunakan. Tidak berbahaya, tapi menambah kebingungan pada fresh install.

#### T4: Migrasi naming awal berbahasa Indonesia
9 migrasi awal (Batch 1) membuat tabel dengan nama Indonesia yang langsung di-rename oleh `000002`. Ini menciptakan ketergantungan ketat: `000002` **harus dijalankan** setelah Batch 1 agar skema benar. Guard `if (!Schema::hasTable('pemesanan'))` di `000002` menangani kasus fresh install dengan schema dump, tapi jika seseorang mencoba menjalankan migrasi selektif dari Batch 1 saja, skema akan rusak.

### 2.4 SQLite Compatibility

Semua 33 migrasi kompatibel dengan SQLite in-memory (diverifikasi oleh test suite 434/434 pass). Migrasi yang berisi `RENAME COLUMN`, tipe `JSON`, dan `ENUM` menggunakan Laravel Blueprint yang abstrak, bukan raw SQL.

---

## 3. Audit ERD

### 3.1 Dibandingkan: ERD Saat Ini vs Skema Aktual

ERD yang dihasilkan (`docs/diagrams/BaliScenic_ERD.drawio`) mencerminkan kondisi database aktual dengan akurasi tinggi. Cross-check berikut dilakukan langsung terhadap `information_schema`.

**Entitas: 19 tabel business entity dicakup dengan benar.**

**Relasi:**

| Hubungan | ERD | DB Live | Status |
|----------|-----|---------|--------|
| `users` → `bookings` (user_id) | ✅ 1→M mandatory | ✅ FK constraint | ✓ |
| `destinations` → `bookings` (destination_id) | ✅ 1→M mandatory | ✅ FK constraint | ✓ |
| `vouchers` → `bookings` (voucher_id nullable) | ✅ 0..1→M optional | ✅ FK nullable | ✓ |
| `bookings` → `payment_attempts` | ✅ 1→M | ✅ FK | ✓ |
| `bookings` → `payments` (legacy) | ✅ 1→M dashed | ✅ FK | ✓ |
| `payment_accounts` → `payments` | ✅ 1→M dashed | ✅ FK | ✓ |
| `bookings` → `reviews` (1:1 via UNIQUE booking_id) | ✅ 1→1 | ✅ UNIQUE FK | ✓ |
| `destinations` → `reviews` | ✅ 1→M | ✅ FK | ✓ |
| `reviews` → `review_reports` | ✅ 1→M | ✅ FK | ✓ |
| `users` → `review_reports` (reporter_id nullable) | ✅ 0..1→M | ✅ nullable FK | ✓ |
| `users` → `review_reports` (resolved_by nullable) | ✅ 0..1→M | ✅ nullable FK | ✓ |
| `reviews` → `vouchers` (review_id UNIQUE) | ✅ 1→1 | ✅ UNIQUE FK | ✓ |
| `users` → `vouchers` (user_id) | ✅ 1→M | ✅ FK | ✓ |
| `bookings` → `vouchers` (source_booking_id UNIQUE) | ✅ 1→1 | ✅ UNIQUE FK | ✓ |
| `bookings` → `vouchers` (current_booking_id UNIQUE nullable) | ✅ 0..1→1 | ✅ nullable UNIQUE FK | ✓ |
| `bookings` → `review_reward_issuances` (booking_id UNIQUE) | ✅ 1→1 | ✅ UNIQUE FK | ✓ |
| `vouchers` → `review_reward_issuances` (voucher_id, no DB FK) | ✅ logis 1→1 | ✅ UNIQUE, no DB FK | ✓ |
| `reviews` → `review_reward_issuances` (review_id nullable, no DB FK) | ✅ 0..1→1 | ✅ nullable, no DB FK | ✓ |
| `bookings` → `system_feedback` (UNIQUE) | ✅ 1→1 | ✅ UNIQUE FK | ✓ |
| `destinations` → `destination_photos` | ✅ 1→M | ✅ FK | ✓ |
| `users` → `articles` (user_id nullable) | ✅ 0..1→M | ✅ nullable FK | ✓ |
| `users` → `saved_destinations` | ✅ 1→M | ✅ FK | ✓ |
| `destinations` → `saved_destinations` | ✅ 1→M | ✅ FK | ✓ |
| `users` → `user_notifications` | ✅ 1→M | ✅ FK | ✓ |
| `bookings` → `user_notifications` (nullable) | ✅ 0..1→M | ✅ nullable FK | ✓ |
| `users` → `review_notification_outbox` | ✅ 1→M | ✅ FK | ✓ |
| `bookings` → `review_notification_outbox` (nullable) | ✅ 0..1→M | ✅ nullable FK | ✓ |
| `users` → `customer_access_events` (customer_id) | ✅ 1→M | ✅ FK | ✓ |

**Semua 26 FK database live + 2 relasi logis terpetakan dengan benar di ERD. Tidak ada kesalahan relasi atau entitas yang hilang.**

### 3.2 Perbedaan Minor

| Item | ERD saat ini | Realita | Dampak |
|------|-------------|---------|--------|
| `review_moderation_settings` tidak memiliki relasi ke tabel lain | Benar — tidak ada FK | Singleton yang dibaca via service | Tidak ada relasi yang perlu ditambahkan |
| `review_moderation_events` tidak memiliki FK formal | Benar — kolom `review_id`, `booking_id`, dll. adalah `unsignedBigInteger` tanpa CONSTRAINT | Audit log tidak mem-FK-kan referensi agar records tidak terhapus | Tidak ada relasi yang perlu digambar |
| `page_contents` tidak ada di ERD | Sengaja dikecualikan sebagai "infrastructure" | Tabel tidak terpakai | Sudah benar; tidak perlu ditambahkan |
| `customer_access_events.actor_id` tidak memiliki FK di DB (plain BIGINT) | ERD tidak menggambar relasi untuk `actor_id` | Tidak ada FK constraint | Sudah benar |

---

## 4. Rencana Simplifikasi

### 4.1 Rekomendasi Minimum yang Aman

#### Aksi yang DIREKOMENDASIKAN (prioritas):

**A. Hapus tabel `page_contents`** — tidak ada kode yang menggunakannya, nol baris data.
- Cara: migrasi baru `drop_page_contents_table`
- Risiko: **nol** — tidak ada FK, tidak ada referensi kode
- Benefit: menghilangkan kebingungan fresh install dan dokumentasi

**B. Squash migrasi** — konsolidasi 33 migrasi menjadi 1 schema dump + sisa migrasi baru.
- Lihat §4.2 untuk strategi detail.

#### Aksi yang TIDAK DIREKOMENDASIKAN (high-risk, low-benefit):

| Aksi | Alasan tidak direkomendasikan |
|------|------------------------------|
| Hapus `payments` + `payment_accounts` | 4 file tes bergantung padanya; `hasReviewPaymentEvidence()` di Booking model adalah fallback legit. Membutuhkan refactor tes dan model yang signifikan tanpa manfaat fungsional. |
| Hapus eager-load `payments.paymentAccount` di `BookingController` | Sudah teridentifikasi sebagai dead load (audit sebelumnya). Tidak berbahaya — hanya 1 query JOIN ekstra. Migrasi kode minor, bukan database. |
| Konsolidasi `user_notifications` + `review_notification_outbox` | Dua tabel memiliki siklus hidup berbeda: `user_notifications` adalah in-app read/unread, `review_notification_outbox` adalah delivery queue untuk scheduled task. Menggabungkan keduanya memperumit logika. |
| Hapus migrasi awal berbahasa Indonesia | Migrasi tersebut valid dan telah berjalan; guard di `000002` sudah menangani fresh install. Menghapus menciptakan risiko tanpa manfaat. |

### 4.2 Strategi Konsolidasi Migrasi (Schema Squash)

Laravel `schema:dump` tersedia. Strategi yang aman:

**Langkah:**
1. `php artisan schema:dump` — menghasilkan `database/schema/mysql-schema.sql` berisi skema saat ini
2. Tambahkan migrasi 1 baris: `drop_page_contents_table` (opsional, bisa juga dimasukkan ke dalam schema dump yang diedit manual)
3. Semua 33 migrasi lama **diarsipkan** ke folder `database/migrations/archive/` (bukan dihapus) — sehingga rollback ke tanggal lama tetap bisa dilakukan jika diperlukan
4. Hanya migrasi **setelah tanggal squash** yang tetap aktif di `database/migrations/`

**Peringatan kritis sebelum squash:**
- `2026_11_26_000002_standardize_public_schema_to_english` — 237 baris; berisi transformasi data penting. Schema dump yang dihasilkan `schema:dump` akan menyertakan skema akhirnya secara otomatis (rename sudah terjadi), jadi squash aman selama **database sudah dalam kondisi post-migrate** (seperti sekarang).
- `2026_12_04_000006` menggunakan kelas PHP `NotificationText`. Transformasi datanya sudah berjalan; schema dump tidak akan mengeksekusinya ulang.
- `2026_01_01_000009_seed_admin_user` — data admin. Setelah squash, fresh install tidak akan memiliki admin. Pastikan ada `Seeder` atau dokumentasi untuk provisionisi admin ulang (sudah ada: `php artisan admin:provision`).

### 4.3 ERD Setelah Simplifikasi

Setelah `page_contents` dihapus:
- Jumlah tabel business entity berkurang dari 19 → 18
- ERD tidak perlu mengandung `payments` dan `payment_accounts` pada versi "simplified" (akademik), karena jalur itu sudah retired dari sisi bisnis. Bisa tetap di ERD teknis lengkap dengan tanda legacy (seperti sekarang).

---

## 5. Perbandingan Sebelum–Sesudah

| Dimensi | Sebelum | Setelah (jika disetujui) |
|---------|---------|--------------------------|
| Jumlah tabel total | 28 | 27 (hapus `page_contents`) |
| Jumlah tabel business entity | 19 | 18 |
| Jumlah file migrasi aktif | 33 | ~3–5 (squash + beberapa baru) |
| Migrasi yang diarsipkan | 0 | 33 (tetap tersedia) |
| Data tidak terpakai | `page_contents` (0 baris) | — |
| Kompleksitas fresh install | 33 migrasi dieksekusi berurutan | 1 schema dump + migrasi baru saja |
| SQLite test suite | ✅ 434/434 | ✅ tidak berubah (squash transparan untuk tes dengan `RefreshDatabase`) |

---

## 6. Risiko dan Rencana Verifikasi

### Risiko per Aksi

| Aksi | Risiko | Mitigasi |
|------|--------|----------|
| Hapus `page_contents` | Sangat rendah — nol dependensi | Pastikan `grep -r page_content app/` mengembalikan 0 hasil sebelum migrasi |
| Schema squash | Medium — fresh install behavior berubah | 1) Jalankan `migrate:fresh` di environment dev setelah squash; 2) Pastikan `php artisan test` tetap 434/434; 3) Verifikasi admin provisionisi berjalan |
| Squash + arsip migrations lama | Low — rollback batch lama tidak bisa dilakukan via artisan | Pastikan backup database tersedia sebelum squash; rollback lama tetap bisa via SQL dump |

### Dependensi yang Harus Diverifikasi Sebelum Eksekusi

- [ ] `php artisan test` → 434/434 (baseline)
- [ ] `grep -r "page_content" app/` → 0 hasil
- [ ] Backup database diambil
- [ ] `php artisan migrate:fresh --seed` di dev environment (setelah squash) → sukses
- [ ] Admin dapat login setelah fresh install
- [ ] `php artisan test` → 434/434 (setelah squash)

### Tidak Diperlukan Rollback Jika

- Squash dilakukan pada dev environment terlebih dahulu
- Database production tidak disentuh sampai squash di dev terverifikasi
- Migrasi lama diarsipkan (tidak dihapus permanen) sampai production stabil

---

## Ringkasan Eksekutif

**Tidak ada masalah serius.** Skema bersih, semua tabel aktif memiliki justifikasi, dan indeks sudah tepat sasaran. Dua temuan konkret:

1. **`page_contents`**: tabel tanpa data, tanpa referensi kode → aman untuk dihapus dengan migrasi `drop` baru.
2. **33 migrasi**: terlalu banyak untuk onboarding; kandidat kuat untuk squash dengan `schema:dump`. Tidak perlu dilakukan sekarang jika tim belum siap dengan prosedur backup.

Semua fitur inti (Midtrans, tiket elektronik, moderasi ulasan otomatis, voucher, reset password) **tidak terpengaruh** oleh kedua simplifikasi di atas.

**ERD `BaliScenic_ERD.drawio` sudah akurat** — semua 26 FK dan 2 relasi logis terpetakan benar, tidak ada entitas yang salah atau hilang.

---

*Laporan ini bersifat read-only. Tidak ada tabel, migrasi, atau kode yang diubah. Tunggu persetujuan sebelum mengimplementasikan Aksi A (hapus `page_contents`) atau B (schema squash).*
