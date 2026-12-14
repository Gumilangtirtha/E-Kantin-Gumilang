<?php

namespace App\Services;

use phpseclib3\Crypt\Common\PublicKey as CommonPublicKey;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;
use RuntimeException;

/**
 * E2EE — TAHAP 2: Crypto Engine (hibrida AES-256-GCM + RSA-OAEP).
 *
 * Skema yang dipakai (HARUS identik di PHP dan Kotlin):
 *   • Data      : AES-256-GCM, kunci 32 byte acak per request.
 *   • IV        : 12 byte acak (NIST SP 800-38D; Conscrypt/AndroidKeyStore menolak 16 byte).
 *                Saat dekripsi, panjang IV dibaca dari payload (12–16 byte diterima).
 *   • Tag       : 128 bit (16 byte), terpisah dari ciphertext.
 *   • AAD       : kosong ('') di kedua sisi.
 *   • Key wrap  : RSA-OAEP, digest SHA-256, MGF1 SHA-1.
 *                MGF1 WAJIB SHA-1: AndroidKeyStoreRSACipherSpi menolak MGF1 lain
 *                ("Unsupported MGF1 digest: SHA-256. Only SHA-1 supported").
 *                Private key user ada di Android Keystore, jadi MGF1-SHA256
 *                tidak mungkin dipakai — jangan diubah tanpa menguji di device.
 *   • Encoding  : Base64 standar (RFC 4648, bukan URL-safe), JSON tanpa escape slash.
 *
 * Format payload (JSON):
 *   {"encrypted_key":"…","iv":"…","ciphertext":"…","tag":"…"}
 *
 * Kelas ini SENGAJA tidak menyentuh controller/repository — hanya mesin kripto.
 */
class E2EEncryptionService
{
    public const CIPHER = 'aes-256-gcm';

    /** Panjang kunci AES-256 (byte). */
    public const KEY_BYTES = 32;

    /** Panjang IV (byte) — 12 byte: batas aman AES-GCM di Conscrypt/Android. */
    public const IV_BYTES = 12;

    /** Panjang tag GCM (byte). */
    public const TAG_BYTES = 16;

    public const OAEP_HASH = 'sha256';

    /**
     * MGF1 HARUS SHA-1 — dikunci oleh AndroidKeyStore (hanya SHA-1 yang didukung).
     * Kotlin memakai OAEPParameterSpec("SHA-256", "MGF1", MGF1ParameterSpec.SHA1).
     */
    public const OAEP_MGF_HASH = 'sha1';

    /** Additional Authenticated Data — kosong di kedua sisi. */
    public const AAD = '';

    /**
     * Enkripsi data (string/array) dengan public key penerima (RSA).
     *
     * @param  mixed  $data  string atau array (array akan di-json_encode).
     * @param  string $publicKey  Base64 X.509 SPKI atau PEM public key.
     * @return string JSON payload {"encrypted_key","iv","ciphertext","tag"}.
     */
    public function encryptData(mixed $data, string $publicKey): string
    {
        $plaintext = $this->toPlainString($data);
        $aesKey = random_bytes(self::KEY_BYTES);
        $iv = random_bytes(self::IV_BYTES);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $aesKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::AAD,
            self::TAG_BYTES
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_BYTES) {
            throw new RuntimeException(
                'Enkripsi AES-256-GCM gagal: ' . (openssl_error_string() ?: 'unknown error')
            );
        }

        $encryptedKey = $this->wrapKey($aesKey, $publicKey);

        $json = json_encode([
            'encrypted_key' => base64_encode($encryptedKey),
            'iv' => base64_encode($iv),
            'ciphertext' => base64_encode($ciphertext),
            'tag' => base64_encode($tag),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            throw new RuntimeException('Gagal menyusun payload JSON terenkripsi.');
        }

        return $json;
    }

