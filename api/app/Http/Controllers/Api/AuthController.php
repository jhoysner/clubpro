<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('tenant')->where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales ingresadas no son válidas.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Tu usuario se encuentra desactivado.',
            ], 403);
        }

        if (! $user->isSuperAdmin() && $user->tenant && $user->tenant->isSuspended()) {
            return response()->json([
                'message' => 'Este club se encuentra suspendido temporalmente.',
            ], 403);
        }

        Auth::guard('web')->login($user, true);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'user' => $this->serializeUser($user),
            'tenant' => $user->tenant,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('tenant');

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Tu usuario se encuentra desactivado.',
            ], 403);
        }

        if (! $user->isSuperAdmin() && $user->tenant && $user->tenant->isSuspended()) {
            return response()->json([
                'message' => 'Este club se encuentra suspendido temporalmente.',
            ], 403);
        }

        return response()->json([
            'user' => $this->serializeUser($user),
            'tenant' => $user->tenant,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['ok' => true]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
        ];
    }
}
