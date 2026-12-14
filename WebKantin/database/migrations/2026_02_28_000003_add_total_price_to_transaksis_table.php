<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add total_price column alias to transaksis (non-destructive).
     * Note: total_harga already exists, this adds total_price as an alias for Android compatibility.
     */
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'total_price')) {
                $table->decimal('total_price', 12, 2)->nullable()->after('total_harga');
            }
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (Schema::hasColumn('transaksis', 'total_price')) {
                $table->dropColumn('total_price');
            }
        });
    }
};

