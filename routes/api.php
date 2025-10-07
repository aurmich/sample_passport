<?php

use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Endpoint compatibile con entrambi: user token e client credentials
Route::middleware('client')->get('/test', function (Illuminate\Http\Request $request) {
    /** @var Client|null $client */
    $client = Auth::guard('api')->client();

    return [
        'client_id' => $client?->id,
        'client' => $client?->only(['id', 'name']),
        'user' => $request->user(), // sarà null nel client credential grant
    ];
});

// Endpoint per client credentials grant
Route::middleware('client')->get('/test-client', function (Illuminate\Http\Request $request) {
    /** @var Client|null $client */
    $client = Auth::guard('api')->client();

    return [
        'client_id' => $client?->id,
        'client' => $client?->only(['id', 'name']),
        'user' => $request->user(),
        'grant' => 'client_credentials',
    ];
});

// Nuova rotta semplice di diagnostica per client credentials
Route::middleware('client')->get('/ping', function (Illuminate\Http\Request $request) {
    /** @var Client|null $client */
    $client = Auth::guard('api')->client();

    return [
        'pong' => true,
        'client_id' => $client?->id,
    ];
});

// ===== ROUTE PROTETTE DA SPATIE PERMISSION =====

// Route accessibile solo con permesso 'api.read'
Route::middleware(['client', 'permission:api.read'])
    ->get('/users', function (Illuminate\Http\Request $request) {
        /** @var Client|null $client */
        $client = Auth::guard('api')->client();

        return [
            'users' => [
                ['id' => 1, 'name' => 'Mario Rossi', 'email' => 'mario@test.it'],
                ['id' => 2, 'name' => 'Luigi Verdi', 'email' => 'luigi@test.it'],
            ],
            'client' => $client?->name,
            'permissions' => $client?->getAllPermissions()->pluck('name'),
        ];
    });

// Route accessibile solo con permesso 'api.write'
Route::middleware(['client', 'permission:api.write'])
    ->post('/users', function (Illuminate\Http\Request $request) {
        /** @var Client|null $client */
        $client = Auth::guard('api')->client();

        return [
            'created' => true,
            'user_id' => 3,
            'client' => $client?->name,
            'message' => 'User created successfully',
        ];
    });

// Route accessibile solo con permesso 'api.delete'
Route::middleware(['client', 'permission:api.delete'])
    ->delete('/users/{id}', function (Illuminate\Http\Request $request, string|int $id) {
        /** @var Client|null $client */
        $client = Auth::guard('api')->client();

        return [
            'deleted' => true,
            'user_id' => $id,
            'client' => $client?->name,
        ];
    });

// Route accessibile solo con ruolo 'admin-client'
Route::middleware(['client', 'role:admin-client'])
    ->get('/admin/stats', function (Illuminate\Http\Request $request) {
        /** @var Client|null $client */
        $client = Auth::guard('api')->client();

        return [
            'stats' => [
                'total_users' => 42,
                'active_sessions' => 15,
                'api_calls_today' => 1523,
            ],
            'client' => $client?->name,
            'roles' => $client?->getRoleNames(),
        ];
    });

// Route per verificare permessi del client
Route::middleware('client')
    ->get('/permissions/check', function (Illuminate\Http\Request $request) {
        /** @var Client|null $client */
        $client = Auth::guard('api')->client();

        return [
            'client_id' => $client?->id,
            'client_name' => $client?->name,
            'roles' => $client?->getRoleNames(),
            'permissions' => $client?->getAllPermissions()->pluck('name'),
            'checks' => [
                'can_read' => $client?->hasPermissionTo('api.read'),
                'can_write' => $client?->hasPermissionTo('api.write'),
                'can_delete' => $client?->hasPermissionTo('api.delete'),
                'is_admin' => $client?->hasRole('admin-client'),
            ],
        ];
    });
