<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MarketingController;

Route::get('/', [MarketingController::class, 'home'])->name('marketing.home');
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('marketing.pricing');
Route::get('/about', [MarketingController::class, 'about'])->name('marketing.about');
Route::post('/contact', [MarketingController::class, 'contact'])->middleware('throttle:auth-forms')->name('marketing.contact');
Route::get('/privacy', [MarketingController::class, 'privacy'])->name('marketing.privacy');
Route::get('/terms', [MarketingController::class, 'terms'])->name('marketing.terms');
Route::get('/signup/{plan}', [MarketingController::class, 'signup'])->name('signup');
Route::post('/signup/{plan}', [MarketingController::class, 'register'])->name('signup.submit');

// The central site's robots.txt. It used to be a static public/robots.txt,
// which the web server would also have served on every store's host and
// shadowed each store's own robots.txt (Storefront\SeoController).
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow:\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))
    ->name('marketing.robots');
