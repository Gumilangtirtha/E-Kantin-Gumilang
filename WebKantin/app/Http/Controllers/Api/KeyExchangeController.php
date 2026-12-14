<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserKey;
use App\Services\E2ee\E2eeKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * E2EE Tahap 1 — pertukaran kunci (belum ada enkripsi payload).
 *
 *  GET  /api/keys/server-public   → public key server (Base64)
 *  POST /api/keys/register        → simpan public key milik user (auth:sanctum)
 */
class KeyExchangeController extends Controller
{
    public function __construct(private readonly E2eeKeyService $keys)
    {
    }

    /**
     * Public key server untuk dipakai client saat mengenkripsi payload (tahap berikutnya).
     */
    public function serverPublicKey(): JsonResponse
    {
        $publicKey = $this->keys->serverPublicKeyBase64();

        if ($publicKey === null) {
            return response()->json([
                'success' => false,
                'message' => 'Kunci publik server belum tersedia. Jalankan: php artisan e2ee:generate-server-key',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'algorithm' => $this->keys->algorithm(),
            'public_key' => $publicKey,
            'fingerprint' => $this->keys->fingerprint($publicKey),
        ], 200);
    }

    /**
     * Terima & simpan public key milik user yang sedang login.
     * Idempoten: satu user hanya punya satu baris (update bila sudah ada).
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Base64 X.509 SPKI dari Android Keystore (RSA 2048 ≈ 392 karakter).
            'public_key' => ['required', 'string', 'min:32', 'max:8192'],
            'algorithm' => ['nullable', 'string', 'max:32'],
        ]);

        $publicKey = $this->keys->canonicalBase64($validated['public_key']);

        if (! $this->keys->isValidPublicKey($publicKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Public key tidak valid. Kirim Base64 (X.509 SPKI) dari RSA/ECC public key.',
            ], 422);
        }

        $userKey = UserKey::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'public_key' => $publicKey,
                'algorithm' => $validated['algorithm'] ?? $this->keys->algorithm(),
                'fingerprint' => $this->keys->fingerprint($publicKey),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Public key user tersimpan.',
            'algorithm' => $userKey->algorithm,
            'fingerprint' => $userKey->fingerprint,
            'updated_at' => $userKey->updated_at?->toIso8601String(),
        ], 200);
    }
}
