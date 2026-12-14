<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Audit Fase 8 — keamanan lintas-user pada endpoint pesanan.
 *
 * Menutup celah: detail pesanan, konfirmasi, pengajuan batal, chat pesanan,
 * dan refund sebelumnya bisa diakses tanpa autentikasi / oleh user lain.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->admin->forceFill(['role' => 'admin'])->save();
    Wallet::create(['user_id' => $this->admin->id, 'role' => Wallet::ROLE_ADMIN]);

    $this->owner = User::factory()->create(['name' => 'Siti Pemilik']);
    $this->owner->forceFill(['role' => 'siswa'])->save();
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_SISWA, 'available_balance' => 50_000]);

    $this->stranger = User::factory()->create(['name' => 'Orang Lain']);
    Wallet::create(['user_id' => $this->stranger->id, 'role' => Wallet::ROLE_SISWA]);

    $penjual = User::factory()->create(['name' => 'Bu Kantin']);
    $penjual->forceFill(['role' => 'kantin'])->save();
    Wallet::create(['user_id' => $penjual->id, 'role' => Wallet::ROLE_KANTIN]);
    $this->kantinUser = $penjual;

    $this->kantin = Kantin::create([
        'user_id' => $penjual->id,
        'nama' => 'Kantin Audit',
        'is_open' => true,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Nasi Audit',
        'harga' => 15_000,
        'stok' => null,
    ]);

    $this->order = Transaksi::create([
        'user_id' => $this->owner->id,
        'nama_siswa' => 'Siti Pemilik',
        'nama_pemesan' => 'Siti Pemilik',
        'alamat' => 'Kelas XI RPL',
        'penerima_hp' => '081234567890',
        'menu_pesanan' => 'Nasi Audit',
        'jumlah' => 1,
        'total_harga' => 15_000,
        'status' => 'TIBA',
        'payment_status' => 'PAID',
        'metode_pembayaran' => 'KantinkuPay',
        'detail_pesanan' => [[
            'menu_id' => $this->menu->id,
            'nama_menu' => 'Nasi Audit',
            'harga' => 15_000,
            'jumlah' => 1,
        ]],
    ]);
});

// ── Detail pesanan ───────────────────────────────────────────────────────

it('refuses anonymous access to order details', function () {
    $this->getJson("/api/orders/{$this->order->id}")->assertUnauthorized();
});

it('refuses order details to another student', function () {
    Sanctum::actingAs($this->stranger);

    $this->getJson("/api/orders/{$this->order->id}")
        ->assertForbidden()
        ->assertJsonMissingPath('data.penerima_hp');
});

it('allows the owner, the canteen and the admin to read order details', function () {
    Sanctum::actingAs($this->owner);
    $this->getJson("/api/orders/{$this->order->id}")->assertOk()->assertJsonPath('data.id', $this->order->id);

    Sanctum::actingAs($this->kantinUser);
    $this->getJson("/api/orders/{$this->order->id}")->assertOk();

    Sanctum::actingAs($this->admin);
    $this->getJson("/api/orders/{$this->order->id}")->assertOk();
});

// ── Konfirmasi & pembatalan ──────────────────────────────────────────────

it('lets only the owner confirm the order as received', function () {
    $this->postJson("/api/orders/{$this->order->id}/confirm")->assertUnauthorized();

    Sanctum::actingAs($this->stranger);
    $this->postJson("/api/orders/{$this->order->id}/confirm")->assertForbidden();
    expect(strtoupper((string) $this->order->fresh()->status))->toBe('TIBA');

    Sanctum::actingAs($this->owner);
    $this->postJson("/api/orders/{$this->order->id}/confirm")->assertOk();
    expect(strtoupper((string) $this->order->fresh()->status))->toBe('SELESAI');
});

it('refuses a cancellation request from a stranger', function () {
    $this->order->update(['status' => 'PENDING']);

    Sanctum::actingAs($this->stranger);
    $this->postJson("/api/orders/{$this->order->id}/cancel-request", ['reason' => 'iseng'])
        ->assertForbidden();

    expect(strtolower((string) $this->order->fresh()->cancel_status ?: 'none'))->not->toBe('requested');
});