    /**
     * TAHAP 2.2 — arah SERVER → USER (respons API).
     *
     * Enkripsi `$dataJsonString` memakai public key milik user, sehingga hanya
     * HP user (private key di Android Keystore) yang bisa membukanya.
     *
     * @param  string $dataJsonString      String JSON yang akan dienkripsi.
     * @param  string $userPublicKeyBase64 Public key user (Base64 X.509 SPKI atau PEM).
     * @return string JSON payload {"encrypted_key","iv","ciphertext","tag"}.
     */
    public function encryptResponse(string $dataJsonString, string $userPublicKeyBase64): string
    {
        return $this->encryptData($dataJsonString, $userPublicKeyBase64);
    }

    /**
     * TAHAP 2.2 — arah USER → SERVER (request API).
     *
     * Membuka payload yang dienkripsi Android dengan public key server, memakai
     * private key server (E2EE_SERVER_PRIVATE_KEY, tidak pernah keluar dari server).
     *
     * @param  string $payloadJson      JSON {"encrypted_key","iv","ciphertext","tag"}.
     * @param  string $serverPrivateKey Private key server (Base64 PKCS#8 atau PEM).
     * @return string String JSON asli hasil dekripsi (apa adanya, tanpa di-decode).
     */
    public function decryptRequest(string $payloadJson, string $serverPrivateKey): string
    {
        return $this->decryptPlaintext($payloadJson, $serverPrivateKey);
    }

    /**
     * Dekripsi payload hasil encryptData() memakai private key penerima.
     *
     * @param  string $payloadJson  JSON {"encrypted_key","iv","ciphertext","tag"}.
     * @param  string $privateKey   Base64 PKCS#8 atau PEM private key.
     * @return array|string  Array bila plaintext berupa JSON object/array, selain itu string.
     */
    public function decryptData(string $payloadJson, string $privateKey): mixed
    {
        return $this->fromPlainString($this->decryptPlaintext($payloadJson, $privateKey));
    }

    /**
     * Dekripsi ke string mentah — dipakai decryptData() maupun decryptRequest().
     */
    private function decryptPlaintext(string $payloadJson, string $privateKey): string
    {
        $aesKey = $this->unwrapKeyFromPayload($payloadJson, $privateKey);
        $payload = $this->parsePayload($payloadJson);

        $plaintext = openssl_decrypt(
            $payload['ciphertext'],
            self::CIPHER,
            $aesKey,
            OPENSSL_RAW_DATA,
            $payload['iv'],
            $payload['tag'],
            self::AAD
        );

        if ($plaintext === false) {
            throw new RuntimeException(
                'Dekripsi gagal: tag tidak cocok atau kunci AES salah (kemungkinan kunci/IV tidak sinkron).'
            );
        }

        return $plaintext;
    }

    /**
     * Buang lapisan AES saja — berguna untuk Tahap 3 bila butuh AES key mentah.
     */
    public function unwrapKeyFromPayload(string $payloadJson, string $privateKey): string
    {
        $payload = $this->parsePayload($payloadJson);
        $aesKey = $this->unwrapKey($payload['encrypted_key'], $privateKey);

        if (strlen($aesKey) !== self::KEY_BYTES) {
            throw new RuntimeException('Panjang kunci AES tidak valid (harus ' . self::KEY_BYTES . ' byte).');
        }

        return $aesKey;
    }

    /**
     * Apakah string ini terlihat seperti payload terenkripsi dari kelas ini.
     */
    public function isEncryptedPayload(?string $value): bool
    {
        if (! is_string($value) || trim($value) === '' || $value[0] !== '{') {
            return false;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded)
            && isset($decoded['encrypted_key'], $decoded['iv'], $decoded['ciphertext'], $decoded['tag']);
    }

