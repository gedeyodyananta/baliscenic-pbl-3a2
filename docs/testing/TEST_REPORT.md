# Laporan Audit Pengujian Perangkat Lunak — Bali Scenic

Dokumen pendukung DPL Bab VI (Pengujian). Disusun dari hasil eksekusi nyata test suite otomatis pada tanggal **9 Desember 2026**. Tidak ada hasil yang direkayasa; skenario yang belum dieksekusi diberi status **NOT TESTED**.

> **Riwayat eksekusi** (dua eksekusi pada hari yang sama, commit `a32be41`):
> 1. **Eksekusi 1 (audit awal):** 433/434 lulus, 1 gagal (`PublicSiteTest` — footer), 3.931 assertions, 121,79 dtk.
> 2. **Eksekusi 2 (setelah perbaikan ekspektasi test):** **434/434 lulus, 0 gagal, 3.953 assertions, 78,22 dtk.** Rincian perbaikan: §2.3.

---

---

## 1. Lingkungan dan Identitas Eksekusi

| Item | Nilai |
|------|-------|
| Tanggal eksekusi | 9 Desember 2026 |
| Git commit | `a32be419f9159575150577d656af9a7ebb2dfa3d` (`a32be41` — Merge remote-tracking branch 'origin/main') |
| Perintah | `php artisan test` (PHPUnit 11.5.56, suite `Unit` + `Feature`) |
| PHP | 8.5.11 (Zend Engine v4.5.0, ZTS, x64, Windows) |
| Laravel Framework | 12.75.0 |
| Basis data pengujian | **SQLite in-memory** (`:memory:`) — dipaksa oleh `phpunit.xml` |
| Cache / Session / Mail | `array` (sesi dan email tidak menulis ke disk/SMTP) |
| APP_ENV saat pengujian | `testing` (di-set oleh `phpunit.xml`) |
| Aplikasi berjalan | Laragon, Windows, MySQL `PencarianWisata` (hanya untuk runtime, TIDAK disentuh oleh test) |

### Verifikasi Isolasi dan Keamanan (dilakukan SEBELUM eksekusi)

