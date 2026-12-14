<?php

namespace App\Services;

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use RuntimeException;

/**
 * OrderEscrowService — jembatan antara pesanan (Transaksi) dan jurnal escrow.
 *
 * Semua operasi di sini IDEMPOTEN: pelunasan/pengembalian hanya dijalankan
 * bila escrow memang pernah ditahan dan belum diselesaikan. Dengan begitu
 * endpoint `complete`, `cancel`, `no-show`, maupun command auto-cancel boleh
 * dipanggil berulang tanpa menggandakan uang.
 */
class OrderEscrowService
{
    public function __construct(private readonly FinancialService $finance)
    {
    }

    // ── Status escrow ────────────────────────────────────────────────────

    public function escrowWasHeld(int $transactionId): bool
    {
        return LedgerEntry::where('transaction_id', $transactionId)
            ->where('description', FinancialService::DESC_ESCROW_HELD)
            ->exists();
    }

    public function escrowWasReleased(int $transactionId): bool
    {
        return LedgerEntry::where('transaction_id', $transactionId)
            ->where('description', FinancialService::DESC_ESCROW_RELEASED)
            ->exists();
    }

    public function escrowWasRefunded(int $transactionId): bool
    {
        return LedgerEntry::where('transaction_id', $transactionId)
            ->where('description', FinancialService::DESC_REFUNDED)
            ->exists();
    }

    /** Escrow masih ditahan (belum dilepas & belum dikembalikan). */
    public function hasPendingEscrow(int $transactionId): bool
    {
        return $this->escrowWasHeld($transactionId)
            && ! $this->escrowWasReleased($transactionId)
            && ! $this->escrowWasRefunded($transactionId);
    }

    // ── Pemetaan pesanan → kantin ────────────────────────────────────────

    /** Kantin pemilik pesanan (dari menu pertama), null bila tak terdeteksi. */
    public function kantinFor(Transaksi $transaksi): ?Kantin
    {
        $menuIds = collect($transaksi->detail_pesanan ?? [])->pluck('menu_id')->filter();

        if ($menuIds->isEmpty()) {
            return null;
        }

        $kantinId = Menu::whereIn('id', $menuIds)->value('kantin_id');

        return $kantinId !== null ? Kantin::find($kantinId) : null;
    }

    /** User pemilik kantin (penerima dana). */
    public function kantinUserIdFor(Transaksi $transaksi): int
    {
        $userId = $this->kantinFor($transaksi)?->user_id;

        if (! $userId) {
            throw new RuntimeException('Kantin pemilik pesanan belum memiliki akun penerima dana.');
        }

        return (int) $userId;
    }

    /** Akun admin platform (penerima komisi). */
    public function adminUserId(): int
    {
        $email = (string) config('finance.admin_email', 'tirthaperdana@gmail.com');
        $userId = User::where('email', $email)->value('id');

        if (! $userId) {
            throw new RuntimeException('Akun admin platform tidak ditemukan.');
        }

        return (int) $userId;
    }

    /** Persentase komisi kantin pemilik pesanan. */
    public function feePercentageFor(Transaksi $transaksi): float
    {
        $kantin = $this->kantinFor($transaksi);

        return $kantin
            ? $kantin->feePercentage()
            : (float) config('finance.platform_fee_percentage', 5.0);
    }

    // ── Aksi ─────────────────────────────────────────────────────────────

    /**
     * Lepaskan escrow ke kantin bila masih ditahan.
     *
     * @return array<string, float>|null ringkasan pelunasan, null bila tidak ada yang perlu dilakukan.
     */
    public function settleIfNeeded(Transaksi $transaksi): ?array
    {
        if (! $this->hasPendingEscrow((int) $transaksi->id)) {
            return null;
        }

        $amount = (float) $transaksi->total_harga;

        $this->finance->settleTransaction(
            $this->kantinUserIdFor($transaksi),
            $this->adminUserId(),
            $amount,
            (int) $transaksi->id
        );

        $feePercentage = $this->feePercentageFor($transaksi);
        $fee = round($amount * ($feePercentage / 100), 2);

        return [
            'amount' => $amount,
            'fee_percentage' => $feePercentage,
            'platform_fee' => $fee,
            'net_to_kantin' => round($amount - $fee, 2),
        ];
    }

    /**
     * Kembalikan escrow ke siswa bila masih ditahan.
     *
     * @return bool true bila refund benar-benar dijalankan.
     */
    public function refundIfNeeded(Transaksi $transaksi): bool
    {
        if (! $this->hasPendingEscrow((int) $transaksi->id)) {
            return false;
        }

        if (! $transaksi->user_id) {
            throw new RuntimeException('Pesanan tidak memiliki pemilik dana untuk di-refund.');
        }

        $this->finance->refundEscrow(
            (int) $transaksi->user_id,
            $this->kantinUserIdFor($transaksi),
            (float) $transaksi->total_harga,
            (int) $transaksi->id
        );

        return true;
    }
}
