<?php

use App\Models\User;
use App\Services\E2EEncryptionService;
use App\Services\E2ee\E2eeKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use phpseclib3\Crypt\RSA;

/**
 * E2EE Tahap 2.3 — integrasi login terenkripsi + anti-replay.
 *
 * Membuktikan: login bisa lewat payload terenkripsi, respons login ikut
 * terenkripsi dan hanya bisa dibuka dengan private key user, nonce/timestamp
 * menolak replay, dan CAPTCHA tidak berubah perilakunya.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->crypto = new E2EEncryptionService;
    $this->keys = new E2eeKeyService;

    $this->user = User::factory()->create([
        'email' => 'siswa@example.com',
        'password' => bcrypt('secret123'),
    ]);

    // Keypair milik "Android" (private key hanya ada di sisi client/test).
    $keyPair = RSA::createKey(2048);
    $this->userPrivateKey = $this->keys->canonicalBase64($keyPair->toString('PKCS8'));
    $this->userPublicKey = $this->keys->canonicalBase64($keyPair->getPublicKey()->toString('PKCS8'));
});

/** Bangun body login terenkripsi ala Android. */
function encryptedLoginBody(array $overrides = [], ?string $nonce = null, ?int $timestamp = null): array
{
    $inner = array_merge([
        'email' => 'siswa@example.com',
        'password' => 'secret123',
        'captcha_token' => 'tok-1',
        'captcha_answer' => '42',
        'device_name' => 'Pixel Uji',
        // Android mengirim public key-nya di dalam payload login, sehingga server
        // bisa mengenkripsi respons login pertama sekalipun.
        'user_public_key' => test()->userPublicKey,
    ], $overrides);

    // Request dienkripsi dengan PUBLIC KEY SERVER (hanya server yang bisa buka),
    // respons nanti dienkripsi dengan public key user.
    $payload = test()->crypto->encryptResponse(
        json_encode($inner, JSON_UNESCAPED_SLASHES),
        config('e2ee.server_public_key')
    );

    return [
        'encrypted_payload' => json_decode($payload, true),
        'nonce' => $nonce ?? (string) Str::uuid(),
        'timestamp' => $timestamp ?? now()->timestamp,
    ];
}

// ── Jalan bahagia ────────────────────────────────────────────────────────

it('logs in through an encrypted payload and encrypts the response', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $response = $this->postJson('/api/login', encryptedLoginBody());

    $response->assertOk()
        ->assertHeader('X-E2EE-Encrypted', '1')
        ->assertJsonPath('encrypted', true);

    // Respons hanya bisa dibuka dengan private key user.
    $plaintext = $this->crypto->decryptData($response->json('data'), $this->userPrivateKey);

    expect($plaintext['success'])->toBeTrue()
        ->and($plaintext['user']['email'])->toBe('siswa@example.com')
        ->and($plaintext['token'])->toBeString()->not->toBeEmpty();

    // Public key dari payload login tersimpan setelah autentikasi berhasil.
    $this->assertDatabaseHas('user_keys', ['user_id' => $this->user->id]);
});

it('keeps captcha validation intact for encrypted requests', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $this->postJson('/api/login', encryptedLoginBody(['captcha_answer' => '999']))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Captcha salah');
});

it('rejects wrong password with 401 even when encrypted', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $this->postJson('/api/login', encryptedLoginBody(['password' => 'SALAH']))
        ->assertStatus(401);
});

// ── Anti-replay ──────────────────────────────────────────────────────────

it('rejects a replayed nonce with 409', function () {
    Cache::put('captcha:tok-1', '42', 600);
    $nonce = (string) Str::uuid();

    $this->postJson('/api/login', encryptedLoginBody([], $nonce))->assertOk();

    // Percobaan kedua dengan nonce yang sama.
    Cache::put('captcha:tok-1', '42', 600);
    $this->postJson('/api/login', encryptedLoginBody([], $nonce))->assertStatus(409);
});

it('rejects a timestamp older than five minutes with 422', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $this->postJson('/api/login', encryptedLoginBody([], null, now()->timestamp - 600))
        ->assertStatus(422);
});

it('rejects a timestamp from the future with 422', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $this->postJson('/api/login', encryptedLoginBody([], null, now()->timestamp + 600))
        ->assertStatus(422);
});

it('rejects a non-uuid nonce with 422', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $this->postJson('/api/login', encryptedLoginBody([], 'bukan-uuid'))
        ->assertStatus(422);
});

it('rejects a corrupted encrypted payload with 400', function () {
    $body = encryptedLoginBody();
    $body['encrypted_payload']['ciphertext'] = base64_encode('rusak');

    $this->postJson('/api/login', $body)->assertStatus(400);
});

// ── Kompatibilitas mundur ────────────────────────────────────────────────

it('still accepts plaintext login from older APKs', function () {
    Cache::put('captcha:tok-1', '42', 600);

    $response = $this->postJson('/api/login', [
        'email' => 'siswa@example.com',
        'password' => 'secret123',
        'captcha_token' => 'tok-1',
        'captcha_answer' => '42',
        'device_name' => 'Old APK',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertHeaderMissing('X-E2EE-Encrypted');
});

it('does not encrypt the response before a user key is known', function () {
    // User baru tanpa public key terdaftar: login tetap jalan, respons plaintext.
    Cache::put('captcha:tok-1', '42', 600);

    $this->user->userKey()->delete();

    $response = $this->postJson('/api/login', [
        'email' => 'siswa@example.com',
        'password' => 'secret123',
        'captcha_token' => 'tok-1',
        'captcha_answer' => '42',
        'device_name' => 'Tanpa Kunci',
    ]);

    $response->assertOk()->assertJsonPath('success', true);
});
