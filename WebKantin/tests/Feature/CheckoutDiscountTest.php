<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 18 — KantinCoins & Voucher sebagai potongan harga (TAHAP C).
 *
 * Aturan yang DIJAGA oleh test ini:
 *   • Coins & voucher hanya memotong `total_harga` SEBELUM escrow.
 *   • Tidak pernah menyentuh `available_balance`/`pending_balance` di luar
 *     nominal escrow, dan tidak menambah baris jurnal sendiri.
 *   • Voucher sekali pakai + ditolak bila kedaluwarsa.
 *   • Diskon penuh (total Rp 0) tetap membuat pesanan tanpa error.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'finance.admin_email' => 'admin@ekantin.test',
        'features.coin_to_rupiah' => 100,
    ]);

    $this->student = User::factory()->create();
    $this->owner = User::factory()->create();

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Diskon',
        'is_open' => true,
        'platform_fee_percentage' => 10.00,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Diskon',
        'harga' => 20_000,
    ]);

    $this->studentWallet = Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
        'coins' => 0,
    ]);

    Wallet::create([
        'user_id' => $this->owner->id,
        'role' => Wallet::ROLE_KANTIN,
    ]);
});

function discountPayload(int $menuId, array $extra = []): array
{
    return array_merge([
        // 2 x 20.000 + biaya layanan 2.000 = 42.000
        'nama_pemesan' => 'Siswa Diskon',
        'total_harga' => 42_000,
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Nasi Diskon',
            'harga' => 20_000,
            'jumlah' => 2,
        ]],
    ], $extra);
}

function journalTotals(): array
{
    return [
        'debit' => (float) LedgerEntry::where('type', 'debit')->sum('amount'),
        'credit' => (float) LedgerEntry::where('type', 'credit')->sum('amount'),
    ];
}

// ── 1. Coins ─────────────────────────────────────────────────────────────

it('cuts the price with coins before escrow and never touches available_balance beyond the escrow', function () {
    $this->studentWallet->update(['coins' => 50]); // 50 x Rp 100 = Rp 5.000

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'use_coins' => true,
    ]))->assertStatus(201)->assertJsonPath('success', true);

    $orderId = (int) $response->json('data.id');

    $order = Transaksi::findOrFail($orderId);
    $studentWallet = $this->studentWallet->fresh();
    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();

    // 42.000 - (50 coin x 100) = 37.000
    expect((float) $order->total_harga)->toBe(37_000.0)
        ->and((int) $order->coins_used)->toBe(50)
        ->and((int) $studentWallet->coins)->toBe(0)
        ->and((float) $studentWallet->available_balance)->toBe(63_000.0)
        ->and((float) $kantinWallet->pending_balance)->toBe(37_000.0)
        ->and((float) $response->json('data.potongan_coins'))->toBe(5_000.0);

    // Ledger hanya mencatat uang (bukan coins) dan tetap seimbang.
    $journal = journalTotals();
    expect($journal['debit'])->toBe(37_000.0)
        ->and($journal['credit'])->toBe(37_000.0)
        ->and(LedgerEntry::isBalanced($orderId))->toBeTrue();
});

it('caps coins at the remaining bill and keeps the rest of the coins', function () {
    $this->studentWallet->update(['coins' => 1_000]); // Rp 100.000 potensi diskon

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'use_coins' => true,
    ]))->assertStatus(201);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    // Tagihan 42.000 → hanya 420 coin terpakai, sisa 580 coin tetap milik siswa.
    expect((int) $order->coins_used)->toBe(420)
        ->and((float) $order->total_harga)->toBe(0.0)
        ->and((int) $this->studentWallet->fresh()->coins)->toBe(580);
});

it('does not discount anything when use_coins is false', function () {
    $this->studentWallet->update(['coins' => 100]);

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id))
        ->assertStatus(201);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    expect((float) $order->total_harga)->toBe(42_000.0)
        ->and((int) $order->coins_used)->toBe(0)
        ->and((int) $this->studentWallet->fresh()->coins)->toBe(100);
});

// ── 2. Voucher ───────────────────────────────────────────────────────────

it('applies a voucher once, marks it used, and only journals the discounted amount', function () {
    $voucher = Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-ABCD-1234',
        'discount_amount' => 5_000,
        'is_used' => false,
        'expired_at' => now()->addDays(10),
    ]);

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => 'kc-abcd-1234', // huruf kecil tetap diterima
    ]))->assertStatus(201);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    expect((float) $order->total_harga)->toBe(37_000.0)
        ->and((float) $order->voucher_discount)->toBe(5_000.0)
        ->and($order->voucher_code)->toBe('KC-ABCD-1234')
        ->and((bool) $voucher->fresh()->is_used)->toBeTrue()
        ->and(journalTotals())->toBe(['debit' => 37_000.0, 'credit' => 37_000.0]);

    // Voucher sekali pakai: percobaan kedua ditolak dan tidak ada pesanan baru.
    $before = Transaksi::count();

    $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => $voucher->code,
    ]))->assertStatus(422);

    expect(Transaksi::count())->toBe($before);
});