1. `phpunit.xml` memaksa `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `DB_URL=""` — seluruh migrasi dan data uji dibuat dan dihapus di memori per test. **Basis data MySQL development (`PencarianWisata`) tidak pernah diakses oleh test suite.**
2. `APP_ENV` pengujian dipaksa `testing`; `BCRYPT_ROUNDS=4` (hanya berlaku di lingkungan test).
3. Tidak ada perintah destruktif (`migrate:fresh`, `db:wipe`, seeder ke database nyata) yang dijalankan.
4. Tidak ada perubahan kode aplikasi, migrasi, atau test; tidak ada commit/push.
5. Pengujian Midtrans sepenuhnya **mock** (`Http::fake()` pada `MidtransPaymentTest` dan trait `FakesMidtransStatus`) — tidak ada transaksi live ke Sandbox maupun Production selama suite berjalan.

> Catatan: working tree memuat perubahan lokal yang belum di-commit (antara lain tampilan footer, legal pages, dan fitur visitor information). Hasil di bawah mencerminkan kondisi working tree tersebut, bukan murni commit `a32be41`.

---

## 2. Perintah dan Ringkasan Hasil

```text
$ php artisan test
```

**Ringkasan eksekusi terakhir (setelah perbaikan, output asli):**

```text
Tests:    434 passed (3953 assertions)
Duration: 78.22s
```

| Metrik | Eksekusi 1 (audit awal) | Eksekusi 2 (setelah perbaikan) |
|--------|-------------------------|---------------------------------|
| Total test | 434 | 434 |
| **Passed** | 433 | **434** |
| **Failed** | **1** | **0** |
| **Skipped / errored** | **0** | **0** |
| **Total assertions** | 3.931 | **3.953** |
| **Durasi** | 121,79 dtk | 78,22 dtk |
| Warning | 1 (depreciasi metadata doc-comment PHPUnit 12) | 1 (sama) |

Log lengkap: `storage/test-run-output.txt` (eksekusi 1) dan `storage/test-run-output-2.txt` (eksekusi 2).

### 2.1 Daftar Kelas Test dan Statusnya (output asli, dipadatkan)

```text
PASS  Tests\Unit\ExampleTest
PASS  Tests\Unit\ReviewModerationTest          (25 dataset)
PASS  Tests\Unit\ReviewVoucherPricingTest
PASS  Tests\Feature\AccountSecurityTest
PASS  Tests\Feature\AdminArticleTest
PASS  Tests\Feature\AdminPanelTest
PASS  Tests\Feature\AdminProvisioningTest
PASS  Tests\Feature\AdminReconciliationSafetyTest
PASS  Tests\Feature\ArticleFoundationTest
PASS  Tests\Feature\AssetOriginTest
PASS  Tests\Feature\AutoCompleteBookingsTest
PASS  Tests\Feature\BookingFlowTest
PASS  Tests\Feature\BookingTest
PASS  Tests\Feature\BrowserBrandingTest
PASS  Tests\Feature\ContactExperienceTest
PASS  Tests\Feature\ContextAwareAuthenticationTest
PASS  Tests\Feature\CustomerReviewEligibilityTest
PASS  Tests\Feature\DashboardAnalyticsTest
PASS  Tests\Feature\DemoReviewIsolationTest
PASS  Tests\Feature\DeploymentReadinessTest
PASS  Tests\Feature\DestinationCoverImageTest
PASS  Tests\Feature\DestinationPhotographySeederTest
PASS  Tests\Feature\DestinationSortingTest
PASS  Tests\Feature\DomainConfigurationTest
PASS  Tests\Feature\ETicketExperienceTest
PASS  Tests\Feature\EnglishNamingStandardizationTest
PASS  Tests\Feature\HomeDestinationImageTest
PASS  Tests\Feature\HomepageVisitorReviewsTest
PASS  Tests\Feature\LocationLabelsAndFluidScrollTest
PASS  Tests\Feature\MQ01MigrationRollbackTest
PASS  Tests\Feature\MQ02SignatureKeyConfigurationTest
PASS  Tests\Feature\MQ03TokenlessPaymentRecoveryTest
PASS  Tests\Feature\MQ04TransactionIdReconciliationTest
PASS  Tests\Feature\MidtransPaymentTest
PASS  Tests\Feature\ModuleQaTest
PASS  Tests\Feature\PasswordResetTest
PASS  Tests\Feature\Phase04UiRefinementTest
PASS  Tests\Feature\PublicInformationTest
PASS  Tests\Feature\PublicPagesRegressionTest
PASS  Tests\Feature\ReviewModerationBackendTest
PASS  Tests\Feature\ReviewSystemV2FoundationTest
PASS  Tests\Feature\SavedDestinationAndRewardTest
PASS  Tests\Feature\SiteAuditTest
PASS  Tests\Feature\StylesheetVersioningTest
PASS  Tests\Feature\TaskFormPresentationTest
PASS  Tests\Feature\PublicSiteTest            (eksekusi 2; pada eksekusi 1: FAILED, lihat §2.2)
```

### 2.2 Detail Kegagalan Eksekusi 1 (terselesaikan — dipertahankan sebagai riwayat)

```text
FAILED Tests\Feature\PublicSiteTest > shared footer uses localized links
      to existing public content
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
     7 => 'Contact Us'
     8 => 'WhatsApp support'
     9 => 'Email support'
+    10 => 'Terms of Travel'
+    11 => 'Privacy Policy'

  at tests\Feature\PublicSiteTest.php:282