// ── Chat pesanan ─────────────────────────────────────────────────────────

it('keeps order chat private', function () {
    $this->getJson("/api/orders/{$this->order->id}/messages")->assertUnauthorized();

    Sanctum::actingAs($this->stranger);
    $this->getJson("/api/orders/{$this->order->id}/messages")->assertForbidden();

    Sanctum::actingAs($this->owner);
    $this->getJson("/api/orders/{$this->order->id}/messages")->assertOk()->assertJsonPath('success', true);
});

it('refuses chat messages written by a stranger', function () {
    Sanctum::actingAs($this->stranger);

    $this->postJson("/api/orders/{$this->order->id}/messages", ['message' => 'pesan asing'])
        ->assertForbidden();

    expect(\App\Models\Message::where('transaksi_id', $this->order->id)->count())->toBe(0);
});

// ── Refund ───────────────────────────────────────────────────────────────

it('keeps refund data private to the owner', function () {
    Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->owner->id,
        'reason' => 'Makanan dingin',
        'status' => 'pending',
        'refund_amount' => 15_000,
    ]);

    Sanctum::actingAs($this->stranger);
    $this->getJson("/api/orders/{$this->order->id}/refund")
        ->assertForbidden()
        ->assertJsonMissingPath('data.reason');

    Sanctum::actingAs($this->owner);
    $this->getJson("/api/orders/{$this->order->id}/refund")
        ->assertOk()
        ->assertJsonPath('data.reason', 'Makanan dingin');
});

it('refuses a refund request submitted by a stranger', function () {
    Sanctum::actingAs($this->stranger);

    $this->postJson("/api/orders/{$this->order->id}/refund", ['reason' => 'Palsu'])
        ->assertForbidden();

    expect(Refund::count())->toBe(0);
});

// ── Celah #1: token pembayaran ───────────────────────────────────────────

it('refuses a midtrans token for someone else order', function () {
    $this->postJson("/api/orders/{$this->order->id}/midtrans-token")->assertUnauthorized();

    Sanctum::actingAs($this->stranger);
    $this->postJson("/api/orders/{$this->order->id}/midtrans-token")->assertForbidden();

    expect($this->order->fresh()->snap_token)->toBeNull();
});

// ── Celah #2: ulasan (feedback) ──────────────────────────────────────────

it('refuses feedback from a stranger', function () {
    $this->order->update(['status' => 'SELESAI']);

    $payload = [
        'transaksi_id' => $this->order->id,
        'message' => 'Ulasan palsu dari orang lain',
        'rating' => 1,
    ];

    $this->postJson('/api/feedback', $payload)->assertUnauthorized();

    Sanctum::actingAs($this->stranger);
    $this->postJson('/api/feedback', $payload)->assertForbidden();

    expect(\App\Models\Feedback::count())->toBe(0);
});

it('lets the owner leave feedback on their own order', function () {
    $this->order->update(['status' => 'SELESAI']);
    Sanctum::actingAs($this->owner);

    $this->postJson('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'message' => 'Enak, porsi pas.',
        'rating' => 5,
    ])->assertCreated();

    expect(\App\Models\Feedback::where('transaksi_id', $this->order->id)->count())->toBe(1);
});

it('keeps the feedback check endpoint private', function () {
    $this->order->update(['status' => 'SELESAI']);

    \App\Models\Feedback::create([
        'transaksi_id' => $this->order->id,
        'kantin_id' => $this->kantin->id,
        'user_name' => 'Siti Pemilik',
        'message' => 'Ulasan rahasia',
        'rating' => 4,
    ]);

    $this->getJson("/api/feedback/check/{$this->order->id}")->assertUnauthorized();

    Sanctum::actingAs($this->stranger);
    $this->getJson("/api/feedback/check/{$this->order->id}")->assertForbidden();

    Sanctum::actingAs($this->owner);
    $this->getJson("/api/feedback/check/{$this->order->id}")
        ->assertOk()
        ->assertJsonPath('has_feedback', true)
        ->assertJsonPath('feedback.message', 'Ulasan rahasia');
});
