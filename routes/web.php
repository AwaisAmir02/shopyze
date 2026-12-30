<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MarketingController;

Route::get('/', [MarketingController::class, 'home'])->name('marketing.home');
Route::get('/features', [MarketingController::class, 'features'])->name('marketing.features');
Route::get('/themes', [MarketingController::class, 'themes'])->name('marketing.themes');
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('marketing.pricing');
Route::get('/about', [MarketingController::class, 'about'])->name('marketing.about');
Route::post('/contact', [MarketingController::class, 'contact'])->middleware('throttle:auth-forms')->name('marketing.contact');
Route::get('/privacy', [MarketingController::class, 'privacy'])->name('marketing.privacy');
Route::get('/terms', [MarketingController::class, 'terms'])->name('marketing.terms');
Route::get('/developers', [MarketingController::class, 'developers'])->name('marketing.developers');
Route::get('/signup/{plan}', [MarketingController::class, 'signup'])->name('signup');
Route::post('/signup/{plan}', [MarketingController::class, 'register'])->name('signup.submit');

// Store owners' way to their own store's login page
Route::get('/login', [MarketingController::class, 'login'])->name('marketing.login');
Route::post('/login', [MarketingController::class, 'findStore'])->middleware('throttle:auth-forms')->name('marketing.login.find');

// The central site's robots.txt and sitemap.xml. Routes, not files in public/:
// the web server would also serve those on every store's host and shadow each
// store's own (Storefront\SeoController).
Route::get('/robots.txt', [MarketingController::class, 'robots'])->name('marketing.robots');
Route::get('/sitemap.xml', [MarketingController::class, 'sitemap'])->name('marketing.sitemap');
