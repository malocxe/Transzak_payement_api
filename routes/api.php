<?php

use App\Http\Controllers\TranzakPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('tranzak')->group(function (): void {
    Route::get('/config', [TranzakPaymentController::class, 'config']);
    Route::post('/pay', [TranzakPaymentController::class, 'pay']);
    Route::get('/pay/status/{requestId}', [TranzakPaymentController::class, 'paymentStatus']);
    Route::post('/withdraw', [TranzakPaymentController::class, 'withdraw']);
    Route::get('/withdraw/status/{transferId}', [TranzakPaymentController::class, 'withdrawStatus']);
});
