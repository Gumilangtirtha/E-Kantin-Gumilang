<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4.2 — menghubungkan kantin dengan akun pemiliknya.
 *
 * Sebelumnya tabel `kantins` tidak menyimpan siapa pemiliknya, sehingga
 * FinancialService tidak bisa menemukan data kantin dari `$kantinUserId`
 * (dibutuhkan untuk mengambil komisi spesifik dan dompet kantin).
 *
 * Nullable: kantin lama tetap valid; `nullOnDelete` agar akun yang dihapus
 * tidak ikut menghapus data kantin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
