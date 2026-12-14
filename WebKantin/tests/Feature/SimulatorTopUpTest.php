<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Http\Controllers\SimulatorController;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Fase 6.3 — opsi "isi saldo" agar Rush Hour benar-benar ramai.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test', 'demo.simulator_topup' => 1_000_000]);

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->admin->forceFill(['role' => 'admin'])->save();

    $this->owner = User::factory()->create();
    $this->owner->forceFill(['role' => 'kantin'])->save();
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_KANTIN]);

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Topup',
        'is_open' => true,
        'platform_fee_percentage' => 10,
    ]);

    Menu::create(['kantin_id' => $this->kantin->id, 'nama_menu' => 'Kopi', 'harga' => 8_000, 'stok' => null]);
    Menu::create(['kantin_id' => $this->kantin->id, 'nama_menu' => 'Roti', 'harga' => 9_000, 'stok' => null]);

    // Siswa dengan saldo sangat kecil: tanpa top-up hanya sedikit pesanan jadi.
    $this->students = collect(range(1, 3))->map(function ($i) {
        $user = User::factory()->create(['name' => "Siswa {$i}"]);
        $user->forceFill(['role' => 'siswa'])->save();

        Wallet::create([
            'user_id' => $user->id,
            'role' => Wallet::ROLE_SISWA,
            'available_balance' => 5_000,
        ]);

        return $user;
    });
});

it('tops up demo students so a full rush hour can be created', function () {
    $this->actingAs($this->admin)
        ->post('/admin/simulator/rush-hour', ['topup' => 1])
        ->assertRedirect()
        ->assertSessionHas('success');

    $created = Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->count();

    expect($created)->toBeGreaterThanOrEqual(20)
        ->and($created)->toBeLessThanOrEqual(50);

    // Top-up masuk lewat jurnal, bukan tulis saldo langsung.
    expect(\App\Models\LedgerEntry::count())->toBeGreaterThan(0);
});

it('does not top up when the option is unchecked', function () {
    $before = (float) Wallet::whereIn('user_id', $this->students->pluck('id'))->sum('available_balance');

    $this->actingAs($this->admin)->post('/admin/simulator/rush-hour');

    $created = Transaksi::where('catatan', 'like', SimulatorController::MARKER.'%')->count();
    $after = (float) Wallet::whereIn('user_id', $this->students->pluck('id'))->sum('available_balance');

    expect($created)->toBeLessThan(20)
        ->and($after)->toBeLessThanOrEqual($before);
});

it('renders the rush hour button with a visible gradient and white text', function () {
    $this->actingAs($this->admin)->get('/admin/simulator')
        ->assertOk()
        // Regresi: tanpa aturan eksplisit, latar tombol transparan membuat
        // teks putih hilang di light mode.
        ->assertSee('class="rush-btn', false)
        ->assertSee('linear-gradient(to right, #f43f5e, #f97316, #f59e0b)', false)
        ->assertSee('color: #ffffff !important', false)
        ->assertSee('Simulate Rush Hour');
});
