<?php

use App\Http\Controllers\Client\BuilderController;
use App\Http\Controllers\Client\NewsletterSubscriberController;
use App\Http\Controllers\Client\PostController;
use App\Http\Controllers\Client\GiftCardController;
use App\Http\Controllers\Client\InvitationController;
use App\Http\Controllers\Client\LocationController;
use App\Http\Controllers\Client\MarketController;
use App\Http\Controllers\Client\MediaController;
use App\Http\Controllers\Client\NavigationController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\PluginController;
use App\Http\Controllers\Client\DomainVerificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\AbandonedCheckoutController;
use App\Http\Controllers\Client\AnalyticsController;
use App\Http\Controllers\Client\AuthController;
use App\Http\Controllers\Client\AvailabilityController;
use App\Http\Controllers\Client\AutomationController;
use App\Http\Controllers\Client\BookingController;
use App\Http\Controllers\Client\PasswordResetController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ProductReviewController;
use App\Http\Controllers\Client\PurchaseOrderController;
use App\Http\Controllers\Client\SupplierController;
use App\Http\Controllers\Client\ProductSubscriptionController;
use App\Http\Controllers\Client\CampaignController;
use App\Http\Controllers\Client\CategoryController;
use App\Http\Controllers\Client\DraftOrderController;
use App\Http\Controllers\Client\InPersonSaleController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\OrderReturnController;
use App\Http\Controllers\Client\CompanyController;
use App\Http\Controllers\Client\CouponController;
use App\Http\Controllers\Client\CustomerController;
use App\Http\Controllers\Client\CustomerSegmentController;
use App\Http\Controllers\Client\SearchController;
use App\Http\Controllers\Client\SettingsController;
use App\Http\Controllers\Client\SetupGuideController;
use App\Http\Controllers\Client\ExtraStoreController;
use App\Http\Controllers\Client\StaffController;
use App\Http\Controllers\Client\AppearanceController;
use App\Http\Controllers\Client\BillingController;
use App\Http\Controllers\Client\StoreAddressController;
use App\Http\Controllers\Client\StoreSwitchController;
use App\Http\Controllers\Client\SupportTicketController;
use App\Http\Controllers\Client\StorefrontSectionController;
use App\Http\Controllers\Client\TestimonialController;
use App\Http\Controllers\Client\ThemeController;

// Auth Routes (Public for resolved tenants)
Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.submit');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');
Route::get('sign-in/{token}', [AuthController::class, 'signIn'])->middleware('throttle:20,1')->name('sign-in');

// Password reset (guest)
Route::get('forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:auth-forms')->name('password.email');
Route::get('reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth-forms')->name('password.update');

// An invited member of staff chooses a password (signed link, checked in the controller)
Route::get('invitation/{user}', [InvitationController::class, 'show'])->whereNumber('user')->name('invitation.show');
Route::post('invitation/{user}', [InvitationController::class, 'accept'])->whereNumber('user')->middleware('throttle:auth-forms')->name('invitation.accept');

