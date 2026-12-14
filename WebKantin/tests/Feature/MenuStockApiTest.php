<?php

use App\Models\Kantin;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Fase 10 — kartu menu di beranda Android butuh `stok` untuk overlay "Stok Habis".
 * Konvensi proyek (Fase 5.2): NULL = tidak dibatasi, 0 = habis.
 */
uses(RefreshDatabase::class);

it('exposes stock so the app can mark sold out menus', function () {
    $kantin = Kantin::create(['nama' => 'Kantin Stok', 'is_open' => true]);

    Menu::create(['kantin_id' => $kantin->id, 'nama_menu' => 'Habis', 'harga' => 10000, 'stok' => 0]);
    Menu::create(['kantin_id' => $kantin->id, 'nama_menu' => 'Tak Terbatas', 'harga' => 12000, 'stok' => null]);
    Menu::create(['kantin_id' => $kantin->id, 'nama_menu' => 'Tersisa', 'harga' => 15000, 'stok' => 7]);

    $response = $this->getJson('/api/menus')->assertOk();

    $menus = collect($response->json('data'))->keyBy('nama_menu');

    expect($menus['Habis']['stok'])->toBe(0)
        ->and($menus['Tak Terbatas']['stok'])->toBeNull()
        ->and($menus['Tersisa']['stok'])->toBe(7);
});
