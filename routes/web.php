<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\DayTourController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\JourneysController;
use App\Http\Controllers\DestinationsController;
use App\Http\Controllers\ExperiencesController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\WishlistController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\User\UlasanController;
use App\Http\Controllers\User\NotifikasiController;

// Public Front-end Routes
Route::get('/', [HomeController::class, 'index']);

// Journeys (Multi-Day Tours)
if (env('FEATURE_JOURNEYS', true)) {
    Route::get('/journeys', [JourneysController::class, 'index']);
} else {
    Route::get('/journeys', fn () => redirect('/'));
}
Route::get('/tours/{slug}', [TourController::class, 'show']);
Route::post('/enquire', [TourController::class, 'enquire']);

// Day Tours
Route::get('/day-tours', [DayTourController::class, 'index']);
Route::get('/day-tours/{slug}', [DayTourController::class, 'show']);
Route::post('/book-day-tour', [DayTourController::class, 'book']);

// Destinations
Route::get('/destinations', [DestinationsController::class, 'index']);
Route::get('/destinations/{slug}', [DestinationsController::class, 'show']);

// Experiences
Route::get('/experiences', [ExperiencesController::class, 'index']);
Route::get('/experiences/{slug}', [ExperiencesController::class, 'show']);

// Blog
Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{slug}', [BlogController::class, 'show']);

// Plan Your Journey (Multi-Step Booking)
Route::get('/plan', [PlanController::class, 'index']);
Route::post('/plan', [PlanController::class, 'submit']);

// Misc
Route::post('/newsletter-subscribe', [BookingController::class, 'newsletterSubscribe']);
Route::get('/about', [AboutController::class, 'index']);
Route::get('/privacy-policy', [LegalController::class, 'privacy']);
Route::get('/terms-and-conditions', [LegalController::class, 'terms']);
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index']);

Route::get('/robots.txt', function () {
    $content = "User-agent: *\nDisallow: /admin/\nDisallow: /admin\n\nSitemap: " . url('/sitemap.xml') . "\n";

    return response($content, 200)->header('Content-Type', 'text/plain');
});

// Admin panel routes (same web middleware + sessions as public site)
require __DIR__.'/admin.php';

// ─── User Auth ────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [LoginController::class, 'showForm'])->name('login');
    Route::post('/login',   [LoginController::class, 'login'])->name('login.submit');
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register',[RegisterController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ─── User Protected ───────────────────────────────────────────────────────────
Route::middleware('auth.user')->group(function () {
    // Profile
    Route::get('/profile',                  [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit',             [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/edit',            [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/pemesanan',        [ProfileController::class, 'pemesanan'])->name('profile.pemesanan');
    Route::get('/profile/change-password',  [ProfileController::class, 'changePasswordForm'])->name('profile.password');
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])->name('profile.password.update');

    // Wishlist
    Route::get('/wishlist',          [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle',  [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/wishlist/remove',  [WishlistController::class, 'remove'])->name('wishlist.remove');

    // Pemesanan
    Route::get('/pemesanan/buat',                      [PemesananController::class, 'create'])->name('pemesanan.create');
    Route::post('/pemesanan',                          [PemesananController::class, 'store'])->name('pemesanan.store');
    Route::get('/pemesanan/{kode}',                    [PemesananController::class, 'show'])->name('pemesanan.show');
    Route::post('/pemesanan/{kode}/upload-bukti',      [PemesananController::class, 'uploadBukti'])->name('pemesanan.upload-bukti');

    // Ulasan
    Route::get('/ulasan/tulis',  [UlasanController::class, 'create'])->name('ulasan.create');
    Route::post('/ulasan',       [UlasanController::class, 'store'])->name('ulasan.store');

    // Notifikasi
    Route::get('/notifikasi',                      [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{notifikasi}/baca',   [NotifikasiController::class, 'markRead'])->name('notifikasi.read');
    Route::get('/notifikasi/unread-count',         [NotifikasiController::class, 'unreadCount'])->name('notifikasi.unread-count');
});

