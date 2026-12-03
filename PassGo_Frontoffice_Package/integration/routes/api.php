
<?php

use App\Http\Controllers\Api\MobileConnectionController;
use Illuminate\Support\Facades\Route;

Route::get('/passgo/ping', [MobileConnectionController::class, 'ping']);

Route::get('/passgo/records/{module}', [MobileConnectionController::class, 'records']);

Route::post('/passgo/orders', [MobileConnectionController::class, 'createOrder'])
    ->middleware('throttle:10,1');

Route::post('/passgo/orders/{id}/payment-notice', [MobileConnectionController::class, 'paymentNotice'])
    ->whereUuid('id')
    ->middleware('throttle:5,1');

Route::get('/passgo/orders/{id}/status', [MobileConnectionController::class, 'orderStatus'])
    ->whereUuid('id')
    ->middleware('throttle:30,1');
