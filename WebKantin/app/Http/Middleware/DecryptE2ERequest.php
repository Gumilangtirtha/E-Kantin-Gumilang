<?php

namespace App\Http\Middleware;

use App\Services\E2EEncryptionService;
use App\Services\E2ee\E2eeKeyService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * E2EE — TAHAP 2.3: Membuka payload request yang dienkripsi Android.
 *
 * Format body yang diterima:
 *   {
 *     "encrypted_payload": {"encrypted_key":"…","iv":"…","ciphertext":"…","tag":"…"},
 *     "nonce": "9f1c…-…",        // UUID v4, sekali pakai
 *     "timestamp": 1767225600     // unix detik
 *   }
 *
 * Setelah lolos, isi payload digabung ke request lewat $request->merge() sehingga
 * Controller/FormRequest membacanya seperti request biasa (email, password, dst).
 *
 * ANTI-REPLAY:
 *   • timestamp  : selisih maksimal 5 menit dari jam server (tolak 422).
 *   • nonce      : disimpan di cache; pemakaian kedua ditolak 409 (Conflict).
 *
 * KOMPATIBILITAS: request tanpa "encrypted_payload" diteruskan apa adanya, jadi
 * APK lama (plaintext) dan OTP/Captcha tetap berjalan normal.
 */
class DecryptE2ERequest
{
    /** Toleransi jam client vs server (detik). */
    public const TIMESTAMP_TOLERANCE = 300;

    /** Nonce disimpan lebih lama dari jendela timestamp supaya replay terlambat tetap tertangkap. */
    public const NONCE_TTL = 600;

    private const NONCE_PREFIX = 'e2ee:nonce:';

    public function __construct(
        private readonly E2EEncryptionService $crypto,
        private readonly E2eeKeyService $keys,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $encryptedPayload = $request->input('encrypted_payload');

        // ── Kompatibilitas mundur: bukan request terenkripsi ──────────────
        if (blank($encryptedPayload)) {
            return $next($request);
        }

        // ── 1. Validasi bentuk amplop ────────────────────────────────────
        $nonce = $request->input('nonce');
        $timestamp = $request->input('timestamp');

        if (! is_string($nonce) || ! Str::isUuid($nonce)) {
            return $this->reject('Nonce tidak valid (harus UUID).', 422);
        }

        if (! is_numeric($timestamp)) {
            return $this->reject('Timestamp tidak valid.', 422);
        }

        // ── 2. Anti-replay: jendela waktu ────────────────────────────────
        $skew = abs(now()->timestamp - (int) $timestamp);

        if ($skew > self::TIMESTAMP_TOLERANCE) {
            Log::warning('E2EE: timestamp di luar jendela', ['skew' => $skew, 'nonce' => $nonce]);

            return $this->reject(
                'Timestamp kedaluwarsa. Selisih maksimal ' . self::TIMESTAMP_TOLERANCE . ' detik dari jam server.',
                422
            );
        }

        // ── 3. Anti-replay: nonce sekali pakai ───────────────────────────
        if (! Cache::add(self::NONCE_PREFIX . $nonce, now()->timestamp, self::NONCE_TTL)) {
            Log::warning('E2EE: nonce dipakai ulang (replay attack)', ['nonce' => $nonce]);

            return $this->reject('Nonce sudah digunakan. Permintaan ditolak (replay attack).', 409);
        }

        // ── 4. Dekripsi dengan private key server ────────────────────────
        $serverPrivateKey = $this->keys->serverPrivateKeyBase64();

        if (blank($serverPrivateKey)) {
            Log::error('E2EE: E2EE_SERVER_PRIVATE_KEY belum diset di .env');

            return $this->reject('Server belum siap menerima request terenkripsi.', 503);
        }

        $payloadJson = is_string($encryptedPayload)
            ? $encryptedPayload
            : json_encode($encryptedPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $plaintext = $this->crypto->decryptRequest($payloadJson, $serverPrivateKey);
        } catch (\Throwable $e) {
            // Nonce sudah terpakai; request gagal dekripsi tidak boleh dicoba ulang
            // dengan nonce yang sama (mencegah oracle padding).
            Log::warning('E2EE: dekripsi gagal', ['error' => $e->getMessage(), 'nonce' => $nonce]);

            return $this->reject('Payload terenkripsi tidak dapat dibuka.', 400);
        }

        $data = json_decode($plaintext, true);

        if (! is_array($data)) {
            return $this->reject('Isi payload terenkripsi bukan JSON object.', 400);
        }

        // ── 5. Serahkan ke controller seperti request biasa ──────────────
        // `encrypted_payload`/`nonce`/`timestamp` dibuang supaya tidak
        // membingungkan validasi controller.
        $request->replace($data);
        $request->attributes->set('e2ee.encrypted', true);
        $request->attributes->set('e2ee.nonce', $nonce);
        $request->attributes->set('e2ee.timestamp', (int) $timestamp);
        $request->attributes->set('e2ee.data', $data);

        return $next($request);
    }

    private function reject(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
