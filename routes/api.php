<?php
use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [ApiController::class, 'login'])->middleware('throttle:6,1');

Route::post('/register', [ApiController::class, 'register'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ApiController::class, 'logout']);
    Route::apiResource('transaksi', ApiController::class)->names('api.transaksi');
});
