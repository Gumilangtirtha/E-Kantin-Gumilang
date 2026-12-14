<?php

use App\Models\Kantin;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/** PNG 1x1 asli — GD tidak terpasang di mesin ini, jadi byte gambar disiapkan langsung. */
function pngBytes(): string
{
    return base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='
    );
}

/** GIF 1x1 asli untuk menguji penolakan format selain jpg/png/webp. */
function gifBytes(): string
{
    return base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==');
}

/**
 * Fase 7 — perbaikan bukti refund (URL host-agnostik), thumbnail/lightbox,
 * validasi unggahan ketat, dan alasan penolakan wajib.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    Storage::fake('public');

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->admin->forceFill(['role' => 'admin'])->save();

    $this->siswa = User::factory()->create(['name' => 'Siti Siswa']);
    $this->siswa->forceFill(['role' => 'siswa'])->save();

    Wallet::create(['user_id' => $this->siswa->id, 'role' => Wallet::ROLE_SISWA, 'available_balance' => 50_000]);

    $owner = User::factory()->create();
    $owner->forceFill(['role' => 'kantin'])->save();
    Wallet::create(['user_id' => $owner->id, 'role' => Wallet::ROLE_KANTIN]);

    $kantin = Kantin::create(['user_id' => $owner->id, 'nama' => 'Kantin Uji', 'is_open' => true]);

    $this->order = Transaksi::create([
        'user_id' => $this->siswa->id,
        'nama_siswa' => 'Siti Siswa',
        'nama_pemesan' => 'Siti Siswa',
        'alamat' => 'Kelas',
        'menu_pesanan' => 'Nasi Goreng',
        'jumlah' => 1,
        'total_harga' => 20_000,
        'status' => 'SELESAI',
        'payment_status' => 'PAID',
        'pembayaran_terverifikasi' => true,
        'metode_pembayaran' => 'KantinkuPay',
    ]);
});

// ── 1. URL bukti ─────────────────────────────────────────────────────────

it('builds a host-agnostic relative url for the proof image', function () {
    $refund = Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Bukti',
        'proof_image' => 'refunds/bukti.png',
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    expect($refund->proofPath())->toBe('refunds/bukti.png')
        ->and($refund->proofUrl())->toBe('/storage/refunds/bukti.png');
});

it('normalizes legacy proof values stored as absolute urls or with public prefix', function () {
    // Instance belum disimpan: satu transaksi hanya boleh punya satu refund.
    $absolute = new Refund(['proof_image' => 'https://api.e-kantiku.my.id/storage/refunds/lama.png']);
    $prefixed = new Refund(['proof_image' => 'public/refunds/lama.png']);
    $backslash = new Refund(['proof_image' => 'refunds\\lama.png']);

    expect($absolute->proofPath())->toBe('refunds/lama.png')
        ->and($prefixed->proofPath())->toBe('refunds/lama.png')
        ->and($backslash->proofPath())->toBe('refunds/lama.png')
        ->and($absolute->proofUrl())->toBe('/storage/refunds/lama.png');
});

it('reports a missing proof file instead of showing a broken image', function () {
    $refund = Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Bukti hilang',
        'proof_image' => 'refunds/tidak-ada.png',
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    expect($refund->hasProofFile())->toBeFalse();
});

// ── 2. Halaman admin: thumbnail, lightbox, fallback ──────────────────────

it('renders a clickable thumbnail with a lightbox on the refund table', function () {
    Storage::disk('public')->put('refunds/bukti.png', 'png-bytes');

    Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Makanan dingin',
        'proof_image' => 'refunds/bukti.png',
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    $this->actingAs($this->admin)->get('/admin/refunds')
        ->assertOk()
        ->assertSee('data-proof-src="/storage/refunds/bukti.png"', false)
        ->assertSee('w-16 object-cover', false)
        ->assertSee('id="proof-lightbox"', false)
        ->assertSee('id="reject-modal"', false)
        // Bukti memakai URL relatif, bukan URL absolut berbasis APP_URL.
        ->assertSee('src="/storage/refunds/bukti.png"', false)
        ->assertDontSee('https://api.e-kantiku.my.id/storage/refunds/bukti.png', false);
});

it('shows a "Tidak ada gambar" placeholder when there is no proof', function () {
    Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Tanpa bukti',
        'proof_image' => null,
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    $this->actingAs($this->admin)->get('/admin/refunds')
        ->assertOk()
        ->assertSee('Tidak ada')
        ->assertDontSee('data-proof-src="/storage', false);
});

it('shows the rejection reason on the refund detail page', function () {
    Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Minta refund',
        'status' => 'rejected',
        'admin_note' => 'Bukti foto tidak sesuai dengan pesanan.',
        'refund_amount' => 20_000,
    ]);

    $this->actingAs($this->admin)->get('/admin/refunds/'.Refund::first()->id)
        ->assertOk()
        ->assertSee('Alasan penolakan (dilihat siswa)')
        ->assertSee('Bukti foto tidak sesuai dengan pesanan.');
});

// ── 3. Validasi unggahan (API) ───────────────────────────────────────────

it('accepts a valid png proof and returns a relative proof url', function () {
    Sanctum::actingAs($this->siswa);

    $response = $this->postJson("/api/orders/{$this->order->id}/refund", [
        'reason' => 'Makanan tidak sesuai pesanan',
        'proof_image' => UploadedFile::fake()->createWithContent('bukti.png', pngBytes()),
    ])->assertCreated();

    expect($response->json('data.proof_url'))->toStartWith('/storage/refunds/');

    $path = $response->json('data.proof_image');
    Storage::disk('public')->assertExists($path);
});

it('rejects non-image files', function () {
    Sanctum::actingAs($this->siswa);

    $this->postJson("/api/orders/{$this->order->id}/refund", [
        'reason' => 'Percobaan unggah skrip',
        'proof_image' => UploadedFile::fake()->create('jahat.php', 10, 'text/x-php'),
    ])->assertStatus(422)->assertJsonValidationErrors('proof_image');

    expect(Refund::count())->toBe(0);
});

it('rejects images larger than 2 MB', function () {
    Sanctum::actingAs($this->siswa);

    $this->postJson("/api/orders/{$this->order->id}/refund", [
        'reason' => 'Terlalu besar',
        'proof_image' => UploadedFile::fake()->createWithContent('besar.png', str_repeat('a', 3 * 1024 * 1024)),
    ])->assertStatus(422)->assertJsonValidationErrors('proof_image');
});

it('rejects a gif (only jpg/jpeg/png/webp allowed)', function () {
    Sanctum::actingAs($this->siswa);

    $this->postJson("/api/orders/{$this->order->id}/refund", [
        'reason' => 'Format gif',
        'proof_image' => UploadedFile::fake()->createWithContent('animasi.gif', gifBytes()),
    ])->assertStatus(422)->assertJsonValidationErrors('proof_image');
});

// ── 4. Alasan penolakan wajib ────────────────────────────────────────────

it('requires a rejection reason from the admin', function () {
    $refund = Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Minta refund',
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    $this->actingAs($this->admin)
        ->post("/admin/refunds/{$refund->id}/reject", [])
        ->assertSessionHasErrors('admin_note');

    $this->actingAs($this->admin)
        ->post("/admin/refunds/{$refund->id}/reject", ['admin_note' => 'no'])
        ->assertSessionHasErrors('admin_note');

    expect($refund->fresh()->status)->toBe('pending');
});

it('stores the rejection reason so the student can read it', function () {
    $refund = Refund::create([
        'transaksi_id' => $this->order->id,
        'user_id' => $this->siswa->id,
        'reason' => 'Minta refund',
        'status' => 'pending',
        'refund_amount' => 20_000,
    ]);

    $this->actingAs($this->admin)
        ->post("/admin/refunds/{$refund->id}/reject", ['admin_note' => 'Bukti foto tidak sesuai dengan pesanan.'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $fresh = $refund->fresh();

    expect($fresh->status)->toBe('rejected')
        ->and($fresh->admin_note)->toBe('Bukti foto tidak sesuai dengan pesanan.');
});
