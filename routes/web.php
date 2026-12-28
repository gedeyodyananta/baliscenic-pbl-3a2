<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DestinationsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\LangController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\ReviewController;
use App\Http\Controllers\User\ReviewReportController;
use App\Http\Controllers\User\SavedDestinationController;
use App\Http\Controllers\User\VoucherController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/admin.php';

$redirect301 = function (string $target) {
    return function (\Illuminate\Http\Request $request) use ($target) {
        $qs = $request->getQueryString();
        return redirect($target . ($qs ? '?' . $qs : ''), 301);
    };
};

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/beranda', $redirect301('/'));
Route::post('/bahasa/{locale}', [LangController::class, 'switch'])
    ->where('locale', 'id|en')
    ->name('lang.switch');

Route::get('/destinations', [DestinationsController::class, 'index'])->name('destinations.index');
Route::get('/destinations/search/suggestions', [DestinationsController::class, 'suggestions'])->name('destinations.suggestions');
Route::get('/destinations/{slug}', [DestinationsController::class, 'show'])->name('destinations.show');
Route::get('/destinasi', $redirect301('/destinations'));
Route::get('/destinasi/{slug}', function (\Illuminate\Http\Request $request, string $slug) {
    $qs = $request->getQueryString();
    return redirect('/destinations/' . $slug . ($qs ? '?' . $qs : ''), 301);
});

Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/tentang', $redirect301('/about'));

Route::get('/information', [InformationController::class, 'index'])->name('information.index');
Route::get('/information/{slug}', [InformationController::class, 'show'])->name('information.show');
Route::get('/informasi', $redirect301('/information'))->name('informasi.index');
Route::get('/informasi/{slug}', function (\Illuminate\Http\Request $request, string $slug) {
    $qs = $request->getQueryString();
    return redirect('/information/' . $slug . ($qs ? '?' . $qs : ''), 301);
})->name('informasi.show');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])
    ->middleware('throttle:contact-submissions')
    ->name('contact.submit');
Route::get('/kontak', $redirect301('/contact'));

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

Route::post('/midtrans/notification', [BookingController::class, 'midtransNotification'])
    ->name('midtrans.notification');

Route::get('/sitemap.xml', function () {
    $urls = collect([
        url('/'),
        url('/destinations'),
        url('/about'),
        url('/information'),
        url('/contact'),
    ]);

    $destinations = \App\Models\Destination::where('is_active', true)->pluck('slug');
    foreach ($destinations as $slug) {
        $urls->push(url('/destinations/' . $slug));
    }

    $articles = \App\Models\Article::published()->pluck('slug');
    foreach ($articles as $slug) {
        $urls->push(url('/information/' . $slug));
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($urls as $loc) {
        $xml .= '    <url><loc>' . e($loc) . '</loc></url>' . "\n";
    }

    $xml .= '</urlset>';

    return response($xml, 200)
        ->header('Content-Type', 'application/xml; charset=UTF-8')
        ->header('Cache-Control', 'public, max-age=86400');
})->name('sitemap');

Route::get('/robots.txt', function () {
    return response(
        "User-agent: *\nDisallow: /admin/\n\nSitemap: " . url('/sitemap.xml') . "\n",
        200
    )->header('Content-Type', 'text/plain');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:customer-sign-in')->name('login.submit');
    Route::get('/daftar', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'register'])->name('register.submit');
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth.user')->group(function () use ($redirect301) {
    Route::get('/saved-destinations', [SavedDestinationController::class, 'index'])->name('saved-destinations.index');
    Route::post('/saved-destinations/{destination}', [SavedDestinationController::class, 'store'])->name('saved-destinations.store');
    Route::delete('/saved-destinations/{destination}', [SavedDestinationController::class, 'destroy'])->name('saved-destinations.destroy');
    Route::get('/my-vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/edit', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/bookings', [ProfileController::class, 'bookings'])->name('profile.bookings');
    Route::get('/profile/change-password', [ProfileController::class, 'changePasswordForm'])->name('profile.password');
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])
        ->middleware('throttle:account-password-change')->name('profile.password.update');

    Route::get('/profil', $redirect301('/profile'));
    Route::get('/profil/edit', $redirect301('/profile/edit'));
    Route::get('/profil/pemesanan', $redirect301('/profile/bookings'));
    Route::get('/profil/ganti-password', $redirect301('/profile/change-password'));

    Route::get('/pesan', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/pesan', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/pesan/{code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/pesan/{code}/tiket.pdf', [BookingController::class, 'downloadTicket'])->name('bookings.ticket.download');
    Route::get('/pesan/{code}/status', [BookingController::class, 'status'])->name('bookings.status');
    Route::post('/pesan/{code}/payment/token', [BookingController::class, 'createPaymentToken'])->name('bookings.payment.token');
    Route::post('/pesan/{code}/payment/{attempt}/replace', [BookingController::class, 'replacePaymentMethod'])
        ->whereNumber('attempt')->middleware('throttle:10,1')->name('bookings.payment.replace');
    Route::post('/pesan/{code}/batalkan', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/ulasan/tulis', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/ulasan', [ReviewController::class, 'store'])
        ->middleware('throttle:review-submissions')->name('reviews.store');
    Route::post('/ulasan/{review}/laporan', [ReviewReportController::class, 'store'])
        ->middleware('throttle:review-reports')->name('reviews.reports.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::get('/notifikasi', $redirect301('/notifications'));
});
