<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 16 — KantinCoins Games Hub (TAHAP A: otak game di server).
 *
 * ATURAN KEAMANAN & INTEGRITAS:
 *   • `wallets.coins` TERPISAH dari uang. Coins hanya untuk diskon voucher di
 *     Games Hub — TIDAK pernah dipakai escrow/ledger, jadi tidak ada mutasi
 *     `available_balance`/`pending_balance` di sini.
 *   • Seluruh RNG (weighted random) hidup di tabel `game_rewards` dan dihitung
 *     server-side, bukan di Android.
 *   • `game_plays` menyimpan riwayat main → dipakai untuk cooldown 5x / 24 jam.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Saldo coins pada dompet (terpisah dari uang) ────────────────
        if (! Schema::hasColumn('wallets', 'coins')) {
            Schema::table('wallets', function (Blueprint $table) {
                $table->integer('coins')->default(0);
            });
        }

        // ── 2. Riwayat main + dasar cooldown ───────────────────────────────
        if (! Schema::hasTable('game_plays')) {
            Schema::create('game_plays', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('game_type', 32);
                $table->timestamp('played_at');
                $table->timestamps();

                // Query cooldown: hitung main per user + game dalam 24 jam.
                $table->index(['user_id', 'game_type', 'played_at'], 'game_plays_cooldown_index');
            });
        }

        // ── 3. Voucher hasil game (potongan harga, bukan saldo) ─────────────
        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('code', 32)->unique();
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->boolean('is_used')->default(false);
                $table->timestamp('expired_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_used']);
            });
        }

        // ── 4. Tabel hadiah + bobot peluang (weighted random) ──────────────
        if (! Schema::hasTable('game_rewards')) {
            Schema::create('game_rewards', function (Blueprint $table) {
                $table->id();
                $table->string('game_type', 32);

                // coins | voucher | zonk
                $table->string('reward_type', 16);

                // Jumlah coins ATAU nominal potongan voucher (0 untuk zonk).
                $table->integer('reward_value')->default(0);

                // Bobot relatif; peluang = bobot / total bobot game tersebut.
                $table->unsignedInteger('probability_weight')->default(1);

                // NULL = stok tak terbatas.
                $table->integer('stock')->nullable();

                $table->timestamps();

                $table->index(['game_type', 'reward_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('game_plays');
        Schema::dropIfExists('game_rewards');

        if (Schema::hasColumn('wallets', 'coins')) {
            Schema::table('wallets', function (Blueprint $table) {
                $table->dropColumn('coins');
            });
        }
    }
};
