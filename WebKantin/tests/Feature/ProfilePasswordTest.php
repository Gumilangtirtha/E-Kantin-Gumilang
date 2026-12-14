<?php

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * Fase 7 — halaman "Profil Saya" (admin & kantin) + ubah password ketat
 * + dropdown user di topbar.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->admin = User::factory()->create([
        'name' => 'Gumilang Tirtha Perdana',
        'email' => 'admin@ekantin.test',
        'password' => 'passwordLama123',
    ]);
    $this->admin->forceFill(['role' => 'admin'])->save();
    Wallet::create(['user_id' => $this->admin->id, 'role' => Wallet::ROLE_ADMIN]);

    $this->kantinUser = User::factory()->create([
        'name' => 'Bu Kantin',
        'email' => 'kantin@sekolah.test',
        'password' => 'passwordLama123',
    ]);
    $this->kantinUser->forceFill(['role' => 'kantin'])->save();
    Wallet::create(['user_id' => $this->kantinUser->id, 'role' => Wallet::ROLE_KANTIN]);
});

// ── Akses ────────────────────────────────────────────────────────────────

it('requires login to open the profile page', function () {
    $this->get('/profile')->assertRedirect('/login');
    $this->put('/profile/password', [])->assertRedirect('/login');
});

it('shows name, email, role and the password form to the admin', function () {
    $this->actingAs($this->admin)->get('/profile')
        ->assertOk()
        ->assertSee('Gumilang Tirtha Perdana')
        ->assertSee('admin@ekantin.test')
        ->assertSee('Admin')
        ->assertSee('Ubah Password')
        ->assertSee('name="current_password"', false)
        ->assertSee('name="password_confirmation"', false);
});

it('lets a kantin owner open the profile page too', function () {
    $this->actingAs($this->kantinUser)->get('/profile')
        ->assertOk()
        ->assertSee('Bu Kantin')
        ->assertSee('Kantin')
        ->assertSee('Ubah Password');
});

it('renders the dedicated edit page', function () {
    $this->actingAs($this->admin)->get('/profile/edit')
        ->assertOk()
        ->assertSee('Simpan Password')
        ->assertSee(route('profile.password'), false);
});

// ── Ubah password ────────────────────────────────────────────────────────

it('changes the password when the current password is correct', function () {
    $this->actingAs($this->admin)->put('/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'passwordBaru456',
        'password_confirmation' => 'passwordBaru456',
    ])->assertRedirect(route('profile'))
        ->assertSessionHas('success', 'Password berhasil diubah.');

    expect(Hash::check('passwordBaru456', $this->admin->fresh()->password))->toBeTrue()
        ->and(Hash::check('passwordLama123', $this->admin->fresh()->password))->toBeFalse();
});

it('rejects a wrong current password', function () {
    $this->actingAs($this->admin)->put('/profile/password', [
        'current_password' => 'salah-sekali',
        'password' => 'passwordBaru456',
        'password_confirmation' => 'passwordBaru456',
    ])->assertSessionHasErrors('current_password');

    expect(Hash::check('passwordLama123', $this->admin->fresh()->password))->toBeTrue();
});

it('rejects a mismatched confirmation', function () {
    $this->actingAs($this->admin)->put('/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'passwordBaru456',
        'password_confirmation' => 'bedaSekali789',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('passwordLama123', $this->admin->fresh()->password))->toBeTrue();
});

it('rejects a password shorter than 8 characters', function () {
    $this->actingAs($this->admin)->put('/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'pendek',
        'password_confirmation' => 'pendek',
    ])->assertSessionHasErrors('password');
});

it('rejects reusing the same password', function () {
    $this->actingAs($this->admin)->put('/profile/password', [
        'current_password' => 'passwordLama123',
        'password' => 'passwordLama123',
        'password_confirmation' => 'passwordLama123',
    ])->assertSessionHasErrors('password');
});

it('requires every field', function () {
    $this->actingAs($this->admin)->put('/profile/password', [])
        ->assertSessionHasErrors(['current_password', 'password']);
});

// ── Topbar dropdown ──────────────────────────────────────────────────────

it('shows a clickable user dropdown with profile and logout', function () {
    $response = $this->actingAs($this->admin)->get('/profile');

    $response->assertOk()
        ->assertSee('id="user-menu-button"', false)
        ->assertSee('id="user-menu-panel"', false)
        ->assertSee('Profil Saya')
        ->assertSee('Logout')
        ->assertSee('href="'.route('profile').'"', false);
});

it('only shows the app settings link to the platform admin', function () {
    $this->actingAs($this->admin)->get('/profile')
        ->assertOk()
        ->assertSee('Pengaturan Aplikasi');

    $this->actingAs($this->kantinUser)->get('/profile')
        ->assertOk()
        ->assertDontSee('Pengaturan Aplikasi');
});

// ── Regresi: /settings tidak berubah ─────────────────────────────────────

it('keeps the app settings page working for the admin', function () {
    $this->actingAs($this->admin)->get('/settings')
        ->assertOk()
        ->assertDontSee('Ubah Password');
});
