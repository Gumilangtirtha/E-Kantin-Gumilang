<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Refund extends Model
{
    protected $fillable = [
        'transaksi_id',
        'user_id',
        'reason',
        'proof_image',
        'status',
        'admin_note',
        'refund_amount',
    ];

    protected $casts = [
        'refund_amount' => 'decimal:2',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Path bukti yang sudah dinormalisasi (aman untuk nilai lama).
     *
     * Menangani data lama yang mungkin tersimpan sebagai URL penuh
     * (`http://host/storage/...`), berawalan `public/`, atau memakai
     * backslash Windows.
     */
    public function proofPath(): ?string
    {
        $raw = trim((string) $this->proof_image);

        if ($raw === '') {
            return null;
        }

        $raw = str_replace('\\', '/', $raw);

        // URL penuh → ambil bagian setelah /storage/.
        if (preg_match('#^https?://#i', $raw) === 1) {
            $path = parse_url($raw, PHP_URL_PATH) ?: '';
            $raw = $path;
        }

        $raw = preg_replace('#^/storage/#', '', $raw) ?? $raw;
        $raw = preg_replace('#^public/#', '', $raw) ?? $raw;
        $raw = preg_replace('#^storage/#', '', $raw) ?? $raw;

        return ltrim($raw, '/') === '' ? null : ltrim($raw, '/');
    }

    /**
     * URL RELATIF (mis. `/storage/refunds/abc.png`).
     *
     * Sengaja tidak memakai URL absolut dari APP_URL: server ini diakses
     * lewat 127.0.0.1, IP LAN, atau tunnel sekaligus — URL absolut membuat
     * gambar menunjuk host yang salah (penyebab gambar rusak di tabel admin).
     */
    public function proofUrl(): ?string
    {
        $path = $this->proofPath();

        if ($path === null) {
            return null;
        }

        $url = Storage::disk('public')->url($path);
        $routePath = parse_url($url, PHP_URL_PATH);

        return $routePath ?: '/storage/'.ltrim($path, '/');
    }

    /** Apakah berkas bukti benar-benar ada di disk public? */
    public function hasProofFile(): bool
    {
        $path = $this->proofPath();

        return $path !== null && Storage::disk('public')->exists($path);
    }
}
