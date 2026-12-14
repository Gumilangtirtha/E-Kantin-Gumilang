<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 6.1 — peran & status akun.
 *
 * Sebelum fase ini "peran" hanya bisa ditebak: admin dari `finance.admin_email`
 * dan pemilik kantin dari `kantins.user_id`. Sekarang peran disimpan eksplisit
 * di `users.role`, dan `is_active` dipakai untuk suspend/ban akun tanpa
 * menghapus riwayat transaksinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('siswa')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
            $table->index('role');
        });

        // Backfill: admin platform & pemilik kantin yang sudah ada.
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        if ($adminEmail !== '') {
            DB::table('users')->whereRaw('LOWER(email) = ?', [$adminEmail])->update(['role' => 'admin']);
        }

        $ownerIds = DB::table('kantins')->whereNotNull('user_id')->pluck('user_id')->all();

        if ($ownerIds !== []) {
            DB::table('users')->whereIn('id', $ownerIds)->update(['role' => 'kantin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
