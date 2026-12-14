<?php

namespace App\Services;

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * FinancialService — inti Escrow + Double-Entry Ledger (Fase 4.2).
 *
 * ATURAN YANG DIPEGANG:
 *   1. Setiap perubahan saldo terjadi di dalam `DB::transaction()`.
 *   2. Wallet selalu dibaca dengan `lockForUpdate()` (anti race condition).
 *   3. Setiap perubahan saldo SELALU disertai baris jurnal debit/kredit.
 *   4. Setelah menulis jurnal, keseimbangan debit == kredit diverifikasi;
 *      kalau tidak seimbang, transaksi di-rollback.
 *
 * Alur dana satu pesanan:
 *   holdEscrow()      : siswa (available) ──► kantin (pending / escrow)
 *   settleTransaction(): kantin (pending) ──► kantin (available) + admin (fee)
 *   refundEscrow()    : kantin (pending) ──► siswa (available)
 *
 * Debit dan kredit selalu berjumlah sama untuk `transaction_id` yang sama,
 * sehingga jurnal dapat direkonsiliasi kapan pun.
 */
class FinancialService
{
    /** Presisi pembulatan uang (2 desimal). */
    private const SCALE = 2;

    /** Selisih toleransi saat memeriksa keseimbangan jurnal. */
    private const BALANCE_EPSILON = 0.005;

    /**
     * Penanda deskripsi jurnal — dipakai untuk idempotensi di level API
     * (mis. memastikan escrow tidak dilepas dua kali).
     */
    public const DESC_ESCROW_HELD = 'Dana pesanan masuk escrow kantin';

    public const DESC_ESCROW_RELEASED = 'Escrow dilepas dari pending_balance kantin';

    public const DESC_REFUNDED = 'Refund: dana dikembalikan ke saldo siswa';

    // ─────────────────────────────────────────────────────────────────────
    // 1. TAHAN DANA (ESCROW)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Pindahkan dana siswa ke escrow kantin saat pesanan dibuat.
     *
     * Saldo siswa (`available_balance`) berkurang dan masuk ke
     * `pending_balance` kantin — belum bisa dipakai kantin sampai pesanan
     * selesai (lihat [settleTransaction]).
     *
     * @throws RuntimeException Kantin tutup, saldo kurang, atau data tidak valid.
     */
    public function holdEscrow(
        int $studentUserId,
        int $kantinId,
        float $amount,
        int $transactionId
    ): void {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException('Nominal escrow harus lebih besar dari nol.');
        }

        DB::transaction(function () use ($studentUserId, $kantinId, $amount, $transactionId) {
            $kantin = Kantin::query()->whereKey($kantinId)->first();

            if (! $kantin) {
                throw new RuntimeException('Kantin tidak ditemukan.');
            }

            if (! $kantin->is_open) {
                throw new RuntimeException('Kantin sedang tutup');
            }

            $kantinUserId = $this->kantinOwnerId($kantin);

            // Kunci dompet dengan urutan id menaik agar tidak saling mengunci
            // (deadlock) bila dua alur berjalan bersamaan.
            $wallets = $this->lockWallets([
                $studentUserId => Wallet::ROLE_SISWA,
                $kantinUserId => Wallet::ROLE_KANTIN,
            ]);

            $studentWallet = $wallets[$studentUserId];
            $kantinWallet = $wallets[$kantinUserId];

            if ($this->money($studentWallet->available_balance) < $amount) {
                throw new RuntimeException('Saldo tidak mencukupi untuk melakukan pemesanan.');
            }

            // ── Mutasi saldo ────────────────────────────────────────────
            $studentWallet->available_balance = $this->money(
                $this->money($studentWallet->available_balance) - $amount
            );
            $studentWallet->syncLegacyBalance();
            $studentWallet->save();

            $kantinWallet->pending_balance = $this->money(
                $this->money($kantinWallet->pending_balance) + $amount
            );
            $kantinWallet->save();

            // ── Jurnal double-entry ─────────────────────────────────────
            $this->recordEntry($transactionId, $studentWallet, LedgerEntry::TYPE_DEBIT, $amount,
                'Dana pesanan ditahan (escrow) dari saldo siswa');

            $this->recordEntry($transactionId, $kantinWallet, LedgerEntry::TYPE_CREDIT, $amount,
                self::DESC_ESCROW_HELD);

            $this->guardBalanced($transactionId);
        });

