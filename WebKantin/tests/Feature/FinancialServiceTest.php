<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Fase 4.2 — FinancialService (Escrow + Double-Entry Ledger).
 *
 * Setiap test memeriksa tiga hal sekaligus:
 *   1. saldo berpindah ke kolom yang benar,
 *   2. baris jurnal tercatat untuk kedua sisi,
 *   3. ATURAN EMAS terpenuhi (total debit == total kredit).
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new FinancialService;

    $this->student = User::factory()->create();
    $this->kantinOwner = User::factory()->create();
    $this->admin = User::factory()->create();

    $this->studentWallet = Wallet::create([
        'user_id' => $this->student->id,
        'role' => Wallet::ROLE_SISWA,
        'available_balance' => 100_000,
    ]);

    $this->kantinWallet = Wallet::create([
        'user_id' => $this->kantinOwner->id,
        'role' => Wallet::ROLE_KANTIN,
    ]);

    $this->adminWallet = Wallet::create([
        'user_id' => $this->admin->id,
        'role' => Wallet::ROLE_ADMIN,
    ]);

    $this->kantin = Kantin::create([
        'user_id' => $this->kantinOwner->id,
        'nama' => 'Kantin Uji',
        'is_open' => true,
        'platform_fee_percentage' => 5.00,
    ]);

    $this->transaksi = Transaksi::create([
        'nama_siswa' => 'Siswa Uji',
        'alamat' => 'Alamat',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'nama_pemesan' => 'Siswa Uji',
        'total_harga' => 100_000,
        'status' => 'MENUNGGU',
        'detail_pesanan' => [],
    ]);
});

function balances(): array
{
    return [
        'student_available' => (float) test()->studentWallet->fresh()->available_balance,
        'kantin_pending' => (float) test()->kantinWallet->fresh()->pending_balance,
        'kantin_available' => (float) test()->kantinWallet->fresh()->available_balance,
        'admin_available' => (float) test()->adminWallet->fresh()->available_balance,
    ];
}

// ── 1. holdEscrow ────────────────────────────────────────────────────────

it('moves student funds into kantin escrow and keeps the journal balanced', function () {
    $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        60_000,
        $this->transaksi->id
    );

    expect(balances())->toMatchArray([
        'student_available' => 40_000.0,
        'kantin_pending' => 60_000.0,
        'kantin_available' => 0.0,
    ]);

    expect(LedgerEntry::totalDebit($this->transaksi->id))->toBe(60_000.0)
        ->and(LedgerEntry::totalCredit($this->transaksi->id))->toBe(60_000.0)
        ->and(LedgerEntry::isBalanced($this->transaksi->id))->toBeTrue();
});

it('refuses escrow when the kantin is closed', function () {
    $this->kantin->update(['is_open' => false]);

    expect(fn () => $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        10_000,
        $this->transaksi->id
    ))->toThrow(RuntimeException::class, 'Kantin sedang tutup');

    // Tidak ada dana yang berpindah maupun jurnal yang tertulis.
    expect(balances()['student_available'])->toBe(100_000.0)
        ->and($this->kantinWallet->fresh()->pending_balance)->toEqual(0)
        ->and(LedgerEntry::count())->toBe(0);
});

it('refuses escrow when the student balance is insufficient', function () {
    expect(fn () => $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        150_000,
        $this->transaksi->id
    ))->toThrow(RuntimeException::class);

    expect(balances()['student_available'])->toBe(100_000.0)
        ->and($this->kantinWallet->fresh()->pending_balance)->toEqual(0)
        ->and(LedgerEntry::count())->toBe(0);
});

// ── 2. settleTransaction ─────────────────────────────────────────────────

it('releases escrow, deducts the kantin-specific fee and credits the platform', function () {
    // Komisi khusus kantin ini: 7.5% (bukan default 5%)
    $this->kantin->update(['platform_fee_percentage' => 7.50]);

    $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        100_000,
        $this->transaksi->id
    );

    $this->service->settleTransaction(
        $this->kantinOwner->id,
        $this->admin->id,
        100_000,
        $this->transaksi->id
    );

    // fee = 100.000 * 7.5% = 7.500 ; net = 92.500
    expect(balances())->toMatchArray([
        'kantin_pending' => 0.0,
        'kantin_available' => 92_500.0,
        'admin_available' => 7_500.0,
    ]);

    // Jurnal kumulatif satu transaksi tetap seimbang:
    // debit = 100.000 (siswa) + 100.000 (escrow) = 200.000
    // credit = 100.000 (escrow) + 92.500 + 7.500 = 200.000
    expect(LedgerEntry::totalDebit($this->transaksi->id))->toBe(200_000.0)
        ->and(LedgerEntry::totalCredit($this->transaksi->id))->toBe(200_000.0)
        ->and(LedgerEntry::isBalanced($this->transaksi->id))->toBeTrue();
});

