<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Strike — catatan pelanggaran siswa/kantin (Fase 5.1).
 *
 * Aturan sanksi:
 *   • Setiap pelanggaran menambah satu baris.
 *   • Strike aktif = `expired_at` null atau masih di masa depan.
 *   • [self::LIMIT] strike aktif → akun dibekukan sementara (lihat [isBanned]).
 */
class Strike extends Model
{
    public const ROLE_SISWA = 'siswa';

    public const ROLE_KANTIN = 'kantin';

    protected $fillable = [
        'user_id',
        'role',
        'reason',
        'expired_at',
    ];

    protected $casts = [
        'expired_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scope ────────────────────────────────────────────────────────────

    /** Strike yang masih berlaku (belum kedaluwarsa). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
        });
    }

    public function isActive(): bool
    {
        return $this->expired_at === null || $this->expired_at->isFuture();
    }

    // ── Aturan sanksi ────────────────────────────────────────────────────

    /** Jumlah strike aktif milik user. */
    public static function activeCount(int $userId): int
    {
        return static::query()->where('user_id', $userId)->active()->count();
    }

    /** Apakah akun ini dibekukan (strike aktif >= batas)? */
    public static function isBanned(int $userId): bool
    {
        return static::activeCount($userId) >= self::limit();
    }

    /** Kapan pembekuan berakhir (strike aktif terakhir), null bila tidak dibekukan. */
    public static function bannedUntil(int $userId): ?Carbon
    {
        if (! static::isBanned($userId)) {
            return null;
        }

        $latest = static::query()
            ->where('user_id', $userId)
            ->active()
            ->max('expired_at');

        return $latest !== null ? Carbon::parse($latest) : null;
    }

    /**
     * Catat satu pelanggaran.
     *
     * @param  int|null  $ttlDays  masa berlaku; null = pakai config.
     */
    public static function give(
        int $userId,
        string $role,
        string $reason,
        ?int $ttlDays = null
    ): self {
        $ttlDays ??= (int) config('finance.strike_ttl_days', 30);

        return static::create([
            'user_id' => $userId,
            'role' => $role,
            'reason' => $reason,
            'expired_at' => $ttlDays > 0 ? now()->addDays($ttlDays) : null,
        ]);
    }

    /** Batas strike aktif sebelum akun dibekukan. */
    public static function limit(): int
    {
        return max(1, (int) config('finance.strike_limit', 3));
    }
}
