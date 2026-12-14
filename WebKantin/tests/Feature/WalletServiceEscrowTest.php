<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 4.4 — Top-up berjurnal, payWithWallet via escrow, dan migrasi saldo lama.
 *
 * Aturan yang dijaga: setiap mutasi saldo punya pasangan jurnal, dan kolom
 * legacy `balance` hanya menjadi cermin `available_balance`.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->student = User::factory()->create();
    $this->owner = User::factory()->create();

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Uji',
        'is_open' => true,
        'platform_fee_percentage' => 10.00,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Uji',
        'harga' => 20_000,
    ]);
});

function globalJournal(): array
{
    return [
        'debit' => (float) LedgerEntry::where('type', 'debit')->sum('amount'),
        'credit' => (float) LedgerEntry::where('type', 'credit')->sum('amount'),
    ];
}

// ── 1. WalletService::topUp ──────────────────────────────────────────────

it('tops up through the journal instead of writing balance directly', function () {
    $service = app(WalletService::class);

    [$wallet, $transaction] = $service->topUp($this->student->id, 75_000);

    expect((float) $wallet->available_balance)->toBe(75_000.0)
        // kolom legacy = cermin, bukan sumber kebenaran
        ->and((float) $wallet->balance)->toBe(75_000.0)
        ->and($transaction->type)->toBe('topup');

    $journal = globalJournal();
    expect($journal['debit'])->toBe(75_000.0)
        ->and($journal['credit'])->toBe(75_000.0)
        ->and(LedgerEntry::count())->toBe(2);

    // Debit masuk ke dompet suspense, kredit ke dompet siswa.
    $suspense = $service->suspenseWallet()->fresh();
    expect((float) $suspense->available_balance)->toBe(-75_000.0);
});

it('accumulates repeated top-ups correctly', function () {
    $service = app(WalletService::class);

    $service->topUp($this->student->id, 25_000);
    $wallet = $service->topUp($this->student->id, 15_000)[0];

    expect((float) $wallet->available_balance)->toBe(40_000.0)
        ->and((float) $wallet->balance)->toBe(40_000.0);

    $journal = globalJournal();
    expect($journal['debit'])->toBe($journal['credit']);
});

it('rejects a non-positive top-up', function () {
    $service = app(WalletService::class);

    expect(fn () => $service->topUp($this->student->id, 0))->toThrow(RuntimeException::class);
    expect(fn () => $service->topUp($this->student->id, -5_000))->toThrow(RuntimeException::class);
});

it('tops up through the API endpoint with a balanced journal', function () {
    Sanctum::actingAs($this->student);

    $this->postJson('/api/wallet/topup', ['amount' => 50_000])
        ->assertStatus(201)
        ->assertJsonPath('success', true);

    $wallet = Wallet::where('user_id', $this->student->id)->firstOrFail();

    expect((float) $wallet->available_balance)->toBe(50_000.0)
        ->and((float) $wallet->balance)->toBe(50_000.0)
        ->and(globalJournal()['debit'])->toBe(globalJournal()['credit']);
});

// ── 2. payWithWallet memakai escrow ──────────────────────────────────────

function walletCheckoutPayload(int $menuId, float $total = 42_000): array
{
    return [
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => $total,
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Nasi Uji',
            'harga' => 20_000,
            'jumlah' => 2,
        ]],
    ];
}

it('holds escrow instead of decrementing balance on wallet checkout', function () {
    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
    ]);
    Wallet::create([
        'user_id' => $this->owner->id,
        'role' => Wallet::ROLE_KANTIN,
    ]);

    Sanctum::actingAs($this->student);

    $response = $this->postJson('/api/orders/pay-with-wallet', walletCheckoutPayload($this->menu->id))
        ->assertStatus(201)
        ->assertJsonPath('success', true);

    $orderId = (int) $response->json('data.id');

    $studentWallet = Wallet::where('user_id', $this->student->id)->firstOrFail();
    $kantinWallet = Wallet::where('user_id', $this->owner->id)->firstOrFail();

    // 2 x 20.000 + biaya layanan 2.000
    expect((float) $studentWallet->available_balance)->toBe(58_000.0)
        ->and((float) $kantinWallet->pending_balance)->toBe(42_000.0)
        ->and(LedgerEntry::isBalanced($orderId))->toBeTrue()
        // jejak riwayat wallet untuk aplikasi Android tetap ada
        ->and(WalletTransaction::where('wallet_id', $studentWallet->id)->where('type', 'payment')->exists())->toBeTrue();
});

it('returns 422 when available_balance is not enough', function () {
    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 5_000,
    ]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', walletCheckoutPayload($this->menu->id))
        ->assertStatus(422);

    // Tidak ada pesanan maupun jurnal yang tertinggal.
    expect(Transaksi::count())->toBe(0)
        ->and(LedgerEntry::count())->toBe(0)
        ->and((float) Wallet::where('user_id', $this->student->id)->value('available_balance'))->toBe(5_000.0);
});

it('does not create escrow when the kantin is closed', function () {
    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
    ]);
    $this->kantin->update(['is_open' => false]);

    Sanctum::actingAs($this->student);

    $this->postJson('/api/orders/pay-with-wallet', walletCheckoutPayload($this->menu->id))
        ->assertStatus(422);

    expect(LedgerEntry::count())->toBe(0);
});

// ── 3. Command migrasi saldo lama ─────────────────────────────────────────

it('migrates only the unmigrated legacy amount and records an adjustment', function () {
    // Saldo legacy 150.000, tetapi baru 50.000 yang sudah ada di available.
    $wallet = Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'balance' => 150_000,
        'available_balance' => 50_000,
    ]);

    $this->artisan('finance:migrate-balance')->assertSuccessful();

    $wallet->refresh();

    expect((float) $wallet->available_balance)->toBe(150_000.0)
        ->and((float) $wallet->balance)->toBe(150_000.0);

    $journal = globalJournal();
    expect($journal['debit'])->toBe(100_000.0)
        ->and($journal['credit'])->toBe(100_000.0);
});

it('is idempotent when the migration runs twice', function () {
    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'balance' => 80_000,
        'available_balance' => 0,
    ]);

    $this->artisan('finance:migrate-balance')->assertSuccessful();
    $afterFirst = (float) Wallet::where('user_id', $this->student->id)->value('available_balance');

    $this->artisan('finance:migrate-balance')->assertSuccessful();
    $afterSecond = (float) Wallet::where('user_id', $this->student->id)->value('available_balance');

    expect($afterFirst)->toBe(80_000.0)
        ->and($afterSecond)->toBe(80_000.0)
        ->and(globalJournal()['debit'])->toBe(globalJournal()['credit']);
});

it('does nothing when every wallet is already migrated', function () {
    Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'balance' => 30_000,
        'available_balance' => 30_000,
    ]);

    $this->artisan('finance:migrate-balance')
        ->expectsOutputToContain('dilewati')
        ->assertSuccessful();

    expect(LedgerEntry::count())->toBe(0);
});

it('supports a dry run without changing data', function () {
    $wallet = Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'balance' => 90_000,
        'available_balance' => 0,
    ]);

    $this->artisan('finance:migrate-balance', ['--dry-run' => true])->assertSuccessful();

    expect((float) $wallet->fresh()->available_balance)->toBe(0.0)
        ->and(LedgerEntry::count())->toBe(0);
});
