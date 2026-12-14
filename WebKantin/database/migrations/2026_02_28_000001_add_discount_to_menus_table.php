<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add discount_percentage column to menus table (non-destructive).
     */
    public function up(): void
    {
        if (!Schema::hasTable('kantins')) {
            Schema::create('kantins', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->text('deskripsi')->nullable();
                $table->decimal('rating', 3, 2)->default(0);
                $table->boolean('is_open')->default(true);
                $table->string('gambar')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('menus')) {
            Schema::create('menus', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kantin_id')->constrained('kantins')->cascadeOnDelete();
                $table->string('nama_menu');
                $table->decimal('harga', 12, 2)->default(0);
                $table->decimal('discount_percentage', 5, 2)->default(0);
                $table->text('deskripsi')->nullable();
                $table->string('gambar')->nullable();
            });
        }

        Schema::table('menus', function (Blueprint $table) {
            if (!Schema::hasColumn('menus', 'discount_percentage')) {
                $table->decimal('discount_percentage', 5, 2)->default(0)->after('harga');
            }
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            Schema::table('menus', function (Blueprint $table) {
                if (Schema::hasColumn('menus', 'discount_percentage')) {
                    $table->dropColumn('discount_percentage');
                }
            });
        }
    }
};

