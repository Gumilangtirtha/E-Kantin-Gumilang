<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 5.4 — penambalan celah: restock saat batal, keamanan updateStatus,
 * link kantin→user, input stok admin, dan sidebar.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'finance.admin_email' => 'admin@ekantin.test',
        'finance.default_sla_accept_minutes' => 2,
    ]);

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->owner = User::factory()->create(['name' => 'Bu Kantin']);
    $this->student = User::factory()->create(['name' => 'Siswa Uji']);

    Wallet::create(['user_id' => $this->student->id, 'role' => Wallet::ROLE_SISWA, 'available_balance' => 100_000]);
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_KANTIN]);
    Wallet::create(['user_id' => $this->admin->id, 'role' => Wallet::ROLE_ADMIN]);

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Uji',
        'is_open' => true,
        'sla_accept_minutes' => 2,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Menu Uji',
        'harga' => 10_000,
        'stok' => 10,
    ]);
});

function stokOrder(array $override = []): Transaksi
{
    return Transaksi::create(array_merge([
        'nama_siswa' => 'Siswa Uji',
        'nama_pemesan' => 'Siswa Uji',
        'alamat' => 'Kelas',
        'menu_pesanan' => 'Menu Uji',
        'jumlah' => 3,
        'total_harga' => 30_000,
        'status' => 'PENDING',
        'detail_pesanan' => [['menu_id' => 1, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
    ], $override));
}

// ── 1. Restock saat pembatalan ───────────────────────────────────────────

it('restores stock when the order is cancelled through the API', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
    ]);

    // Checkout sudah memotong 3 dari 10.
    $this->menu->update(['stok' => 7]);

    Sanctum::actingAs($this->student);
    $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();

    expect((int) $this->menu->fresh()->stok)->toBe(10)
        ->and($order->fresh()->stock_restored_at)->not->toBeNull();
});

it('does not restore stock twice when cancellation is repeated', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
    ]);

    $this->menu->update(['stok' => 7]);

    Sanctum::actingAs($this->student);
    $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();
    $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();

    expect((int) $this->menu->fresh()->stok)->toBe(10);
});

it('restores stock when the auto-cancel command cancels a stale order', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
    ]);
    $order->created_at = now()->subMinutes(15);
    $order->save();

    $this->menu->update(['stok' => 7]);

    $this->artisan('orders:auto-cancel')->assertSuccessful();

    expect(strtoupper((string) $order->fresh()->status))->toBe('CANCELLED')
        ->and((int) $this->menu->fresh()->stok)->toBe(10);
});

it('restores stock when status is set to BATAL through the API', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
    ]);

    $this->menu->update(['stok' => 7]);

    Sanctum::actingAs($this->admin);
    $this->patchJson("/api/orders/{$order->id}/status", [
        'status' => 'BATAL',
        'alasan_penolakan' => 'Menu habis',
    ])->assertOk();

    expect((int) $this->menu->fresh()->stok)->toBe(10);
});

it('does not inflate stock for legacy orders that never reserved it', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        // stock_reserved_at sengaja NULL → pesanan lama sebelum Fase 5.2
    ]);

    Sanctum::actingAs($this->student);
    $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();

    expect((int) $this->menu->fresh()->stok)->toBe(10);
});

it('skips menus whose stock is unlimited', function () {
    $this->menu->update(['stok' => null]);

    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
    ]);

    Sanctum::actingAs($this->student);
    $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();

    expect($this->menu->fresh()->stok)->toBeNull();
});

it('restores stock when the admin approves a cancel request in the web panel', function () {
    $order = stokOrder([
        'user_id' => $this->student->id,
        'detail_pesanan' => [['menu_id' => $this->menu->id, 'nama_menu' => 'Menu Uji', 'harga' => 10_000, 'jumlah' => 3]],
        'stock_reserved_at' => now(),
        'cancel_status' => 'requested',
        'cancel_reason' => 'Salah pesan',
    ]);

    $this->menu->update(['stok' => 7]);

    $this->actingAs($this->admin)
        ->post("/transaksis/{$order->id}/cancel-approve")
        ->assertRedirect();

    expect((int) $this->menu->fresh()->stok)->toBe(10)
        ->and(strtoupper((string) $order->fresh()->status))->toBe('BATAL');
});

// ── 3. Kantin → akun user ────────────────────────────────────────────────

it('links every ownerless kantin to a new user account', function () {
    $baru = Kantin::create(['nama' => 'Kantin Tanpa Pemilik', 'is_open' => true]);

    $this->artisan('kantin:link-users')->assertSuccessful();

    $fresh = $baru->fresh();

    expect($fresh->user_id)->not->toBeNull();

    $user = User::find($fresh->user_id);
    expect($user->email)->toBe('kantin-tanpa-pemilik@kantin.ekantin.local')
        ->and($user->name)->toBe('Pengelola Kantin Tanpa Pemilik')
        ->and(Wallet::where('user_id', $user->id)->where('role', Wallet::ROLE_KANTIN)->exists())->toBeTrue();
});

it('does not change anything in dry-run mode', function () {
    $baru = Kantin::create(['nama' => 'Kantin Kering', 'is_open' => true]);
    $before = User::count();

    $this->artisan('kantin:link-users', ['--dry-run' => true])->assertSuccessful();

    expect($baru->fresh()->user_id)->toBeNull()
        ->and(User::count())->toBe($before);
});

it('is idempotent when run twice', function () {
    Kantin::create(['nama' => 'Kantin Sekali', 'is_open' => true]);

    $this->artisan('kantin:link-users')->assertSuccessful();
    $countAfterFirst = User::count();

    $this->artisan('kantin:link-users')->assertSuccessful();

    expect(User::count())->toBe($countAfterFirst);
});

// ── 4. Input stok di admin ───────────────────────────────────────────────

it('stores stock from the admin menu form and allows clearing it to NULL', function () {
    $this->actingAs($this->admin);

    $this->post('/menus', [
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Menu Baru',
        'harga' => 5000,
        'stok' => 25,
    ])->assertRedirect();

    $menu = Menu::where('nama_menu', 'Menu Baru')->firstOrFail();
    expect((int) $menu->stok)->toBe(25);

    // Kosongkan → NULL (stok tidak dibatasi).
    $this->put("/menus/{$menu->id}", [
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Menu Baru',
        'harga' => 5000,
        'stok' => '',
    ])->assertRedirect();

    expect($menu->fresh()->stok)->toBeNull();
});

it('rejects a negative or non-integer stock', function () {
    $this->actingAs($this->admin);

    $this->post('/menus', [
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Menu Salah',
        'harga' => 5000,
        'stok' => -3,
    ])->assertSessionHasErrors('stok');
});

// ── 5. Sidebar ───────────────────────────────────────────────────────────

it('hides admin menus from a kantin owner', function () {
    $response = $this->actingAs($this->owner)->get('/kantin/orders');

    $response->assertOk()
        ->assertSee('Pesanan Kantin')
        ->assertSee('Panel Kantin')
        ->assertDontSee('Settings')
        ->assertDontSee('Kantins');
});

it('keeps the full menu for the platform admin', function () {
    $response = $this->actingAs($this->admin)->get('/kantin/orders');

    $response->assertOk()
        ->assertSee('Pesanan Kantin')
        ->assertSee('Settings')
        ->assertSee('Admin Panel');
});
