# Pemetaan Use Case — Detail ke Disederhanakan

Dokumen ini memetakan 38 use case detail (`03-usecase.puml`) ke 7 use case tingkat tinggi (`S03-usecase.puml`) untuk laporan PBL akademik.

---

## Tabel Pemetaan Lengkap

| UC Detail | Deskripsi Detail | UC Disederhanakan | Kebutuhan Fungsional |
|-----------|------------------|-------------------|----------------------|
| UC-01 | Melihat Beranda | **UC-01** Mengakses Informasi Wisata | KF-01: Menampilkan daftar destinasi aktif |
| UC-02 | Melihat Daftar Destinasi | **UC-01** Mengakses Informasi Wisata | KF-01: Daftar destinasi dengan pencarian & filter |
| UC-03 | Mencari & Filter Destinasi | **UC-01** Mengakses Informasi Wisata | KF-02: Pencarian dan filter berdasarkan kategori |
| UC-04 | Melihat Detail Destinasi dan Ulasan | **UC-01** Mengakses Informasi Wisata | KF-03: Detail destinasi beserta foto dan ulasan |
| UC-05 | Membaca Artikel Informasi | **UC-01** Mengakses Informasi Wisata | KF-04: Artikel informasi bilingual |
| UC-06 | Mengirim Formulir Kontak | **UC-01** Mengakses Informasi Wisata | KF-05: Formulir kontak dengan pengiriman email |
| UC-07 | Registrasi Akun | **UC-02** Autentikasi | KF-06: Pendaftaran akun customer |
| UC-08 | Login | **UC-02** Autentikasi | KF-07: Login email + kata sandi |
| UC-09 | Reset Kata Sandi | **UC-02** Autentikasi | KF-08: Reset kata sandi via email |
| UC-10 | Ganti Bahasa (ID/EN) | **UC-01** Mengakses Informasi Wisata | KF-09: Dukungan dua bahasa (Indonesia/Inggris) |
| UC-11 | Membuat Pemesanan Tiket | **UC-04** Melakukan Pemesanan Tiket | KF-10: Form pemesanan dengan validasi tanggal & kuantitas |
| UC-12 | Menerapkan Voucher Diskon | **UC-04** Melakukan Pemesanan Tiket | KF-11: Voucher reward diskon 3% pada pemesanan |
| UC-13 | Melakukan Pembayaran (Midtrans Snap) | **UC-04** Melakukan Pemesanan Tiket | KF-12: Pembayaran melalui Midtrans (VA, QRIS, e-wallet, kartu) |
| UC-14 | Memantau Status Pemesanan | **UC-04** Melakukan Pemesanan Tiket | KF-13: Polling status pembayaran real-time |
| UC-15 | Membatalkan Pemesanan | **UC-04** Melakukan Pemesanan Tiket | KF-14: Pembatalan oleh customer (hanya saat Menunggu Pembayaran) |
| UC-16 | Menyimpan Destinasi Favorit | **UC-03** Mengelola Akun | KF-15: Simpan/hapus destinasi favorit |
| UC-17 | Mengelola Profil | **UC-03** Mengelola Akun | KF-16: Edit nama dan foto profil |
| UC-18 | Mengubah Kata Sandi | **UC-03** Mengelola Akun | KF-17: Ganti kata sandi dengan verifikasi kata sandi lama |
| UC-19 | Melihat Riwayat Pemesanan | **UC-03** Mengelola Akun | KF-18: Daftar pemesanan dengan status |
| UC-20 | Menulis Ulasan | **UC-05** Memberikan Ulasan | KF-19: Rating (1–5) dan komentar setelah pemesanan selesai |
| *(website feedback)* | Penilaian kepuasan situs bersama ulasan | **UC-05** Memberikan Ulasan | KF-19a: Rating kepuasan situs (system_feedback) dikirim bersamaan dengan ulasan |
| UC-21 | Melaporkan Ulasan | **UC-05** Memberikan Ulasan | KF-20: Laporan konten ulasan oleh sesama customer |
| UC-22 | Melihat Voucher Saya | **UC-03** Mengelola Akun | KF-21: Daftar voucher reward yang dimiliki |
| UC-23 | Melihat Notifikasi | **UC-03** Mengelola Akun | KF-22: Notifikasi in-app untuk status pemesanan & ulasan |
| UC-24 | Ekspor Data (CSV Admin) | **UC-07** Mengelola Transaksi | KF-23: Ekspor pemesanan dan laporan ke CSV |
| UC-25 | Melihat Dasbor Analitik | **UC-07** Mengelola Transaksi | KF-24: Dasbor pendapatan, pemesanan, dan ulasan bulanan |
| UC-26 | Mengelola Destinasi (CRUD + foto) | **UC-06** Mengelola Data Master | KF-25: CRUD destinasi dengan foto dan konten bilingual |
| UC-27 | Mengelola Pemesanan (status, verifikasi) | **UC-07** Mengelola Transaksi | KF-26: Manajemen status pemesanan oleh admin |
| UC-28 | Memoderasi Ulasan | **UC-07** Mengelola Transaksi | KF-27: Moderasi ulasan (setujui, tolak, unpublish) |
| UC-29 | Mengelola Laporan Ulasan | **UC-07** Mengelola Transaksi | KF-28: Tinjau laporan konten ulasan dari customer |
| UC-30 | Mengelola Pengguna | **UC-06** Mengelola Data Master | KF-29: Kelola akun customer dan admin |
| UC-31 | Mengelola Artikel | **UC-06** Mengelola Data Master | KF-30: CRUD artikel informasi bilingual |
| UC-32 | Mengelola Masukan Sistem | **UC-07** Mengelola Transaksi | KF-31: Tinjau penilaian kepuasan website (system_feedback) |
| UC-33 | Konfigurasi Moderasi Otomatis | **UC-07** Mengelola Transaksi | KF-32: Konfigurasi mode & aturan moderasi otomatis |
| UC-34 | Mencabut Voucher Reward | **UC-07** Mengelola Transaksi | KF-33: Pencabutan voucher reward oleh admin |
| UC-35 | Melihat Audit Log Moderasi | **UC-07** Mengelola Transaksi | KF-34: Log audit semua aksi moderasi |
| UC-36 | Memproses Pembayaran | *(Midtrans — aktor eksternal)* | KF-12: Midtrans sebagai payment gateway |
| UC-37 | Mengirim Notifikasi Pembayaran (webhook) | *(Midtrans — aktor eksternal)* | KF-12: Webhook Midtrans dengan verifikasi SHA512 |
| UC-38 | Menyediakan Status API | *(Midtrans — aktor eksternal)* | KF-12: Status API Midtrans untuk double-check |

