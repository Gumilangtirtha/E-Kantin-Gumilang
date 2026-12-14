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
    Schema::create('transaksis', function (Blueprint $table) {
        $table->id();
        $table->string('nama_siswa');      // Nama Pemesan
        $table->string('alamat');          // ALAMAT PENGIRIMAN (Baru)
        $table->string('menu_pesanan');    // Nama Makanan
        $table->integer('jumlah');         // JUMLAH PORSI (Baru)
        $table->integer('total_harga');    // TOTAL BAYAR (Baru)
        $table->string('status')->default('pending'); 
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};