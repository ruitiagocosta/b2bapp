<?php

namespace App\Modules\AuthModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AuthModule\Requests\LoginRequest;
use App\Modules\AuthModule\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Authentication Controller
 *
 * Handles authentication HTTP requests.
 */
class AuthController extends Controller
{
    /**
     * Auth service instance.
     *
     * @var AuthService
     */
    protected AuthService $authService;

    /**
     * Create a new controller instance.
     *
     * @param AuthService $authService
     */
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Login user and return token.
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            return response()->json([
                'data' => $result,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'request_id' => bin2hex(random_bytes(8)),
                ],
            ], 200);

        } catch (\Illuminate\Auth\AuthenticationException $e) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'request_id' => bin2hex(random_bytes(8)),
                ],
            ], 401);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'AUTH_ERROR',
                    'message' => 'An error occurred during authentication.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'request_id' => bin2hex(random_bytes(8)),
                ],
            ], 500);
        }
    }

    /**
     * Logout user and revoke token.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();
            $token = $request->bearerToken();

            if (!$user || !$token) {
                return response()->json([
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Unable to authenticate user.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $result = $this->authService->logout($user, $token);

            if (!$result) {
                return response()->json([
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Token not found or already revoked.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            return response()->json([
                'data' => [
                    'message' => 'Successfully logged out',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'LOGOUT_ERROR',
                    'message' => 'An error occurred during logout.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get authenticated user details.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'No authenticated user found.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $userData = $this->authService->getAuthenticatedUser($user);

            return response()->json([
                'data' => $userData,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'request_id' => bin2hex(random_bytes(8)),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'USER_ERROR',
                    'message' => 'An error occurred while fetching user data.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }
}