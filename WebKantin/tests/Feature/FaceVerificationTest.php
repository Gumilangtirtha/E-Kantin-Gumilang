<?php

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 8 — Verifikasi Wajah (Liveness Detection).
 *
 * Yang diuji (sisi server):
 *   1. Endpoint upload foto wajib login & menolak berkas yang bukan gambar.
 *   2. Foto valid menandai akun `is_verified_human` dan tersimpan di disk public.
 *   3. Checkout diblokir selama akun belum terverifikasi.
 *   4. Badge & foto verifikasi tampil di Manajemen Akun (web admin).
 */
uses(RefreshDatabase::class);

/**
 * Foto uji. Di mesin tanpa ekstensi GD (Windows dev ini) berkas PNG asli
 * dibangun manual dengan zlib supaya validasi `image`/`dimensions` tetap teruji.
 */
function fakeFacePhoto(int $width = 300, int $height = 300): UploadedFile
{
    if (function_exists('imagecreatetruecolor')) {
        return UploadedFile::fake()->image('wajah.png', $width, $height);
    }

    $raw = '';
    for ($y = 0; $y < $height; $y++) {
        $raw .= "\x00".str_repeat("\x37\x6f\xc9", $width);
    }

    $chunk = function (string $type, string $data): string {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    };

    $png = "\x89PNG\r\n\x1a\n"
        .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
        .$chunk('IDAT', gzcompress($raw, 6))
        .$chunk('IEND', '');

    return UploadedFile::fake()->createWithContent('wajah.png', $png);
}

function makeFaceOrder(): array
{
    $kantin = Kantin::create(['nama' => 'Kantin Wajah', 'is_open' => true]);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Verifikasi',
        'harga' => 15_000,
    ]);

    return [$kantin, $menu];
}

beforeEach(function () {
    // Unggah berkas memakai multipart (post), jadi header JSON diset manual
    // supaya kegagalan tampil sebagai 401/422, bukan redirect 302.
    $this->withHeaders(['Accept' => 'application/json']);
    Storage::fake('public');
    config(['features.require_face_verification' => true]);
});

// ── Endpoint upload ──────────────────────────────────────────────────────

it('requires authentication to submit a face photo', function () {
    $this->post('/api/verify-face', ['photo' => fakeFacePhoto()])
        ->assertUnauthorized();
});

it('rejects a file that is not an image', function () {
    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $this->post('/api/verify-face', [
        'photo' => UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf'),
    ])->assertStatus(422)->assertJsonValidationErrors('photo');

    expect($user->fresh()->is_verified_human)->toBeFalse();
});

it('marks the account as verified human and stores the photo', function () {
    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $this->post('/api/verify-face', [
        'photo' => fakeFacePhoto(480, 640),
    ])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_verified_human', true);

    $user->refresh();
    expect($user->is_verified_human)->toBeTrue()
        ->and($user->verified_at)->not->toBeNull()
        ->and($user->verification_photo)->toStartWith('verifications/');

    Storage::disk('public')->assertExists($user->verification_photo);

    // URL yang dikirim ke aplikasi harus relatif (host-agnostik).
    expect($user->verificationPhotoUrl())->toStartWith('/storage/verifications/')
        ->and($user->hasVerificationPhoto())->toBeTrue();
});

it('replaces the previous photo when verifying again', function () {
    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $this->post('/api/verify-face', ['photo' => fakeFacePhoto(300, 300)])->assertCreated();
    $first = $user->fresh()->verification_photo;

    $this->post('/api/verify-face', ['photo' => fakeFacePhoto(300, 300)])->assertCreated();
    $second = $user->fresh()->verification_photo;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

it('reports verification status for the profile screen', function () {
    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/verify-face/status')
        ->assertOk()
        ->assertJsonPath('data.is_verified_human', false);

    $this->post('/api/verify-face', ['photo' => fakeFacePhoto(300, 300)])->assertCreated();

    $this->getJson('/api/verify-face/status')
        ->assertOk()
        ->assertJsonPath('data.is_verified_human', true);
});

// ── Gerbang checkout ─────────────────────────────────────────────────────

it('blocks checkout until the face is verified', function () {
    [$kantin, $menu] = makeFaceOrder();
    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $payload = [
        'nama_pemesan' => 'Belum Verifikasi',
        'total_harga' => 15_000,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Nasi Verifikasi',
            'harga' => 15_000,
            'jumlah' => 1,
        ]],
    ];

    $this->postJson('/api/checkout', $payload)
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('requires_face_verification', true)
        ->assertJsonPath('message', 'Selesaikan verifikasi wajah terlebih dahulu.');

    expect(Transaksi::count())->toBe(0);

    // Setelah verifikasi, pesanan yang sama diterima.
    $this->post('/api/verify-face', ['photo' => fakeFacePhoto(300, 300)])->assertCreated();

    $this->postJson('/api/checkout', $payload)->assertCreated();
    expect(Transaksi::count())->toBe(1);
});

it('can be switched off through configuration', function () {
    [$kantin, $menu] = makeFaceOrder();
    config(['features.require_face_verification' => false]);

    $user = User::factory()->unverifiedHuman()->create();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/checkout', [
        'nama_pemesan' => 'Mode Bebas',
        'total_harga' => 15_000,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Nasi Verifikasi',
            'harga' => 15_000,
            'jumlah' => 1,
        ]],
    ])->assertCreated();
});

// ── Web admin ────────────────────────────────────────────────────────────

it('shows the verification badge and photo link in user management', function () {
    config(['finance.admin_email' => 'admin.face@ekantin.test']);

    $admin = User::factory()->create(['email' => 'admin.face@ekantin.test']);
    $admin->forceFill(['role' => 'admin'])->save();

    $siswa = User::factory()->unverifiedHuman()->create(['name' => 'Siti Wajah']);
    $this->actingAs($siswa, 'sanctum');
    $this->post('/api/verify-face', ['photo' => fakeFacePhoto(300, 300)])->assertCreated();

    $belum = User::factory()->unverifiedHuman()->create(['name' => 'Budi Belum']);

    $this->actingAs($admin)->get('/admin/users')
        ->assertOk()
        ->assertSee('Terverifikasi (Human)')
        ->assertSee('Lihat Foto')
        ->assertSee('Belum Verifikasi')
        ->assertSee('Siti Wajah')
        ->assertSee('Budi Belum');
});
