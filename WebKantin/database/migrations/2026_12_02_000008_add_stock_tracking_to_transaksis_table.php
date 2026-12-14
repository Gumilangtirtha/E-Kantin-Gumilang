<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5.4 — jejak stok per pesanan.
 *
 * `stock_reserved_at`  : diisi saat checkout benar-benar memotong stok menu.
 * `stock_restored_at`  : diisi saat pembatalan mengembalikan stok.
 *
 * Dua penanda ini membuat pengembalian stok IDEMPOTEN: pesanan yang dibatalkan
 * dua kali (mis. cancel API lalu cron) tidak akan menggandakan stok. Pesanan
 * lama (dibuat sebelum Fase 5.2, tanpa potongan stok) juga tidak akan
 * menambah stok karena `stock_reserved_at` masih NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->timestamp('stock_reserved_at')->nullable()->after('pickup_code');
            $table->timestamp('stock_restored_at')->nullable()->after('stock_reserved_at');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn(['stock_reserved_at', 'stock_restored_at']);
        });
    }
};
