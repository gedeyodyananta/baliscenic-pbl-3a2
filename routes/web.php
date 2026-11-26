<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DestinationsController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\InformasiController;
use App\Http\Controllers\LangController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\UlasanController;
use App\Http\Controllers\User\NotifikasiController;

// ── Admin routes ──────────────────────────────────────────────────────────────
require __DIR__ . '/admin.php';

// ── Public ────────────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// Ganti bahasa (AJAX - tidak redirect)
Route::post('/bahasa/{locale}', [LangController::class, 'switch'])
    ->where('locale', 'id|en')
    ->name('lang.switch');

// Destinasi
Route::get('/destinasi', [DestinationsController::class, 'index'])->name('destinasi.index');
Route::get('/destinasi/{slug}', [DestinationsController::class, 'show'])->name('destinasi.show');

// About
Route::get('/tentang', [AboutController::class, 'index'])->name('about');

// Informasi
Route::get('/informasi', [InformasiController::class, 'index'])->name('informasi.index');
Route::get('/informasi/{slug}', [InformasiController::class, 'show'])->name('informasi.show');

// Kontak
Route::get('/kontak', [ContactController::class, 'index'])->name('contact');
Route::post('/kontak', [ContactController::class, 'submit'])->name('contact.submit');

Route::post('/midtrans/notification', [PemesananController::class, 'midtransNotification'])
    ->name('midtrans.notification');

Route::get('/robots.txt', function () {
    return response(
        "User-agent: *\nDisallow: /admin/\n\nSitemap: " . url('/sitemap.xml') . "\n",
        200
    )->header('Content-Type', 'text/plain');
});

// ── Auth ──────────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [LoginController::class, 'showForm'])->name('login');
    Route::post('/login',   [LoginController::class, 'login'])->name('login.submit');
    Route::get('/daftar',   [RegisterController::class, 'showForm'])->name('register');
    Route::post('/daftar',  [RegisterController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ── Customer (harus login) ────────────────────────────────────────────────────
Route::middleware('auth.user')->group(function () {

    // Profil
    Route::get('/profil',                   [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profil/edit',              [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profil/edit',             [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/pemesanan',         [ProfileController::class, 'pemesanan'])->name('profile.pemesanan');
    Route::get('/profil/ganti-password',    [ProfileController::class, 'changePasswordForm'])->name('profile.password');
    Route::post('/profil/ganti-password',   [ProfileController::class, 'changePassword'])->name('profile.password.update');

    // Pemesanan
    Route::get('/pesan',                            [PemesananController::class, 'create'])->name('pemesanan.create');
    Route::post('/pesan',                           [PemesananController::class, 'store'])->name('pemesanan.store');
    Route::get('/pesan/{kode}',                     [PemesananController::class, 'show'])->name('pemesanan.show');
    Route::get('/pesan/{kode}/status',              [PemesananController::class, 'status'])->name('pemesanan.status');
    Route::post('/pesan/{kode}/payment/token',      [PemesananController::class, 'createPaymentToken'])->name('pemesanan.payment.token');
    Route::post('/pesan/{kode}/batalkan',           [PemesananController::class, 'batalkan'])->name('pemesanan.batalkan');

    // Ulasan
    Route::get('/ulasan/tulis',     [UlasanController::class, 'create'])->name('ulasan.create');
    Route::post('/ulasan',          [UlasanController::class, 'store'])->name('ulasan.store');

    // Notifikasi
    Route::get('/notifikasi',               [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/jumlah',        [NotifikasiController::class, 'unreadCount'])->name('notifikasi.unread-count');
});
