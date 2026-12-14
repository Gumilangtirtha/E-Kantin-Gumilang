<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 4.3 — Integrasi Escrow ke API & Web Admin.
 *
 * Memeriksa: settlement saat pesanan selesai, refund saat dibatalkan,
 * idempotensi, keamanan panel admin, dan bahwa jurnal tetap seimbang.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->finance = new FinancialService;

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->student = User::factory()->create();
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
        'sla_accept_minutes' => 3,
        'sla_prepare_minutes' => 20,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Uji',
        'harga' => 50_000,
    ]);
});

function makeOrder(int $studentId, int $menuId, float $total = 50_000, string $status = 'DIKEMAS'): Transaksi
{
    return Transaksi::create([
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
}

// ── POST /api/orders/{id}/complete ───────────────────────────────────────

it('settles escrow to the kantin with the kantin-specific fee on complete', function () {
    $order = makeOrder($this->student->id, $this->menu->id);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'COMPLETED')
        ->assertJsonPath('data.settlement.fee_percentage', 10)
        ->assertJsonPath('data.settlement.platform_fee', 5000)
        ->assertJsonPath('data.settlement.net_to_kantin', 45000);

    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();
    $adminWallet = Wallet::where('user_id', $this->admin->id)->firstOrFail();

    expect((float) $kantinWallet->pending_balance)->toBe(0.0)
        ->and((float) $kantinWallet->available_balance)->toBe(45_000.0)
        ->and((float) $adminWallet->available_balance)->toBe(5_000.0)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue()
        ->and($order->fresh()->status)->toBe('COMPLETED');
});

it('does not settle twice when complete is called repeatedly', function () {
    $order = makeOrder($this->student->id, $this->menu->id);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/complete")->assertOk();
    $this->postJson("/api/orders/{$order->id}/complete")->assertOk();

    $adminWallet = Wallet::where('user_id', $this->admin->id)->firstOrFail();

    // Komisi tetap satu kali.
    expect((float) $adminWallet->available_balance)->toBe(5_000.0)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue();
});

it('completes an order without escrow (e.g. Midtrans) without touching the ledger', function () {
    $order = makeOrder($this->student->id, $this->menu->id);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'COMPLETED')
        ->assertJsonPath('data.settlement', null);

    expect(LedgerEntry::count())->toBe(0);
});

// ── POST /api/orders/{id}/cancel ─────────────────────────────────────────

it('refunds escrow to the student and marks the order CANCELLED', function () {
    $order = makeOrder($this->student->id, $this->menu->id);
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 50_000, $order->id);

    expect((float) Wallet::where('user_id', $this->student->id)->value('available_balance'))->toBe(50_000.0);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'CANCELLED');

    $studentWallet = Wallet::where('user_id', $this->student->id)->firstOrFail();
    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();

    expect((float) $studentWallet->available_balance)->toBe(100_000.0)
        ->and((float) $kantinWallet->pending_balance)->toBe(0.0)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue()
        ->and($order->fresh()->status)->toBe('CANCELLED');
});

it('refuses to cancel an already completed order', function () {
    $order = makeOrder($this->student->id, $this->menu->id, 50_000, 'COMPLETED');

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/cancel")->assertStatus(422);
});

it('requires authentication for complete and cancel', function () {
    $order = makeOrder($this->student->id, $this->menu->id);

    $this->postJson("/api/orders/{$order->id}/complete")->assertUnauthorized();
    $this->postJson("/api/orders/{$order->id}/cancel")->assertUnauthorized();
});

// ── Web Admin (Fase 4.3) ─────────────────────────────────────────────────

it('blocks non-admin users from the kantin settings page', function () {
    $this->actingAs($this->owner)
        ->get('/kantins')
        ->assertForbidden();
});

it('lets the admin open the kantin settings page and update fee and SLA', function () {
    $this->actingAs($this->admin)->get('/kantins')->assertOk();

    $this->actingAs($this->admin)
        ->put("/kantins/{$this->kantin->id}", [
            'nama' => 'Kantin Uji',
            'deskripsi' => 'Deskripsi',
            'is_open' => 1,
            'hari_libur' => null,
            'platform_fee_percentage' => 7.25,
            'sla_accept_minutes' => 4,
            'sla_prepare_minutes' => 25,
        ])
        ->assertRedirect(route('kantins.index'));

    $kantin = $this->kantin->fresh();

    expect((float) $kantin->platform_fee_percentage)->toBe(7.25)
        ->and($kantin->sla_accept_minutes)->toBe(4)
        ->and($kantin->sla_prepare_minutes)->toBe(25);
});

it('toggles is_open from the admin panel', function () {
    $this->actingAs($this->admin)
        ->patchJson("/kantins/{$this->kantin->id}/toggle-open")
        ->assertOk()
        ->assertJsonPath('is_open', false);

    expect($this->kantin->fresh()->is_open)->toBeFalse();
});
