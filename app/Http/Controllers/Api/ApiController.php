<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class ApiController extends Controller
{
    // ===== CLIENT ENDPOINTS =====

    /**
     * Test endpoint compatible with both user token and client credentials.
     */
    public function test(Request $request): JsonResponse
    {
        /** @phpstan-ignore-next-line staticMethod.dynamicCall */
        $client = Auth::guard('api')->client();

        return response()->json([
            'client_id' => $client?->id,
            'client' => $client !== null ? new ClientResource($client) : null,
            'user' => $request->user(),
        ]);
    }

    /**
     * Test endpoint specifically for client credentials grant.
     */
    public function testClient(Request $request): JsonResponse
    {
        /** @phpstan-ignore-next-line staticMethod.dynamicCall */
        $client = Auth::guard('api')->client();

        return response()->json([
            'client_id' => $client?->id,
            'client' => $client !== null ? new ClientResource($client) : null,
            'user' => $request->user(),
            'grant' => 'client_credentials',
        ]);
    }

    /**
     * Simple diagnostic endpoint for client credentials.
     */
    public function ping(Request $request): JsonResponse
    {
        /** @phpstan-ignore-next-line staticMethod.dynamicCall */
        $client = Auth::guard('api')->client();

        $ownerData = null;
        if ($client !== null) {
            $owner = $client->owner;
            if ($owner !== null) {
                $ownerData = [
                    'id' => $owner->getKey(),
                    'name' => $owner->getAttribute('name'),
                ];
            }
        }

        return response()->json([
            'pong' => true,
            'client_id' => $client?->id,
            'owner' => $ownerData,
        ]);
    }

    /**
     * Check client permissions and roles.
     */
    public function checkPermissions(Request $request): JsonResponse
    {
        $guard = Auth::guard('api');
        $client = null;
        
        if ($guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            $client = $guard->client();
        }

        return response()->json([
            'client_id' => $client?->id,
            'client_name' => $client?->name,
            'roles' => $client?->getRoleNames()->toArray() ?? [],
            'permissions' => $client?->getAllPermissions()
                ->pluck('name')
                ->toArray() ?? [],
            'checks' => [
                'can_read' => $client?->hasPermissionTo('api.read') ?? false,
                'can_write' => $client?->hasPermissionTo('api.write') ?? false,
                'can_delete' => $client?->hasPermissionTo('api.delete') ?? false,
                'is_admin' => $client?->hasRole('admin-client') ?? false,
            ],
        ]);
    }

    // ===== MOCK USERS ENDPOINTS (per testare permissions) =====

    /**
     * List users (requires 'api.read' permission).
     */
    public function getUsers(Request $request): JsonResponse
    {
        $guard = Auth::guard('api');
        $client = null;
        
        if ($guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            $client = $guard->client();
        }

        return response()->json([
            'users' => $this->getMockUsers(),
            'client' => $client?->name,
            'permissions' => $client?->getAllPermissions()
                ->pluck('name')
                ->toArray() ?? [],
        ]);
    }

    /**
     * Create user (requires 'api.write' permission).
     */
    public function createUser(Request $request): JsonResponse
    {
        $guard = Auth::guard('api');
        $client = null;
        
        if ($guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            $client = $guard->client();
        }

        return response()->json([
            'created' => true,
            'user_id' => 3,
            'client' => $client?->name,
            'message' => 'User created successfully',
        ], 201);
    }

    /**
     * Delete user (requires 'api.delete' permission).
     */
    public function deleteUser(Request $request, string $id): JsonResponse
    {
        $guard = Auth::guard('api');
        $client = null;
        
        if ($guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            $client = $guard->client();
        }

        return response()->json([
            'deleted' => true,
            'user_id' => $id,
            'client' => $client?->name,
        ]);
    }

    // ===== MOCK ADMIN ENDPOINTS (per testare roles) =====

    /**
     * Get admin statistics (requires 'admin-client' role).
     */
    public function getAdminStats(Request $request): JsonResponse
    {
        $guard = Auth::guard('api');
        $client = null;
        
        if ($guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            $client = $guard->client();
        }

        return response()->json([
            'stats' => $this->getMockStats(),
            'client' => $client?->name,
            'roles' => $client?->getRoleNames()->toArray() ?? [],
        ]);
    }

    // ===== PRIVATE HELPERS =====

    /**
     * Get mock users for testing purposes.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getMockUsers(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Mario Rossi',
                'email' => 'mario@test.it',
            ],
            [
                'id' => 2,
                'name' => 'Luigi Verdi',
                'email' => 'luigi@test.it',
            ],
        ];
    }

    /**
     * Get mock statistics for testing purposes.
     *
     * @return array<string, int>
     */
    private function getMockStats(): array
    {
        return [
            'total_users' => 42,
            'active_sessions' => 15,
            'api_calls_today' => 1523,
        ];
    }
}
