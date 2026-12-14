<?php

use App\Models\Transaksi;

function midtransWebhookPayload(int $transactionId, string $transactionStatus, string $grossAmount): array
{
    $orderId = "EKANTIN-{$transactionId}-1699950000";
    $statusCode = '200';
    $serverKey = config('services.midtrans.server_key');

    return [
        'order_id' => $orderId,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'signature_key' => hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey),
        'transaction_status' => $transactionStatus,
    ];
}

beforeEach(function () {
    config()->set('services.midtrans.server_key', 'webhook-test-key');

    $this->transaksi = Transaksi::create([
        'nama_siswa' => 'Budi Santoso',
        'alamat' => '',
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 1,
        'nama_pemesan' => 'Budi Santoso',
        'total_harga' => 12000,
        'status' => 'PENDING',
        'payment_status' => 'UNPAID',
        'pembayaran_terverifikasi' => false,
    ]);
});

it('marks a settled Midtrans transaction paid and dikemas', function () {
    $this->postJson('/api/midtrans/callback', midtransWebhookPayload($this->transaksi->id, 'settlement', '12000.00'))
        ->assertOk()
        ->assertJsonPath('status', 'OK');

    $this->assertDatabaseHas('transaksis', [
        'id' => $this->transaksi->id,
        'payment_status' => 'PAID',
        'pembayaran_terverifikasi' => true,
        'status' => 'DIKEMAS',
    ]);
});

it('does not process a duplicate webhook after payment is already paid', function () {
    $this->postJson('/api/midtrans/callback', midtransWebhookPayload($this->transaksi->id, 'settlement', '12000.00'))
        ->assertOk();

    $this->postJson('/api/midtrans/callback', midtransWebhookPayload($this->transaksi->id, 'pending', '12000.00'))
        ->assertOk();

    $this->assertDatabaseHas('transaksis', [
        'id' => $this->transaksi->id,
        'payment_status' => 'PAID',
        'status' => 'DIKEMAS',
    ]);
});

it('rejects a webhook when the gross amount does not match the order', function () {
    $this->postJson('/api/midtrans/callback', midtransWebhookPayload($this->transaksi->id, 'settlement', '12001.00'))
        ->assertStatus(422)
        ->assertJsonPath('status', 'INVALID AMOUNT');

    $this->assertDatabaseHas('transaksis', [
        'id' => $this->transaksi->id,
        'payment_status' => 'UNPAID',
        'status' => 'PENDING',
    ]);
});
