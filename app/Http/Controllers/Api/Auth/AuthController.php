<?php

namespace App\Http\Controllers\Api\Auth;

use App\Enums\LoginResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    protected function issueToken(User $user)
    {
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return $token;
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated(), $request->ip());

        return match ($result) {
            LoginResult::InvalidCredentials => response()->json([
                'message' => __('messages.auth.invalid_credentials'),
            ], 401),
            LoginResult::LockedOut => response()->json([
                'message' => __('messages.auth.lockedout', [
                    'seconds' => $this->authService->lockoutSeconds($request->email, $request->ip()),
                ]),
            ], 429),
            LoginResult::Deactivated => response()->json([
                'message' => __('messages.auth.deactivated'),
            ], 403),
            LoginResult::Success => response()->json([
                'message' => __('messages.auth.login_success'),
                'user' => [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role->name,
                ],
                'token' => $this->issueToken($request->user()),
                'token_type' => 'Bearer',
            ], 200)

        };
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => __('messages.auth.logout_success'),
        ], 200);
    }
}
