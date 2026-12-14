<?php

use App\Models\Feedback;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 11 — Ulasan dengan foto.
 *
 * Yang dijaga:
 *   1. Foto disimpan di disk `public` (feedbacks/) dan hanya path yang masuk DB.
 *   2. Respons API mengirim `feedback_image_url` RELATIF (host-agnostik).
 *   3. Batas server 2 MB (Android sudah mengompres <= 500 KB lebih dulu).
 *   4. Foto lama dihapus saat ulasan diperbarui (anti-bloat).
 *   5. Web admin menampilkan thumbnail + fallback "Tidak ada gambar".
 */
uses(RefreshDatabase::class);

/**
 * PNG valid tanpa ekstensi GD (mesin dev Windows ini tidak punya GD).
 * `$paddingKb` menambah byte di belakang IEND untuk menguji batas ukuran.
 */
function fakeFeedbackPhoto(int $width = 320, int $height = 320, int $paddingKb = 0): UploadedFile
{
    if (function_exists('imagecreatetruecolor') && $paddingKb === 0) {
        return UploadedFile::fake()->image('ulasan.png', $width, $height);
    }

    $raw = '';
    for ($y = 0; $y < $height; $y++) {
        $raw .= "\x00".str_repeat("\x4a\x8f\xc2", $width);
    }

    $chunk = function (string $type, string $data): string {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    };

    $png = "\x89PNG\r\n\x1a\n"
        .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
        .$chunk('IDAT', gzcompress($raw, 6))
        .$chunk('IEND', '');

    if ($paddingKb > 0) {
        $png .= str_repeat('0', $paddingKb * 1024);
    }

    return UploadedFile::fake()->createWithContent('ulasan.png', $png);
}

function feedbackOrder(User $owner, string $status = 'SELESAI'): Transaksi
{
    $kantin = Kantin::create(['nama' => 'Kantin Ulasan', 'is_open' => true]);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Ulasan',
        'harga' => 12000,
    ]);

    return Transaksi::create([
        'user_id' => $owner->id,
        'nama_siswa' => $owner->name,
        'nama_pemesan' => $owner->name,
        'alamat' => 'Kelas XI',
        'menu_pesanan' => 'Nasi Ulasan',
        'jumlah' => 1,
        'total_harga' => 12000,
        'status' => $status,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Nasi Ulasan',
            'jumlah' => 1,
        ]],
    ]);
}

beforeEach(function () {
    Storage::fake('public');
    $this->withHeaders(['Accept' => 'application/json']);

    $this->user = User::factory()->create(['name' => 'Siti Ulasan']);
    Sanctum::actingAs($this->user);
    $this->order = feedbackOrder($this->user);
});

it('stores an uploaded feedback photo and returns a relative url', function () {
    $response = $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 5,
        'message' => 'Enak banget, porsinya pas!',
        'feedback_image' => fakeFeedbackPhoto(),
    ]);

    $response->assertCreated()->assertJsonPath('success', true);

    $url = $response->json('data.feedback_image_url');

    expect($url)->toBeString()
        ->and($url)->toStartWith('/storage/feedbacks/');

    $feedback = Feedback::firstOrFail();
    expect($feedback->feedback_image)->toStartWith('feedbacks/')
        ->and($feedback->hasFeedbackImage())->toBeTrue();

    Storage::disk('public')->assertExists($feedback->feedback_image);

    // Path di DB tidak boleh berupa URL absolut.
    expect($feedback->feedback_image)->not->toContain('http');
});

it('accepts a text-only review without a photo', function () {
    $response = $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 4,
        'message' => 'Mantap tanpa foto.',
    ])->assertCreated();

    expect($response->json('data.feedback_image'))->toBeNull()
        ->and($response->json('data.feedback_image_url'))->toBeNull();
});

it('rejects a non image upload and an oversized photo', function () {
    $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 5,
        'message' => 'Ulasan',
        'feedback_image' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ])->assertStatus(422)->assertJsonValidationErrors('feedback_image');

    // 3 MB > batas 2048 KB di server (Android memotong ke 500 KB sebelumnya).
    $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 5,
        'message' => 'Ulasan',
        'feedback_image' => fakeFeedbackPhoto(320, 320, 3000),
    ])->assertStatus(422)->assertJsonValidationErrors('feedback_image');

    expect(Feedback::count())->toBe(0);
});

it('replaces the old photo and deletes the previous file', function () {
    $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 5,
        'message' => 'Foto pertama',
        'feedback_image' => fakeFeedbackPhoto(),
    ])->assertCreated();

    $firstPath = Feedback::firstOrFail()->feedback_image;

    $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 4,
        'message' => 'Foto kedua',
        'feedback_image' => fakeFeedbackPhoto(300, 300),
    ])->assertOk();

    $secondPath = Feedback::firstOrFail()->feedback_image;

    expect($secondPath)->not->toBe($firstPath);

    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);
});

it('shows a thumbnail and an empty fallback in the admin table', function () {
    config(['finance.admin_email' => 'admin.feedback@ekantin.test']);

    $admin = User::factory()->create(['email' => 'admin.feedback@ekantin.test']);
    $admin->forceFill(['role' => 'admin'])->save();

    Sanctum::actingAs($this->user);
    $this->post('/api/feedback', [
        'transaksi_id' => $this->order->id,
        'rating' => 5,
        'message' => 'Ulasan dengan foto',
        'feedback_image' => fakeFeedbackPhoto(),
    ])->assertCreated();

    // Ulasan kedua tanpa foto.
    $other = User::factory()->create(['name' => 'Budi Tanpa Foto']);
    Sanctum::actingAs($other);
    $otherOrder = feedbackOrder($other);
    $this->post('/api/feedback', [
        'transaksi_id' => $otherOrder->id,
        'rating' => 3,
        'message' => 'Ulasan tanpa foto',
    ])->assertCreated();

    $this->actingAs($admin)->get('/feedbacks')
        ->assertOk()
        ->assertSee('Gambar')
        ->assertSee('/storage/feedbacks/', false)
        ->assertSee('Tidak ada gambar')
        ->assertSee('js-feedback-photo', false)
        ->assertSee('feedback-photo-modal', false);
});
