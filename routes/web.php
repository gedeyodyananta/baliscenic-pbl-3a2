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

// Public Front-end Routes
Route::get('/', [HomeController::class, 'index']);

// Journeys (Multi-Day Tours)
Route::get('/journeys', [JourneysController::class, 'index']);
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

