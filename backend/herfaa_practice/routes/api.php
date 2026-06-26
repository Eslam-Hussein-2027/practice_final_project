<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('providers', [ProviderController::class, 'index']);
    Route::get('providers/{provider}', [ProviderController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('bookings', [BookingController::class, 'index']);
        Route::post('bookings', [BookingController::class, 'store'])->middleware('role:customer');
        Route::patch('bookings/{booking}/accept', [BookingController::class, 'accept']);
        Route::patch('bookings/{booking}/reject', [BookingController::class, 'reject']);
        Route::patch('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    });

    Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
        Route::get('wishlist', [WishlistController::class, 'index']);
        Route::post('wishlist', [WishlistController::class, 'store']);
        Route::delete('wishlist/{provider}', [WishlistController::class, 'destroy']);
    });
});
