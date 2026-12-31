<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\AccountSubscriptionController;
use App\Http\Controllers\Storefront\BookingController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CurrencyController;
use App\Http\Controllers\Storefront\CustomerAuthController;
use App\Http\Controllers\Storefront\CustomerController;
use App\Http\Controllers\Storefront\OrderReturnController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\PasswordResetController;
use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\SeoController;
use App\Http\Controllers\Storefront\SubscriptionController;
use App\Http\Controllers\Storefront\UnsubscribeController;
use App\Http\Controllers\Storefront\WishlistController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

// Catalog Routes
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/product/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/search/suggest', SearchController::class)->middleware('throttle:120,1,search-suggest')->name('search.suggest');
Route::get('/category/{slug}', [CatalogController::class, 'category'])->name('catalog.category');

// Appointments for services
Route::get('/product/{slug}/times', [BookingController::class, 'slots'])->middleware('throttle:60,1,booking-times')->name('booking.slots');
Route::post('/product/{slug}/book', [BookingController::class, 'store'])->middleware('throttle:10,10,booking')->name('booking.store');

// Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

// Checkout Routes
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::get('/checkout/total', [CheckoutController::class, 'total'])->name('checkout.total');
// The limits have names: without one all routes count together
Route::post('/checkout/contact', [CheckoutController::class, 'contact'])->middleware('throttle:30,10,checkout-contact')->name('checkout.contact');
Route::get('/checkout/resume/{token}', [CheckoutController::class, 'resume'])->middleware('throttle:30,10,checkout-resume')->name('checkout.resume');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon');
Route::post('/checkout/coupon/remove', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::post('/checkout/gift-card', [CheckoutController::class, 'applyGiftCard'])->middleware('throttle:20,10,gift-card')->name('checkout.gift-card');
Route::post('/checkout/gift-card/remove', [CheckoutController::class, 'removeGiftCard'])->name('checkout.gift-card.remove');
Route::post('/checkout/place', [CheckoutController::class, 'placeOrder'])->name('checkout.place');
// Paying an order online that has been placed
Route::get('/checkout/pay/{orderNumber}', [PaymentController::class, 'show'])->name('checkout.pay');
Route::post('/checkout/pay/{orderNumber}', [PaymentController::class, 'start'])->middleware('throttle:20,10,pay')->name('checkout.pay.start');
Route::post('/checkout/pay/{orderNumber}/cash', [PaymentController::class, 'cash'])->middleware('throttle:20,10,pay')->name('checkout.pay.cash');
Route::get('/checkout/paid/{orderNumber}', [PaymentController::class, 'returned'])->middleware('throttle:60,10,paid')->name('checkout.paid');
Route::get('/checkout/confirmation/{orderNumber}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

// An order's status without signing in
Route::get('/track-order', [OrderTrackingController::class, 'show'])->name('track');
Route::post('/track-order', [OrderTrackingController::class, 'find'])->middleware('throttle:15,10,track-order')->name('track.find');

// Merchant-editable CMS pages (App\Models\Page), any slug the store creates
Route::get('/pages/{page}', [PageController::class, 'show'])
    ->where('page', \App\Models\Page::SLUG_PATTERN)
    ->name('page');

// Blog (App\Models\Post)
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post}', [BlogController::class, 'show'])
    ->where('post', \App\Models\Post::SLUG_PATTERN)
    ->name('blog.show');

// Search engines: per-store sitemap and robots rules on the store's own host
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Newsletter Signup
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');

// Customer Sign In / Session Routes
Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

// Password reset (guest)
Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:auth-forms')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth-forms')->name('password.update');

// The link in marketing emails. It is signed, and mail programs post to it themselves, without a CSRF token.
Route::middleware('signed:relative')->group(function () {
    Route::get('/unsubscribe/{customer}', [UnsubscribeController::class, 'show'])->name('unsubscribe');
    Route::post('/unsubscribe/{customer}', [UnsubscribeController::class, 'store'])->withoutMiddleware(ValidateCsrfToken::class)->name('unsubscribe.store');
});

// Reviews by who bought it: the link in the email is signed
Route::middleware('signed:relative')->group(function () {
    Route::get('/review/{order}', [ReviewController::class, 'show'])->name('review');
    Route::post('/review/{order}', [ReviewController::class, 'store'])->middleware('throttle:30,10,review')->name('review.store');
});

// The links in the email for the next order of a subscription product
Route::get('/reorder/{token}', [SubscriptionController::class, 'reorder'])->middleware('throttle:30,10,reorder')->name('reorder');
Route::get('/subscription/{token}/stop', [SubscriptionController::class, 'confirmStop'])->name('subscription.stop');
Route::post('/subscription/{token}/stop', [SubscriptionController::class, 'stop'])->name('subscription.stop.store');

// Prices in another currency
Route::post('/currency', CurrencyController::class)->name('currency');

// Customer registration
Route::get('/register', [CustomerAuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:auth-forms')->name('register.submit');

// Customer Protected Account Routes
Route::middleware(['auth:customer'])->group(function () {
    Route::get('/account', [CustomerController::class, 'index'])->name('account.index');
    Route::get('/account/orders/{order}/invoice', [CustomerController::class, 'invoice'])->name('account.invoice');
    Route::get('/account/orders/{order}/return', [OrderReturnController::class, 'create'])->name('account.return');
    Route::post('/account/orders/{order}/return', [OrderReturnController::class, 'store'])->middleware('throttle:20,10,returns')->name('account.return.store');

    // Subscriptions
    Route::controller(AccountSubscriptionController::class)->prefix('/account/subscriptions/{subscription}')->name('account.subscription.')->group(function () {
        Route::post('/skip', 'skip')->name('skip');
        Route::post('/pause', 'pause')->name('pause');
        Route::post('/resume', 'resume')->name('resume');
        Route::put('/rhythm', 'rhythm')->name('rhythm');
    });

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/add', [WishlistController::class, 'add'])->name('wishlist.add');
    Route::post('/wishlist/remove', [WishlistController::class, 'remove'])->name('wishlist.remove');
});
