<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CurrencyController;

use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ShippingSettingController as AdminShippingSettingController;
use App\Http\Controllers\Admin\SizePresetController as AdminSizePresetController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PromoEventController as AdminPromoEventController;
use App\Http\Controllers\OrderController;

Route::get('/', function () {
    return view('welcome');
});

// Public product routes
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/products/{product:slug}/ratings', [RatingController::class, 'store'])
    ->middleware('auth')
    ->name('products.ratings.store');

// Category routes
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{categorySlug}', [CategoryController::class, 'show'])->name('categories.show');

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Profile
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::resource('products', AdminProductController::class)->except(['show']);
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::resource('size-presets', AdminSizePresetController::class)->except(['show']);
    Route::resource('promo-events', AdminPromoEventController::class)->except(['show']);
    Route::patch('promo-events/{promo_event}/toggle', [AdminPromoEventController::class, 'toggle'])->name('promo-events.toggle');

    Route::prefix('shipping')->name('shipping.')->group(function () {
        Route::get('settings', [AdminShippingSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [AdminShippingSettingController::class, 'update'])->name('settings.update');
    });

    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/shipping-report', [AdminOrderController::class, 'shippingReport'])->name('orders.shippingReport');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/label', [AdminOrderController::class, 'label'])->name('orders.label');
    Route::post('orders/{order}/ship', [AdminOrderController::class, 'markShipped'])->name('orders.ship');
    Route::patch('orders/{order}/trade-in', [AdminOrderController::class, 'updateTradeInStatus'])->name('orders.updateTradeInStatus');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');
});

// Auth routes
require __DIR__ . '/auth.php';

// Cart, checkout, user orders
Route::middleware('auth')->group(function () {
    Route::get('cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('cart/add', [CartController::class, 'add'])
        ->middleware('throttle:60,1')
        ->name('cart.add');
    Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('cart/remove', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('shipping/areas', [CheckoutController::class, 'searchAreas'])
        ->middleware('throttle:30,1')
        ->name('shipping.areas');
    Route::post('shipping/rates', [CheckoutController::class, 'biteshipRates'])
        ->middleware('throttle:30,1')
        ->name('shipping.rates');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/trade-in-image', [OrderController::class, 'tradeInImage'])->name('orders.tradeInImage');
    Route::get('orders/{order}/payment-status', [OrderController::class, 'paymentStatus'])
        ->middleware('throttle:payment-status')
        ->name('orders.paymentStatus');
    Route::post('orders/{order}/payment-method', [OrderController::class, 'changePaymentMethod'])
        ->middleware('throttle:change-payment-method')
        ->name('orders.changePaymentMethod');
});

// Currency global
Route::post('/set-currency', [CurrencyController::class, 'update'])->name('currency.update');

// Halaman informasi statis
Route::view('/kebijakan-privasi', 'pages.privacy')->name('pages.privacy');
Route::view('/syarat-ketentuan', 'pages.terms')->name('pages.terms');
Route::view('/kontak', 'pages.contact')->name('pages.contact');
Route::view('/pusat-bantuan', 'pages.help')->name('pages.help');
Route::view('/info-pengiriman', 'pages.shipping-info')->name('pages.shipping-info');
Route::view('/garansi-retur', 'pages.warranty')->name('pages.warranty');
