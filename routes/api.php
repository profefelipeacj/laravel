<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductoController;
use Illuminate\Support\Facades\Route;

// Público: emite un JWT firmado (sin sesión ni CSRF).
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

// Protegidos con el guard "api" (Bearer token).
Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // API REST completa de productos.
    Route::apiResource('/productos', ProductoController::class);
});
