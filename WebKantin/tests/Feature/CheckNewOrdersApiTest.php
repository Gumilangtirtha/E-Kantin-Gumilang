<?php

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('returns pending order count and latest order identifiers when authenticated', function () {
    Sanctum::actingAs(User::factory()->create());
    $pendingOrder = Transaksi::create([
        'nama_siswa' => 'Pembeli Satu',
        'nama_pemesan' => 'Pembeli Satu',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    $latestOrder = Transaksi::create([
        'nama_siswa' => 'Pembeli Dua',
        'nama_pemesan' => 'Pembeli Dua',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 12000,
        'status' => 'DIKEMAS',
    ]);

    $this->getJson('/api/check-new-orders')
        ->assertOk()
        ->assertJsonPath('pending_count', 1)
        ->assertJsonPath('last_id', $latestOrder->id)
        ->assertJsonPath('latest_order_id', $latestOrder->id)
        ->assertJsonPath('latest_pending_order_id', $pendingOrder->id)
        ->assertJsonMissingPath('customer_email')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('returns zero pending orders when the table is empty', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/check-new-orders')
        ->assertOk()
        ->assertJsonPath('pending_count', 0)
        ->assertJsonPath('last_id', 0)
        ->assertJsonPath('latest_pending_order_id', 0);
});

it('requires authentication for check_new_orders', function () {
    $this->getJson('/api/check-new-orders')->assertStatus(401);
});
