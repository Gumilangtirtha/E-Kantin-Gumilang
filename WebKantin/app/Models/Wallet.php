<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dompet pengguna (Fase 4: Financial Core).
 *
 * Dua saldo:
 *   • available_balance — dana yang boleh dipakai/ditarik.
 *   • pending_balance   — dana escrow: sudah diterima tetapi belum dilepas.
 *
 * PENTING: jangan pernah mengubah saldo dengan increment()/decrement() tanpa
 * mencatat pasangan jurnal LedgerEntry. Total saldo harus selalu bisa
 * direkonsiliasi dari jurnal (lihat LedgerEntry::isBalanced()).
 *
 * `balance` adalah kolom lama yang masih dipakai WalletController (top-up yang
 * sudah berjalan). Ia dipertahankan agar tidak ada fitur yang rusak, dan akan
 * dipensiunkan setelah alur wallet dipindah ke jurnal pada tahap 4.2.
 */
class Wallet extends Model
{
    /** Peran pemilik dompet. */
    public const ROLE_SISWA = 'siswa';

    public const ROLE_KANTIN = 'kantin';

    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'user_id',
        'role',
        'balance',            // legacy, dipertahankan sementara
        'pending_balance',
        'available_balance',
        // Fase 16 — coins TERPISAH dari uang (hanya untuk diskon Games Hub).
        'coins',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'pending_balance' => 'decimal:2',
        'available_balance' => 'decimal:2',
        'coins' => 'integer',
    ];

    /**
     * Fase 16 — tambah/kurangi coins.
     *
     * TIDAK menulis jurnal dan TIDAK menyentuh `available_balance`: coins bukan
     * uang dan tidak boleh dipakai escrow. Pemanggil wajib sudah berada di dalam
     * DB::transaction dengan baris wallet ter-lock.
     */
    public function addCoins(int $amount): static
    {
        $this->coins = max(0, (int) $this->coins + $amount);
        $this->save();

        return $this;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** Semua baris jurnal double-entry milik dompet ini. */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** Total saldo yang tercatat (tersedia + escrow). */
    public function totalBalance(): float
    {
        return (float) $this->available_balance + (float) $this->pending_balance;
    }

    /**
     * Jaga kolom legacy `balance` tetap sama dengan `available_balance`.
     *
     * `balance` sudah tidak dipakai sebagai sumber kebenaran, tetapi aplikasi
     * Android (Profil & layar Wallet) masih membacanya dari API. Menyamakan
     * nilainya membuat APK lama tetap menampilkan saldo yang benar tanpa
     * menciptakan sumber kebenaran kedua — semua perubahan tetap lewat jurnal.
     *
     * Panggil SEBELUM save() di dalam transaksi yang sama dengan penulisan jurnal.
     */
    public function syncLegacyBalance(): static
    {
        $this->balance = $this->available_balance;

        return $this;
    }
}
