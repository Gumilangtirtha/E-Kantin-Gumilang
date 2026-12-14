<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\User;

it('stores checkout data in the current and legacy transaction columns', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $kantin = Kantin::create(['nama' => 'Kantin A']);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Goreng',
        'harga' => 15000,
    ]);

    $response = $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Budi Santoso',
        'total_harga' => 30000,
        'catatan' => 'Tidak pedas',
        'detail_pesanan' => [
            [
                'menu_id' => $menu->id,
                'nama_menu' => 'Nasi Goreng',
                'harga' => 15000,
                'jumlah' => 2,
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.nama_pemesan', 'Budi Santoso')
        ->assertJsonPath('data.detail_pesanan.0.menu_id', $menu->id)
        ->assertJsonPath('data.payment_status', 'UNPAID');

    $this->assertDatabaseHas('transaksis', [
        'nama_siswa' => 'Budi Santoso',
        'alamat' => null,
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 2,
        'nama_pemesan' => 'Budi Santoso',
        'total_harga' => 30000,
        'payment_status' => 'UNPAID',
        'catatan' => 'Tidak pedas',
    ]);
});

it('marks a development QRIS payment as paid only through the simulation endpoint', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $kantin = Kantin::create(['nama' => 'Kantin B']);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Mie Ayam',
        'harga' => 12000,
    ]);

    $order = $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Ayu',
        'total_harga' => 12000,
        'metode_pembayaran' => 'QRIS',
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Mie Ayam',
            'harga' => 12000,
            'jumlah' => 1,
        ]],
    ])->assertCreated()->json('data.id');

    $this->postJson("/api/orders/{$order}/simulate-qris-payment")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.payment_status', 'PAID');

    $this->assertDatabaseHas('transaksis', [
        'id' => $order,
        'payment_status' => 'PAID',
        'pembayaran_terverifikasi' => true,
    ]);
});

it('rejects checkout without a valid session', function () {
    $response = $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Tamu',
        'total_harga' => 15000,
        'detail_pesanan' => [],
    ]);

    $response->assertUnauthorized();
});

// ── Fase 5.4: jalur /api/checkout juga memotong stok ──────────────────────

it('reserves stock on the e2ee checkout path', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $kantin = Kantin::create(['nama' => 'Kantin Stok']);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Es Teh',
        'harga' => 5000,
        'stok' => 4,
    ]);

    $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Budi',
        'total_harga' => 10000,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Es Teh',
            'harga' => 5000,
            'jumlah' => 2,
        ]],
    ])->assertCreated();

    expect((int) $menu->fresh()->stok)->toBe(2)
        ->and(App\Models\Transaksi::latest('id')->first()->stock_reserved_at)->not->toBeNull();
});

it('rejects an oversell on the e2ee checkout path', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $kantin = Kantin::create(['nama' => 'Kantin Langka']);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Sate',
        'harga' => 5000,
        'stok' => 1,
    ]);

    $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Budi',
        'total_harga' => 10000,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Sate',
            'harga' => 5000,
            'jumlah' => 2,
        ]],
    ])->assertStatus(422);

    expect((int) $menu->fresh()->stok)->toBe(1)
        ->and(App\Models\Transaksi::count())->toBe(0);
});
