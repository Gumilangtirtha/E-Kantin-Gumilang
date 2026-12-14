<?php

namespace Tests\Feature\Api;

use App\Models\Refund;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletRefundSecurityTest extends TestCase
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
            'status' => 'SELESAI',
            'payment_status' => 'PAID',
            'pembayaran_terverifikasi' => true,
            'detail_pesanan' => [['menu' => 'Nasi', 'qty' => 1, 'harga' => 10000]],
            'metode_pembayaran' => 'CASH',
            'tanggal' => now(),
        ], $overrides));
    }

    public function test_it_blocks_user_from_viewing_another_users_wallet(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        Wallet::create(['user_id' => $userA->id, 'available_balance' => 50000]);
        Wallet::create(['user_id' => $userB->id, 'available_balance' => 99000]);

        Sanctum::actingAs($userA);
        $res = $this->getJson('/api/wallet')->assertStatus(200)->assertJsonPath('success', true);
        $this->assertEquals($userA->id, $res->json('data.user_id'));
        $this->assertEquals('50000.00', (string) $res->json('data.available_balance'));

        $res2 = $this->getJson('/api/wallet?user_id=' . $userB->id)->assertStatus(200);
        $this->assertEquals($userA->id, $res2->json('data.user_id'));
        $this->assertNotEquals($userB->id, $res2->json('data.user_id'));
    }

    public function test_it_blocks_user_from_viewing_another_users_wallet_history(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $walletA = Wallet::create(['user_id' => $userA->id, 'available_balance' => 10000]);
        $walletB = Wallet::create(['user_id' => $userB->id, 'available_balance' => 20000]);
        WalletTransaction::create(['wallet_id' => $walletA->id, 'type' => 'topup', 'amount' => 10000, 'status' => 'success', 'description' => 'A']);
        WalletTransaction::create(['wallet_id' => $walletB->id, 'type' => 'topup', 'amount' => 20000, 'status' => 'success', 'description' => 'B']);

        Sanctum::actingAs($userA);
        $res = $this->getJson('/api/wallet/history')->assertStatus(200)->assertJsonPath('success', true);
        $data = $res->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($walletA->id, $data[0]['wallet_id']);

        $res2 = $this->getJson('/api/wallet/history?wallet_id=' . $walletB->id)->assertStatus(200);
        $data2 = $res2->json('data');
        $this->assertCount(1, $data2);
        $this->assertEquals($walletA->id, $data2[0]['wallet_id']);
    }

    public function test_it_rejects_topup_with_negative_amount(): void
    {
        $userA = User::factory()->create();
        Wallet::create(['user_id' => $userA->id, 'available_balance' => 50000]);
        Sanctum::actingAs($userA);

        $this->postJson('/api/wallet/topup', ['amount' => -10000])->assertStatus(422);
        $this->assertEquals('50000.00', (string) Wallet::where('user_id', $userA->id)->first()->available_balance);
    }

    public function test_it_rejects_topup_with_zero_amount(): void
    {
        $userA = User::factory()->create();
        Wallet::create(['user_id' => $userA->id, 'available_balance' => 50000]);
        Sanctum::actingAs($userA);

        $this->postJson('/api/wallet/topup', ['amount' => 0])->assertStatus(422);
        $this->assertEquals('50000.00', (string) Wallet::where('user_id', $userA->id)->first()->available_balance);
    }

    public function test_it_blocks_user_from_refunding_another_users_order(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);
        $tA = $this->makeTransaksi(['user_id' => $userA->id, 'nama_pemesan' => 'User A', 'status' => 'SELESAI']);

        Sanctum::actingAs($userB);
        $response = $this->postJson('/api/orders/' . $tA->id . '/refund', ['reason' => 'Rusak']);
        $this->assertTrue(in_array($response->status(), [403, 404], true), 'Expected 403/404, got ' . $response->status());
        $this->assertDatabaseMissing('refunds', ['transaksi_id' => $tA->id]);
    }

    public function test_it_rejects_refund_for_non_completed_order(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $tA = $this->makeTransaksi(['user_id' => $userA->id, 'nama_pemesan' => 'User A', 'status' => 'PENDING']);

        Sanctum::actingAs($userA);
        $response = $this->postJson('/api/orders/' . $tA->id . '/refund', ['reason' => 'Batal']);
        $this->assertTrue(in_array($response->status(), [403, 422], true), 'Expected 403/422, got ' . $response->status());
        $this->assertDatabaseMissing('refunds', ['transaksi_id' => $tA->id]);
    }

    public function test_it_prevents_duplicate_refund(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $tA = $this->makeTransaksi(['user_id' => $userA->id, 'nama_pemesan' => 'User A', 'status' => 'SELESAI']);

        Sanctum::actingAs($userA);
        $first = $this->postJson('/api/orders/' . $tA->id . '/refund', ['reason' => 'Rusak']);
        $first->assertStatus(201);

        $second = $this->postJson('/api/orders/' . $tA->id . '/refund', ['reason' => 'Rusak lagi']);
        $this->assertTrue(in_array($second->status(), [409, 422], true), 'Expected 409/422, got ' . $second->status());
        $this->assertEquals(1, Refund::where('transaksi_id', $tA->id)->count());
    }

    public function test_it_blocks_user_from_viewing_another_users_refund(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);
        $tA = $this->makeTransaksi(['user_id' => $userA->id, 'nama_pemesan' => 'User A', 'status' => 'SELESAI']);
        Refund::create([
            'transaksi_id' => $tA->id,
            'user_id' => $userA->id,
            'reason' => 'Rusak',
            'status' => 'pending',
            'refund_amount' => $tA->total_harga,
        ]);

        Sanctum::actingAs($userB);
        $response = $this->getJson('/api/orders/' . $tA->id . '/refund');
        $this->assertTrue(in_array($response->status(), [403, 404], true), 'Expected 403/404, got ' . $response->status());
    }
}