<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 11 — Ulasan dengan foto.
 *
 * Satu gambar opsional per feedback. Berkas disimpan di disk `public`
 * (storage/app/public/feedbacks) dan hanya PATH-nya yang masuk database,
 * supaya tidak ada URL host-terikat yang tersimpan permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('feedbacks', 'feedback_image')) {
            Schema::table('feedbacks', function (Blueprint $table) {
                $table->string('feedback_image')->nullable()->after('rating');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('feedbacks', 'feedback_image')) {
            Schema::table('feedbacks', function (Blueprint $table) {
                $table->dropColumn('feedback_image');
            });
        }
    }
};
