<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5.2 — Pickup Code.
 *
 * Kode unik singkat (mis. "A-042") yang dibuat saat pesanan menjadi READY.
 * Siswa menunjukkan kode ini di kantin; kantin memasukkannya saat menyelesaikan
 * pesanan sebagai bukti serah-terima.
 *
 * Nullable: pesanan lama / yang belum siap tidak punya kode.
 * Unique: satu kode hanya boleh dipakai satu pesanan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->string('pickup_code', 10)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropUnique(['pickup_code']);
            $table->dropColumn('pickup_code');
        });
    }
};
