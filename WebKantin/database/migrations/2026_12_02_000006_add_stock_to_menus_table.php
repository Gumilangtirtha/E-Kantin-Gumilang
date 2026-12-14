<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5.2 — Smart Inventory (anti-overselling).
 *
 * `stok` NULL berarti TIDAK DIBATASI. Ini penting: menu lama tidak memiliki
 * data stok, jadi kalau default-nya 0 seluruh pesanan akan langsung ditolak
 * "Stok habis". Dengan NULL, penjualan berjalan seperti biasa sampai admin
 * mengisi stok secara eksplisit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->integer('stok')->nullable()->default(null);
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn('stok');
        });
    }
};
