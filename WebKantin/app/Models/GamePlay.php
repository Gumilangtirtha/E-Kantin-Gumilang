<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fase 16 — satu kali bermain game (dipakai untuk cooldown 5x / 24 jam).
 */
class GamePlay extends Model
{
    protected $table = 'game_plays';

    protected $fillable = [
        'user_id',
        'game_type',
        'played_at',
    ];

    protected $casts = [
        'played_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
