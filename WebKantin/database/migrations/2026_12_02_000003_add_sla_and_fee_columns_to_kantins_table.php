<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4.1 — aturan per-kantin (Multi-Kantin).
 *
 * Setiap kantin dapat memiliki komisi dan SLA yang berbeda:
 *   • platform_fee_percentage — komisi platform untuk kantin ini.
 *   • sla_accept_minutes      — batas waktu kantin mengonfirmasi pesanan.
 *   • sla_prepare_minutes     — batas waktu menyiapkan pesanan.
 *
 * Kolom `is_open` sudah ditambahkan pada migrasi sebelumnya
 * (2026_02_28_000002_add_is_open_to_kantins_table.php), jadi tidak diduplikasi
 * di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            // Komisi platform (%) khusus kantin ini. Default mengikuti config/finance.php.
            $table->decimal('platform_fee_percentage', 5, 2)->default(5.00);

            // SLA konfirmasi pesanan oleh kantin (menit).
            $table->unsignedInteger('sla_accept_minutes')->default(2);

            // SLA penyiapan pesanan (menit).
            $table->unsignedInteger('sla_prepare_minutes')->default(15);
        });
    }

    public function down(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            $table->dropColumn([
                'platform_fee_percentage',
                'sla_accept_minutes',
                'sla_prepare_minutes',
            ]);
        });
    }
};
