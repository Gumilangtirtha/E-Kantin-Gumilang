<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';

    protected $fillable = [
        'transaksi_id',
        'kantin_id',
        'user_name',
        'message',
        'rating',
        'feedback_image',
        'is_approved',
    ];

    protected $appends = [
        'feedback_image_url',
    ];

    protected $casts = [
        'rating'      => 'integer',
        'is_approved' => 'boolean',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function kantin(): BelongsTo
    {
        return $this->belongsTo(Kantin::class);
    }

    /** Path foto ulasan yang sudah dinormalisasi (tanpa domain). */
    public function feedbackImagePath(): ?string
    {
        $raw = trim((string) $this->feedback_image);

        if ($raw === '') {
            return null;
        }

        $raw = str_replace('\\', '/', $raw);

        if (preg_match('#^https?://#i', $raw) === 1) {
            $raw = parse_url($raw, PHP_URL_PATH) ?: '';
        }

        $raw = preg_replace('#^/storage/#', '', $raw) ?? $raw;
        $raw = preg_replace('#^public/#', '', $raw) ?? $raw;

        return $raw === '' ? null : ltrim($raw, '/');
    }

    /**
     * URL RELATIF (/storage/...) — host-agnostik, sama seperti bukti refund.
     * Dipakai aplikasi Android dan web admin, jadi aman diakses via
     * 127.0.0.1, IP LAN, maupun domain publik.
     */
    public function feedbackImageUrl(): ?string
    {
        $path = $this->feedbackImagePath();

        if ($path === null) {
            return null;
        }

        $url = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        $routePath = parse_url($url, PHP_URL_PATH);

        return $routePath ?: '/storage/'.ltrim($path, '/');
    }

    /** Apakah berkas fotonya benar-benar ada di disk? */
    public function hasFeedbackImage(): bool
    {
        $path = $this->feedbackImagePath();

        return $path !== null && \Illuminate\Support\Facades\Storage::disk('public')->exists($path);
    }

    /** Accessor agar `feedback_image_url` ikut pada respons JSON. */
    public function getFeedbackImageUrlAttribute(): ?string
    {
        return $this->feedbackImageUrl();
    }
}