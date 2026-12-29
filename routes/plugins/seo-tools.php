<?php

use App\Http\Controllers\Client\Plugins\SearchAppearanceController;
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
