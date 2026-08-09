<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\InvoiceController;

// Authentication routes
Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.submit');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated admin routes
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tenant Store Management
    Route::resource('tenants', TenantController::class)->except(['show']);

    // System Plan Management
    Route::resource('plans', PlanController::class)->except(['show']);

    // Subscription Billing management
    Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'edit', 'update']);

    // Invoices list
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
});
