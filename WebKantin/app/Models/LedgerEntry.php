<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris jurnal Double-Entry (Fase 4: Financial Core).
 *
 * Setiap perpindahan uang dicatat sebagai pasangan `debit` dan `credit`.
 * Tidak ada mutasi saldo yang sah tanpa pasangan jurnal.
 *
 * ATURAN EMAS:
 *   Untuk setiap `transaction_id`,
 *     SUM(amount WHERE type = 'debit') == SUM(amount WHERE type = 'credit')
 *
 * Verifikasi tersedia lewat [isBalanced] / [imbalance] dan WAJIB dipanggil
 * sebelum transaksi dianggap selesai (lihat FinancialService pada tahap 4.2).
 */
class LedgerEntry extends Model
{
    public const TYPE_DEBIT = 'debit';

    public const TYPE_CREDIT = 'credit';

    protected $fillable = [
        'transaction_id',
        'wallet_id',
        'type',
        'amount',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_id' => 'integer',
        'wallet_id' => 'integer',
    ];

    // ── Relasi ───────────────────────────────────────────────────────────

    /** Dompet yang terkena mutasi. */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /** Pesanan/transaksi yang menjadi dasar jurnal ini. */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaction_id');
    }

    // ── Scope ────────────────────────────────────────────────────────────

    public function scopeForTransaction(Builder $query, int $transactionId): Builder
    {
        return $query->where('transaction_id', $transactionId);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    // ── Aturan Emas (Double-Entry) ───────────────────────────────────────

    /** Total debit pada satu transaksi. */
    public static function totalDebit(int $transactionId): float
    {
        return (float) static::query()
            ->forTransaction($transactionId)
            ->ofType(self::TYPE_DEBIT)
            ->sum('amount');
    }

    /** Total kredit pada satu transaksi. */
    public static function totalCredit(int $transactionId): float
    {
        return (float) static::query()
            ->forTransaction($transactionId)
            ->ofType(self::TYPE_CREDIT)
            ->sum('amount');
    }

    /** Selisih debit − kredit (0.00 berarti seimbang). */
    public static function imbalance(int $transactionId): float
    {
        return round(static::totalDebit($transactionId) - static::totalCredit($transactionId), 2);
    }

    /** Apakah jurnal transaksi ini seimbang? */
    public static function isBalanced(int $transactionId): bool
    {
        return abs(static::imbalance($transactionId)) < 0.005;
    }
}
