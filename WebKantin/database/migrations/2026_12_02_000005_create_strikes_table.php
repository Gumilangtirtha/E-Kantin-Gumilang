<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5.1 — sistem strike (sanksi bertingkat).
 *
 * Satu baris = satu pelanggaran. Strike dianggap aktif selama `expired_at`
 * masih null atau belum lewat. Tiga strike aktif = akun dibekukan sementara.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strikes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Siapa yang melanggar: siswa (no-show) atau kantin (tidak merespons).
            $table->enum('role', ['siswa', 'kantin'])->default('siswa');

            $table->string('reason');
            $table->timestamp('expired_at')->nullable();

            $table->timestamps();

            // Dipakai untuk menghitung strike aktif per user.
            $table->index(['user_id', 'expired_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strikes');
    }
};
