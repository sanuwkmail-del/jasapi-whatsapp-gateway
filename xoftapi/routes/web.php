<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstanceController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [InstanceController::class, 'index'])->name('instances.index');
    Route::post('/instances', [InstanceController::class, 'store'])->name('instances.store');
    Route::get('/instances/{instance}', [InstanceController::class, 'show'])->name('instances.show');
    Route::put('/instances/{instance}', [InstanceController::class, 'update'])->name('instances.update');
    Route::delete('/instances/{instance}', [InstanceController::class, 'destroy'])->name('instances.destroy');

    Route::post('/instances/{instance}/token', [InstanceController::class, 'regenerateToken'])->name('instances.token');
    Route::post('/instances/{instance}/start', [InstanceController::class, 'start'])->name('instances.start');
    Route::get('/instances/{instance}/live-status', [InstanceController::class, 'liveStatus'])->name('instances.liveStatus');
    Route::post('/instances/{instance}/logout', [InstanceController::class, 'logout'])->name('instances.logout');
    Route::post('/instances/{instance}/test-send', [InstanceController::class, 'testSend'])->name('instances.testSend');
});
