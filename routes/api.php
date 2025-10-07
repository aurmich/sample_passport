<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\SurveyController;
use Illuminate\Support\Facades\Route;

// ===== CLIENT & TEST ENDPOINTS =====
Route::middleware('client')->group(function (): void {
    // Diagnostica
    Route::get('/test', [ApiController::class, 'test']);
    Route::get('/test-client', [ApiController::class, 'testClient']);
    Route::get('/ping', [ApiController::class, 'ping']);
    Route::get('/permissions/check', [ApiController::class, 'checkPermissions']);

    // Mock Users (per testare permissions)
    Route::get('/users', [ApiController::class, 'getUsers'])
        ->middleware('permission:api.read');
    Route::post('/users', [ApiController::class, 'createUser'])
        ->middleware('permission:api.write');
    Route::delete('/users/{id}', [ApiController::class, 'deleteUser'])
        ->middleware('permission:api.delete');

    // Mock Admin (per testare roles)
    Route::get('/admin/stats', [ApiController::class, 'getAdminStats'])
        ->middleware('role:admin-client');
});

// ===== SURVEY ROUTES (funzionalità REALE) =====
Route::middleware('client')->prefix('surveys')->group(function (): void {
    Route::post('/contacts', [SurveyController::class, 'createContacts']);
});
