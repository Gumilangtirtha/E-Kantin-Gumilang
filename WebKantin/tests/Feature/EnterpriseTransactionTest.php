<?php

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows full transaction details to an authenticated admin', function () {
    $order = Transaksi::create([
        'nama_siswa' => 'Pembeli',
        'nama_pemesan' => 'Pembeli',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 1,
        'total_harga' => 15000,
        'metode_pembayaran' => 'QRIS',
        'status' => 'PENDING',
        'detail_pesanan' => [['nama_menu' => 'Nasi Goreng', 'harga' => 15000, 'jumlah' => 1]],
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('transaksis.show', $order->id))
        ->assertOk()
        ->assertSee('Informasi Pembayaran')
        ->assertSee('Verifikasi Pembayaran QRIS')
        ->assertSee('Rincian Menu');
});

it('requires QRIS verification before moving a pending order to DIKEMAS', function () {
    $order = Transaksi::create([
        'nama_siswa' => 'Pembeli',
        'nama_pemesan' => 'Pembeli',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 12000,
        'metode_pembayaran' => 'QRIS',
        'status' => 'PENDING',
    ]);

    $this->actingAs(User::factory()->create())
        ->patch(route('transaksis.enterpriseStatus', $order->id), ['status' => 'DIKEMAS'])
        ->assertRedirect()
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('PENDING');

    $this->post(route('transaksis.verifyPayment', $order->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->patch(route('transaksis.enterpriseStatus', $order->id), ['status' => 'DIKEMAS'])
        ->assertRedirect(route('transaksis.show', $order->id));

    expect($order->fresh()->status)->toBe('DIKEMAS')
        ->and($order->fresh()->pembayaran_terverifikasi)->toBeTrue();
});

it('requires a rejection reason and prevents invalid status transitions', function () {
    $order = Transaksi::create([
        'nama_siswa' => 'Pembeli',
        'nama_pemesan' => 'Pembeli',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    $this->actingAs(User::factory()->create())
        ->from(route('transaksis.show', $order->id))
        ->patch(route('transaksis.enterpriseStatus', $order->id), ['status' => 'BATAL'])
        ->assertRedirect(route('transaksis.show', $order->id))
        ->assertSessionHasErrors('alasan_penolakan');

    $this->patch(route('transaksis.enterpriseStatus', $order->id), [
        'status' => 'BATAL',
        'alasan_penolakan' => 'Menu habis',
    ])->assertRedirect(route('transaksis.show', $order->id));

    expect($order->fresh()->status)->toBe('BATAL')
        ->and($order->fresh()->balasan_admin)->toBe('Pesanan ditolak: Menu habis');
});
