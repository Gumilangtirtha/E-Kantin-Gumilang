<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fase 16 — hadiah games. `probability_weight` menentukan peluang lewat
 * weighted random di server (BUKAN di Android).
 *
 * `stock` NULL berarti tidak dibatasi; 0 berarti hadiah kehabisan stok dan
 * tidak akan pernah dipilih sampai stok diisi ulang.
 */
class GameReward extends Model
{
    protected $table = 'game_rewards';

    public const TYPE_COINS = 'coins';

    public const TYPE_VOUCHER = 'voucher';

    public const TYPE_ZONK = 'zonk';

    protected $fillable = [
        'game_type',
        'reward_type',
        'reward_value',
        'probability_weight',
        'stock',
    ];

    protected $casts = [
        'reward_value' => 'integer',
        'probability_weight' => 'integer',
        'stock' => 'integer',
    ];

    /** Hanya hadiah yang masih tersedia (stok tak terbatas atau > 0). */
    public function scopeAvailable($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('stock')->orWhere('stock', '>', 0);
        });
    }

    public function scopeForGame($query, string $gameType)
    {
        return $query->where('game_type', $gameType);
    }
}