    /**
     * Parsing + validasi payload JSON (Base64 ketat).
     *
     * @return array{encrypted_key: string, iv: string, ciphertext: string, tag: string} nilai mentah (binary)
     */
    private function parsePayload(string $payloadJson): array
    {
        $decoded = json_decode($payloadJson, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Payload terenkripsi bukan JSON yang valid.');
        }

        foreach (['encrypted_key', 'iv', 'ciphertext', 'tag'] as $field) {
            if (! isset($decoded[$field]) || ! is_string($decoded[$field])) {
                throw new RuntimeException("Payload terenkripsi tidak memiliki field '{$field}'.");
            }
        }

        $binary = [];

        foreach (['encrypted_key', 'iv', 'ciphertext', 'tag'] as $field) {
            $raw = base64_decode($decoded[$field], true);

            if ($raw === false) {
                throw new RuntimeException("Field '{$field}' bukan Base64 yang valid.");
            }

            $binary[$field] = $raw;
        }

        $ivLength = strlen($binary['iv']);
        if ($ivLength < 12 || $ivLength > 16) {
            throw new RuntimeException('Panjang IV tidak didukung (harus 12–16 byte, default 16).');
        }

        if (strlen($binary['tag']) !== self::TAG_BYTES) {
            throw new RuntimeException('Panjang tag GCM harus ' . self::TAG_BYTES . ' byte.');
        }

        return $binary;
    }

    /** Enkripsi kunci AES dengan public key RSA (OAEP-SHA256). */
    private function wrapKey(string $aesKey, string $publicKey): string
    {
        $key = $this->loadKey($publicKey, 'PUBLIC KEY');

        if (! $key instanceof CommonPublicKey) {
            throw new RuntimeException('Public key penerima tidak valid (harus RSA/ECC public key).');
        }

        if (! $key instanceof RSA\PublicKey) {
            throw new RuntimeException('Saat ini key wrap hanya mendukung RSA (AES key 32 byte tidak bisa di-wrap dengan ECC).');
        }

        return $key
            ->withPadding(RSA::ENCRYPTION_OAEP)
            ->withHash(self::OAEP_HASH)
            ->withMGFHash(self::OAEP_MGF_HASH)
            ->encrypt($aesKey);
    }

    /** Dekripsi kunci AES dengan private key RSA (OAEP-SHA256). */
    private function unwrapKey(string $encryptedKeyBinary, string $privateKey): string
    {
        $key = $this->loadKey($privateKey, 'PRIVATE KEY');

        if (! $key instanceof RSA\PrivateKey) {
            throw new RuntimeException('Private key harus RSA private key.');
        }

        try {
            return $key
                ->withPadding(RSA::ENCRYPTION_OAEP)
                ->withHash(self::OAEP_HASH)
                ->withMGFHash(self::OAEP_MGF_HASH)
                ->decrypt($encryptedKeyBinary);
        } catch (\Throwable $e) {
            throw new RuntimeException('Gagal membuka kunci AES dengan private key: ' . $e->getMessage(), 0, $e);
        }
    }

    /** Terima Base64 murni atau PEM, kembalikan objek kunci phpseclib. */
    private function loadKey(string $key, string $label)
    {
        $body = preg_replace('/-----(BEGIN|END)[^-]*-----/', '', $key) ?? $key;
        $body = preg_replace('/\s+/', '', $body) ?? '';

        if ($body === '') {
            throw new RuntimeException('Kunci kosong.');
        }

        $pem = "-----BEGIN {$label}-----\n" . chunk_split($body, 64, "\n") . "-----END {$label}-----\n";

        try {
            return PublicKeyLoader::load($pem);
        } catch (\Throwable $e) {
            throw new RuntimeException('Kunci tidak dapat dibaca: ' . $e->getMessage(), 0, $e);
        }
    }

    private function toPlainString(mixed $data): string
    {
        if (is_string($data)) {
            return $data;
        }

        if (is_array($data) || is_object($data)) {
            $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            if ($json === false) {
                throw new RuntimeException('Data tidak dapat di-json_encode: ' . json_last_error_msg());
            }

            return $json;
        }

        return (string) $data;
    }

    private function fromPlainString(string $plaintext): mixed
    {
        $decoded = json_decode($plaintext, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return $plaintext;
    }
}
