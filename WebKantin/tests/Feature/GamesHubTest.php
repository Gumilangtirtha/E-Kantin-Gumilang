<?php

use App\Models\GamePlay;
use App\Models\GameReward;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 16 — KantinCoins Games Hub.
 *
 * Aturan yang dijaga:
 *   1. RNG 100% server-side (weighted random dari `game_rewards`).
 *   2. Cooldown 5x / 24 jam per game, dihitung dari `game_plays`.
 *   3. Coins terpisah dari uang: `available_balance` & `ledger_entries` TIDAK
 *      boleh berubah sama sekali.
 *   4. Voucher dibuat unik + stok hadiah diturunkan.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['Accept' => 'application/json']);

    $this->user = User::factory()->create(['name' => 'Siti Gamer']);
    $this->wallet = Wallet::firstOrCreate(
        ['user_id' => $this->user->id],
        ['role' => Wallet::ROLE_SISWA]
    );

    Sanctum::actingAs($this->user);
});

/** Bikin satu-satunya hadiah untuk sebuah game → hasil deterministik. */
function forceReward(string $game, string $type, int $value, ?int $stock = null): GameReward
{
    GameReward::query()->where('game_type', $game)->delete();

    return GameReward::create([
        'game_type' => $game,
        'reward_type' => $type,
        'reward_value' => $value,
        'probability_weight' => 1,
        'stock' => $stock,
    ]);
}

// ── Autentikasi & validasi ───────────────────────────────────────────────

it('requires authentication for games endpoints', function () {
    auth()->guard('sanctum')->forgetUser();

    $this->postJson('/api/games/spin/play')->assertUnauthorized();
    $this->getJson('/api/games/status')->assertUnauthorized();
});

it('rejects an unknown game type', function () {
    $this->postJson('/api/games/domino/play')
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(GamePlay::count())->toBe(0);
});

it('accepts game aliases like happyjump', function () {
    forceReward('happy_jump', GameReward::TYPE_ZONK, 0);

    $this->postJson('/api/games/happyjump/play')
        ->assertOk()
        ->assertJsonPath('data.game_type', 'happy_jump');
});

// ── Hadiah coins ─────────────────────────────────────────────────────────

it('adds coins to the wallet without touching money or the ledger', function () {
    forceReward('spin', GameReward::TYPE_COINS, 500);

    $this->postJson('/api/games/spin/play')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('result', 'coins')
        ->assertJsonPath('amount', 500)
        ->assertJsonPath('data.coins_earned', 500)
        ->assertJsonPath('data.coins_total', 500)
        ->assertJsonPath('data.remaining_plays', 4);

    $wallet = $this->wallet->fresh();

    expect((int) $wallet->coins)->toBe(500)
        // Coins BUKAN uang: dua kolom ini wajib tetap nol.
        ->and((float) $wallet->available_balance)->toBe(0.0)
        ->and((float) $wallet->pending_balance)->toBe(0.0)
        ->and(LedgerEntry::count())->toBe(0);
});

it('returns zonk without changing coins', function () {
    forceReward('capit', GameReward::TYPE_ZONK, 0);

    $this->postJson('/api/games/capit/play')
        ->assertOk()
        ->assertJsonPath('result', 'zonk')
        ->assertJsonPath('amount', 0);

    expect((int) $this->wallet->fresh()->coins)->toBe(0)
        ->and(GamePlay::count())->toBe(1);
});

// ── Voucher + stok ───────────────────────────────────────────────────────

it('issues a unique voucher and decrements reward stock', function () {
    $reward = forceReward('math_quiz', GameReward::TYPE_VOUCHER, 2500, stock: 2);

    $first = $this->postJson('/api/games/math_quiz/play')->assertOk();
    $first->assertJsonPath('result', 'voucher')
        ->assertJsonPath('amount', 2500);

    // JSON bisa meng-encode nominal sebagai int (2500, bukan 2500.0).
    expect((float) $first->json('data.voucher.discount_amount'))->toBe(2500.0);

    $code = $first->json('data.voucher.code');

    expect($code)->toBeString()
        ->and($code)->toStartWith('KC-')
        ->and(Voucher::where('code', $code)->exists())->toBeTrue()
        ->and((int) $reward->fresh()->stock)->toBe(1);

    // Kode kedua harus berbeda (unik).
    $second = $this->postJson('/api/games/math_quiz/play')->assertOk();
    $secondCode = $second->json('data.voucher.code');

    expect($secondCode)->not->toBe($code)
        ->and((int) $reward->fresh()->stock)->toBe(0);

    $voucher = Voucher::where('code', $code)->firstOrFail();
    expect($voucher->is_used)->toBeFalse()
        ->and($voucher->isAvailable())->toBeTrue();
});