        Log::info('Escrow ditahan', [
            'transaction_id' => $transactionId,
            'student_user_id' => $studentUserId,
            'kantin_id' => $kantinId,
            'amount' => $amount,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 2. PELUNASAN (SETTLE) — ESCROW DILEPAS + KOMISI
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Lepaskan escrow ke kantin dan potong komisi platform.
     *
     * `pending_balance` kantin berkurang sebesar `$amount`, lalu `$netAmount`
     * masuk `available_balance` kantin dan `$fee` masuk `available_balance` admin.
     *
     * @throws RuntimeException Data tidak valid atau dompet tidak ditemukan.
     */
    public function settleTransaction(
        int $kantinUserId,
        int $adminUserId,
        float $amount,
        int $transactionId
    ): void {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException('Nominal pelunasan harus lebih besar dari nol.');
        }

        DB::transaction(function () use ($kantinUserId, $adminUserId, $amount, $transactionId) {
            $kantin = Kantin::query()->where('user_id', $kantinUserId)->first();

            // Komisi spesifik kantin; bila kantin belum tertaut ke user, pakai
            // tarif global agar pelunasan lama tetap bisa diselesaikan.
            if ($kantin) {
                $feePercentage = (float) $kantin->platform_fee_percentage;
            } else {
                $feePercentage = (float) config('finance.platform_fee_percentage', 5.0);
                Log::warning('Kantin tidak ditemukan untuk user, memakai komisi global', [
                    'kantin_user_id' => $kantinUserId,
                    'fee_percentage' => $feePercentage,
                ]);
            }

            $fee = $this->money($amount * ($feePercentage / 100));
            $netAmount = $this->money($amount - $fee);

            $wallets = $this->lockWallets([
                $kantinUserId => Wallet::ROLE_KANTIN,
                $adminUserId => Wallet::ROLE_ADMIN,
            ]);

            $kantinWallet = $wallets[$kantinUserId];
            $adminWallet = $wallets[$adminUserId];

            if ($this->money($kantinWallet->pending_balance) < $amount) {
                throw new RuntimeException('Dana escrow kantin tidak mencukupi untuk pelunasan.');
            }

            // ── Mutasi saldo ────────────────────────────────────────────
            $kantinWallet->pending_balance = $this->money(
                $this->money($kantinWallet->pending_balance) - $amount
            );
            $kantinWallet->available_balance = $this->money(
                $this->money($kantinWallet->available_balance) + $netAmount
            );
            $kantinWallet->syncLegacyBalance();
            $kantinWallet->save();

            $adminWallet->available_balance = $this->money(
                $this->money($adminWallet->available_balance) + $fee
            );
            $adminWallet->save();

            // ── Jurnal double-entry ─────────────────────────────────────
            $this->recordEntry($transactionId, $kantinWallet, LedgerEntry::TYPE_DEBIT, $amount,
                self::DESC_ESCROW_RELEASED);

            $this->recordEntry($transactionId, $kantinWallet, LedgerEntry::TYPE_CREDIT, $netAmount,
                sprintf('Pendapatan kantin (setelah komisi %.2f%%)', $feePercentage));

            $this->recordEntry($transactionId, $adminWallet, LedgerEntry::TYPE_CREDIT, $fee,
                sprintf('Komisi platform %.2f%%', $feePercentage));

            $this->guardBalanced($transactionId);
        });

        Log::info('Pesanan dilunasi', [
            'transaction_id' => $transactionId,
            'kantin_user_id' => $kantinUserId,
            'admin_user_id' => $adminUserId,
            'amount' => $amount,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // 3. PENGEMBALIAN DANA (REFUND)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Kembalikan dana escrow dari kantin ke saldo siswa.
     *
     * @throws RuntimeException Data tidak valid atau escrow tidak mencukupi.
     */
    public function refundEscrow(
        int $studentUserId,
        int $kantinUserId,
        float $amount,
        int $transactionId
    ): void {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException('Nominal refund harus lebih besar dari nol.');
        }

        DB::transaction(function () use ($studentUserId, $kantinUserId, $amount, $transactionId) {
            $wallets = $this->lockWallets([
                $studentUserId => Wallet::ROLE_SISWA,
                $kantinUserId => Wallet::ROLE_KANTIN,
            ]);

            $studentWallet = $wallets[$studentUserId];
            $kantinWallet = $wallets[$kantinUserId];

            if ($this->money($kantinWallet->pending_balance) < $amount) {
                throw new RuntimeException('Dana escrow tidak mencukupi untuk refund.');
            }

            // ── Mutasi saldo ────────────────────────────────────────────
            $kantinWallet->pending_balance = $this->money(
                $this->money($kantinWallet->pending_balance) - $amount
            );
            $kantinWallet->save();

            $studentWallet->available_balance = $this->money(
                $this->money($studentWallet->available_balance) + $amount
            );
            $studentWallet->syncLegacyBalance();
            $studentWallet->save();

            // ── Jurnal double-entry ─────────────────────────────────────
            $this->recordEntry($transactionId, $kantinWallet, LedgerEntry::TYPE_DEBIT, $amount,
                'Refund: escrow dikurangi dari kantin');

            $this->recordEntry($transactionId, $studentWallet, LedgerEntry::TYPE_CREDIT, $amount,
                self::DESC_REFUNDED);

            $this->guardBalanced($transactionId);
        });

        Log::info('Refund escrow', [
            'transaction_id' => $transactionId,
            'student_user_id' => $studentUserId,
            'kantin_user_id' => $kantinUserId,
            'amount' => $amount,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // HELPER
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Pastikan dompet ada, lalu kunci semuanya dalam SATU query terurut id.
     *
     * Pengurutan ini penting: MySQL mengunci baris sesuai urutan akses, jadi
     * urutan yang selalu sama mencegah deadlock antar transaksi paralel.
     *
     * @param  array<int, string>  $userRoles  userId => role
     * @return array<int, Wallet>  userId => Wallet (sudah terkunci)
     */
    private function lockWallets(array $userRoles): array
    {
        foreach ($userRoles as $userId => $role) {
            Wallet::firstOrCreate(
                ['user_id' => $userId],
                ['role' => $role, 'balance' => 0]
            );
        }

        $wallets = Wallet::query()
            ->whereIn('user_id', array_keys($userRoles))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('user_id');

        $missing = array_diff(array_keys($userRoles), $wallets->keys()->all());

        if ($missing !== []) {
            throw new RuntimeException('Dompet tidak ditemukan untuk user: '.implode(', ', $missing));
        }

        return $wallets->all();
    }

    /** User pemilik kantin (yang menerima dana). */
    private function kantinOwnerId(Kantin $kantin): int
    {
        if (! $kantin->user_id) {
            throw new RuntimeException(
                'Kantin belum memiliki akun pemilik (kantins.user_id kosong); dana tidak dapat ditahan.'
            );
        }

        return (int) $kantin->user_id;
    }

    /** Tulis satu baris jurnal. */
    private function recordEntry(
        int $transactionId,
        Wallet $wallet,
        string $type,
        float $amount,
        string $description
    ): LedgerEntry {
        return LedgerEntry::create([
            'transaction_id' => $transactionId,
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $this->money($amount),
            'description' => $description,
        ]);
    }

    /**
     * Guard Aturan Emas: total debit HARUS sama dengan total kredit.
     * Bila tidak, exception ini me-rollback seluruh DB::transaction.
     */
    private function guardBalanced(int $transactionId): void
    {
        $imbalance = LedgerEntry::imbalance($transactionId);

        if (abs($imbalance) >= self::BALANCE_EPSILON) {
            throw new RuntimeException(
                sprintf(
                    'Jurnal tidak seimbang untuk transaksi %d (selisih %s). Perubahan dibatalkan.',
                    $transactionId,
                    number_format($imbalance, 2, '.', '')
                )
            );
        }
    }

    /** Bulatkan uang ke 2 desimal. */
    private function money(mixed $value): float
    {
        return round((float) $value, self::SCALE);
    }

    /** Validasi & bulatkan nominal masukan. */
    private function normalizeAmount(float $amount): float
    {
        if (! is_finite($amount)) {
            throw new RuntimeException('Nominal tidak valid.');
        }

        return $this->money($amount);
    }
}
