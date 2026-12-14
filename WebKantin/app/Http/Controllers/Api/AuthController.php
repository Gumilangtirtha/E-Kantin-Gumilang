<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PasswordChangedMail;
use App\Mail\ResetPasswordMail;
use App\Models\Strike;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Spatie\OneTimePasswords\Enums\ConsumeOneTimePasswordResult;

class AuthController extends Controller
{
    public function sendOtp(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'captcha_token' => ['required', 'string'],
            'captcha_answer' => ['required', 'string'],
        ]);

        $cacheKey = 'captcha:' . $validated['captcha_token'];
        $expectedAnswer = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($expectedAnswer === null) {
            return response()->json(['success' => false, 'message' => 'Captcha expired', 'errors' => ['captcha_answer' => ['Captcha expired']]], 422);
        }
        if (trim((string) $validated['captcha_answer']) !== (string) $expectedAnswer) {
            return response()->json(['success' => false, 'message' => 'Captcha salah', 'errors' => ['captcha_answer' => ['Captcha salah']]], 422);
        }
        \Illuminate\Support\Facades\Cache::forget($cacheKey);
        $email = $validated['email'];
        $rateLimitKey = 'otp-send:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $retryAfter = RateLimiter::availableIn($rateLimitKey);

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan OTP untuk alamat ini. Silakan coba kembali nanti.',
            ], 429)->header('Retry-After', (string) $retryAfter);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => Str::before($email, '@'),
                'password' => Hash::make(Str::random(64)),
            ]
        );

        $user->sendOneTimePassword();

        return response()->json([
            'success' => true,
            'message' => 'OTP terkirim',
            'is_new_user' => $user->wasRecentlyCreated,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'otp' => ['required', 'string', 'digits:6'],
            // Nama perangkat (mis. "Realme C85") agar tercatat benar di Manajemen Perangkat.
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'OTP tidak valid atau telah kedaluwarsa.',
            ], 422);
        }

        $result = $user->attemptLoginUsingOneTimePassword($validated['otp']);

        if ($result === ConsumeOneTimePasswordResult::RateLimitExceeded) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan. Silakan coba kembali beberapa saat lagi.',
            ], 429);
        }

        if (! $result->isOk()) {
            return response()->json([
                'success' => false,
                'message' => 'OTP tidak valid atau telah kedaluwarsa.',
            ], 422);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // Fase 6.1: akun yang disuspend admin tidak dapat login lewat OTP.
        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan oleh admin.',
                'suspended' => true,
            ], 403);
        }

        // Fase 5.1: cek sanksi setelah OTP terbukti valid.
        if (Strike::isBanned((int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dibekukan sementara karena melanggar aturan.',
                'banned' => true,
                'banned_until' => optional(Strike::bannedUntil((int) $user->id))->toIso8601String(),
                'strikes' => Strike::activeCount((int) $user->id),
            ], 403);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? ''));
        $deviceName = $deviceName !== '' ? mb_substr($deviceName, 0, 100) : 'android-token';

        $token = $user->createToken(
            $deviceName,
            ['*'],
            now()->addDays(30)
        )->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'photo_profile' => $user->photo_profile
                        ? asset('storage/' . $user->photo_profile)
                        : null,
                ],
                'token' => $token,
            ],
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'captcha_token' => ['required', 'string'],
            'captcha_answer' => ['required', 'string'],
        ]);
        $cacheKey = 'captcha:' . $validated['captcha_token'];
        $expectedAnswer = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($expectedAnswer === null) {
            return response()->json(['success' => false, 'message' => 'Captcha expired', 'errors' => ['captcha_answer' => ['Captcha expired']]], 422);
        }
        if (trim((string) $validated['captcha_answer']) !== (string) $expectedAnswer) {
            return response()->json(['success' => false, 'message' => 'Captcha salah', 'errors' => ['captcha_answer' => ['Captcha salah']]], 422);
        }
        \Illuminate\Support\Facades\Cache::forget($cacheKey);
        $genericResponse = response()->json([
            'success' => true,
            'message' => 'Jika email terdaftar, kode reset telah dikirim.',
        ]);

        $email = $validated['email'];
        $rateLimitKey = 'forgot-password:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return $genericResponse;
        }

        RateLimiter::hit($rateLimitKey, 300);

        $user = User::where('email', $email)->first();

        if (! $user) {
            return $genericResponse;
        }

        $token = Password::broker()->createToken($user);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        try {
            Mail::to($user->email)->queue(new ResetPasswordMail($user, $token, $expireMinutes));
        } catch (\Exception $e) {
            Log::error('Gagal kirim email reset password: ' . $e->getMessage());
        }

        return $genericResponse;
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar.',
            ], 422);
        }

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $invalidTokenResponse = response()->json([
            'success' => false,
            'message' => 'Token reset password tidak valid atau sudah kedaluwarsa.',
        ], 422);

        if (! $record) {
            return $invalidTokenResponse;
        }

        $tokenValid = Hash::check($validated['token'], $record->token);
        if (! $tokenValid) {
            return $invalidTokenResponse;
        }

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $createdAt = $record->created_at ? \Illuminate\Support\Carbon::parse($record->created_at) : null;
        $tokenExpired = $createdAt ? $createdAt->addMinutes($expireMinutes)->isPast() : true;

        if ($tokenExpired) {
            return $invalidTokenResponse;
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        Password::broker()->deleteToken($user);
        $user->tokens()->delete();

        try {
            Mail::to($user->email)->queue(new PasswordChangedMail(
                $user,
                now()->toDateTimeString(),
                $request->ip(),
                Str::limit((string) $request->userAgent(), 200),
            ));
        } catch (\Exception $e) {
            Log::error('Gagal kirim email ubah password: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil direset. Silakan login dengan password baru.',
        ]);
    }

    private function normalizeEmailInput(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }
}
