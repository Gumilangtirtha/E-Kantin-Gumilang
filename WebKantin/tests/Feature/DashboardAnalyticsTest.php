<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;

it('shows dashboard totals, seven-day revenue, and top ordered menu quantities', function () {
    $this->travelTo(Carbon::parse('2026-10-22 12:00:00'));

    $kantin = Kantin::create([
        'nama' => 'Kantin Utama',
        'deskripsi' => 'Kantin pengujian',
        'rating' => 4.5,
        'is_open' => true,
    ]);

    Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Goreng',
        'harga' => 15000,
    ]);
    Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Es Teh',
        'harga' => 5000,
    ]);

    $makeTransaction = static function (string $status, int $total, array $details, Carbon $date): void {
        Transaksi::create([
            'nama_siswa' => 'Siswa',
            'alamat' => 'Alamat',
            'menu_pesanan' => 'Pesanan',
            'jumlah' => array_sum(array_column($details, 'jumlah')),
            'nama_pemesan' => 'Pemesan',
            'total_harga' => $total,
            'status' => $status,
            'detail_pesanan' => $details,
            'tanggal' => $date,
        ]);
    };

    $makeTransaction('SELESAI', 1000, [
        ['menu_id' => 1, 'nama_menu' => 'Nasi Goreng', 'jumlah' => 2],
    ], Carbon::parse('2026-10-22 10:00:00'));
    $makeTransaction('SELESAI', 500, [
        ['menu_id' => 1, 'nama_menu' => 'Nasi Goreng', 'jumlah' => 1],
    ], Carbon::parse('2026-10-16 10:00:00'));
    $makeTransaction('BATAL', 2000, [
        ['menu_id' => 2, 'nama_menu' => 'Es Teh', 'jumlah' => 5],
    ], Carbon::parse('2026-10-22 11:00:00'));

    $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

    $response->assertOk()
        ->assertViewHas('totalRevenue', 1500)
        ->assertViewHas('totalOrders', 3)
        ->assertViewHas('totalMenus', 2)
        ->assertViewHas('chartRevenue', [500.0, 0.0, 0.0, 0.0, 0.0, 0.0, 1000.0])
        ->assertViewHas('topMenus', function ($topMenus) {
            return $topMenus->first()['nama_menu'] === 'Es Teh'
                && $topMenus->first()['jumlah_terjual'] === 5
                && $topMenus->last()['nama_menu'] === 'Nasi Goreng'
                && $topMenus->last()['jumlah_terjual'] === 3;
        });
});
