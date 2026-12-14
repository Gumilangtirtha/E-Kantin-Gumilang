<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'alamat_pengiriman')) {
                $table->text('alamat_pengiriman')->nullable()->after('alamat');
            }
            if (!Schema::hasColumn('transaksis', 'penerima_nama')) {
                $table->string('penerima_nama')->nullable()->after('alamat_pengiriman');
            }
            if (!Schema::hasColumn('transaksis', 'penerima_hp')) {
                $table->string('penerima_hp', 30)->nullable()->after('penerima_nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $columns = ['penerima_hp', 'penerima_nama', 'alamat_pengiriman'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('transaksis', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
