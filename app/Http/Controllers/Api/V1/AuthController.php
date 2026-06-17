<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\TokenAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly TokenAuthService $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $authenticated = $this->authService->login(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            deviceName: $request->validated('device_name'),
        );

        return response()->json([
            'message' => 'Authenticated.',
            'token_type' => 'Bearer',
            'token' => $authenticated['token'],
            'user' => new UserResource($authenticated['user']),
        ]);
    }

    public function user(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }
}
