<?php

use App\Http\Controllers\Client\Plugins\BrokenLinkController;
use App\Http\Controllers\Client\Plugins\RedirectController;
use App\Http\Controllers\Client\Plugins\SearchAppearanceController;
use App\Http\Controllers\Client\Plugins\SeoCheckupController;
use App\Plugins\SeoTools\SearchAppearance;
use Illuminate\Support\Facades\Route;

// Screens of the SEO Tools plugin: owner only and while it is on (see routes/client.php)
Route::prefix('search-appearance')->name('search-appearance.')->controller(SearchAppearanceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::prefix('{type}/{id}')->where(['type' => implode('|', array_keys(SearchAppearance::TYPES)), 'id' => '[0-9]+'])->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });
});

Route::get('checkup', SeoCheckupController::class)->name('checkup.index');

Route::prefix('redirects')->name('redirects.')->controller(RedirectController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('{redirect}', 'destroy')->whereNumber('redirect')->name('destroy');
});

Route::prefix('broken-links')->name('broken-links.')->controller(BrokenLinkController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::delete('/', 'clear')->name('clear');
    Route::delete('{link}', 'destroy')->whereNumber('link')->name('destroy');
});
