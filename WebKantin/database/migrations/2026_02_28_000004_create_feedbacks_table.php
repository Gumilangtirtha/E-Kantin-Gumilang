<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the feedbacks table (only if not exists).
     */
    public function up(): void
    {
        if (!Schema::hasTable('feedbacks')) {
            Schema::create('feedbacks', function (Blueprint $table) {
                $table->id();
                $table->string('user_name');
                $table->text('message');
                $table->unsignedTinyInteger('rating')->default(5); // 1-5 stars
                $table->boolean('is_approved')->default(false);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};

