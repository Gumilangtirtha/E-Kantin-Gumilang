<?php

use App\Services\E2EEncryptionService;

/**
 * E2EE Tahap 2.2 — format kripto HARUS sinkron antara PHP dan Kotlin.
 *
 * Fixture `fx_kotlin_payload.json` dibuat oleh kode JCE yang identik dengan
 * CryptoManager.kt (AES-256-GCM + OAEP SHA-256 / MGF1-SHA1), lalu didekripsi
 * di sini. Kalau konstanta MGF1 di PHP diubah (mis. kembali ke SHA-256),
 * test ini AKAN GAGAL — penting, karena AndroidKeyStore hanya mendukung
 * MGF1 SHA-1 sehingga perubahan itu akan merusak aplikasi di device.
 */
function e2eFixture(string $name): string
{
    return trim((string) file_get_contents(__DIR__ . '/../Fixtures/e2ee/' . $name));
}

beforeEach(function () {
    $this->crypto = new E2EEncryptionService();
});

it('decrypts a payload produced by the Kotlin/JCE client (cross-language proof)', function () {
    $plaintext = $this->crypto->decryptRequest(
        e2eFixture('fx_kotlin_payload.json'),
        e2eFixture('fx_server_priv.b64')
    );

    expect(json_decode($plaintext, true))
        ->toBe(['id' => 1, 'pesan' => 'halo / dunia', 'n' => 42]);
});

it('locks the wire parameters to AndroidKeyStore-safe values', function () {
    expect(E2EEncryptionService::OAEP_MGF_HASH)->toBe('sha1')
        ->and(E2EEncryptionService::OAEP_HASH)->toBe('sha256')
        ->and(E2EEncryptionService::CIPHER)->toBe('aes-256-gcm')
        ->and(E2EEncryptionService::IV_BYTES)->toBe(12)
        ->and(E2EEncryptionService::KEY_BYTES)->toBe(32)
        ->and(E2EEncryptionService::TAG_BYTES)->toBe(16)
        ->and(E2EEncryptionService::AAD)->toBe('');
});

it('encryptResponse produces the exact 4-field payload shape', function () {
    $payload = $this->crypto->encryptResponse('{"a":1}', e2eFixture('fx_user_pub.b64'));
    $decoded = json_decode($payload, true);

    expect(array_keys($decoded))->toBe(['encrypted_key', 'iv', 'ciphertext', 'tag'])
        ->and(strlen(base64_decode($decoded['iv'], true)))->toBe(12)
        ->and(strlen(base64_decode($decoded['tag'], true)))->toBe(16)
        ->and(strlen(base64_decode($decoded['encrypted_key'], true)))->toBe(256) // RSA-2048
        ->and($this->crypto->isEncryptedPayload($payload))->toBeTrue();
});

it('round-trips server -> user -> server through encryptResponse/decryptRequest', function () {
    // Pakai keypair user dari fixture sebagai "penerima", supaya simetris.
    $original = '{"pesan":"Pesanan siap / meja 3","total":25000,"unicode":"é ✓"}';

    $payload = $this->crypto->encryptResponse($original, e2eFixture('fx_user_pub.b64'));
    $decrypted = $this->crypto->decryptRequest($payload, e2eFixture('fx_user_priv.b64'));

    expect($decrypted)->toBe($original);
});

it('uses a fresh IV and AES key on every call', function () {
    $pub = e2eFixture('fx_user_pub.b64');

    $a = json_decode($this->crypto->encryptResponse('{"x":1}', $pub), true);
    $b = json_decode($this->crypto->encryptResponse('{"x":1}', $pub), true);

    expect($a['iv'])->not->toBe($b['iv'])
        ->and($a['encrypted_key'])->not->toBe($b['encrypted_key'])
        ->and($a['ciphertext'])->not->toBe($b['ciphertext']);
});

it('rejects a tampered ciphertext (GCM tag check)', function () {
    $payload = json_decode($this->crypto->encryptResponse('{"a":1}', e2eFixture('fx_user_pub.b64')), true);

    $ct = base64_decode($payload['ciphertext'], true);
    $ct[0] = chr(ord($ct[0]) ^ 0x01);
    $payload['ciphertext'] = base64_encode($ct);

    expect(fn () => $this->crypto->decryptRequest(json_encode($payload), e2eFixture('fx_user_priv.b64')))
        ->toThrow(RuntimeException::class);
});

it('rejects a malformed payload with a clear error', function () {
    expect(fn () => $this->crypto->decryptRequest('{"bukan":"payload"}', e2eFixture('fx_user_priv.b64')))
        ->toThrow(RuntimeException::class);
});
