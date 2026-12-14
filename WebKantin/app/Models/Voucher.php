<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fase 16 — voucher potongan harga hasil games.
 *
 * PENTING: voucher BUKAN saldo. Ia hanya memotong harga pada checkout
 * (fitur terpisah), tidak pernah menambah `available_balance` dan tidak
 * menyentuh ledger/escrow.
 */
class Voucher extends Model
{
    protected $table = 'vouchers';

    protected $fillable = [
        'user_id',
        'code',
        'discount_amount',
        'is_used',
        'expired_at',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'is_used' => 'boolean',
        'expired_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expired_at !== null && $this->expired_at->isPast();
    }

    /** Boleh dipakai hanya bila belum terpakai dan belum kedaluwarsa. */
    public function isAvailable(): bool
    {
        return ! $this->is_used && ! $this->isExpired();
    }
}
