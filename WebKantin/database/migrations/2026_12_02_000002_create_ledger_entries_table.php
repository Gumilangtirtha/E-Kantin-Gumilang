<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4.1 — jurnal Double-Entry.
 *
 * Setiap perpindahan uang dicatat sebagai pasangan baris:
 *   • satu atau lebih `debit`  (uang keluar dari sebuah dompet),
 *   • satu atau lebih `credit` (uang masuk ke dompet lain).
 *
 * ATURAN EMAS: untuk setiap `transaction_id`,
 *     SUM(amount WHERE type = 'debit') == SUM(amount WHERE type = 'credit')
 *
 * Kesetaraan itu tidak bisa dijaga oleh constraint kolom biasa, sehingga
 * diverifikasi di layer aplikasi lewat App\Models\LedgerEntry::isBalanced()
 * dan akan dipanggil oleh service pada tahap 4.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();

            // Pesanan terkait. Nullable agar top-up/adjustment tanpa pesanan
            // tetap bisa dijurnal. restrictOnDelete: jurnal tidak boleh ikut
            // terhapus saat pesanan dihapus (audit trail harus utuh).
            $table->foreignId('transaction_id')
                ->nullable()
                ->constrained('transaksis')
                ->restrictOnDelete();

            $table->foreignId('wallet_id')
                ->constrained('wallets')
                ->restrictOnDelete();

            $table->enum('type', ['debit', 'credit']);
            $table->decimal('amount', 15, 2);
            $table->string('description');

            $table->timestamps();

            // Untuk verifikasi keseimbangan per transaksi.
            $table->index(['transaction_id', 'type']);

            // Untuk menelusuri riwayat mutasi sebuah dompet.
            $table->index(['wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
