<?php

use App\Models\User;
use App\Models\UserKey;
use App\Services\E2ee\E2eeKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use phpseclib3\Crypt\RSA;

/**
 * E2EE Tahap 1 — kontrak endpoint pertukaran kunci.
 * Memastikan jalur ini tidak diam-diam berubah saat masuk Tahap 2.
 */
uses(RefreshDatabase::class);

function e2eUserPublicKey(int $bits = 2048): string
{
    $key = RSA::createKey($bits);

    return (new E2eeKeyService)->canonicalBase64($key->getPublicKey()->toString('PKCS8'));
}

// ── GET /api/keys/server-public ──────────────────────────────────────────

it('publishes the server public key without authentication', function () {
    $response = $this->getJson('/api/keys/server-public');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['success', 'algorithm', 'public_key', 'fingerprint']);

    expect($response->json('public_key'))->not->toBeEmpty()
        ->and($response->json('fingerprint'))->toStartWith('SHA256:');
});

it('never leaks the server private key through the public endpoint', function () {
    $privateKey = config('e2ee.server_private_key');
    $body = $this->getJson('/api/keys/server-public')->getContent();

    expect($privateKey)->not->toBeEmpty()
        ->and($body)->not->toContain($privateKey);
});

// ── POST /api/keys/register ──────────────────────────────────────────────

it('rejects registration without a sanctum token', function () {
    $this->postJson('/api/keys/register', ['public_key' => e2eUserPublicKey()])
        ->assertUnauthorized();
});

it('stores the public key for the authenticated user', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $publicKey = e2eUserPublicKey();

    $this->postJson('/api/keys/register', [
        'public_key' => $publicKey,
        'algorithm' => 'RSA-2048',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('algorithm', 'RSA-2048');

    $stored = UserKey::where('user_id', $user->id)->firstOrFail();

    expect($stored->public_key)->toBe($publicKey)
        ->and($stored->fingerprint)->toStartWith('SHA256:');
});

it('is idempotent: one row per user, last key wins on re-register', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $first = e2eUserPublicKey();
    $second = e2eUserPublicKey();

    $this->postJson('/api/keys/register', ['public_key' => $first])->assertOk();
    $this->postJson('/api/keys/register', ['public_key' => $second])->assertOk();

    expect(UserKey::where('user_id', $user->id)->count())->toBe(1)
        ->and(UserKey::where('user_id', $user->id)->value('public_key'))->toBe($second);
});

it('rejects a malformed public key with 422', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/keys/register', [
        'public_key' => str_repeat('bukan-kunci-asli-', 5),
    ])->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('rejects a private key submitted as public key', function () {
    Sanctum::actingAs(User::factory()->create());

    $privateKey = (new E2eeKeyService)->canonicalBase64(
        RSA::createKey(2048)->toString('PKCS8')
    );

    $this->postJson('/api/keys/register', ['public_key' => $privateKey])
        ->assertStatus(422);
});

it('validates that public_key is present', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/keys/register', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('public_key');
});
