<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\MosqueController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'landing'])->name('landing');
Route::get('/home', [ShopController::class, 'home'])->name('home');
Route::get('/shop', [ShopController::class, 'shop'])->name('shop');
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::post('/cart', [ShopController::class, 'setCart'])->name('cart.set');
Route::get('/lang/{locale}', [AuthController::class, 'lang'])->name('lang');
Route::get('/packages', [PackageController::class, 'index'])->name('packages');
Route::get('/coupons', [CouponController::class, 'index'])->name('coupons');
Route::get('/faq', [AccountController::class, 'faq'])->name('faq');
Route::get('/offers', [ShopController::class, 'offers'])->name('offers');
Route::post('/offers/{offer}/add', [ShopController::class, 'addOffer'])->name('offers.add');
Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
Route::get('/terms', [AccountController::class, 'terms'])->name('terms');

Route::get('/pay/app/{uuid}', [PaymentController::class, 'appDemo'])->name('pay.app');
Route::post('/pay/app/{uuid}', [PaymentController::class, 'appDemoComplete'])->middleware('throttle:20,1');
Route::get('/pay/app/{uuid}/done', [PaymentController::class, 'appDone'])->name('pay.app.done');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'sendCode'])->middleware('throttle:10,1');
    Route::get('/verify', [AuthController::class, 'showVerify'])->name('verify');
    Route::post('/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/welcome', [AuthController::class, 'showWelcome'])->name('welcome');
    Route::post('/welcome', [AuthController::class, 'saveWelcome']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'place']);

    Route::get('/mosques', [MosqueController::class, 'index'])->name('mosques');
    Route::post('/mosques/select', [MosqueController::class, 'select'])->name('mosques.select');
    Route::get('/mosques/request', [MosqueController::class, 'requestForm'])->name('mosques.request');
    Route::post('/mosques/request', [MosqueController::class, 'storeRequest']);

    Route::get('/orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{number}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');

    Route::get('/packages/{package}', [PackageController::class, 'show'])->name('packages.show');
    Route::post('/packages/{package}', [PackageController::class, 'subscribe']);
    Route::get('/subscriptions', [PackageController::class, 'mine'])->name('subscriptions');
    Route::post('/subscriptions/{subscription}/renew', [PackageController::class, 'toggleRenew'])->name('subscriptions.renew');

    Route::post('/coupons/books/{book}', [CouponController::class, 'buy'])->name('coupons.buy');
    Route::post('/coupons/paper', [CouponController::class, 'redeemPaper'])->name('coupons.paper')->middleware('throttle:10,1');
    Route::post('/coupons/{coupon}/use', [CouponController::class, 'use'])->name('coupons.use');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet');
    Route::post('/wallet', [WalletController::class, 'topup']);
    Route::get('/points', [WalletController::class, 'points'])->name('points');

    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/edit', [AccountController::class, 'edit'])->name('account.edit');
    Route::post('/account/edit', [AccountController::class, 'update']);

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses');
    Route::get('/addresses/new', [AddressController::class, 'create'])->name('addresses.create');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('/addresses/{address}', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/pay/demo/{uuid}', [PaymentController::class, 'demo'])->name('pay.demo');
    Route::post('/pay/demo/{uuid}', [PaymentController::class, 'demoComplete']);
});
