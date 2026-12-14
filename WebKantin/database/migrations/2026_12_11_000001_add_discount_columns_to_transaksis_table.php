<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 18 — KantinCoins & Voucher sebagai POTONGAN HARGA (TAHAP C).
 *
 * ATURAN INTEGRITAS:
 *   • Kolom di sini hanya MENCATAT potongan yang terjadi pada pesanan.
 *   • Tidak ada mutasi `available_balance`/`pending_balance` dan tidak ada
 *     baris `ledger_entries` baru: escrow tetap menerima nominal final dari
 *     `FinancialService::holdEscrow()` sehingga jurnal tetap seimbang.
 *   • `voucher_code` disimpan agar voucher yang sudah dipakai bisa ditelusuri
 *     (dan dikembalikan bila escrow gagal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksis', 'coins_used')) {
                $table->integer('coins_used')->default(0)->after('total_harga');
            }

            if (! Schema::hasColumn('transaksis', 'voucher_discount')) {
                $table->decimal('voucher_discount', 15, 2)->default(0)->after('coins_used');
            }

            if (! Schema::hasColumn('transaksis', 'voucher_code')) {
                $table->string('voucher_code', 32)->nullable()->after('voucher_discount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            foreach (['voucher_code', 'voucher_discount', 'coins_used'] as $column) {
                if (Schema::hasColumn('transaksis', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
