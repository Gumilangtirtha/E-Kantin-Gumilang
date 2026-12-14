<?php

use App\Models\ActivityLog;
use App\Models\Kantin;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Fase 6.1 — Super Admin: manajemen akun (siswa/kantin/admin).
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->admin->forceFill(['role' => 'admin'])->save();
});

function akunBaru(array $override = []): array
{
    return array_merge([
        'name' => 'Siswa Baru',
        'email' => 'siswa.baru@sekolah.test',
        'role' => 'siswa',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ], $override);
}

// ── Akses ────────────────────────────────────────────────────────────────

it('is only accessible by the platform admin', function () {
    $siswa = User::factory()->create(['role' => 'siswa']);
    $pemilik = User::factory()->create(['role' => 'kantin']);

    $this->actingAs($siswa)->get('/admin/users')->assertForbidden();
    $this->actingAs($pemilik)->get('/admin/users')->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/users')->assertOk();
});

it('renders the account list with roles', function () {
    User::factory()->create(['name' => 'Siswa Satu', 'role' => 'siswa', 'email' => 'satu@sekolah.test']);

    $this->actingAs($this->admin)->get('/admin/users')
        ->assertOk()
        ->assertSee('Manajemen Akun')
        ->assertSee('Siswa Satu')
        ->assertSee('satu@sekolah.test')
        ->assertSee('AKTIF');
});

// ── Create ───────────────────────────────────────────────────────────────

it('creates a student account with an automatic wallet', function () {
    $this->actingAs($this->admin)->post('/admin/users', akunBaru())->assertRedirect('/admin/users');

    $user = User::where('email', 'siswa.baru@sekolah.test')->firstOrFail();

    expect($user->role)->toBe('siswa')
        ->and($user->is_active)->toBeTrue()
        ->and($user->wallet)->not->toBeNull()
        ->and($user->wallet->role)->toBe(Wallet::ROLE_SISWA)
        ->and(ActivityLog::where('action_type', 'create')->count())->toBe(1);
});

it('creates a kantin account and attaches the chosen canteen', function () {
    $kantin = Kantin::create(['nama' => 'Kantin Baru', 'is_open' => true]);

    $this->actingAs($this->admin)->post('/admin/users', akunBaru([
        'name' => 'Pak Pemilik',
        'email' => 'pemilik@sekolah.test',
        'role' => 'kantin',
        'kantin_id' => $kantin->id,
    ]))->assertRedirect('/admin/users');

    $user = User::where('email', 'pemilik@sekolah.test')->firstOrFail();

    expect($user->role)->toBe('kantin')
        ->and($user->wallet->role)->toBe(Wallet::ROLE_KANTIN)
        ->and($kantin->fresh()->user_id)->toBe($user->id);
});

it('requires a canteen when the role is kantin', function () {
    $this->actingAs($this->admin)
        ->post('/admin/users', akunBaru(['role' => 'kantin']))
        ->assertSessionHasErrors('kantin_id');

    expect(User::where('email', 'siswa.baru@sekolah.test')->exists())->toBeFalse();
});

it('rejects duplicate and malformed emails', function () {
    User::factory()->create(['email' => 'dipakai@sekolah.test']);

    $this->actingAs($this->admin)
        ->post('/admin/users', akunBaru(['email' => 'dipakai@sekolah.test']))
        ->assertSessionHasErrors('email');

    $this->actingAs($this->admin)
        ->post('/admin/users', akunBaru(['email' => 'bukan-email']))
        ->assertSessionHasErrors('email');
});

it('rejects a weak or unconfirmed password', function () {
    $this->actingAs($this->admin)
        ->post('/admin/users', akunBaru(['password' => 'pendek', 'password_confirmation' => 'pendek']))
        ->assertSessionHasErrors('password');

    $this->actingAs($this->admin)
        ->post('/admin/users', akunBaru(['password_confirmation' => 'beda-sekali']))
        ->assertSessionHasErrors('password');
});

// ── Update ───────────────────────────────────────────────────────────────

it('keeps its own email valid while editing', function () {
    $user = User::factory()->create(['email' => 'tetap@sekolah.test', 'role' => 'siswa']);

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", akunBaru([
        'name' => 'Nama Diubah',
        'email' => 'tetap@sekolah.test',
    ]))->assertRedirect('/admin/users');

    expect($user->fresh()->name)->toBe('Nama Diubah');
});

it('moves a user to role kantin and releases the canteen when reverted', function () {
    $kantin = Kantin::create(['nama' => 'Kantin Pindah', 'is_open' => true]);
    $user = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", akunBaru([
        'email' => $user->email,
        'role' => 'kantin',
        'kantin_id' => $kantin->id,
    ]))->assertRedirect();

    expect($kantin->fresh()->user_id)->toBe($user->id)
        ->and($user->fresh()->role)->toBe('kantin');

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", akunBaru([
        'email' => $user->email,
        'role' => 'siswa',
    ]))->assertRedirect();

    expect($kantin->fresh()->user_id)->toBeNull()
        ->and($user->fresh()->role)->toBe('siswa');
});

