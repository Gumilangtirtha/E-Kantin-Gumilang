<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Mail\PasswordChangedMail;
use App\Models\User;
use App\Models\UserKey;
use App\Models\Strike;
use App\Services\E2ee\E2eeKeyService;
use Google\Client as GoogleClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApiAuthController extends Controller
{
    public function __construct(private readonly E2eeKeyService $e2eKeys)
    {
    }

    /**
     * POST /api/login
     * Login untuk aplikasi Android dengan custom captcha.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            Log::info('Login Request Payload:', $request->except(['password', 'captcha_answer']));

            $cacheKey = 'captcha:' . $validated['captcha_token'];
            $expectedAnswer = Cache::get($cacheKey);

            if ($expectedAnswer === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Captcha expired',
                    'errors' => ['captcha_answer' => ['Captcha expired']],
                ], 422);
            }

            if (trim((string) $validated['captcha_answer']) !== (string) $expectedAnswer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Captcha salah',
                    'errors' => ['captcha_answer' => ['Captcha salah']],
                ], 422);
            }

            Cache::forget($cacheKey);

            $user = User::where('email', $validated['email'])->first();
            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email atau password salah.',
                ], 401);
            }

            // Fase 6.1: akun yang disuspend admin tidak dapat login.
            if (! $user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda dinonaktifkan oleh admin. Hubungi pengelola kantin atau sekolah.',
                    'suspended' => true,
                ], 403);
            }

            // Fase 5.1: sanksi hanya dicek SETELAH kredensial terbukti benar,
            // supaya status pembekuan tidak bocor ke penebak password.
            if (Strike::isBanned((int) $user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda dibekukan sementara karena melanggar aturan.',
                    'banned' => true,
                    'banned_until' => optional(Strike::bannedUntil((int) $user->id))->toIso8601String(),
                    'strikes' => Strike::activeCount((int) $user->id),
                ], 403);
            }

            $deviceName = $this->deviceName($request);
            $user->tokens()->where('name', $deviceName)->delete();
            $token = $user->createToken($deviceName)->plainTextToken;

            // E2EE 2.3: simpan public key user HANYA setelah autentikasi berhasil
            // (mencegah penyerang menimpa kunci korban lewat login gagal), lalu
            // pakai kunci itu untuk mengenkripsi respons di EncryptE2EResponse.
            $this->syncUserPublicKey($request, $user);

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'photo_profile' => $this->photoProfileUrl($user),
                ],
                'token' => $token,
            ], 200);
        } catch (\Throwable $e) {
            \Log::error('Login Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * E2EE 2.3 — simpan public key yang dikirim bersama payload login.
     *
     * Hanya dipanggil setelah kredensial terverifikasi. Kunci yang tidak valid
     * diabaikan diam-diam supaya login tidak pernah gagal karena masalah E2EE.
     */
    private function syncUserPublicKey(Request $request, User $user): void
    {
        $rawKey = $request->input('user_public_key');

        if (! is_string($rawKey) || trim($rawKey) === '') {
            return;
        }

        try {
            $canonical = $this->e2eKeys->canonicalBase64($rawKey);

            if (! $this->e2eKeys->isValidPublicKey($canonical)) {
                Log::warning('E2EE: public key dari payload login tidak valid', ['user_id' => $user->id]);

                return;
            }

            UserKey::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'public_key' => $canonical,
                    'algorithm' => $this->e2eKeys->algorithm(),
                    'fingerprint' => $this->e2eKeys->fingerprint($canonical),
                ]
            );

            // Dipakai EncryptE2EResponse untuk membungkus respons login ini.
            $request->attributes->set('e2ee.response_public_key', $canonical);
        } catch (\Throwable $e) {
            Log::warning('E2EE: gagal menyimpan public key saat login: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/auth/google
     * Login / registrasi via Google Sign-In (Android mengirim `id_token`).
     *
     * Expected JSON body:
     * {
     *   "id_token": "eyJhbGciOiJSUzI1NiIs..."
     * }
     *
     * Response SENGAJA dibuat sama persis dengan `login()` supaya
     * aplikasi Android memakai parser yang sama.
     */
    public function loginWithGoogle(Request $request): JsonResponse
    {
        try {

        try {
            $request->validate([
                'id_token' => 'required|string',
                'device_name' => 'nullable|string|max:100',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid.',
                'errors'  => $e->errors(),
            ], 422);
        }

        $clientId = config('services.google.client_id');

        if (empty($clientId)) {
            return response()->json([
                'success' => false,
                'message' => 'Google Sign-In belum dikonfigurasi di server.',
            ], 500);
        }
        // Verifikasi id_token langsung ke Google
        try {
            $client  = new GoogleClient(['client_id' => $clientId]);
            $payload = $client->verifyIdToken($request->input('id_token'));
        } catch (\Throwable $e) {
            Log::warning('GoogleAuthDebug verifyIdToken exception', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memverifikasi token ke Google. Server sedang sibuk, coba lagi.',
            ], 503);
        }

        if (! $payload || empty($payload['email'])) {
            Log::warning('GoogleAuthDebug invalid payload', ['has_payload' => (bool) $payload, 'has_email' => !empty($payload['email'])]);
            return response()->json([
                'success' => false,
                'message' => 'Token Google tidak valid atau kedaluwarsa.',
            ], 401);
        }

        // Tolak token yang diterbitkan untuk aplikasi lain (client_id berbeda)
        if (! empty($payload['aud']) && (string) $payload['aud'] !== (string) $clientId) {
            Log::warning('GoogleAuthDebug audience mismatch', ['aud' => $payload['aud'] ?? null]);
            return response()->json([
                'success' => false,
                'message' => 'Token Google bukan untuk aplikasi ini.',
            ], 401);
        }

        // Hanya terima email yang sudah diverifikasi Google
        $emailVerified = $payload['email_verified'] ?? null;
        $isEmailVerified = $emailVerified === true || $emailVerified === 'true' || $emailVerified === 1 || $emailVerified === '1';
        if ($emailVerified !== null && ! $isEmailVerified) {
            Log::warning('GoogleAuthDebug email not verified', ['email' => $payload['email'] ?? null]);
            return response()->json([
                'success' => false,
                'message' => 'Email Google belum terverifikasi.',
            ], 401);
        }

        $email = Str::lower(trim((string) $payload['email']));
        $name  = $payload['name'] ?? strtok($email, '@');

        // ── Cari user; buat baru kalau email belum terdaftar ──────────────────
        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name'     => $name,
                'email'    => $email,
                // password acak: akun ini hanya bisa masuk lewat Google
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            Log::info('GoogleAuthDebug auto-registered user', ['user_id' => $user->id, 'email' => $email]);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // Fase 6.1 — akun yang disuspend admin tidak boleh masuk via Google.
        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan oleh admin.',
                'suspended' => true,
            ], 403);
        }

        // Hapus token lama dari perangkat yang sama saja (sama seperti login biasa)
        $deviceName = $this->deviceName($request);
        $user->tokens()->where('name', $deviceName)->delete();

        $token = $user->createToken($deviceName)->plainTextToken;

        Log::info('GoogleAuthDebug login success', ['user_id' => $user->id, 'email' => $email, 'device' => $deviceName]);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'photo_profile' => $this->photoProfileUrl($user),
            ],
            'token'   => $token,
        ], 200);
        } catch (\Throwable $e) {
            \Log::error('Login Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/logout
     * Logout untuk aplikasi Android (butuh Bearer Token).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ], 200);
    }

    /**
     * GET /api/me
     * Mengambil profil user yang sedang login (butuh Bearer Token).
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user'    => [
                'id'    => $request->user()->id,
                'name'  => $request->user()->name,
                'email' => $request->user()->email,
                'photo_profile' => $this->photoProfileUrl($request->user()),
            ],
        ], 200);
    }

    /**
     * PUT /api/profile
     * Update profil user yang sedang login.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->getKey()),
                ],
                'photo_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        }

        if ($user->email !== $validated['email']) {
            $user->email_verified_at = null;
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->hasFile('photo_profile')) {
            $path = $request->file('photo_profile')->store('profiles', 'public');
            if (! is_string($path)) {
                throw new \RuntimeException('Gagal menyimpan foto profil.');
            }
            $user->photo_profile = $path;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo_profile' => $this->photoProfileUrl($user),
            ],
        ], 200);
    }

    public function changePassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'old_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:old_password'],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Data password tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $user = $request->user();
        if (! Hash::check($validated['old_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama salah.',
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
        ])->save();

        $currentTokenId = $request->user()->currentAccessToken()?->id;
        $tokensQuery = $user->tokens();
        if ($currentTokenId !== null) {
            $tokensQuery->where('id', '!=', $currentTokenId);
        }
        $tokensQuery->delete();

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
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    public function changeEmail(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->getKey())],
                'current_password' => ['required', 'string'],
            ]);
        } catch (ValidationException $exception) {
            return response()->json(['success' => false, 'message' => 'Data email tidak valid.', 'errors' => $exception->errors()], 422);
        }

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password saat ini tidak sesuai.'], 422);
        }

        $user->email = $validated['email'];
        $user->email_verified_at = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui.',
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'photo_profile' => $this->photoProfileUrl($user)],
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();
        return response()->json(['success' => true, 'message' => 'Berhasil logout dari semua perangkat.']);
    }

    /**
     * GET /api/security/sessions
     * Daftar perangkat/token yang masih aktif untuk user yang sedang login.
     */
    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $currentId = $currentToken?->id;

        $sessions = $user->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($token) => [
                'id' => $token->id,
                'device_name' => $token->name ?: 'Perangkat Android',
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
                // Penanda perangkat yang sedang dipakai (Android bisa menandai "Perangkat ini").
                'is_current' => $token->id === $currentId,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * POST /api/security/logout-all
     * Mencabut SEMUA sesi/perangkat, termasuk token yang dipakai request ini.
     * Android akan menghapus token lokal dan diarahkan ke halaman Login.
     */
    public function revokeAllSessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $deleted = $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout dari semua perangkat.',
            'data' => ['revoked' => $deleted],
        ]);
    }

    /**
     * Nama perangkat untuk token Sanctum. Default lama "android-token" dipertahankan
     * agar klien lama yang tidak mengirim device_name tetap kompatibel.
     */
    private function deviceName(Request $request): string
    {
        $name = trim((string) $request->input('device_name', ''));

        return $name !== '' ? mb_substr($name, 0, 100) : 'android-token';
    }

    private function photoProfileUrl(User $user): ?string
    {
        return $user->photo_profile
            ? asset('storage/' . $user->photo_profile)
            : null;
    }
}