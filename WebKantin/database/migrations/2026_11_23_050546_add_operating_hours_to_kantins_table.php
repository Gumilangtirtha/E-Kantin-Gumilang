<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            $table->time('jam_buka')->nullable()->after('is_open');
            $table->time('jam_tutup')->nullable()->after('jam_buka');
            $table->string('hari_libur')->nullable()->after('jam_tutup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            $table->dropColumn(['jam_buka', 'jam_tutup', 'hari_libur']);
        });
    }
};
