<?php

use App\Models\Feedback;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function createFeedbackOrder(string $status = 'SELESAI', ?User $pemilik = null): array
{
    $pemilik ??= User::factory()->create(['name' => 'Pengguna Uji']);

    $kantin = Kantin::create([
        'nama' => 'Kantin Uji',
        'deskripsi' => 'Kantin untuk pengujian feedback',
        'rating' => 4.0,
        'is_open' => true,
    ]);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Menu Uji',
        'harga' => 10000,
    ]);
    $transaksi = Transaksi::create([
        'user_id' => $pemilik->id,
        'nama_siswa' => 'Pengguna Uji',
        'alamat' => 'Alamat',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 1,
        'nama_pemesan' => 'Pengguna Uji',
        'total_harga' => 10000,
        'status' => $status,
        'detail_pesanan' => [
            ['menu_id' => $menu->id, 'nama_menu' => $menu->nama_menu, 'jumlah' => 1],
        ],
    ]);

    return [$kantin, $transaksi];
}

it('accepts one feedback only for a completed order and returns approved canteen reviews', function () {
    // Audit Fase 8 — ulasan kini wajib login & hanya untuk pesanan sendiri.
    $pemilik = User::factory()->create(['name' => 'Pengguna Uji']);
    Sanctum::actingAs($pemilik);

    [$kantin, $pendingOrder] = createFeedbackOrder('PROSES', $pemilik);

    $this->postJson('/api/feedback', [
        'transaksi_id' => $pendingOrder->id,
        'rating' => 5,
        'message' => 'Bagus sekali',
    ])->assertForbidden();

    $completedOrder = Transaksi::findOrFail($pendingOrder->id);
    $completedOrder->update(['status' => 'SELESAI']);

    $payload = [
        'transaksi_id' => $completedOrder->id,
        'rating' => 4,
        'message' => 'Rasanya enak.',
    ];

    $this->postJson('/api/feedback', $payload)
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user_name', 'Pengguna Uji')
        ->assertJsonPath('data.is_approved', false);

    $this->postJson('/api/feedback', $payload)
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Ulasan berhasil diperbarui.');

    Feedback::where('transaksi_id', $completedOrder->id)->update(['is_approved' => true]);

    $this->getJson("/api/feedback/kantin/{$kantin->id}")
        ->assertOk()
        ->assertJsonPath('data.average_rating', 4)
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.feedbacks.0.message', 'Rasanya enak.');
});
