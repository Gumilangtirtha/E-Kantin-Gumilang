<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4.1 — wallet dual-balance untuk Escrow.
 *
 * Menambah tiga kolom tanpa menghapus `balance` yang lama:
 * `balance` masih dibaca WalletController (fitur top-up/pembayaran yang sudah
 * berjalan), sehingga migrasi ini tidak merusak apa pun. Pada tahap 4.2 seluruh
 * mutasi akan dipindahkan ke `available_balance` + `pending_balance` lewat jurnal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            // Peran pemilik dompet: siswa membayar, kantin menerima, admin = platform.
            $table->enum('role', ['siswa', 'kantin', 'admin'])->default('siswa');

            // Dana yang sudah diterima tetapi belum bisa dipakai (escrow).
            $table->decimal('pending_balance', 15, 2)->default(0);

            // Dana yang boleh dipakai/ditarik.
            $table->decimal('available_balance', 15, 2)->default(0);
        });

        // Backfill: saldo lama dianggap tersedia (bukan escrow).
        DB::table('wallets')->update([
            'available_balance' => DB::raw('balance'),
        ]);

        // Pencarian dompet berdasarkan peran (mis. dompet escrow platform).
        Schema::table('wallets', function (Blueprint $table) {
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'pending_balance', 'available_balance']);
        });
    }
};
