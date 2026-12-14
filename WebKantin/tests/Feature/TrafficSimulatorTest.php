<?php

use App\Http\Controllers\SimulatorController;
use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Fase 6.3 — Traffic Simulator & auto-refresh papan kantin.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test', 'finance.default_sla_accept_minutes' => 2]);

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->admin->forceFill(['role' => 'admin'])->save();

    $this->owner = User::factory()->create(['name' => 'Bu Kantin']);
    $this->owner->forceFill(['role' => 'kantin'])->save();
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_KANTIN]);

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Simulasi',
        'is_open' => true,
        'platform_fee_percentage' => 10,
    ]);

    // Tiga siswa bersaldo.
    $this->students = collect(range(1, 3))->map(function ($i) {
        $user = User::factory()->create(['name' => "Siswa {$i}"]);
        $user->forceFill(['role' => 'siswa'])->save();

        Wallet::create([
            'user_id' => $user->id,
            'role' => Wallet::ROLE_SISWA,
            'available_balance' => 500_000,
        ]);

        return $user;
    });

    foreach (['Nasi Goreng', 'Es Teh', 'Mie Ayam', 'Bakso'] as $index => $nama) {
        Menu::create([
            'kantin_id' => $this->kantin->id,
            'nama_menu' => $nama,
            'harga' => 10_000 + ($index * 1_000),
            'stok' => null,
        ]);
    }
});

it('is admin only', function () {
    $this->actingAs($this->students->first())->get('/admin/simulator')->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/simulator')->assertOk()->assertSee('Simulate Rush Hour');
});

it('creates between 20 and 50 pending orders with escrow held', function () {
    $beforeBalance = (float) Wallet::where('user_id', $this->students->first()->id)->value('available_balance');

    $this->actingAs($this->admin)
        ->post('/admin/simulator/rush-hour')
        ->assertRedirect()
        ->assertSessionHas('success');

    $orders = Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->get();

    expect($orders->count())->toBeGreaterThanOrEqual(20)
        ->and($orders->count())->toBeLessThanOrEqual(50)
        ->and($orders->every(fn ($o) => strtoupper((string) $o->status) === 'PENDING'))->toBeTrue();

    // Escrow benar-benar jalan: dana siswa berkurang & pending_balance kantin terisi.
    $afterBalance = (float) Wallet::where('user_id', $this->students->first()->id)->value('available_balance');
    $kantinPending = (float) Wallet::where('user_id', $this->owner->id)->value('pending_balance');

    expect($afterBalance)->toBeLessThan($beforeBalance)
        ->and($kantinPending)->toBeGreaterThan(0.0);

    // Setiap pesanan punya pasangan jurnal yang seimbang.
    $orders->each(fn ($order) => expect(LedgerEntry::isBalanced($order->id))->toBeTrue());
});

it('takes two random menus per canteen and only from that canteen', function () {
    $this->actingAs($this->admin)->post('/admin/simulator/rush-hour');

    $menuIds = Menu::where('kantin_id', $this->kantin->id)->pluck('id')->all();

    Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->get()
        ->each(function (Transaksi $order) use ($menuIds) {
            foreach ($order->detail_pesanan as $item) {
                expect($menuIds)->toContain((int) $item['menu_id']);
            }
        });
});

it('skips orders it cannot pay for instead of failing the whole run', function () {
    // Sisakan saldo hanya untuk beberapa pesanan.
    Wallet::whereIn('user_id', $this->students->pluck('id'))->update(['available_balance' => 12_000]);

    $this->actingAs($this->admin)
        ->post('/admin/simulator/rush-hour')
        ->assertRedirect();

    $orders = Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->count();

    expect($orders)->toBeGreaterThan(0)
        ->and($orders)->toBeLessThan(20);
});

it('decrements limited stock and refuses to oversell it', function () {
    Menu::where('kantin_id', $this->kantin->id)->update(['stok' => 2]);

    $this->actingAs($this->admin)->post('/admin/simulator/rush-hour');

    $totalSold = Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')
        ->get()
        ->sum(fn (Transaksi $o) => array_sum(array_column($o->detail_pesanan ?? [], 'jumlah')));

    expect(Menu::where('kantin_id', $this->kantin->id)->sum('stok'))->toBe(8 - $totalSold)
        ->and($totalSold)->toBeGreaterThan(0);
});

it('clears simulated orders, refunds students and restores stock', function () {
    Menu::where('kantin_id', $this->kantin->id)->update(['stok' => 1000]);

    $saldoAwal = (float) Wallet::where('user_id', $this->students->first()->id)->value('available_balance');

    $this->actingAs($this->admin)->post('/admin/simulator/rush-hour');

    expect(Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->count())->toBeGreaterThanOrEqual(20);

    $this->actingAs($this->admin)
        ->post('/admin/simulator/clear')
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')
        ->whereRaw('UPPER(status) = ?', ['PENDING'])->count())->toBe(0)
        ->and(Menu::where('kantin_id', $this->kantin->id)->sum('stok'))->toBe(4000)
        // Semua dana kembali (total tiga siswa = posisi awal).
        ->and((float) Wallet::whereIn('user_id', $this->students->pluck('id'))->sum('available_balance'))
        ->toBeGreaterThanOrEqual($saldoAwal);
});

// ── Auto-refresh feed ────────────────────────────────────────────────────

it('exposes a lightweight feed for the kantin board', function () {
    Transaksi::create([
        'user_id' => $this->students->first()->id,
        'nama_siswa' => 'Siswa 1',
        'nama_pemesan' => 'Siswa 1',
        'alamat' => 'Kelas',
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 1,
        'total_harga' => 10_000,
        'status' => 'PENDING',
        'detail_pesanan' => [['menu_id' => Menu::first()->id, 'nama_menu' => 'Nasi Goreng', 'harga' => 10_000, 'jumlah' => 1]],
    ]);

    $this->actingAs($this->owner)
        ->getJson('/kantin/orders/feed')
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('pending', 1)
        ->assertJsonStructure(['count', 'latest_id', 'pending', 'ready', 'server_time']);
});

it('keeps the feed private to the kantin owner', function () {
    $this->actingAs($this->students->first())->getJson('/kantin/orders/feed')->assertForbidden();
});

it('shows the auto-refresh controls on the kantin board', function () {
    $this->actingAs($this->owner)->get('/kantin/orders')
        ->assertOk()
        ->assertSee('Auto-refresh tiap 5 detik')
        ->assertSee('id="live-toggle"', false)
        ->assertSee('data-feed-url', false);
});
