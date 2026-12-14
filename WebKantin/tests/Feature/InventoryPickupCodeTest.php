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
 * Fase 5.2 — Smart Inventory (anti-overselling) & Pickup Code.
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
        'sla_accept_minutes' => 5,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Uji',
        'harga' => 20_000,
        'stok' => 5,
    ]);
});

function checkoutPayload(int $menuId, int $qty = 2, float $total = 42_000): array
{
    return [
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => $total,
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Nasi Uji',
            'harga' => 20_000,
            'jumlah' => $qty,
        ]],
    ];
}

// ── Smart Inventory ──────────────────────────────────────────────────────

it('decrements stock on a successful checkout', function () {
    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', checkoutPayload($this->menu->id, 2))
        ->assertStatus(201);

    expect((int) $this->menu->fresh()->stok)->toBe(3);
});

it('rejects checkout when stock is insufficient and rolls everything back', function () {
    $this->menu->update(['stok' => 1]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', checkoutPayload($this->menu->id, 2))
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'Stok habis'));

    // Stok tidak berkurang, tidak ada pesanan, tidak ada jurnal.
    expect((int) $this->menu->fresh()->stok)->toBe(1)
        ->and(Transaksi::count())->toBe(0)
        ->and(LedgerEntry::count())->toBe(0)
        // saldo siswa juga tidak berubah
        ->and((float) Wallet::where('user_id', $this->student->id)->value('available_balance'))->toBe(100_000.0);
});

it('blocks the last unit from being sold twice', function () {
    $this->menu->update(['stok' => 1]);

    Sanctum::actingAs($this->student);
    $this->postJson('/api/orders/pay-with-wallet', checkoutPayload($this->menu->id, 1, 22_000))->assertStatus(201);

    expect((int) $this->menu->fresh()->stok)->toBe(0);

    // Pembeli kedua tidak bisa lagi.
    $other = User::factory()->create();
    Wallet::create([
        'user_id' => $other->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
    ]);
    Sanctum::actingAs($other);

    $this->postJson('/api/orders/pay-with-wallet', checkoutPayload($this->menu->id, 1, 22_000))
        ->assertStatus(422);

    expect((int) $this->menu->fresh()->stok)->toBe(0);
});

it('treats a null stock as unlimited', function () {
    $this->menu->update(['stok' => null]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', checkoutPayload($this->menu->id, 2))
        ->assertStatus(201);

    expect($this->menu->fresh()->stok)->toBeNull();
});

// ── Pickup Code ──────────────────────────────────────────────────────────

function readyOrder(int $studentId, int $menuId, string $status = 'TIBA'): Transaksi
{
    return Transaksi::create([
        'user_id' => $studentId,
        'nama_siswa' => 'Siswa Uji',
        'alamat' => 'Alamat',
        'menu_pesanan' => 'Nasi Uji',
        'jumlah' => 1,
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => 20_000,
        'status' => $status,
        'payment_status' => 'PAID',
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Nasi Uji',
            'harga' => 20_000,
            'jumlah' => 1,
        ]],
    ]);
}

it('generates a pickup code when the order becomes READY', function () {
    $order = readyOrder($this->student->id, $this->menu->id, 'PENDING');

    // Fase 5.4 — endpoint ubah status memerlukan token kantin terkait.
    Sanctum::actingAs($this->owner);

    // PENDING → DIKEMAS → TRANSIT → TIBA
    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'DIKEMAS'])->assertOk();
    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'TRANSIT'])->assertOk();

    expect($order->fresh()->pickup_code)->toBeNull();

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'TIBA'])->assertOk();

    $code = $order->fresh()->pickup_code;

    expect($code)->not->toBeNull()
        ->and($code)->toMatch('/^[A-Z]-\d{3}$/');
});

it('requires a matching pickup code when the kantin completes the order', function () {
    $order = readyOrder($this->student->id, $this->menu->id, 'TIBA');
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 20_000, $order->id);
    $order->update(['pickup_code' => 'A-042']);

    Sanctum::actingAs($this->owner);

    // tanpa kode
    $this->postJson("/api/orders/{$order->id}/complete")
        ->assertStatus(422)
        ->assertJsonPath('requires_pickup_code', true);

    // kode salah
    $this->postJson("/api/orders/{$order->id}/complete", ['pickup_code' => 'B-999'])
        ->assertStatus(422);

    expect($order->fresh()->status)->toBe('TIBA');

    // kode benar
    $this->postJson("/api/orders/{$order->id}/complete", ['pickup_code' => 'a-042'])
        ->assertOk()
        ->assertJsonPath('data.status', 'COMPLETED')
        ->assertJsonPath('data.pickup_code', 'A-042');

    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();

    expect((float) $kantinWallet->available_balance)->toBe(18_000.0)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue();
});

it('does not require a pickup code when the student completes the order', function () {
    $order = readyOrder($this->student->id, $this->menu->id, 'TIBA');
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 20_000, $order->id);

    Sanctum::actingAs($this->student);

    $this->postJson("/api/orders/{$order->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'COMPLETED');
});

it('refuses kantin completion when the order has no pickup code yet', function () {
    $order = readyOrder($this->student->id, $this->menu->id, 'TIBA');

    Sanctum::actingAs($this->owner);

    $this->postJson("/api/orders/{$order->id}/complete", ['pickup_code' => 'A-042'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Pesanan belum memiliki kode pickup (status belum READY).');
});
