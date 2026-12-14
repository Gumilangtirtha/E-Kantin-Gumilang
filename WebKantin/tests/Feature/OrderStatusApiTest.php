<?php

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/** Fase 5.4 — endpoint ubah status kini wajib terautentikasi (admin/kantin/siswa pemilik). */
function actingAsPlatformAdmin(): User
{
    config(['finance.admin_email' => 'admin@uji.test']);

    $admin = User::factory()->create(['email' => 'admin@uji.test']);
    Sanctum::actingAs($admin);

    return $admin;
}

it('accepts each supported order status and rejects unsupported statuses', function () {
    actingAsPlatformAdmin();

    $order = Transaksi::create([
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    foreach (['DIKEMAS', 'TRANSIT', 'TIBA', 'SELESAI'] as $status) {
        $this->patchJson("/api/orders/{$order->id}/status", ['status' => $status])
            ->assertOk()
            ->assertJsonPath('data.status', $status);
    }

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'PROSES'])
        ->assertUnprocessable()
        ->assertJsonPath('status', 'error');

    $cancelledOrder = Transaksi::create([
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    $this->patchJson("/api/orders/{$cancelledOrder->id}/status", [
        'status' => 'BATAL',
        'alasan_penolakan' => 'Stok menu habis',
    ])->assertOk()->assertJsonPath('data.balasan_admin', 'Pesanan ditolak: Stok menu habis');
});

it('rejects status updates without a token', function () {
    $order = Transaksi::create([
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'DIKEMAS'])
        ->assertUnauthorized();

    expect(strtoupper((string) $order->fresh()->status))->toBe('PENDING');
});

it('forbids a stranger from changing someone else\'s order', function () {
    $pemilik = User::factory()->create();
    $orangLain = User::factory()->create();

    $order = Transaksi::create([
        'user_id' => $pemilik->id,
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    Sanctum::actingAs($orangLain);

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'DIKEMAS'])
        ->assertForbidden();

    expect(strtoupper((string) $order->fresh()->status))->toBe('PENDING');
});

it('lets the student owner finish their own order but not accept it', function () {
    $siswa = User::factory()->create();

    $order = Transaksi::create([
        'user_id' => $siswa->id,
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 10000,
        'status' => 'PENDING',
    ]);

    Sanctum::actingAs($siswa);

    // Siswa tidak boleh "menerima" pesanannya sendiri.
    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'DIKEMAS'])
        ->assertForbidden();

    // Tapi boleh menandai selesai setelah siap.
    $order->update(['status' => 'TIBA']);

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'SELESAI'])
        ->assertOk()
        ->assertJsonPath('data.status', 'SELESAI');
});

it('returns the payment method in order details', function () {
    // Audit Fase 8 — detail pesanan kini hanya untuk pihak yang berhak.
    $pemilik = User::factory()->create();
    Sanctum::actingAs($pemilik);

    $order = Transaksi::create([
        'user_id' => $pemilik->id,
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 12000,
        'metode_pembayaran' => 'QRIS',
        'status' => 'PENDING',
    ]);

    $this->getJson("/api/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.metode_pembayaran', 'QRIS')
        ->assertJsonPath('data.pembayaran_terverifikasi', false);
});

it('blocks QRIS orders until payment has been verified', function () {
    actingAsPlatformAdmin();

    $order = Transaksi::create([
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'total_harga' => 12000,
        'metode_pembayaran' => 'QRIS',
        'status' => 'PENDING',
    ]);

    $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'DIKEMAS'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Verifikasi pembayaran QRIS sebelum menerima dan memproses pesanan.');
});

it('returns order details, payment verification and feedback summary in history', function () {
    $order = Transaksi::create([
        'nama_siswa' => 'Pengguna Uji',
        'nama_pemesan' => 'Pengguna Uji',
        'alamat' => 'Alamat Uji',
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 2,
        'total_harga' => 30000,
        'metode_pembayaran' => 'QRIS',
        'pembayaran_terverifikasi' => true,
        'status' => 'SELESAI',
        'detail_pesanan' => [['menu_id' => 2, 'nama_menu' => 'Nasi Goreng', 'harga' => 15000, 'jumlah' => 2]],
    ]);

    $user = User::factory()->create(['name' => 'Pengguna Uji']);
    Sanctum::actingAs($user);

    $this->getJson('/api/riwayat/Pengguna%20Uji')
        ->assertOk()
        ->assertJsonPath('data.0.id', $order->id)
        ->assertJsonPath('data.0.metode_pembayaran', 'QRIS')
        ->assertJsonPath('data.0.pembayaran_terverifikasi', true)
        ->assertJsonPath('data.0.detail_pesanan.0.menu_id', 2)
        ->assertJsonPath('data.0.feedback', null);
});