it('falls back to the global fee when the kantin is not linked to the user', function () {
    $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        100_000,
        $this->transaksi->id
    );

    // User yang tidak memiliki kantin → komisi global 5%
    $orphan = User::factory()->create();
    Wallet::create(['user_id' => $orphan->id, 'role' => Wallet::ROLE_KANTIN]);

    // Pindahkan escrow ke dompet orphan untuk menguji jalur fallback.
    $this->kantinWallet->update(['pending_balance' => 0]);
    Wallet::where('user_id', $orphan->id)->update(['pending_balance' => 100_000]);

    $this->service->settleTransaction(
        $orphan->id,
        $this->admin->id,
        100_000,
        $this->transaksi->id
    );

    expect((float) Wallet::where('user_id', $orphan->id)->value('available_balance'))->toBe(95_000.0)
        ->and((float) $this->adminWallet->fresh()->available_balance)->toBe(5_000.0)
        ->and(LedgerEntry::isBalanced($this->transaksi->id))->toBeTrue();
});

it('refuses settlement when escrow is insufficient', function () {
    expect(fn () => $this->service->settleTransaction(
        $this->kantinOwner->id,
        $this->admin->id,
        50_000,
        $this->transaksi->id
    ))->toThrow(RuntimeException::class, 'Dana escrow kantin tidak mencukupi untuk pelunasan.');
});

// ── 3. refundEscrow ──────────────────────────────────────────────────────

it('returns escrow funds to the student on refund', function () {
    $this->service->holdEscrow(
        $this->student->id,
        $this->kantin->id,
        40_000,
        $this->transaksi->id
    );

    $this->service->refundEscrow(
        $this->student->id,
        $this->kantinOwner->id,
        40_000,
        $this->transaksi->id
    );

    expect(balances())->toMatchArray([
        'student_available' => 100_000.0,
        'kantin_pending' => 0.0,
        'kantin_available' => 0.0,
    ]);

    expect(LedgerEntry::isBalanced($this->transaksi->id))->toBeTrue();
});

it('refuses refund larger than the escrow balance', function () {
    expect(fn () => $this->service->refundEscrow(
        $this->student->id,
        $this->kantinOwner->id,
        10_000,
        $this->transaksi->id
    ))->toThrow(RuntimeException::class);
});

// ── Rekonsiliasi ─────────────────────────────────────────────────────────

it('keeps every wallet derivable from the journal after a full lifecycle', function () {
    // Saldo awal dicatat dulu: rekonsiliasi yang benar adalah
    //   saldo_akhir == saldo_awal + (kredit − debit)
    // karena saldo awal di sini diisi langsung (top-up belum dijurnal oleh
    // FinancialService — itu tugas WalletController pada tahap berikutnya).
    $wallets = [$this->studentWallet, $this->kantinWallet, $this->adminWallet];

    $opening = [];
    foreach ($wallets as $wallet) {
        $opening[$wallet->id] = round(
            (float) $wallet->available_balance + (float) $wallet->pending_balance,
            2
        );
    }

    $this->service->holdEscrow($this->student->id, $this->kantin->id, 80_000, $this->transaksi->id);
    $this->service->settleTransaction($this->kantinOwner->id, $this->admin->id, 80_000, $this->transaksi->id);

    foreach ($wallets as $wallet) {
        $debit = (float) LedgerEntry::where('wallet_id', $wallet->id)->where('type', 'debit')->sum('amount');
        $credit = (float) LedgerEntry::where('wallet_id', $wallet->id)->where('type', 'credit')->sum('amount');

        $expected = round($opening[$wallet->id] + ($credit - $debit), 2);

        $fresh = $wallet->fresh();
        $actual = round(
            (float) $fresh->available_balance + (float) $fresh->pending_balance,
            2
        );

        expect($actual)->toBe($expected);
    }
});
