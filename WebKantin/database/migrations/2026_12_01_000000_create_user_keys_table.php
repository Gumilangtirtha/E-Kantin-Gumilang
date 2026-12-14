<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E2EE Tahap 1 — penyimpanan public key milik user (satu key aktif per user).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Base64 (X.509 SPKI) dari Android Keystore — bisa panjang, jadi pakai TEXT.
            $table->text('public_key');
            $table->string('algorithm', 32)->default('RSA-2048');
            // SHA-256 Base64 untuk audit / deteksi perubahan kunci.
            $table->string('fingerprint', 100)->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_keys');
    }
};
