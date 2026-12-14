<?php

use App\Models\Strike;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * Fase 6.2 — endpoint login demo untuk Role Switcher Android.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'demo.enabled' => true,
        'demo.email_domain' => 'demo.ekantin.test',
        'demo.password' => 'demo12345',
    ]);

    $this->demo = User::create([
        'name' => 'Siswa Demo',
        'email' => 'siswa1@demo.ekantin.test',
        'role' => 'siswa',
        'is_active' => true,
        'password' => 'demo12345',
    ]);

    // UserObserver sudah membuat dompet karena `role` diisi eksplisit.
    Wallet::where('user_id', $this->demo->id)->update(['available_balance' => 100000]);
});

it('issues a token for a demo account without a captcha', function () {
    $this->postJson('/api/demo/login', [
        'email' => 'siswa1@demo.ekantin.test',
        'password' => 'demo12345',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('user.email', 'siswa1@demo.ekantin.test')
        ->assertJsonPath('user.role', 'siswa')
        ->assertJsonStructure(['token']);

    expect($this->demo->tokens()->count())->toBe(1);
});

it('rejects a wrong password', function () {
    $this->postJson('/api/demo/login', [
        'email' => 'siswa1@demo.ekantin.test',
        'password' => 'salah',
    ])->assertUnauthorized();

    expect($this->demo->tokens()->count())->toBe(0);
});

it('refuses accounts outside the demo domain', function () {
    User::create([
        'name' => 'Siswa Asli',
        'email' => 'siswa.asli@sekolah.sch.id',
        'role' => 'siswa',
        'password' => 'rahasia123',
    ]);

    $this->postJson('/api/demo/login', [
        'email' => 'siswa.asli@sekolah.sch.id',
        'password' => 'rahasia123',
    ])->assertForbidden();
});

it('is disabled when the demo config is off', function () {
    config(['demo.enabled' => false]);

    $this->postJson('/api/demo/login', [
        'email' => 'siswa1@demo.ekantin.test',
        'password' => 'demo12345',
    ])->assertNotFound();
});

it('refuses a suspended demo account', function () {
    $this->demo->update(['is_active' => false]);

    $this->postJson('/api/demo/login', [
        'email' => 'siswa1@demo.ekantin.test',
        'password' => 'demo12345',
    ])->assertForbidden()
        ->assertJsonPath('suspended', true);
});

it('refuses a banned demo account', function () {
    Strike::give($this->demo->id, Strike::ROLE_SISWA, 'Pelanggaran demo', null);
    config(['finance.strike_limit' => 1]);

    $this->postJson('/api/demo/login', [
        'email' => 'siswa1@demo.ekantin.test',
        'password' => 'demo12345',
    ])->assertForbidden()
        ->assertJsonPath('banned', true);
});

it('seeds demo accounts with a known password', function () {
    \App\Models\Kantin::create(['nama' => 'Kantin Barokah', 'is_open' => true]);

    $this->artisan('demo:accounts')->assertSuccessful();

    $siswa = User::where('email', 'siswa1@demo.ekantin.test')->firstOrFail();

    expect($siswa->role)->toBe('siswa')
        ->and($siswa->is_active)->toBeTrue()
        ->and(Hash::check('demo12345', $siswa->password))->toBeTrue()
        ->and($siswa->wallet)->not->toBeNull()
        ->and(User::where('email', 'like', '%@demo.ekantin.test')->where('role', 'kantin')->exists())->toBeTrue();
});
