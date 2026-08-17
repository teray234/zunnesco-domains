<?php

use App\REST\DomainController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('zndo.signed')->group(function () {
    Route::get('/domains/search', [DomainController::class, 'search']);
    Route::post('/domains/register', [DomainController::class, 'register']);
    Route::post('/domains/{id}/renew', [DomainController::class, 'renew']);
    Route::post('/domains/{id}/transfer', [DomainController::class, 'transfer']);
    Route::post('/domains/{id}/lock', [DomainController::class, 'lock']);
    Route::get('/domains/{id}/dns', [DomainController::class, 'dnsGet']);
    Route::put('/domains/{id}/dns', [DomainController::class, 'dnsPut']);
    Route::post('/domains/{id}/connections', [DomainController::class, 'connect']);
    Route::get('/domains/{id}/health', [DomainController::class, 'health']);
});
