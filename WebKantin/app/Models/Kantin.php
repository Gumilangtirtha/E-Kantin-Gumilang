<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kantin extends Model
{
    use HasFactory;

    protected $table = 'kantins';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama',
        'deskripsi',
        'rating',
        'is_open',
        'jam_buka',
        'jam_tutup',
        'hari_libur',
        'gambar',
        // Fase 4: aturan finansial & SLA per kantin.
        'platform_fee_percentage',
        'sla_accept_minutes',
        'sla_prepare_minutes',
    ];

    protected $casts = [
        'rating'  => 'double',
        'is_open' => 'boolean',
        'platform_fee_percentage' => 'decimal:2',
        'sla_accept_minutes' => 'integer',
        'sla_prepare_minutes' => 'integer',
    ];

    /**
     * Pemilik kantin (akun yang menerima dana pesanan).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the menus for the kantin.
     */
    public function menus()
    {
        return $this->hasMany(Menu::class, 'kantin_id');
    }

    /**
     * Scope a query to only include open kantins.
     */
    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    public function isCurrentlyOpen(): bool
    {
        if (!$this->jam_buka || !$this->jam_tutup) {
            return (bool) $this->is_open;
        }

        $now = \Carbon\Carbon::now('Asia/Jakarta');
        $todayName = $now->locale('id')->isoFormat('dddd');

        if (!empty($this->hari_libur)) {
            $liburDays = array_map('trim', explode(',', $this->hari_libur));
            foreach ($liburDays as $libur) {
                if ($libur !== '' && strcasecmp($libur, $todayName) === 0) {
                    return false;
                }
            }
        }

        try {
            $openTime = \Carbon\Carbon::createFromFormat('H:i:s', substr((string) $this->jam_buka, 0, 8), 'Asia/Jakarta');
            $closeTime = \Carbon\Carbon::createFromFormat('H:i:s', substr((string) $this->jam_tutup, 0, 8), 'Asia/Jakarta');
        } catch (\Throwable $e) {
            return (bool) $this->is_open;
        }

        $openTime->setDate($now->year, $now->month, $now->day);
        $closeTime->setDate($now->year, $now->month, $now->day);

        return $now->between($openTime, $closeTime);
    }

    /**
     * Fase 4: komisi efektif kantin ini.
     *
     * Memakai nilai per-kantin bila diisi, jika tidak jatuh ke config global
     * `finance.platform_fee_percentage`.
     */
    public function feePercentage(): float
    {
        $fee = $this->platform_fee_percentage;

        return $fee !== null
            ? (float) $fee
            : (float) config('finance.platform_fee_percentage', 5.0);
    }
}
