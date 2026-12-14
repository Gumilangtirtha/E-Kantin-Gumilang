<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaksi extends Model
{
    /*
     * Fase 12 — SoftDeletes.
     *
     * Pengguna boleh "menghapus" riwayat pesanannya, tetapi baris transaksi
     * TIDAK PERNAH hilang dari database: ledger, escrow, dan laporan keuangan
     * masih merujuk ke ID transaksi tersebut.
     */
    use SoftDeletes;

    /** Status yang boleh dihapus pengguna dari riwayat (sudah final). */
    public const DELETABLE_STATUSES = [
        'SELESAI', 'COMPLETED', 'BATAL', 'CANCELLED', 'DIBATALKAN',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transaksis';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'nama_siswa',
        'alamat',
        'alamat_pengiriman',
        'penerima_nama',
        'penerima_hp',
        'menu_pesanan',
        'jumlah',
        'nama_pemesan',
        'total_harga',
        // Fase 18 — jejak potongan harga (coins & voucher) pada pesanan.
        'coins_used',
        'voucher_discount',
        'voucher_code',
        'status',
        'nomor_antrean',
        'detail_pesanan',
        'catatan',
        'metode_pembayaran',
        'payment_status',
        'pembayaran_terverifikasi',
        'balasan_admin',
        'cancel_status',
        'cancel_reason',
        'snap_token',
        'snap_url',
        'tanggal',
        'pickup_code',
        'stock_reserved_at',
        'stock_restored_at',
    ];

    /**
     * The attributes that should be cast.
     * detail_pesanan is stored as JSON and automatically decoded to array.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_harga'    => 'float',
        'coins_used'     => 'integer',
        'voucher_discount' => 'float',
        'detail_pesanan' => 'array',
        'tanggal'        => 'datetime',
        'pembayaran_terverifikasi' => 'boolean',
        'stock_reserved_at' => 'datetime',
        'stock_restored_at' => 'datetime',
    ];

    /** Status akhir yang tidak boleh mengembalikan stok lagi. */
    public const CLOSED_STATUSES = ['BATAL', 'CANCELLED', 'COMPLETED', 'SELESAI'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class, 'transaksi_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'transaksi_id')->orderBy('created_at');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'transaksi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Fase 5.2 — status yang berarti pesanan SIAP diambil siswa.
     * Kode pickup dibuat saat pesanan mencapai salah satu status ini.
     */
    public const READY_STATUSES = ['TIBA', 'READY', 'SIAP'];

    /** Apakah status termasuk "siap diambil"? */
    public static function isReadyStatus(?string $status): bool
    {
        return in_array(strtoupper((string) $status), self::READY_STATUSES, true);
    }

    /**
     * Buat kode pickup unik 4 karakter (mis. "A-042").
     *
     * Format: satu huruf + tanda hubung + 3 digit. Unik dijamin oleh index
     * `pickup_code` pada database; loop di sini hanya mengurangi tabrakan.
     */
    public static function generatePickupCode(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = chr(random_int(65, 90)).'-'.str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);

            if (! static::where('pickup_code', $code)->exists()) {
                return $code;
            }
        }

        // Fallback deterministik bila ruang kode sedang padat.
        return 'X-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Fase 4: jurnal double-entry untuk pesanan ini.
     *
     * Setiap mutasi saldo terkait pesanan dicatat di sini; jumlah debit dan
     * kredit harus seimbang (lihat LedgerEntry::isBalanced()).
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'transaction_id');
    }
}