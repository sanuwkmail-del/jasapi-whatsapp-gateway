<?php

use App\Http\Controllers\ApiGatewayController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/instance/{instanceCode}/sendMessage/{apiToken}', [ApiGatewayController::class, 'sendMessage']);
    Route::post('/instance/{instanceCode}/sendFileByUrl/{apiToken}', [ApiGatewayController::class, 'sendFileByUrl']);
    Route::post('/instance/{instanceCode}/sendFileByUpload/{apiToken}', [ApiGatewayController::class, 'sendFileByUpload']);
    Route::get('/instance/{instanceCode}/getState/{apiToken}', [ApiGatewayController::class, 'getState']);
    Route::get('/instance/{instanceCode}/qr/{apiToken}', [ApiGatewayController::class, 'getQr']);
});

Route::post('/internal/engine-webhook', [ApiGatewayController::class, 'engineWebhook']);
