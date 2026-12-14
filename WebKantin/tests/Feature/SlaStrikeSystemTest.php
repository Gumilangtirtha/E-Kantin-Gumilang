<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Strike;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 5.1 — SLA, auto-cancel, no-show, dan sistem strike.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'finance.admin_email' => 'admin@ekantin.test',
        'finance.strike_limit' => 3,
        'finance.strike_ttl_days' => 30,
    ]);

    $this->finance = new FinancialService;

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->student = User::factory()->create(['password' => bcrypt('secret123')]);
    $this->owner = User::factory()->create();

    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
    ]);
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_KANTIN]);
    Wallet::create(['user_id' => $this->admin->id, 'role' => Wallet::ROLE_ADMIN]);

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Uji',
        'is_open' => true,
        'platform_fee_percentage' => 10.00,
        'sla_accept_minutes' => 2,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Uji',
        'harga' => 50_000,
    ]);
});

function makeStrikeOrder(?int $studentId, int $menuId, string $status = 'PENDING', int $minutesAgo = 0, float $total = 50_000): Transaksi
{
    $order = Transaksi::create([
        'user_id' => $studentId,
        'nama_siswa' => 'Siswa Uji',
        'alamat' => 'Alamat',
        'menu_pesanan' => 'Nasi Uji',
        'jumlah' => 1,
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => $total,
        'status' => $status,
        'payment_status' => 'PAID',
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Nasi Uji',
            'harga' => $total,
            'jumlah' => 1,
        ]],
    ]);

    if ($minutesAgo > 0) {
        $order->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();
    }

    return $order->refresh();
}

function strikeCount(int $userId): int
{
    return Strike::where('user_id', $userId)->count();
}

// ── Sistem sanksi ────────────────────────────────────────────────────────

it('bans an account once it has three active strikes', function () {
    expect(Strike::isBanned($this->student->id))->toBeFalse();

    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Pelanggaran 1');
    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Pelanggaran 2');

    expect(Strike::isBanned($this->student->id))->toBeFalse()
        ->and(Strike::activeCount($this->student->id))->toBe(2);

    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Pelanggaran 3');

    expect(Strike::isBanned($this->student->id))->toBeTrue()
        ->and(Strike::bannedUntil($this->student->id))->not->toBeNull();
});

it('ignores expired strikes when counting', function () {
    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Lama 1');
    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Lama 2');

    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Kedaluwarsa')->update([
        'expired_at' => now()->subDay(),
    ]);

    expect(Strike::activeCount($this->student->id))->toBe(2)
        ->and(Strike::isBanned($this->student->id))->toBeFalse();
});

// ── Command orders:auto-cancel ───────────────────────────────────────────

it('cancels PENDING orders past the kantin SLA, refunds escrow and strikes the kantin', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'PENDING', 10);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    expect((float) Wallet::where('user_id', $this->student->id)->value('available_balance'))->toBe(50_000.0);

    $this->artisan('orders:auto-cancel')->assertSuccessful();

    expect($order->fresh()->status)->toBe('CANCELLED')
        // dana siswa kembali
        ->and((float) Wallet::where('user_id', $this->student->id)->value('available_balance'))->toBe(100_000.0)
        // strike untuk kantin
        ->and(strikeCount($this->owner->id))->toBe(1)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue();
});

it('leaves PENDING orders that are still within the SLA', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'PENDING', 0);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    $this->artisan('orders:auto-cancel')->assertSuccessful();

    expect($order->fresh()->status)->toBe('PENDING')
        ->and(strikeCount($this->owner->id))->toBe(0);
});

it('does not touch orders that the kantin already accepted', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'DIKEMAS', 60);

    $this->artisan('orders:auto-cancel')->assertSuccessful();

    expect($order->fresh()->status)->toBe('DIKEMAS')
        ->and(strikeCount($this->owner->id))->toBe(0);
});

it('supports a dry run without cancelling anything', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'PENDING', 30);

    $this->artisan('orders:auto-cancel', ['--dry-run' => true])->assertSuccessful();

    expect($order->fresh()->status)->toBe('PENDING')
        ->and(strikeCount($this->owner->id))->toBe(0);
});

// ── POST /api/orders/{id}/no-show ────────────────────────────────────────

it('settles escrow to the kantin and strikes the student on no-show', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'TIBA', 5);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    Sanctum::actingAs($this->owner);

    $this->postJson("/api/orders/{$order->id}/no-show")
        ->assertOk()
        ->assertJsonPath('data.status', 'COMPLETED')
        ->assertJsonPath('data.settlement.net_to_kantin', 45000)
        ->assertJsonPath('data.student_strikes', 1);

    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();
    $adminWallet = Wallet::where('user_id', $this->admin->id)->firstOrFail();

    expect((float) $kantinWallet->available_balance)->toBe(45_000.0)
        ->and((float) $adminWallet->available_balance)->toBe(5_000.0)
        ->and((float) $kantinWallet->pending_balance)->toBe(0.0)
        ->and(strikeCount($this->student->id))->toBe(1)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue();
});

it('rejects no-show for orders that are not ready yet', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'PENDING', 1);

    Sanctum::actingAs($this->owner);

    $this->postJson("/api/orders/{$order->id}/no-show")->assertStatus(422);

    expect($order->fresh()->status)->toBe('PENDING')
        ->and(strikeCount($this->student->id))->toBe(0);
});

it('forbids no-show by someone who is not the kantin owner or admin', function () {
    $order = makeStrikeOrder($this->student->id, $this->menu->id, 'TIBA', 5);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/no-show")->assertForbidden();
});

// ── Blokir login & checkout ──────────────────────────────────────────────

it('blocks login for a banned account', function () {
    foreach (range(1, 3) as $i) {
        Strike::give($this->student->id, Strike::ROLE_SISWA, "Pelanggaran $i");
    }

    Cache::put('captcha:tok-ban', '42', 600);

    $this->postJson('/api/login', [
        'email' => $this->student->email,
        'password' => 'secret123',
        'captcha_token' => 'tok-ban',
        'captcha_answer' => '42',
        'device_name' => 'Uji',
    ])
        ->assertStatus(403)
        ->assertJsonPath('banned', true)
        ->assertJsonPath('message', 'Akun Anda dibekukan sementara karena melanggar aturan.');
});

it('still lets a non-banned account log in', function () {
    Cache::put('captcha:tok-ok', '42', 600);

    $this->postJson('/api/login', [
        'email' => $this->student->email,
        'password' => 'secret123',
        'captcha_token' => 'tok-ok',
        'captcha_answer' => '42',
        'device_name' => 'Uji',
    ])->assertOk()->assertJsonPath('success', true);
});

it('blocks checkout for a banned account', function () {
    foreach (range(1, 3) as $i) {
        Strike::give($this->student->id, Strike::ROLE_SISWA, "Pelanggaran $i");
    }

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', [
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => 42_000,
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $this->menu->id,
            'nama_menu' => 'Nasi Uji',
            'harga' => 20_000,
            'jumlah' => 2,
        ]],
    ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'Akun Anda dibekukan sementara karena melanggar aturan.');

    expect(Transaksi::count())->toBe(0);
});
