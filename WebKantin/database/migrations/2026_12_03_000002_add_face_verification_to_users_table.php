<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 8 — Verifikasi Wajah (Liveness Detection).
 *
 * `is_verified_human` menjadi gerbang checkout: siswa harus menyelesaikan
 * verifikasi wajah sekali. Foto hasil verifikasi disimpan pada disk `public`
 * (folder `verifications`) untuk diperiksa admin bila diperlukan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified_human')->default(false)->after('is_active');
            $table->timestamp('verified_at')->nullable()->after('is_verified_human');
            $table->string('verification_photo')->nullable()->after('verified_at');
            $table->index('is_verified_human');
        });

        /*
         * Backfill transisi:
         *   • Admin & pengelola kantin tidak melakukan checkout, jadi dianggap
         *     terverifikasi agar tidak terkunci dari panelnya.
         *   • Akun siswa dibiarkan BELUM terverifikasi supaya fitur baru ini
         *     benar-benar dipakai sekali (dan bisa didemokan).
         */
        DB::table('users')
            ->whereIn('role', ['admin', 'kantin'])
            ->update([
                'is_verified_human' => true,
                'verified_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_verified_human']);
            $table->dropColumn(['is_verified_human', 'verified_at', 'verification_photo']);
        });
    }
};