```

**Analisis:** footer publik kini merender tautan legal baru "Terms of Travel" dan "Privacy Policy", sedangkan array ekspektasi test belum diperbarui. Ini adalah perbedaan antara kode working-tree (belum di-commit) dan ekspektasi test — bukan cacat fungsional pada tautan itu sendiri. Kedua tautan mengarah ke halaman legal yang valid (dibuktikan oleh `BookingFlowTest` → "checkout requires terms acceptance and legal pages load" yang **PASS**).

### 2.3 Perbaikan yang Dilakukan (eksekusi 2)

Verifikasi implementasi terlebih dahulu:

- Rute legal ada dan valid: `Route::view('/terms', 'legal.terms')` dan `Route::view('/privacy', 'legal.privacy')` (`routes/web.php`), dengan view `resources/views/legal/terms.blade.php` dan `privacy.blade.php` yang ada.
- Label terlokalisasi: EN `footer_terms = 'Terms of Travel'`, `footer_privacy = 'Privacy Policy'`; ID `footer_terms = 'Ketentuan Perjalanan'`, `footer_privacy = 'Kebijakan Privasi'` (`lang/{en,id}/app.php`).
- Footer (`resources/views/components/site-footer.blade.php`) memuat nav legal `bs-footer__legal` dengan `aria-label` terlokalisasi pada varian editorial maupun compact.

Kesimpulan: **implementasi footer benar dan ditujukan**; ekspektasi test yang usang. Yang diubah **hanya test** (`tests/Feature/PublicSiteTest.php`), tanpa menghapus tautan dan tanpa melemahkan asersi:

1. Daftar tautan ekspektasi EN ditambah `'Terms of Travel', 'Privacy Policy'`; ID ditambah `'Ketentuan Perjalanan', 'Kebijakan Privasi'` (asersi tetap `assertSame` penuh — kini 12 tautan diperiksa, sebelumnya 10).
2. Daftar href ekspektasi ditambah `route('terms')` dan `route('privacy')` (tetap `assertSame` penuh).
3. Asersi negatif usang `assertStringNotContainsString('Privacy Policy')` diganti asersi **positif** `strpos` terhadap `href="route('privacy')"`; asersi negatif `'Terms & Conditions'` dipertahankan (label legacy memang tidak boleh muncul).

**Hasil:** test target lulus — `PASS Tests\Feature\PublicSiteTest, 1 passed (34 assertions)`; suite penuh hijau (§2).

---

## 3. Tabel Pengujian Black-Box per Use Case

Status: **PASS** = terverifikasi oleh test otomatis; **FAIL** = test gagal; **NOT TESTED** = memerlukan verifikasi manual (browser/Midtrans Sandbox).

### UC-01 — Mengakses Informasi Wisata

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti (kelas test) |
|---|----------|------------------|--------------|--------|--------------------|
| 1.1 | Beranda & daftar destinasi | Halaman 200, 6 destinasi unik, nav/hamburger, tanpa duplikasi | Sesuai | PASS | `PublicPagesRegressionTest`, `PublicInformationTest`, `SiteAuditTest`, `ModuleQaTest` |
| 1.2 | Pencarian & filter destinasi (bilingual) | Pencarian otomatis nama/lokasi/kategori ID+EN, filter kategori dipertahankan saat paginasi | Sesuai | PASS | `PublicPagesRegressionTest` (search/type filter), `DestinationSortingTest` |
| 1.3 | Detail destinasi + ulasan + gambar | Detail 200, slug tak dikenal 404, cover/galeri resolver, ulasan negatif tetap tampil | Sesuai | PASS | `PublicPagesRegressionTest`, `HomeDestinationImageTest`, `HomepageVisitorReviewsTest` |
| 1.4 | Artikel informasi bilingual | Artikel published 200, draft/terjadwal 404, sanitasi XSS, sitemap berisi slug published | Sesuai | PASS | `PublicInformationTest`, `ArticleFoundationTest`, `AdminArticleTest` |
| 1.5 | Formulir kontak | Kirim email terlokalisasi, rate-limit 5/menit/IP, error validasi dekat field | Sesuai | PASS | `ContactExperienceTest`, `SiteAuditTest`, `ModuleQaTest` |
| 1.6 | Ganti bahasa ID/EN | Locale berpindah, konten dan CTA terlokalisasi, halaman tetap sama | Sesuai | PASS | `PublicPagesRegressionTest`, `PublicInformationTest`, `Phase04UiRefinementTest` |
| 1.7 | Footer publik memuat tautan lokal konten publik | Daftar 12 tautan (10 publik + Terms of Travel + Privacy Policy) dengan href `route('terms')`/`route('privacy')` sesuai locale | Sesuai (setelah ekspektasi test diperbarui; eksekusi 1: FAIL, lihat §2.2–2.3) | **PASS** | `PublicSiteTest` |
| 1.8 | SEO/sitemap/robots/JSON-LD | Meta, sitemap valid XML, robots, JSON-LD, preload LCP | Sesuai | PASS | `SiteAuditTest`, `ModuleQaTest`, `PublicInformationTest` |

### UC-02 — Autentikasi

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 2.1 | Registrasi customer | Akun dibuat, redirect kontekstual (book now/detail destinasi) | Sesuai | PASS | `ContextAwareAuthenticationTest`, `PublicPagesRegressionTest` |
| 2.2 | Login email + kata sandi | Login berhasil, intended URL internal, URL eksternal ditolak | Sesuai | PASS | `ContextAwareAuthenticationTest` |
| 2.3 | Login admin (username) | Halaman login admin 200, halaman admin butuh autentikasi | Sesuai | PASS | `AdminPanelTest`, `BookingTest`, `ModuleQaTest` |
| 2.4 | Reset kata sandi | Link reset dikirim, token sekali pakai, token kedaluwarsa ditolak, respons generik untuk email tak dikenal | Sesuai | PASS | `PasswordResetTest` |
| 2.5 | Batas percobaan login | Percobaan berulang dibatasi tanpa memblokir akun lain | Sesuai | PASS | `AccountSecurityTest` (sign in limits repeated credentials) |
| 2.6 | Rotasi sesi & remember-me | Remember token berotasi saat ganti sandi, sesi basi ditolak | Sesuai | PASS | `AccountSecurityTest` |

### UC-03 — Mengelola Akun

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 3.1 | Edit profil (nama, foto) | Perubahan tersimpan, validasi terlokalisasi, field identitas tak divalidasi diabaikan | Sesuai | PASS | `CustomerReviewEligibilityTest` (profile update) |
| 3.2 | Ganti kata sandi (verifikasi sandi lama) | Sandi lama salah → pesan satu kali di field; benar → sesi tetap, token berotasi | Sesuai | PASS | `CustomerReviewEligibilityTest`, `AccountSecurityTest` |
| 3.3 | Riwayat pemesanan | Daftar booking milik sendiri, booking orang lain tak bisa dibaca/diubah | Sesuai | PASS | `CustomerReviewEligibilityTest` (list/detail isolation) |
| 3.4 | Destinasi favorit | Wajib login, unik per customer | Sesuai | PASS | `SavedDestinationAndRewardTest` |
| 3.5 | Voucher Saya & notifikasi | Notifikasi terlokalisasi, mark-as-read hanya halaman aktif | Notifikasi: PASS; halaman "Voucher Saya" tidak memiliki test khusus UI | **PASS** / NOT TESTED (UI voucher) | `CustomerReviewEligibilityTest` (notifications) |

### UC-04 — Melakukan Pemesanan Tiket

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 4.1 | Buat pemesanan (validasi tanggal & kuantitas) | Tanggal Bali sebelumnya ditolak; kuantitas mengikuti min/maks kontrol | Sesuai | PASS | `BookingFlowTest` |
| 4.2 | Terapkan voucher reward (3%) | Voucher terikat akun, reservasi atomik, total terdiskon; voucher kadaluarsa/orang lain ditolak | Sesuai | PASS | `SavedDestinationAndRewardTest` (verified midtrans payment redeems voucher…) |
| 4.3 | Buat attempt Snap (server-side) | Token Snap dikembalikan; attempt pending aktif memakai ulang token yang sama | Sesuai — **via mock `Http::fake()`**, bukan transaksi Sandbox nyata | PASS (mocked) | `MidtransPaymentTest` |
| 4.4 | Halaman pembayaran Sandbox memuat snap.js sandbox | Skrip `app.sandbox.midtrans.com/snap/snap.js`, `window.snap.pay` | Sesuai — **mocked** | PASS (mocked) | `MidtransPaymentTest` |
| 4.5 | Pemisahan kredensial sandbox/production | Sandbox menolak client key production (dan sebaliknya) sebelum request token | Sesuai — mocked | PASS (mocked) | `MidtransPaymentTest` |
| 4.6 | Polling status pembayaran | Endpoint status hanya untuk pemilik booking; pending kedaluwarsa dilaporkan expired | Sesuai | PASS | `MidtransPaymentTest` (status endpoint), `BookingFlowTest` |
| 4.7 | Webhook Midtrans (verifikasi SHA512) | Signature pakai signature key (bukan server key); signature salah ditolak; transaction id idempoten | Sesuai | PASS | `MQ02SignatureKeyConfigurationTest`, `MQ04TransactionIdReconciliationTest` |
| 4.8 | Pemulihan tokenless & rekonsiliasi | Retry terbatas, lock concurrency, settlement terlambat dipertahankan, voucher dirilis saat expired terminal | Sesuai | PASS | `MQ03TokenlessPaymentRecoveryTest`, `AdminReconciliationSafetyTest` |
| 4.9 | Batalkan pemesanan (Menunggu Pembayaran) | Tombol batal hanya untuk pending; voucher tetap reserved hingga settlement terminal | Sesuai | PASS | `Phase04UiRefinementTest` (mq07), `SavedDestinationAndRewardTest`, `BookingFlowTest` |
| 4.10 | e-ticket setelah verifikasi | Tiket tampil dengan detail, aksi, dan navigasi titik | Sesuai | PASS | `ETicketExperienceTest` |
| 4.11 | Penyelesaian otomatis pasca-kunjungan | Booking paid + tanggal kunjungan lewat → completed (WITA), idempoten | Sesuai | PASS | `AutoCompleteBookingsTest` |
| 4.12 | **Pembayaran live Midtrans Sandbox** | Transaksi nyata via Snap Sandbox (VA/QRIS/e-wallet) sampai status PAID | Tidak dieksekusi oleh suite (semua mock) | **NOT TESTED** | — (lihat §5) |

### UC-05 — Memberikan Ulasan

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 5.1 | Tulis ulasan (rating 1–5 + komentar) setelah pemesanan selesai | Tersedia mulai tengah malam hari kunjungan (WITA); booking lain orang tidak bisa; duplikat ditolak; cancelled/refunded tidak bisa | Sesuai | PASS | `CustomerReviewEligibilityTest` |
| 5.2 | Rating kepuasan situs (system_feedback) terkirim bersamaan | Kedua rating wajib, feedback privat saat ulasan dipublish | Sesuai | PASS | `SavedDestinationAndRewardTest` (unified submission…, feedback remains private…) |
| 5.3 | Reward voucher ulasan (satu per lifetime, bukan refund) | Satu reward per customer, dana komisi platform | Sesuai | PASS | `ReviewVoucherPricingTest` (Unit), `SavedDestinationAndRewardTest` |
| 5.4 | Laporkan ulasan | Rate-limited, identitas pelapor privat, ulasan unpublished tak bisa dilaporkan | Sesuai | PASS | `SavedDestinationAndRewardTest` (report queue…) |
| 5.5 | Moderasi otomatis (hybrid rules) | Kata kunci/promosi/link terdeteksi, kritik sah tidak; mode manual; audit | Sesuai | PASS | `ReviewModerationTest` (Unit, 25 dataset), `ReviewModerationBackendTest` |
| 5.6 | Ekspor feedback (WITA, netral formula) | CSV/ekspor memakai WITA dan menetralkan formula spreadsheet | Sesuai | PASS | `SavedDestinationAndRewardTest` (feedback export…) |
| 5.7 | Isolasi data demo | Ulasan demo berlabel, tidak masuk analytics/reward | Sesuai | PASS | `DemoReviewIsolationTest` |

### UC-06 — Mengelola Data Master

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 6.1 | CRUD destinasi + foto/cover | Admin bisa buat destinasi, ganti/hapus cover terpisah, kelola ketersediaan, nilai invalid ditolak | Sesuai | PASS | `AdminPanelTest`, `DestinationCoverImageTest`, `DestinationPhotographySeederTest` |
| 6.2 | CRUD artikel (bilingual, XSS-safe) | Published butuh konten ID+EN, draft longgar, HTML disanitasi | Sesuai | PASS | `AdminArticleTest`, `ArticleFoundationTest` |
| 6.3 | Kelola pengguna (customer/admin) | Customer read-only terpisah dari admin; admin tak bisa ubah role sendiri / deactivate diri; tak bisa hapus customer ber-riwayat | Sesuai | PASS | `AdminPanelTest`, `AdminProvisioningTest` |
| 6.4 | Provisioning admin | Seeder default tanpa admin; admin hanya dibuat eksplisit; rotasi preservasi | Sesuai | PASS | `AdminProvisioningTest` |
| 6.5 | Akses admin dijaga | Guest dialihkan; halaman admin butuh auth; label Indonesia | Sesuai | PASS | `AdminPanelTest`, `PublicPagesRegressionTest`, `ModuleQaTest` |

### UC-07 — Mengelola Transaksi

| # | Skenario | Hasil Diharapkan | Hasil Aktual | Status | Bukti |
|---|----------|------------------|--------------|--------|-------|
| 7.1 | Ubah status pemesanan | Admin bisa ubah status; attempt Midtrans in-flight tetap pending saat cancel | Sesuai | PASS | `AdminPanelTest` |
| 7.2 | Refund manual saat batalkan booking paid | Refund tercatat | Sesuai | PASS | `AdminPanelTest` |
| 7.3 | Dasbor analitik | Pendapatan/pemesanan/ulasan bulanan, filter status/destinasi/bulan, MoM delta, filter invalid ditolak | Sesuai | PASS | `DashboardAnalyticsTest` |
| 7.4 | Ekspor CSV (filter & pencarian) | Ekspor mengikuti filter dan pencarian daftar | Sesuai | PASS | `AdminPanelTest`, `DashboardAnalyticsTest` |
| 7.5 | Moderasi ulasan (approve/reject/unpublish) | Admin bisa approve & unpublish; hanya admin bisa hapus; keputusan advisory menjaga teks; audit tercatat | Sesuai | PASS | `AdminPanelTest`, `ReviewModerationBackendTest`, `AdminReconciliationSafetyTest` |
| 7.6 | Tinjau laporan ulasan | Antrean laporan dengan privasi pelapor | Sesuai | PASS | `SavedDestinationAndRewardTest` |
| 7.7 | Rekonsiliasi & audit log | Resolve/verify ter-audit; settlement terlambat mencegah voucher ganda | Sesuai | PASS | `AdminReconciliationSafetyTest`, `MQ03/MQ04` |
| 7.8 | Pencabutan voucher reward | Tercatat audit, tidak mengganggu pembayaran pending | Sesuai | PASS | `SavedDestinationAndRewardTest` (reward revocation is audited…) |
| 7.9 | Penyelesaian terjadwal (scheduler) | Auto-complete via `schedule:run` berjalan, notifikasi tunggal per peristiwa, terlokalisasi | Sesuai | PASS | `AutoCompleteBookingsTest` |

---

## 4. Skenario yang Masih Memerlukan Verifikasi Manual

Berikut tidak tercakup oleh test otomatis dan **wajib** diverifikasi manual untuk DPL.

### 4.1 Uji Browser Manual (direkomendasikan pada `https://baliscenic.web.id` atau staging)

