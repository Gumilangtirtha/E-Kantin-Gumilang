<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->string('nama_pemesan')->nullable()->after('nama_siswa');
            $table->json('detail_pesanan')->nullable()->after('menu_pesanan');
            $table->text('catatan')->nullable()->after('detail_pesanan');
            $table->timestamp('tanggal')->nullable()->after('status');
            $table->string('alamat')->nullable()->change();
        });

        DB::table('transaksis')->whereNull('nama_pemesan')->update([
            'nama_pemesan' => DB::raw('nama_siswa'),
        ]);

        DB::table('transaksis')->whereNull('tanggal')->update([
            'tanggal' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        DB::table('transaksis')->whereNull('alamat')->update(['alamat' => '']);

        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn(['nama_pemesan', 'detail_pesanan', 'catatan', 'tanggal']);
            $table->string('alamat')->nullable(false)->change();
        });
    }
};
