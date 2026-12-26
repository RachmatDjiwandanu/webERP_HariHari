<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Modules\Auth\Models\User;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $login = trim((string) $credentials['login']);

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($user === null || ! Hash::check((string) $credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Email/username atau kata sandi salah.',
            ]);
        }

        if ($user->status !== ActiveStatus::Aktif) {
            return ApiResponse::error('Akun Anda tidak aktif. Hubungi administrator.', 403);
        }

        $deviceName = $credentials['device_name'] ?? null;
        $token = $user->createToken(is_string($deviceName) && $deviceName !== '' ? $deviceName : 'web')->plainTextToken;
        $user->load('role');

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Berhasil masuk.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('role');

        return ApiResponse::success(new UserResource($user), 'Profil pengguna berhasil diambil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Berhasil keluar.');
    }
}