1. **Alur pemesanan end-to-end di browser** — dari detail destinasi → form booking → checkout → halaman pembayaran → halaman sukses/tiket, pada bahasa ID dan EN.
2. **Footer & halaman legal** — test kini hijau dan rute legal terverifikasi otomatis; verifikasi visual manual halaman Terms of Travel/Kebijakan Privasi (tampilan, locale ID/EN) tetap diperlukan.
3. **Responsif mobile** — navigasi drawer, titik navigasi, ukuran sentuh rating ulasan (test hanya memeriksa atribut, bukan tampilan visual nyata).
4. **Email nyata** — reset kata sandi dan formulir kontak ke alamat email sungguhan (test memakai mailer `array`).
5. **Ganti bahasa melalui UI drawer** pada setiap halaman publik.

### 4.2 Midtrans Sandbox Live (transaksi nyata, bukan mock)

Semua test Midtrans pada suite ini memakai `Http::fake()` — **tidak ada satu pun transaksi Sandbox sungguhan yang berhasil atau gagal dalam eksekusi ini.** Verifikasi manual yang diperlukan:

1. **Snap Sandbox checkout nyata** — buat pemesanan, bayar dengan VA / QRIS / e-wallet / kartu uji di `app.sandbox.midtrans.com`, pastikan status booking menjadi paid/verified di aplikasi.
2. **Webhook Sandbox** — pastikan notifikasi settlement masuk ke endpoint produksi/staging dan signature SHA512 tervalidasi (unit test hanya memverifikasi logika lokal).
3. **Settlement terlambat / pembatalan mid-journey** — skenario recovery (MQ03) diverifikasi hanya pada mock; aman untuk diuji ulang di Sandbox.
4. **Rekonsiliasi via dashboard Midtrans (map/transaction id)** terhadap data aplikasi.
5. **Persetujuan uji sandbox klien** (simulasi pembayaran gagal/ditolak di Snap) dan perilaku polling status di browser.

Kredensial `.env` saat audit: `MIDTRANS_IS_PRODUCTION=false` (sandbox), server/client key Sandbox.

---

## 5. Kesimpulan

- Eksekusi 1 (audit awal): 433/434 lulus; satu kegagalan (`PublicSiteTest` — tautan footer) adalah mismatch ekspektasi test terhadap tautan legal baru, bukan kerusakan fungsional. Eksekusi 2, setelah ekspektasi test diperbarui (implementasi footer dipastikan benar; tidak ada tautan dihapus, asersi diperkuat): **434/434 lulus, 3.953 assertions, 78,22 dtk** pada SQLite in-memory terisolasi.
- Cakupan fungsional ketujuh use case (UC-01 s.d. UC-07) terverifikasi otomatis, dengan catatan: pembayaran Midtrans **hanya terverifikasi pada level mock**; transaksi Sandbox nyata, pengiriman email nyata, dan tampilan visual browser tetap memerlukan verifikasi manual (§4).
- Tidak ada kode aplikasi, migrasi, atau view yang diubah selama perbaikan ini (satu-satunya perubahan: ekspektasi `tests/Feature/PublicSiteTest.php`); tidak ada commit/push.
