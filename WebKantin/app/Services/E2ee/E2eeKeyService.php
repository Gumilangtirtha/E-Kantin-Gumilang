<?php

namespace App\Services\E2ee;

use phpseclib3\Crypt\Common\PublicKey;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;

/**
 * Semua utilitas kunci untuk E2EE Tahap 1 (pertukaran kunci).
 *
 * Format yang dipakai di seluruh aplikasi: Base64 satu baris tanpa header PEM.
 *   - Server public key  : X.509 SPKI ("BEGIN PUBLIC KEY")
 *   - Server private key : PKCS#8 ("BEGIN PRIVATE KEY")
 *   - User public key    : X.509 SPKI, dibuat Android Keystore (PublicKey.encoded)
 */
class E2eeKeyService
{
    public function algorithm(): string
    {
        return (string) config('e2ee.algorithm', 'RSA-2048');
    }

    /** Base64 public key server, atau null bila belum digenerate. */
    public function serverPublicKeyBase64(): ?string
    {
        $value = $this->canonicalBase64(config('e2ee.server_public_key'));

        return $value === '' ? null : $value;
    }

    /** Base64 private key server, atau null bila belum digenerate. */
    public function serverPrivateKeyBase64(): ?string
    {
        $value = $this->canonicalBase64(config('e2ee.server_private_key'));

        return $value === '' ? null : $value;
    }

    public function serverPublicKeyPem(): ?string
    {
        return $this->pemFromBase64($this->serverPublicKeyBase64(), 'PUBLIC KEY');
    }

    public function serverPrivateKeyPem(): ?string
    {
        return $this->pemFromBase64($this->serverPrivateKeyBase64(), 'PRIVATE KEY');
    }

    /**
     * Buat pasangan kunci server baru (RSA).
     *
     * @return array{algorithm: string, private_key: string, public_key: string}
     */
    public function generateServerKeyPair(int $bits = 2048): array
    {
        $private = RSA::createKey($bits);
        $public = $private->getPublicKey();

        return [
            'algorithm' => 'RSA-' . $bits,
            'private_key' => $this->canonicalBase64($private->toString('PKCS8')),
            'public_key' => $this->canonicalBase64($public->toString('PKCS8')),
        ];
    }

    /** Ubah PEM / Base64 berbaris-baris menjadi Base64 satu baris tanpa header. */
    public function canonicalBase64(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $stripped = preg_replace('/-----(BEGIN|END)[^-]*-----/', '', $value) ?? $value;

        return preg_replace('/\s+/', '', $stripped) ?? '';
    }

    /** Bungkus Base64 menjadi PEM dengan label tertentu. */
    public function pemFromBase64(?string $base64, string $label): ?string
    {
        $body = $this->canonicalBase64($base64);

        if ($body === '') {
            return null;
        }

        return "-----BEGIN {$label}-----\n"
            . chunk_split($body, 64, "\n")
            . "-----END {$label}-----\n";
    }

    /**
     * Pastikan base64 dari client benar-benar public key RSA/ECC yang bisa diparse.
     * Menolak string sembarang, private key, maupun sertifikat rusak.
     */
    public function isValidPublicKey(string $base64): bool
    {
        $pem = $this->pemFromBase64($base64, 'PUBLIC KEY');

        if ($pem === null) {
            return false;
        }

        try {
            $key = PublicKeyLoader::load($pem);
        } catch (\Throwable) {
            return false;
        }

        return $key instanceof PublicKey;
    }

    /** Sidik jari SHA-256 (Base64) untuk audit & pembanding cepat di client. */
    public function fingerprint(string $base64): string
    {
        return 'SHA256:' . base64_encode(hash('sha256', $this->canonicalBase64($base64), true));
    }
}
