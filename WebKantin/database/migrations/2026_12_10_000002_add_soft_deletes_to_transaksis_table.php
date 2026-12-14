<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 12 — Hapus riwayat pesanan dari sisi pengguna.
 *
 * WAJIB SOFT DELETE: baris `transaksis` TIDAK boleh hilang karena ledger
 * (`ledger_entries`), escrow, dan laporan keuangan merujuk ke transaksi.
 * Yang dihapus hanyalah tampilannya di riwayat pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transaksis', 'deleted_at')) {
            Schema::table('transaksis', function (Blueprint $table) {
                $table->softDeletes();
                $table->index('deleted_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaksis', 'deleted_at')) {
            Schema::table('transaksis', function (Blueprint $table) {
                $table->dropIndex(['deleted_at']);
                $table->dropSoftDeletes();
            });
        }
    }
};