it('refuses to attach a canteen that already has an owner', function () {
    $pemilikLama = User::factory()->create(['role' => 'kantin']);
    $kantin = Kantin::create(['nama' => 'Kantin Terisi', 'is_open' => true, 'user_id' => $pemilikLama->id]);
    $user = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", akunBaru([
        'email' => $user->email,
        'role' => 'kantin',
        'kantin_id' => $kantin->id,
    ]))->assertSessionHasErrors('kantin_id');

    expect($kantin->fresh()->user_id)->toBe($pemilikLama->id)
        ->and($user->fresh()->role)->toBe('siswa');
});

// ── Suspend ──────────────────────────────────────────────────────────────

it('suspends and reactivates an account', function () {
    $user = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($this->admin)->patch("/admin/users/{$user->id}/toggle-active")->assertRedirect();
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->patch("/admin/users/{$user->id}/toggle-active")->assertRedirect();
    expect($user->fresh()->is_active)->toBeTrue();
});

it('blocks a suspended account from logging in to the web panel', function () {
    $user = User::factory()->create([
        'email' => 'suspended@sekolah.test',
        'password' => bcrypt('rahasia123'),
        'is_active' => false,
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('blocks a suspended account from the API login', function () {
    $user = User::factory()->create([
        'email' => 'suspended2@sekolah.test',
        'password' => bcrypt('rahasia123'),
        'is_active' => false,
    ]);

    // Captcha wajib: siapkan token di cache seperti alur normal.
    $token = 'test-captcha-token';
    Illuminate\Support\Facades\Cache::put('captcha:'.$token, '7', 300);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'rahasia123',
        'captcha_token' => $token,
        'captcha_answer' => '7',
    ])->assertStatus(403)
        ->assertJsonPath('suspended', true);
});

it('never lets the admin suspend or delete the platform admin', function () {
    $this->actingAs($this->admin)
        ->patch("/admin/users/{$this->admin->id}/toggle-active")
        ->assertRedirect();

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

// ── Delete & audit ───────────────────────────────────────────────────────

it('deletes a clean account and releases its canteen', function () {
    $user = User::factory()->create(['role' => 'kantin']);
    Kantin::create(['nama' => 'Kantin Lepas', 'is_open' => true, 'user_id' => $user->id]);

    $this->actingAs($this->admin)->delete("/admin/users/{$user->id}")->assertRedirect('/admin/users');

    expect(User::find($user->id))->toBeNull()
        ->and(Kantin::where('nama', 'Kantin Lepas')->value('user_id'))->toBeNull()
        ->and(ActivityLog::where('action_type', 'delete')->count())->toBe(1);
});

it('refuses to delete an account that has transaction history', function () {
    $user = User::factory()->create(['role' => 'siswa']);
    Transaksi::create([
        'user_id' => $user->id,
        'nama_siswa' => 'Siswa',
        'nama_pemesan' => 'Siswa',
        'menu_pesanan' => 'Menu',
        'jumlah' => 1,
        'total_harga' => 10_000,
        'status' => 'SELESAI',
    ]);

    $this->actingAs($this->admin)
        ->delete("/admin/users/{$user->id}")
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(User::find($user->id))->not->toBeNull();
});

it('does not create a wallet for users made without an explicit role', function () {
    $user = User::factory()->create();

    expect($user->wallet)->toBeNull();
});

it('renders the create form with only unowned canteens', function () {
    $terisi = User::factory()->create(['role' => 'kantin']);
    Kantin::create(['nama' => 'Kantin Sudah Ada Pemilik', 'is_open' => true, 'user_id' => $terisi->id]);
    Kantin::create(['nama' => 'Kantin Masih Kosong', 'is_open' => true]);

    $this->actingAs($this->admin)->get('/admin/users/create')
        ->assertOk()
        ->assertSee('Buat Akun Baru')
        ->assertSee('Kantin Masih Kosong')
        ->assertDontSee('Kantin Sudah Ada Pemilik');
});

it('renders the edit form with the current canteen selected', function () {
    $pemilik = User::factory()->create(['role' => 'kantin']);
    Kantin::create(['nama' => 'Kantin Milikku', 'is_open' => true, 'user_id' => $pemilik->id]);

    $this->actingAs($this->admin)->get("/admin/users/{$pemilik->id}/edit")
        ->assertOk()
        ->assertSee('Edit Akun')
        ->assertSee('Kantin Milikku')
        ->assertSee('selected', false);
});

it('revokes existing API tokens when an account is suspended', function () {
    $user = User::factory()->create(['role' => 'siswa']);
    $user->createToken('android-token');

    expect($user->tokens()->count())->toBe(1);

    $this->actingAs($this->admin)->patch("/admin/users/{$user->id}/toggle-active")->assertRedirect();

    expect($user->fresh()->tokens()->count())->toBe(0);
});
