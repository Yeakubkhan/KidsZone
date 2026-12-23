<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MiscController as AdminMiscController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BkashController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

// Storefront
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/product/{product:slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/about', [StorefrontController::class, 'about'])->name('about');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact', [StorefrontController::class, 'storeContact'])->name('contact.store');
Route::get('/track-order', [StorefrontController::class, 'track'])->name('track');
Route::get('/terms', [StorefrontController::class, 'terms'])->name('terms');
Route::get('/privacy', [StorefrontController::class, 'privacy'])->name('privacy');
Route::post('/newsletter', [StorefrontController::class, 'newsletter'])->name('newsletter.store');

// bKash gateway callback (bKash redirects the customer's browser here;
// payment is verified server-side, so no auth is required on this route)
Route::get('/bkash/callback', [BkashController::class, 'callback'])->name('bkash.callback');

// Cart (guest + customer)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon');
Route::post('/cart/coupon/remove', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Customer
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{orderNumber}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::post('/product/{product}/review', [StorefrontController::class, 'storeReview'])->name('review.store');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
        Route::get('/orders/{order}', [AccountController::class, 'orderShow'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->name('orders.cancel');
        Route::get('/orders/{order}/invoice', [AccountController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{order}/pay-bkash', [BkashController::class, 'pay'])->name('orders.pay-bkash');
        Route::get('/wishlist', [AccountController::class, 'wishlist'])->name('wishlist');
        Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
        Route::post('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::post('/password', [AccountController::class, 'updatePassword'])->name('password.update');
    });
});

// Admin (role based)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::resource('products', AdminProductController::class)->except(['show']);
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order}/delivery-slip', [AdminOrderController::class, 'deliverySlip'])->name('orders.delivery-slip');
    Route::post('/orders/{order}/bkash-refund', [AdminOrderController::class, 'bkashRefund'])->name('orders.bkash-refund');
    Route::get('/customers', [AdminMiscController::class, 'customers'])->name('customers');
    Route::get('/reviews', [AdminMiscController::class, 'reviews'])->name('reviews');
    Route::delete('/reviews/{review}', [AdminMiscController::class, 'destroyReview'])->name('reviews.destroy');
    Route::get('/coupons', [AdminMiscController::class, 'coupons'])->name('coupons.index');
    Route::get('/coupons/create', [AdminMiscController::class, 'createCoupon'])->name('coupons.create');
    Route::post('/coupons', [AdminMiscController::class, 'storeCoupon'])->name('coupons.store');
    Route::get('/coupons/{coupon}/edit', [AdminMiscController::class, 'editCoupon'])->name('coupons.edit');
    Route::put('/coupons/{coupon}', [AdminMiscController::class, 'updateCoupon'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [AdminMiscController::class, 'destroyCoupon'])->name('coupons.destroy');
    Route::get('/messages', [AdminMiscController::class, 'messages'])->name('messages.index');
    Route::get('/messages/{message}', [AdminMiscController::class, 'showMessage'])->name('messages.show');
    Route::delete('/messages/{message}', [AdminMiscController::class, 'destroyMessage'])->name('messages.destroy');
    Route::get('/subscribers', [AdminMiscController::class, 'subscribers'])->name('subscribers');
    Route::delete('/subscribers/{subscriber}', [AdminMiscController::class, 'destroySubscriber'])->name('subscribers.destroy');
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
});
