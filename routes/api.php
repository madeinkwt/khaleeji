<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Middleware\ApiLocale;
use Illuminate\Support\Facades\Route;

// Mobile app API. Send "Authorization: Bearer <token>" and "Accept-Language: ar|en".
Route::prefix('v1')->middleware(ApiLocale::class)->group(function () {
    Route::post('/auth/send-code', [AuthController::class, 'sendCode'])->middleware('throttle:10,1');
    Route::post('/auth/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1');

    Route::get('/config', [CatalogController::class, 'config']);
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{product}', [CatalogController::class, 'product']);
    Route::get('/areas', [CatalogController::class, 'areas']);
    Route::get('/mosques', [CatalogController::class, 'mosques']);
    Route::get('/faq', [CatalogController::class, 'faq']);
    Route::get('/notifications', [CatalogController::class, 'notifications']);
    Route::get('/terms', [CatalogController::class, 'terms']);
    Route::get('/packages', [PlanController::class, 'packages']);
    Route::get('/coupon-books', [PlanController::class, 'couponBooks']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AccountController::class, 'me']);
        Route::patch('/me', [AccountController::class, 'update']);

        Route::get('/addresses', [AccountController::class, 'addresses']);
        Route::post('/addresses', [AccountController::class, 'storeAddress']);
        Route::put('/addresses/{address}', [AccountController::class, 'updateAddress']);
        Route::delete('/addresses/{address}', [AccountController::class, 'destroyAddress']);
        Route::post('/mosque-requests', [AccountController::class, 'requestMosque']);

        Route::get('/wallet', [AccountController::class, 'wallet']);
        Route::post('/wallet/topup', [AccountController::class, 'topup']);
        Route::get('/points', [AccountController::class, 'points']);

        Route::post('/cart/quote', [OrderController::class, 'quote']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{number}', [OrderController::class, 'show']);
        Route::post('/orders/{number}/reorder', [OrderController::class, 'reorder']);

        Route::post('/notifications/read-all', [CatalogController::class, 'readNotifications']);
        Route::post('/notifications/{notification}/read', [CatalogController::class, 'readNotification']);

        Route::post('/packages/{package}/subscribe', [PlanController::class, 'subscribe']);
        Route::get('/subscriptions', [PlanController::class, 'subscriptions']);
        Route::post('/subscriptions/{subscription}/toggle-renew', [PlanController::class, 'toggleRenew']);

        Route::get('/coupons', [PlanController::class, 'myCoupons']);
        Route::post('/coupon-books/{book}/buy', [PlanController::class, 'buyBook']);
        Route::post('/coupons/redeem', [PlanController::class, 'redeemPaper'])->middleware('throttle:10,1');
        Route::post('/coupons/{coupon}/use', [PlanController::class, 'useCoupons']);
    });
});