---

## Pemetaan Nomor Gambar DPL

| Nomor Gambar | File Disederhanakan | Deskripsi |
|--------------|---------------------|-----------|
| Gambar 4.1 | `S01-flowmap-manual` | Flowmap proses manual (eksisting) |
| Gambar 4.2 | `S02-flowmap-system` | Flowmap proses usulan sistem |
| Gambar 4.3 | `S03-usecase` | Use Case Diagram (7 UC tingkat tinggi) |
| Gambar 4.4 | `S04-activity-booking-payment` | Activity Diagram — Pemesanan & Pembayaran |
| Gambar 4.5 | `S05-activity-review` | Activity Diagram — Ulasan & Moderasi |
| Gambar 4.6 | `S06-sequence-booking-payment` | Sequence Diagram — Pemesanan & Pembayaran |
| Gambar 4.7 | `S07-sequence-review` | Sequence Diagram — Ulasan & Moderasi |
| Gambar 4.8 | `S08-class` | Class Diagram (model inti) |
| Gambar 5.1 | `S09-erd-core` | Entity Relationship Diagram |
| Gambar 5.2 | `S10-architecture` | Diagram Arsitektur Sistem |
| Gambar 5.3 | `S11-navigation` | Diagram Struktur Navigasi |

**Diagram referensi tambahan** (tersedia di `docs/diagrams/`):

| Nomor Gambar (Suplemen) | File | Deskripsi |
|-------------------------|------|-----------|
| Gambar A.1 | `17-state-booking` | State Machine — Siklus Hidup Pemesanan |
| Gambar A.2 | `16-erd` | ERD Lengkap (semua tabel fisik) |
| Gambar A.3 | `15-class-diagram` | Class Diagram Lengkap (teknis) |

---

## Catatan Penyederhanaan

| Keputusan | Alasan |
|-----------|--------|
| UC-04 terhubung langsung ke Midtrans | Midtrans adalah payment gateway yang berinteraksi langsung dengan proses pemesanan; gateway oval terpisah dihapus. |
| Admin terhubung ke UC-02 (Autentikasi) | Admin memiliki alur login/logout sendiri (/admin/login); konsisten dengan AdminMiddleware. |
| Website feedback masuk UC-05 | `system_feedback` disimpan bersamaan saat customer submit ulasan (`User\ReviewController::store`). |
| Bullet list dihapus dari ovals UC | Menyederhanakan tampilan diagram; detail fitur ada di tabel pemetaan ini. |
| Jalur pembayaran manual tidak dipromosikan | Tabel `payments` (legacy) tetap ada di skema fisik dan ERD suplemen, namun Midtrans Snap adalah jalur utama. |
| `voucher_id` di `bookings` nullable | Dikonfirmasi dari migrasi 2026_12_02_000001: `nullOnDelete`. |
| `review_snapshot` tidak tampil di ERD inti | Kolom pada `review_reports`; dianggap detail implementasi, ada di ERD suplemen. |
| `reserved_at` ditambahkan di Voucher (S08) | Dikonfirmasi dari `Voucher::$fillable` — kolom fisik ada di skema. |
| `is_important` ditambahkan di Article (S08) | Dikonfirmasi dari migrasi 2026_11_27_040000. |
| Relasi `articles → users` ditambahkan ke ERD | `user_id FK nullable` di tabel `articles` — dikonfirmasi dari migrasi 2026_11_26_000003. |