// Protected Client/Staff Routes
Route::middleware(['auth:client'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('search', SearchController::class)->name('search');

    // Subscription status - visible to owner AND staff, because an expired
    // subscription redirects every admin page here. There is no online
    // renewal yet: the super admin activates a plan once it is paid.
    Route::get('billing', [BillingController::class, 'index'])->name('billing');

    // The rest is for the owner and the staff who may use the area (ClientUser::AREAS)
    Route::get('analytics', AnalyticsController::class)->middleware('client.permission:analytics')->name('analytics');

    Route::middleware('client.permission:products')->group(function () {
        // Product Listing & Inventory
        Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
        Route::get('products/import', [ProductController::class, 'importForm'])->name('products.import');
        Route::post('products/import', [ProductController::class, 'import'])->name('products.import.store');
        Route::get('products/import/example', [ProductController::class, 'importExample'])->name('products.import.example');
        Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::get('products/goods', [ProductController::class, 'goods'])->name('products.goods');
        Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
        Route::resource('products', ProductController::class)->except(['show']);

        // Bought from suppliers
        Route::resource('purchase-orders', PurchaseOrderController::class)->except('show');
        Route::patch('purchase-orders/{purchase_order}/status', [PurchaseOrderController::class, 'status'])->name('purchase-orders.status');
        Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);

        // Where the goods are
        Route::resource('locations', LocationController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::controller(ProductReviewController::class)->prefix('reviews')->name('reviews.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('settings', 'settings')->name('settings');
            Route::patch('{review}', 'update')->name('update');
            Route::delete('{review}', 'destroy')->name('destroy');
        });
        Route::patch('locations/{location}/default', [LocationController::class, 'makeDefault'])->name('locations.default');
        Route::get('products/{product}/stock', [LocationController::class, 'stock'])->name('products.stock');
        Route::put('products/{product}/stock', [LocationController::class, 'updateStock'])->name('products.stock.update');
        Route::post('products/{product}/stock/transfer', [LocationController::class, 'transfer'])->name('products.stock.transfer');

        // Category Hierarchy
        Route::resource('categories', CategoryController::class)->except(['show']);
    });

    // Order Fulfillment
    Route::middleware('client.permission:orders')->group(function () {
        // Orders the store writes itself
        Route::get('orders/products', [DraftOrderController::class, 'products'])->name('orders.products');
        Route::get('orders/customers', [DraftOrderController::class, 'customers'])->name('orders.customers');
        Route::post('orders/quote', [DraftOrderController::class, 'quote'])->name('orders.quote');
        Route::get('orders/in-person', [InPersonSaleController::class, 'create'])->name('orders.in-person');
        Route::post('orders/in-person', [InPersonSaleController::class, 'store'])->name('orders.in-person.store');
        Route::get('orders/in-person/data', [InPersonSaleController::class, 'data'])->name('orders.in-person.data');
        Route::resource('orders/drafts', DraftOrderController::class)->except('show')->names('orders.drafts');

        Route::post('orders/{order}/returns', [OrderReturnController::class, 'store'])->name('orders.returns.store');
        Route::patch('returns/{return}/answer', [OrderReturnController::class, 'answer'])->name('orders.returns.answer');
        Route::patch('returns/{return}/refund', [OrderReturnController::class, 'refund'])->name('orders.returns.refund');

        Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
        Route::post('orders/bulk', [OrderController::class, 'bulk'])->name('orders.bulk');
        Route::post('orders/packing-slips', [OrderController::class, 'packingSlips'])->name('orders.packing-slips');
        Route::get('orders/{order}/packing-slip', [OrderController::class, 'packingSlip'])->name('orders.packing-slip');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
        Route::patch('orders/{order}/note', [OrderController::class, 'note'])->name('orders.note');
        Route::resource('orders', OrderController::class)->only(['index', 'show', 'update']);
        Route::patch('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund');
        Route::patch('orders/{order}/paid', [OrderController::class, 'markPaid'])->name('orders.paid');

        // Appointments
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');

        // Shoppers who left at checkout
        // Customers who are reminded to order a product again
        Route::get('subscriptions', [ProductSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::delete('subscriptions/{subscription}', [ProductSubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

        Route::get('abandoned-checkouts', [AbandonedCheckoutController::class, 'index'])->name('abandoned.index');
        Route::post('abandoned-checkouts/{checkout}/remind', [AbandonedCheckoutController::class, 'remind'])->name('abandoned.remind');
        Route::delete('abandoned-checkouts/{checkout}', [AbandonedCheckoutController::class, 'destroy'])->name('abandoned.destroy');
    });

    // Shoppers
    Route::middleware('client.permission:customers')->group(function () {
        Route::get('customers/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::resource('customers/segments', CustomerSegmentController::class)->only(['index', 'store', 'destroy'])->names('customers.segments');
        Route::get('customers/newsletter', [NewsletterSubscriberController::class, 'index'])->name('customers.newsletter.index');
        Route::get('customers/newsletter/export', [NewsletterSubscriberController::class, 'export'])->name('customers.newsletter.export');
        Route::delete('customers/newsletter/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->name('customers.newsletter.destroy');
        Route::resource('customers', CustomerController::class)->only(['index', 'show', 'update']);

        // Businesses with their own prices and payment terms
        Route::resource('companies', CompanyController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('companies/{company}/customers', [CompanyController::class, 'addCustomer'])->name('companies.customers.add');
        Route::delete('companies/{company}/customers/{customer}', [CompanyController::class, 'removeCustomer'])->whereNumber('customer')->name('companies.customers.remove');
        Route::post('companies/{company}/prices', [CompanyController::class, 'savePrice'])->name('companies.prices.save');
        Route::delete('companies/{company}/prices/{price}', [CompanyController::class, 'removePrice'])->whereNumber('price')->name('companies.prices.remove');
    });

    // Promotional discount coupons
    Route::middleware('client.permission:coupons')->group(function () {
        Route::resource('coupons', CouponController::class)->except(['show']);

        // Credit the store gives away as codes
        Route::get('gift-cards/export', [GiftCardController::class, 'export'])->name('gift-cards.export');
        Route::get('gift-cards/import/example', [GiftCardController::class, 'importExample'])->name('gift-cards.import.example');
        Route::post('gift-cards/import', [GiftCardController::class, 'import'])->name('gift-cards.import');
        Route::resource('gift-cards', GiftCardController::class)->only(['index', 'create', 'store', 'show', 'update'])->parameters(['gift-cards' => 'card']);
    });

    // Blog (the author is whoever created the post)
    Route::middleware('client.permission:posts')->group(function () {
        Route::resource('posts', PostController::class)->except(['show']);
        Route::patch('posts/{post}/status', [PostController::class, 'status'])->name('posts.status');
    });

    // Media library (the product, category and post forms use the picker too;
    // the library's own page is for those who may use "media")
    Route::middleware('client.permission:media,products,posts')->group(function () {
        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->middleware('throttle:60,1')->name('media.store');
        Route::delete('media/{asset}', [MediaController::class, 'destroy'])->name('media.destroy');
    });

    // Emails to customers
    Route::middleware('client.permission:campaigns')->group(function () {
        Route::resource('campaigns', CampaignController::class);
        Route::resource('automations', AutomationController::class)->except('show');
        Route::patch('automations/{automation}/toggle', [AutomationController::class, 'toggle'])->name('automations.toggle');
        Route::post('automations/{automation}/test', [AutomationController::class, 'test'])->middleware('throttle:10,10,campaign-test')->name('automations.test');
        Route::post('campaigns/{campaign}/test', [CampaignController::class, 'test'])->middleware('throttle:10,10,campaign-test')->name('campaigns.test');
        Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    });

    // Shipping & Tax Settings
    Route::middleware('client.permission:settings')->group(function () {
        Route::get('settings/{section?}', [SettingsController::class, 'index'])->whereIn('section', array_keys(SettingsController::SECTIONS))->name('settings.index');
        Route::put('settings/whatsapp', [SettingsController::class, 'whatsApp'])->name('settings.whatsapp');
        Route::put('settings/languages', [SettingsController::class, 'languages'])->name('settings.languages');
        Route::put('settings/checkout-reminder', [SettingsController::class, 'checkoutReminder'])->name('settings.checkout-reminder');
        Route::put('settings/shipping', [SettingsController::class, 'shipping'])->name('settings.shipping');
        Route::put('settings/returns', [SettingsController::class, 'returns'])->name('settings.returns');
        Route::put('settings/shipping-info', [SettingsController::class, 'shippingInfo'])->name('settings.shipping-info');
        Route::put('settings/tax', [SettingsController::class, 'tax'])->name('settings.tax');
        Route::put('settings/payments', [SettingsController::class, 'payments'])->name('settings.payments');
        Route::delete('settings/payments', [SettingsController::class, 'removePayments'])->name('settings.payments.remove');
        Route::put('settings/currency', [SettingsController::class, 'currency'])->name('settings.currency');
        Route::put('settings/currencies', [SettingsController::class, 'currencies'])->name('settings.currencies');
    });

    // Support tickets raised with Shopyze
    Route::middleware('client.permission:support')->group(function () {
        Route::resource('support', SupportTicketController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['support' => 'ticket']);
        Route::post('support/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('support.reply');
    });

    // Owner-only: storefront branding
    Route::middleware(['client.owner'])->group(function () {
        // The first steps of a new store
        Route::get('welcome', [SetupGuideController::class, 'look'])->name('setup.look');
        Route::put('welcome', [SetupGuideController::class, 'choose'])->name('setup.look.choose');
        Route::put('setup-guide', [SetupGuideController::class, 'hide'])->name('setup.hide');

        // The other stores of the same owner, and one more
        Route::post('stores/{store}/open', StoreSwitchController::class)->whereNumber('store')->name('stores.open');
        Route::get('stores/create', [ExtraStoreController::class, 'create'])->name('stores.create');
        Route::post('stores', [ExtraStoreController::class, 'store'])->middleware('throttle:10,60')->name('stores.store');

        // Who can sign in
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('staff', [StaffController::class, 'store'])->middleware('throttle:20,60')->name('staff.store');
        Route::post('staff/{user}/resend', [StaffController::class, 'resend'])->middleware('throttle:20,60')->name('staff.resend');
        Route::put('staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');

        // When each person takes appointments
        Route::get('availability', [AvailabilityController::class, 'edit'])->name('availability.edit');
        Route::put('availability/timezone', [AvailabilityController::class, 'timezone'])->name('availability.timezone');
        Route::put('availability/{user}/hours', [AvailabilityController::class, 'hours'])->name('availability.hours');
        Route::put('availability/{user}/time-off', [AvailabilityController::class, 'timeOff'])->name('availability.time-off');

        // Navigation menus (header, footer)
        Route::get('navigation', [NavigationController::class, 'index'])->name('navigation.index');
        Route::post('navigation/items', [NavigationController::class, 'store'])->name('navigation.store');
        Route::post('navigation/footer-defaults', [NavigationController::class, 'footerDefaults'])->name('navigation.footer-defaults');
        Route::post('navigation/reorder', [NavigationController::class, 'reorder'])->name('navigation.reorder');
        Route::get('navigation/items/{item}/edit', [NavigationController::class, 'edit'])->name('navigation.edit');
        Route::put('navigation/items/{item}', [NavigationController::class, 'update'])->name('navigation.update');
        Route::patch('navigation/items/{item}/parent', [NavigationController::class, 'move'])->name('navigation.move');
        Route::delete('navigation/items/{item}', [NavigationController::class, 'destroy'])->name('navigation.destroy');

        // CMS pages (content = the page's sections)
        Route::resource('pages', PageController::class)->except(['show']);
        Route::patch('pages/{page}/status', [PageController::class, 'status'])->name('pages.status');

        // Countries with their own currency and delivery options
        Route::resource('settings/markets', MarketController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('settings.markets');

        // The store's address and domains of its own
        Route::put('settings/address', [StoreAddressController::class, 'update'])->middleware('throttle:30,1')->name('settings.address');
        Route::post('settings/domains', [StoreAddressController::class, 'connect'])->middleware('throttle:10,1')->name('settings.domains.store');
        Route::delete('settings/domains/{domain}', [StoreAddressController::class, 'disconnect'])->name('settings.domains.destroy');

        // Re-check the DNS TXT record of one of the store's custom domains
        Route::post('settings/domains/{domain}/verify', DomainVerificationController::class)
            ->middleware('throttle:20,1')->name('settings.domains.verify');

        // Appearance Theme Customization
        Route::get('appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('appearance', [AppearanceController::class, 'update'])->name('appearance.update');

        Route::put('appearance/style', [AppearanceController::class, 'style'])->name('appearance.style');
        Route::put('appearance/code', [AppearanceController::class, 'code'])->name('appearance.code');
        Route::put('appearance/code/preview', [AppearanceController::class, 'previewCode'])->name('appearance.code.preview');

        // Storefront themes: choose, preview (owner only, like this whole group)
        Route::prefix('appearance/themes')->name('appearance.themes.')->controller(ThemeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('{theme}', 'update')->name('update');
            Route::post('{theme}/buy', 'buy')->middleware('throttle:20,1')->name('buy');
            // Back from the payment gateway
            Route::get('purchases/{purchase}/return', 'return')->whereNumber('purchase')->name('return');
            Route::get('{theme}/preview/{page}', 'preview')
                ->whereIn('page', array_keys(\App\Services\Theme\ThemePreview::PAGES))->name('preview');
        });

        // Plugins: buy, on/off, and the settings of those that are on
        Route::prefix('plugins')->name('plugins.')->controller(PluginController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('{plugin}', 'toggle')->name('toggle');
            Route::post('{plugin}/buy', 'buy')->middleware('throttle:20,1')->name('buy');
            // Back from the payment gateway
            Route::get('purchases/{purchase}/return', 'return')->whereNumber('purchase')->name('return');
            Route::get('{plugin}/settings', 'edit')->name('edit');
            Route::put('{plugin}/settings', 'update')->name('update');
        });
        Route::middleware('plugin:seo-tools')->prefix('plugins/seo-tools')->name('plugins.seo-tools.')
            ->group(base_path('routes/plugins/seo-tools.php'));
        Route::middleware('plugin:webhook')->prefix('plugins/webhook')->name('plugins.webhook.')
            ->group(base_path('routes/plugins/webhook.php'));

        // Homepage Sections
        Route::post('appearance/sections/reorder', [StorefrontSectionController::class, 'reorder'])->name('appearance.sections.reorder');
        Route::resource('appearance/sections', StorefrontSectionController::class)
            ->except(['show'])
            ->parameters(['sections' => 'section'])
            ->names('appearance.sections');

        // Page builder: draft and publish the homepage ("home") or a CMS page ("page:<id>")
        Route::prefix('builder/{context}')->name('builder.')->controller(BuilderController::class)
            ->where(['context' => \App\Services\Builder\BuilderContext::PATTERN])
            ->group(function () {
                Route::get('/', 'show')->name('show');
                Route::get('canvas', 'canvas')->name('canvas');
                Route::get('draft', 'draft')->name('draft');
                Route::get('blocks/{uid}', 'editBlock')->name('blocks.edit');
                Route::post('blocks', 'storeBlock')->name('blocks.store');
                Route::patch('blocks/{uid}', 'updateBlock')->name('blocks.update');
                Route::delete('blocks/{uid}', 'destroyBlock')->name('blocks.destroy');
                Route::post('blocks/{uid}/duplicate', 'duplicateBlock')->name('blocks.duplicate');
                Route::post('reorder', 'reorder')->name('reorder');
                Route::post('{direction}', 'step')->whereIn('direction', ['undo', 'redo'])->name('step');
                Route::post('publish', 'publish')->name('publish');
                Route::post('undo-publish', 'undoPublish')->name('undo-publish');
                Route::post('discard', 'discard')->name('discard');
            });

        // Testimonials
        Route::resource('appearance/testimonials', TestimonialController::class)
            ->except(['show'])
            ->parameters(['testimonials' => 'testimonial'])
            ->names('appearance.testimonials');
    });
});
