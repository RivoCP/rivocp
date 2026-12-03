<?php

namespace App\Http\Controllers\Api\V1;

use App\Auth\IspconfigUserProvider;
use App\Http\Controllers\Controller;
use App\Models\IspconfigUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Issue a Sanctum OpenAPI Bearer token using ISPConfig sys_user credentials.
     *
     * @unauthenticated
     */
    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
            'token_name' => ['sometimes', 'string', 'max:128'],
        ]);

        $user = IspconfigUser::query()
            ->where('username', $validated['username'])
            ->where('active', 1)
            ->first();

        $provider = new IspconfigUserProvider(app('hash'), IspconfigUser::class);

        if (! $user || ! $provider->validateCredentials($user, ['password' => $validated['password']])) {
            throw ValidationException::withMessages([
                'username' => ['Invalid credentials.'],
            ]);
        }

        $otpType = strtolower(trim((string) ($user->otp_type ?? 'none')));
        if ($otpType !== '' && $otpType !== 'none') {
            throw ValidationException::withMessages([
                'username' => ['Two-factor authentication is enabled on this account.'],
            ]);
        }

        $token = $user->createToken($validated['token_name'] ?? 'rivocp-api');

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => [
                'userid' => $user->userid,
                'username' => $user->username,
                'typ' => $user->typ,
                'client_id' => $user->client_id,
            ],
        ], 201);
    }

    /**
     * Return the currently authenticated API user.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();

        return response()->json([
            'data' => [
                'userid' => $user->userid,
                'username' => $user->username,
                'typ' => $user->typ,
                'client_id' => $user->client_id,
                'language' => $user->language,
                'is_admin' => $user->isAdmin(),
                'is_reseller' => $user->isReseller(),
            ],
        ]);
    }

    /**
     * Revoke the current Bearer token.
     */
    public function revoke(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['revoked' => true]);
    }
}
