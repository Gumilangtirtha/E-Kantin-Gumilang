<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * WalletService — semua mutasi saldo dompet yang bukan pesanan.
 *
 * Fase 4.4: uang masuk dari luar (top-up) TIDAK boleh lagi menambah
 * `$wallet->balance` secara langsung. Alurnya sekarang:
 *
 *   DEBIT  dompet suspense (pintu masuk uang eksternal)
 *   CREDIT dompet siswa    (`available_balance`)
 *
 * Dengan begitu setiap rupiah yang masuk selalu punya pasangan jurnal, dan
 * `available_balance` dapat direkonsiliasi 100% dari `ledger_entries`.
 *
 * Kolom legacy `balance` hanya dicerminkan dari `available_balance`
 * (lihat Wallet::syncLegacyBalance()) agar APK lama tetap menampilkan saldo
 * yang benar.
 */
class WalletService
{
    /**
     * Top-up saldo siswa.
     *
     * @return array{0: Wallet, 1: WalletTransaction}
     *
     * @throws RuntimeException nominal tidak valid.
     */
    public function topUp(int $userId, float $amount, ?string $description = null): array
    {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException('Nominal top up tidak valid.');
        }

        $description ??= 'Top up saldo KantinkuPay';

        return DB::transaction(function () use ($userId, $amount, $description) {
            $studentWallet = $this->ensureWallet($userId, Wallet::ROLE_SISWA);

            $this->creditFromSuspense(
                $studentWallet,
                $amount,
                $description,
                'Top-up masuk (suspense/gateway)'
            );

            $transaction = WalletTransaction::create([
                'wallet_id' => $studentWallet->id,
                'type' => 'topup',
                'amount' => $amount,
                'status' => 'success',
                'description' => $description,
            ]);

            Log::info('Wallet top-up (jurnal)', [
                'user_id' => $userId,
                'wallet_id' => $studentWallet->id,
                'amount' => $amount,
            ]);

            return [$studentWallet->fresh(), $transaction];
        });
    }

    /**
     * Jurnal penyesuaian: memindahkan dana (mis. saldo legacy) ke
     * `available_balance` siswa dengan pasangan jurnal dari suspense.
     *
     * Dipakai oleh command `finance:migrate-balance`.
     */
    public function adjust(int $userId, float $amount, string $description): Wallet
    {
        $amount = $this->normalizeAmount($amount);

        if ($amount <= 0) {
            throw new RuntimeException('Nominal penyesuaian harus lebih dari nol.');
        }

        return DB::transaction(function () use ($userId, $amount, $description) {
            $wallet = $this->ensureWallet($userId, Wallet::ROLE_SISWA);

            $this->creditFromSuspense(
                $wallet,
                $amount,
                $description,
                'Penyesuaian saldo (suspense/gateway)'
            );

            return $wallet->fresh();
        });
    }

    // ─────────────────────────────────────────────────────────────────────
    // INTERNAL
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Tambahkan dana ke `available_balance` sebuah dompet, dengan pasangan
     * jurnal DEBIT pada dompet suspense. Semua di dalam lock yang sama.
     */
    private function creditFromSuspense(
        Wallet $target,
        float $amount,
        string $creditDescription,
        string $debitDescription
    ): void {
        $suspense = $this->suspenseWallet();

        // Kunci berurutan berdasarkan id untuk menghindari deadlock.
        $locked = Wallet::query()
            ->whereIn('id', [$target->id, $suspense->id])
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        /** @var Wallet $targetWallet */
        $targetWallet = $locked[$target->id];
        /** @var Wallet $suspenseWallet */
        $suspenseWallet = $locked[$suspense->id];

        // ── Mutasi saldo ────────────────────────────────────────────────
        $targetWallet->available_balance = $this->money(
            (float) $targetWallet->available_balance + $amount
        );
        $targetWallet->syncLegacyBalance();
        $targetWallet->save();

        // Dompet suspense boleh negatif: ia asal dana eksternal, bukan aset siswa.
        $suspenseWallet->available_balance = $this->money(
            (float) $suspenseWallet->available_balance - $amount
        );
        $suspenseWallet->syncLegacyBalance();
        $suspenseWallet->save();

        // ── Jurnal double-entry ─────────────────────────────────────────
        LedgerEntry::create([
            'transaction_id' => null, // bukan pesanan: top-up / penyesuaian
            'wallet_id' => $suspenseWallet->id,
            'type' => LedgerEntry::TYPE_DEBIT,
            'amount' => $amount,
            'description' => $debitDescription,
        ]);

        LedgerEntry::create([
            'transaction_id' => null,
            'wallet_id' => $targetWallet->id,
            'type' => LedgerEntry::TYPE_CREDIT,
            'amount' => $amount,
            'description' => $creditDescription,
        ]);
    }

    /**
     * Dompet suspense platform (dibuat otomatis saat pertama kali dipakai).
     *
     * Memakai akun sistem terpisah dari akun admin agar laporan komisi tidak
     * tercampur dengan arus dana gateway.
     */
    public function suspenseWallet(): Wallet
    {
        $email = strtolower(trim((string) config('finance.suspense_email', 'suspense@ekantin.local')));

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Suspense Gateway',
                'password' => Hash::make(Str::random(64)),
            ]
        );

        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['role' => Wallet::ROLE_ADMIN, 'balance' => 0]
        );
    }

    private function ensureWallet(int $userId, string $role): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $userId],
            ['role' => $role, 'balance' => 0]
        );
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }

    private function normalizeAmount(float $amount): float
    {
        if (! is_finite($amount)) {
            throw new RuntimeException('Nominal tidak valid.');
        }

        return $this->money($amount);
    }
}
