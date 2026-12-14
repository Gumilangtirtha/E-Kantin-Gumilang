<?php

namespace Tests\Feature\Api;

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndpointAuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeTransaksi(array $overrides = []): Transaksi
    {
        $nama = $overrides['nama_pemesan'] ?? 'User Test';
        return Transaksi::create(array_merge([
            'nama_siswa' => $nama,
            'nama_pemesan' => $nama,
            'menu_pesanan' => 'Nasi',
            'jumlah' => 1,
            'total_harga' => 10000,
            'status' => 'PENDING',
            'detail_pesanan' => [['menu' => 'Nasi', 'qty' => 1, 'harga' => 10000]],
            'metode_pembayaran' => 'CASH',
            'tanggal' => now(),
        ], $overrides));
    }

    public function test_it_requires_auth_for_check_new_orders_endpoint(): void
    {
        $this->getJson('/api/check-new-orders')->assertStatus(401);

        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/check-new-orders')
            ->assertStatus(200);
    }

    public function test_it_blocks_user_from_accessing_other_users_riwayat(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);

        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/riwayat/' . rawurlencode($userB->name))
            ->assertStatus(403);

        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/riwayat/' . rawurlencode($userA->name))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    public function test_it_returns_own_riwayat_with_new_endpoint(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);

        $this->makeTransaksi(['nama_pemesan' => 'User A', 'total_harga' => 10000]);
        $this->makeTransaksi(['nama_pemesan' => 'User A', 'total_harga' => 20000]);
        $this->makeTransaksi(['nama_pemesan' => 'User B', 'total_harga' => 30000]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/riwayat')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_it_requires_auth_for_riwayat_endpoint(): void
    {
        $this->getJson('/api/riwayat')->assertStatus(401);
        $this->getJson('/api/riwayat/SiapaSaja')->assertStatus(401);
    }

    public function test_it_sets_user_id_when_creating_order_via_checkout(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $kantin = Kantin::create(['nama' => 'Kantin A']);
        $menu = Menu::create([
            'kantin_id' => $kantin->id,
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
        ]);

        $this->postJson('/api/checkout', [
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
        ])->assertCreated();

        $this->assertTrue(Transaksi::where('user_id', $user->id)->exists());
    }

    public function test_it_returns_only_matching_user_riwayat_with_null_user_id_fallback(): void
    {
        $userA = User::factory()->create(['name' => 'Budi']);
        $userB = User::factory()->create(['name' => 'Budi']);

        $t1 = $this->makeTransaksi(['user_id' => $userA->id, 'nama_pemesan' => 'Budi', 'total_harga' => 10000]);
        $t2 = $this->makeTransaksi(['user_id' => $userB->id, 'nama_pemesan' => 'Budi', 'total_harga' => 20000]);
        $t3 = $this->makeTransaksi(['user_id' => null, 'nama_pemesan' => 'Budi', 'total_harga' => 30000]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/riwayat')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($t1->id, $ids);
        $this->assertContains($t3->id, $ids);
        $this->assertNotContains($t2->id, $ids);
    }
}