<?php

namespace App\Console\Commands;

use App\Services\E2EEncryptionService;
use Illuminate\Console\Command;
use phpseclib3\Crypt\RSA;

/**
 * Uji cepat Crypto Engine E2EE (Tahap 2) tanpa menyentuh controller/DB.
 *
 *   php artisan e2ee:selftest
 *
 * Membuktikan: enkripsi → dekripsi bolak-balik cocok, dan payload yang salah
 * kunci benar-benar ditolak (bukan lolos diam-diam).
 */
class E2eeSelfTest extends Command
{
    protected $signature = 'e2ee:selftest';

    protected $description = 'Uji round-trip enkripsi/dekripsi E2EE (AES-256-GCM + RSA-OAEP)';

    public function handle(E2EEncryptionService $crypto): int
    {
        $failures = 0;

        // ── 1. Pakai kunci server dari .env ────────────────────────────────
        $serverPublic = $this->canonical(config('e2ee.server_public_key'));
        $serverPrivate = $this->canonical(config('e2ee.server_private_key'));

        if ($serverPublic === '' || $serverPrivate === '') {
            $this->error('Kunci server belum ada di .env. Jalankan: php artisan e2ee:generate-server-key');

            return self::FAILURE;
        }

        $this->line('<comment>[1] Kunci server dari .env</comment>');

        $payloadArray = [
            'total' => 25000,
            'metode' => 'KANTINKUPAY',
            'items' => [['id' => 7, 'qty' => 2, 'nama' => 'Nasi Goreng']],
        ];

        $failures += $this->roundTrip($crypto, 'array', $payloadArray, $serverPublic, $serverPrivate);
        $failures += $this->roundTrip($crypto, 'string', 'Halo E-Kantin! ünïcödé ✓', $serverPublic, $serverPrivate);

        // ── 2. Simulasi kunci user (seperti Android Keystore) ──────────────
        $this->line('<comment>[2] Simulasi kunci user (RSA-2048)</comment>');

        $userPrivate = RSA::createKey(2048);
        $userPublicB64 = $this->canonical($userPrivate->getPublicKey()->toString('PKCS8'));
        $userPrivateB64 = $this->canonical($userPrivate->toString('PKCS8'));

        $failures += $this->roundTrip(
            $crypto,
            'respons server → user',
            ['success' => true, 'message' => 'Pesanan diterima', 'kode' => 'ABC-123'],
            $userPublicB64,
            $userPrivateB64
        );

        // ── 3. Deteksi kunci salah (harus gagal, bukan lolos) ─────────────
        $this->line('<comment>[3] Payload dengan private key berbeda harus ditolak</comment>');

        $encrypted = $crypto->encryptData(['rahasia' => true], $serverPublic);
        $wrongKey = $this->canonical(RSA::createKey(2048)->toString('PKCS8'));

        try {
            $crypto->decryptData($encrypted, $wrongKey);
            $this->error('   ✘ GAGAL: dekripsi dengan kunci salah malah berhasil');
            $failures++;
        } catch (\Throwable $e) {
            $this->info('   ✔ ditolak dengan benar: ' . substr($e->getMessage(), 0, 60) . '…');
        }

        // ── 4. Tamper ciphertext (tag harus menolak) ──────────────────────
        $this->line('<comment>[4] Ciphertext yang diubah harus ditolak</comment>');

        $parsed = json_decode($encrypted, true);
        $raw = base64_decode($parsed['ciphertext'], true);
        $raw[0] = chr(ord($raw[0]) ^ 0xFF);
        $parsed['ciphertext'] = base64_encode($raw);

        try {
            $crypto->decryptData(json_encode($parsed), $serverPrivate);
            $this->error('   ✘ GAGAL: ciphertext rusak malah bisa didekripsi');
            $failures++;
        } catch (\Throwable $e) {
            $this->info('   ✔ ditolak dengan benar: ' . substr($e->getMessage(), 0, 60) . '…');
        }

        $this->line('');
        $this->line('Contoh payload terenkripsi:');
        $this->line('   ' . substr($encrypted, 0, 120) . '…');

        if ($failures > 0) {
            $this->error('HASIL: ' . $failures . ' uji GAGAL');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'HASIL: SEMUA UJI LOLOS — %s + RSA-OAEP (%s/MGF1-%s) sinkron.',
            strtoupper(E2EEncryptionService::CIPHER),
            strtoupper(E2EEncryptionService::OAEP_HASH),
            strtoupper(E2EEncryptionService::OAEP_MGF_HASH)
        ));

        return self::SUCCESS;
    }

    private function roundTrip(
        E2EEncryptionService $crypto,
        string $label,
        mixed $data,
        string $publicKey,
        string $privateKey
    ): int {
        try {
            $encrypted = $crypto->encryptData($data, $publicKey);
            $decrypted = $crypto->decryptData($encrypted, $privateKey);
        } catch (\Throwable $e) {
            $this->error('   ✘ ' . $label . ': ' . $e->getMessage());

            return 1;
        }

        $same = $this->normalize($data) === $this->normalize($decrypted);

        if (! $same) {
            $this->error('   ✘ ' . $label . ': hasil dekripsi tidak sama dengan aslinya');
            $this->line('      asli  : ' . json_encode($data));
            $this->line('      hasil : ' . json_encode($decrypted));

            return 1;
        }

        $this->info('   ✔ ' . $label . ': OK (' . strlen($encrypted) . ' byte payload terenkripsi)');

        return 0;
    }

    private function normalize(mixed $value): string
    {
        return is_string($value) ? $value : json_encode($value);
    }

    private function canonical(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $stripped = preg_replace('/-----(BEGIN|END)[^-]*-----/', '', $value) ?? $value;

        return preg_replace('/\s+/', '', $stripped) ?? '';
    }
}
