<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\RecentlyViewedController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

Route::prefix('users')->group(function () {
    Route::get('/', [CollectionController::class, 'users']);
    Route::get('/{user}/media', [CollectionController::class, 'index']);
});

Route::middleware('auth:api')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::post('users/{user}/media/{media}', [CollectionController::class, 'store']);
    Route::delete('users/{user}/media/{media}', [CollectionController::class, 'destroy']);

    Route::get('recently-viewed', [RecentlyViewedController::class, 'index']);
    Route::post('recently-viewed/{media}', [RecentlyViewedController::class, 'store']);
    Route::delete('recently-viewed/{media}', [RecentlyViewedController::class, 'destroy']);
});

Route::middleware(['auth:api', 'role:creator'])->group(function () {
    Route::post('media', [MediaController::class, 'store']);
    Route::match(['put', 'patch'], 'media/{media}', [MediaController::class, 'update']);
    Route::delete('media/{media}', [MediaController::class, 'destroy']);

    Route::apiResource('creator/media', MediaController::class)
        ->parameters(['media' => 'media']);
});