it('rejects an expired voucher', function () {
    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-EXPIRED-1',
        'discount_amount' => 5_000,
        'is_used' => false,
        'expired_at' => now()->subHour(),
    ]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => 'KC-EXPIRED-1',
    ]))->assertStatus(422);

    expect(Transaksi::count())->toBe(0)
        ->and(LedgerEntry::count())->toBe(0);
});

it('rejects a voucher that belongs to another user', function () {
    Voucher::create([
        'user_id' => $this->owner->id,
        'code' => 'KC-OTHER-9999',
        'discount_amount' => 5_000,
        'is_used' => false,
        'expired_at' => now()->addDay(),
    ]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => 'KC-OTHER-9999',
    ]))->assertStatus(422);

    expect(Transaksi::count())->toBe(0);
});

// ── 3. Kombinasi voucher + coins & diskon penuh ──────────────────────────

it('combines voucher then coins, journaling only the money actually held', function () {
    $this->studentWallet->update(['coins' => 20]); // Rp 2.000

    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-COMBO-7777',
        'discount_amount' => 10_000,
        'is_used' => false,
        'expired_at' => now()->addDay(),
    ]);

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'use_coins' => true,
        'voucher_code' => 'KC-COMBO-7777',
    ]))->assertStatus(201);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    // 42.000 - 10.000 (voucher) - 2.000 (20 coins) = 30.000
    expect((float) $order->total_harga)->toBe(30_000.0)
        ->and((int) $order->coins_used)->toBe(20)
        ->and((float) $order->voucher_discount)->toBe(10_000.0)
        ->and((int) $this->studentWallet->fresh()->coins)->toBe(0)
        ->and(journalTotals())->toBe(['debit' => 30_000.0, 'credit' => 30_000.0]);
});

it('creates a zero-total order without escrow or journal when the discount covers everything', function () {
    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-FULL-0000',
        'discount_amount' => 50_000,
        'is_used' => false,
        'expired_at' => now()->addDay(),
    ]);

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => 'KC-FULL-0000',
    ]))->assertStatus(201)->assertJsonPath('success', true);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    expect((float) $order->total_harga)->toBe(0.0)
        ->and((float) $order->voucher_discount)->toBe(42_000.0) // dibatasi tagihan
        ->and(LedgerEntry::count())->toBe(0)
        ->and((float) $this->studentWallet->fresh()->available_balance)->toBe(100_000.0)
        ->and((float) Wallet::where('user_id', $this->owner->id)->value('pending_balance'))->toBe(0.0);
});

it('rejects an unknown voucher code before creating anything', function () {
    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', discountPayload($this->menu->id, [
        'voucher_code' => 'KC-MISSING-1',
    ]))->assertStatus(422);

    expect(Transaksi::count())->toBe(0)
        ->and(LedgerEntry::count())->toBe(0)
        ->and((int) $this->studentWallet->fresh()->coins)->toBe(0);
});

it('applies coins on the qris checkout path too, without touching escrow or ledger', function () {
    $this->studentWallet->update(['coins' => 30]); // Rp 3.000

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/checkout', array_merge(
        discountPayload($this->menu->id, ['use_coins' => true]),
        ['metode_pembayaran' => 'QRIS']
    ))->assertCreated()->assertJsonPath('success', true);

    $order = Transaksi::findOrFail((int) $response->json('data.id'));

    // 42.000 - 3.000 = 39.000, coins habis, QRIS tidak melewati escrow.
    expect((float) $order->total_harga)->toBe(39_000.0)
        ->and((int) $order->coins_used)->toBe(30)
        ->and((int) $this->studentWallet->fresh()->coins)->toBe(0)
        ->and(LedgerEntry::count())->toBe(0)
        ->and((float) $this->studentWallet->fresh()->available_balance)->toBe(100_000.0);
});

// ── 4. Endpoint voucher untuk UI checkout ────────────────────────────────

it('lists only available vouchers plus the coin balance', function () {
    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-LIVE-1111',
        'discount_amount' => 5_000,
        'is_used' => false,
        'expired_at' => now()->addDay(),
    ]);
    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-USED-2222',
        'discount_amount' => 5_000,
        'is_used' => true,
    ]);
    $this->studentWallet->update(['coins' => 123]);

    Sanctum::actingAs($this->student);

    $response = $this->getJson('/api/vouchers')->assertOk()->assertJsonPath('success', true);

    expect($response->json('data.coins'))->toBe(123)
        ->and($response->json('data.coin_to_rupiah'))->toBe(100)
        ->and($response->json('data.vouchers'))->toHaveCount(1)
        ->and($response->json('data.vouchers.0.code'))->toBe('KC-LIVE-1111');
});

it('validates a voucher code for the checkout preview', function () {
    Voucher::create([
        'user_id' => $this->student->id,
        'code' => 'KC-PREVIEW-9',
        'discount_amount' => 7_500,
        'is_used' => false,
        'expired_at' => now()->addDay(),
    ]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/vouchers/validate', ['code' => 'kc-preview-9'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.discount_amount', 7_500);

    $this->postJson('/api/vouchers/validate', ['code' => 'KC-NOPE-000'])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});
