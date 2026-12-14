<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Strike;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Fase 6.2 — login cepat untuk akun demo (dipakai Role Switcher Android DEBUG).
 *
 * Beda dengan /api/login:
 *   • tanpa CAPTCHA (manusia tidak mengetik apa pun saat berpindah akun),
 *   • HANYA melayani email di domain demo (`config('demo.email_domain')`),
 *   • password tetap diverifikasi penuh ke hash di database,
 *   • tetap menghormati suspend (is_active) dan sanksi strike.
 *
 * Endpoint ini mati total (404) bila `config('demo.enabled')` = false.
 */
class DemoLoginController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        if (! config('demo.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Mode demo tidak aktif.',
            ], 404);
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower(trim($validated['email']));
        $domain = strtolower(trim((string) config('demo.email_domain')));

        // Pagar utama: akun non-demo tetap harus lewat CAPTCHA di /api/login.
        if ($domain === '' || ! str_ends_with($email, '@'.$domain)) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint ini hanya untuk akun demo.',
            ], 403);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun demo tidak ditemukan atau password salah.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun demo ini sedang disuspend.',
                'suspended' => true,
            ], 403);
        }

        if (Strike::isBanned((int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun demo ini sedang dibekukan karena pelanggaran.',
                'banned' => true,
            ], 403);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? ''));
        $deviceName = $deviceName !== '' ? mb_substr($deviceName, 0, 100) : 'demo-switcher';

        // Satu token aktif per perangkat demo agar tidak menumpuk.
        $user->tokens()->where('name', $deviceName)->delete();
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login demo berhasil.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'photo_profile' => $user->photo_profile
                    ? asset('storage/'.$user->photo_profile)
                    : null,
            ],
            'token' => $token,
        ], 200);
    }
}
