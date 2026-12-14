<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\E2EEncryptionService;
use App\Services\E2ee\E2eeKeyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * E2EE — TAHAP 2.3: Mengenkripsi respons untuk request yang datang terenkripsi.
 *
 * Respons sukses dibungkus menjadi:
 *   {
 *     "success": true,
 *     "encrypted": true,
 *     "data": "{\"encrypted_key\":…,\"iv\":…,\"ciphertext\":…,\"tag\":…}"
 *   }
 *
 * `data` dienkripsi dengan PUBLIC KEY USER, jadi hanya HP user (private key di
 * Android Keystore) yang bisa membacanya — termasuk token Sanctum.
 *
 * KAPAN TIDAK MENGENKRIPSI (sengaja):
 *   • request tidak terenkripsi (APK lama),
 *   • status code >= 300 (error tetap plaintext agar pesan captcha/validasi terbaca),
 *   • public key user belum ada (login pertama sebelum kunci terdaftar).
 *
 * Android selalu toleran: respons yang tidak terenkripsi dibiarkan apa adanya.
 */
class EncryptE2EResponse
{
    public function __construct(
        private readonly E2EEncryptionService $crypto,
        private readonly E2eeKeyService $keys,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->attributes->get('e2ee.encrypted')) {
            return $response;
        }

        // Error & redirect dibiarkan plaintext.
        if ($response->getStatusCode() >= 300) {
            return $response;
        }

        $publicKey = $this->resolveUserPublicKey($request);

        if ($publicKey === null) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || trim($content) === '') {
            return $response;
        }

        // Jangan membungkus dua kali.
        $decoded = json_decode($content, true);
        if (is_array($decoded) && ($decoded['encrypted'] ?? false) === true) {
            return $response;
        }

        try {
            $encrypted = $this->crypto->encryptResponse($content, $publicKey);
        } catch (\Throwable $e) {
            // Enkripsi gagal tidak boleh memutus login: kirim plaintext seperti biasa.
            Log::error('E2EE: gagal mengenkripsi respons', ['error' => $e->getMessage()]);

            return $response;
        }

        $envelope = json_encode([
            'success' => true,
            'encrypted' => true,
            'data' => $encrypted,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $response->setContent($envelope);
        $response->headers->set('X-E2EE-Encrypted', '1');

        return $response;
    }

    /**
     * Public key penerima: dari controller (login) atau dari user terautentikasi.
     *
     * Catatan penting: `LoginRequest` adalah FormRequest yang dibuat dari salinan
     * request (`createFrom`), jadi atribut yang diset controller TIDAK terlihat di
     * sini. Karena itu login diselesaikan lewat look-up DB berdasarkan email:
     * controller baru menyimpan kunci SETELAH kredensial valid, dan respons 4xx
     * sudah dilewati di atas — jadi kunci yang terbaca pasti milik user yang
     * benar-benar berhasil login.
     */
    private function resolveUserPublicKey(Request $request): ?string
    {
        $fromController = $request->attributes->get('e2ee.response_public_key');

        if (is_string($fromController) && $fromController !== '') {
            return $fromController;
        }

        $publicKey = $request->user()?->userKey?->public_key;

        if (is_string($publicKey) && $publicKey !== '') {
            return $publicKey;
        }

        $email = $request->input('email');

        if (is_string($email) && $email !== '') {
            $publicKey = User::where('email', $email)->first()?->userKey?->public_key;
        }

        return is_string($publicKey) && $publicKey !== '' ? $publicKey : null;
    }
}