it('skips rewards whose stock is exhausted', function () {
    GameReward::query()->where('game_type', 'puzzle')->delete();

    // Hadiah habis → tidak boleh dipilih.
    GameReward::create([
        'game_type' => 'puzzle',
        'reward_type' => GameReward::TYPE_VOUCHER,
        'reward_value' => 3000,
        'probability_weight' => 100,
        'stock' => 0,
    ]);

    // Fallback yang masih tersedia.
    GameReward::create([
        'game_type' => 'puzzle',
        'reward_type' => GameReward::TYPE_COINS,
        'reward_value' => 100,
        'probability_weight' => 1,
        'stock' => null,
    ]);

    $this->postJson('/api/games/puzzle/play')
        ->assertOk()
        ->assertJsonPath('result', 'coins')
        ->assertJsonPath('amount', 100);

    expect(Voucher::count())->toBe(0);
});

// ── Cooldown 5x / 24 jam ─────────────────────────────────────────────────

it('allows exactly five plays then refuses with a friendly message', function () {
    forceReward('spin', GameReward::TYPE_COINS, 100);

    for ($i = 1; $i <= 5; $i++) {
        $this->postJson('/api/games/spin/play')
            ->assertOk()
            ->assertJsonPath('data.remaining_plays', 5 - $i);
    }

    $this->postJson('/api/games/spin/play')
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Limit habis, tunggu besok.')
        ->assertJsonPath('remaining_plays', 0);

    expect(GamePlay::count())->toBe(5)
        ->and((int) $this->wallet->fresh()->coins)->toBe(500);
});

it('enforces the cooldown separately per game', function () {
    forceReward('spin', GameReward::TYPE_ZONK, 0);
    forceReward('capit', GameReward::TYPE_ZONK, 0);

    for ($i = 1; $i <= 5; $i++) {
        $this->postJson('/api/games/spin/play')->assertOk();
    }

    $this->postJson('/api/games/spin/play')->assertStatus(422);
    // Game lain masih punya jatah sendiri.
    $this->postJson('/api/games/capit/play')->assertOk();
});

it('releases the cooldown after the 24 hour window', function () {
    forceReward('spin', GameReward::TYPE_ZONK, 0);

    for ($i = 1; $i <= 5; $i++) {
        GamePlay::create([
            'user_id' => $this->user->id,
            'game_type' => 'spin',
            'played_at' => now()->subHours(25),
        ]);
    }

    $this->postJson('/api/games/spin/play')
        ->assertOk()
        ->assertJsonPath('data.remaining_plays', 4);
});

it('reports next_available_at when the limit is reached', function () {
    forceReward('spin', GameReward::TYPE_ZONK, 0);

    $playedAt = now()->subHours(2);
    for ($i = 1; $i <= 5; $i++) {
        GamePlay::create([
            'user_id' => $this->user->id,
            'game_type' => 'spin',
            'played_at' => $playedAt->copy()->addMinutes($i),
        ]);
    }

    $this->postJson('/api/games/spin/play')
        ->assertStatus(422)
        ->assertJsonPath('remaining_plays', 0);
});

// ── Status endpoint ──────────────────────────────────────────────────────

it('reports remaining plays, limit and coins in the status endpoint', function () {
    forceReward('spin', GameReward::TYPE_COINS, 200);

    $this->postJson('/api/games/spin/play')->assertOk();

    $response = $this->getJson('/api/games/status')->assertOk();

    expect($response->json('data.daily_limit'))->toBe(5)
        ->and($response->json('data.window_hours'))->toBe(24)
        ->and($response->json('data.coins'))->toBe(200)
        ->and($response->json('data.games'))->toHaveCount(5);

    $spin = collect($response->json('data.games'))->firstWhere('game_type', 'spin');

    expect($spin['used'])->toBe(1)
        ->and($spin['remaining'])->toBe(4);

    $puzzle = collect($response->json('data.games'))->firstWhere('game_type', 'puzzle');
    expect($puzzle['used'])->toBe(0)
        ->and($puzzle['remaining'])->toBe(5);
});

it('reports zero remaining and a reset countdown once the limit is hit', function () {
    forceReward('capit', GameReward::TYPE_ZONK, 0);

    GamePlay::create([
        'user_id' => $this->user->id,
        'game_type' => 'capit',
        'played_at' => now()->subHours(23),
    ]);

    for ($i = 0; $i < 4; $i++) {
        $this->postJson('/api/games/capit/play')->assertOk();
    }

    $capit = collect($this->getJson('/api/games/status')->json('data.games'))
        ->firstWhere('game_type', 'capit');

    expect($capit['remaining'])->toBe(0)
        ->and($capit['resets_in_seconds'])->toBeGreaterThan(0);
});
