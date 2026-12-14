<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add is_open column to kantins table (non-destructive).
     */
    public function up(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            if (!Schema::hasColumn('kantins', 'is_open')) {
                $table->boolean('is_open')->default(true)->after('rating');
            }
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('kantins', function (Blueprint $table) {
            if (Schema::hasColumn('kantins', 'is_open')) {
                $table->dropColumn('is_open');
            }
        });
    }
};

