<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\TenantDomainController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\PluginController;
use App\Http\Controllers\Admin\SaleController;

// Authentication routes
Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.submit');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Password reset (guest)
Route::get('forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:auth-forms')->name('password.email');
Route::get('reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth-forms')->name('password.update');

// Authenticated admin routes
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tenant Store Management
    Route::resource('tenants', TenantController::class)->except(['show']);

    // Custom domains (pending until the DNS TXT record is verified)
    Route::scopeBindings()->prefix('tenants/{tenant}/domains')->name('tenants.domains.')->group(function () {
        Route::post('/', [TenantDomainController::class, 'store'])->name('store');
        Route::post('{domain}/verify', [TenantDomainController::class, 'verify'])->middleware('throttle:20,1')->name('verify');
        Route::delete('{domain}', [TenantDomainController::class, 'destroy'])->name('destroy');
    });

    // System Plan Management
    Route::put('plans/trial', [PlanController::class, 'updateTrial'])->name('plans.trial'); // before plans/{plan}
    Route::put('plans/extra-store-discount', [PlanController::class, 'updateExtraStoreDiscount'])->name('plans.extra-store-discount');
    Route::resource('plans', PlanController::class)->except(['show']);

    // What stores can buy: prices of themes and plugins
    Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
    Route::put('themes/{theme}', [ThemeController::class, 'update'])->name('themes.update');
    Route::get('plugins', [PluginController::class, 'index'])->name('plugins.index');
    Route::put('plugins/{plugin}', [PluginController::class, 'update'])->name('plugins.update');

    // ... and what they bought: sales, refunds and what was given for free
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
    Route::post('sales/{purchase}/refund', [SaleController::class, 'refund'])->whereNumber('purchase')->name('sales.refund');
    Route::post('sales/{purchase}/revoke', [SaleController::class, 'revoke'])->whereNumber('purchase')->name('sales.revoke');
    Route::post('sales/grant', [SaleController::class, 'grant'])->name('sales.grant');

    // Subscription Billing management
    Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'edit', 'update']);

    // Invoices list
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

    // Support tickets raised by tenants
    Route::get('support', [SupportTicketController::class, 'index'])->name('support.index');
    Route::get('support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
    Route::post('support/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('support.reply');
    Route::put('support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');
});
