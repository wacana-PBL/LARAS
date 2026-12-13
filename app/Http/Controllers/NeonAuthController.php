<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NeonAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class NeonAuthController extends Controller
{
    public function __construct(private NeonAuthService $neonAuth) {}

    public function exchange(Request $request): JsonResponse
    {
        $token = $request->bearerToken() ?: $request->string('token')->toString();
        if ($token === '') {
            return response()->json(['message' => 'Token Neon Auth wajib disertakan.'], 401);
        }

        try {
            $claims = $this->neonAuth->verifyToken($token);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        $email = isset($claims['email']) ? trim((string) $claims['email']) : '';
        if ($email === '') {
            return response()->json(['message' => 'Token Neon Auth tidak memiliki klaim email.'], 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $user = User::create([
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'mahasiswa',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function session(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['authenticated' => false], 401);
        }

        return response()->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'neon_auth_enabled' => filled(config('neon.auth_base_url')),
        ]);
    }
}
