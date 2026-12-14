<?php

use App\Models\Feedback;
use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StorageCleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * Fase 12 — Data & Storage Cleanup.
 *
 * Aturan yang dijaga ketat:
 *   1. Hapus riwayat pesanan = SOFT DELETE. Baris `transaksis` + `ledger_entries`
 *      tetap ada (audit keuangan tidak boleh hilang).
 *   2. Hanya status final yang boleh dihapus pengguna.
 *   3. Hapus Feedback/Refund dari admin WAJIB menghapus file gambarnya.
 *   4. Perintah pembersihan hanya membuang file yang TIDAK dirujuk database.
 */
uses(RefreshDatabase::class);

function cleanupOrder(User $owner, string $status = 'SELESAI'): array
{
    $kantin = Kantin::create(['nama' => 'Kantin Bersih', 'is_open' => true]);
    $menu = Menu::create([
        'kantin_id' => $kantin->id,
        'nama_menu' => 'Nasi Bersih',
        'harga' => 12000,
    ]);

    $order = Transaksi::create([
        'user_id' => $owner->id,
        'nama_siswa' => $owner->name,
        'nama_pemesan' => $owner->name,
        'alamat' => 'Kelas XI',
        'menu_pesanan' => 'Nasi Bersih',
        'jumlah' => 1,
        'total_harga' => 12000,
        'status' => $status,
        'detail_pesanan' => [[
            'menu_id' => $menu->id,
            'nama_menu' => 'Nasi Bersih',
            'jumlah' => 1,
        ]],
    ]);

    return [$kantin, $menu, $order];
}

beforeEach(function () {
    Storage::fake('public');
    $this->withHeaders(['Accept' => 'application/json']);

    $this->owner = User::factory()->create(['name' => 'Siti Bersih']);
    $this->stranger = User::factory()->create(['name' => 'Orang Lain']);
});

// ── BAGIAN 1 & 2: soft delete riwayat pesanan ────────────────────────────

it('soft deletes an order so ledger rows are never lost', function () {
    [$kantin, $menu, $order] = cleanupOrder($this->owner, 'SELESAI');

    // Jejak keuangan: satu baris ledger yang merujuk transaksi ini.
    $wallet = \App\Models\Wallet::create([
        'user_id' => $this->owner->id,
        'role' => \App\Models\Wallet::ROLE_SISWA,
    ]);

    LedgerEntry::create([
        'transaction_id' => $order->id,
        'wallet_id' => $wallet->id,
        'type' => 'debit',
        'amount' => 12000,
        'description' => 'Dana pesanan masuk escrow kantin',
    ]);

    Sanctum::actingAs($this->owner);

    $this->deleteJson("/api/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('success', true);

    // Baris masih ADA di database, hanya ditandai deleted_at.
    $this->assertSoftDeleted('transaksis', ['id' => $order->id]);
    expect(Transaksi::withTrashed()->find($order->id))->not->toBeNull()
        ->and(LedgerEntry::where('transaction_id', $order->id)->count())->toBe(1)
        ->and(DB::table('transaksis')->where('id', $order->id)->exists())->toBeTrue();

    // Riwayat pengguna tidak lagi menampilkannya.
    $this->getJson('/api/riwayat')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('refuses to delete an order that is still running', function () {
    [$kantin, $menu, $order] = cleanupOrder($this->owner, 'PENDING');
    Sanctum::actingAs($this->owner);

    $this->deleteJson("/api/orders/{$order->id}")
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    $this->assertNotSoftDeleted('transaksis', ['id' => $order->id]);
});

it('only allows the owner or admin to delete an order', function () {
    [$kantin, $menu, $order] = cleanupOrder($this->owner, 'COMPLETED');

    // Tamu
    $this->deleteJson("/api/orders/{$order->id}")->assertUnauthorized();

    // Pengguna lain
    Sanctum::actingAs($this->stranger);
    $this->deleteJson("/api/orders/{$order->id}")->assertForbidden();
    $this->assertNotSoftDeleted('transaksis', ['id' => $order->id]);
});

it('accepts every final status as deletable', function () {
    Sanctum::actingAs($this->owner);

    foreach (['SELESAI', 'COMPLETED', 'BATAL', 'CANCELLED', 'DIBATALKAN'] as $index => $status) {
        [, , $order] = cleanupOrder($this->owner, $status);
        $this->deleteJson("/api/orders/{$order->id}")->assertOk();
        $this->assertSoftDeleted('transaksis', ['id' => $order->id]);
    }
});

// ── BAGIAN 3: hapus feedback/refund + file fisik ─────────────────────────

it('deletes the feedback photo file when admin removes the review', function () {
    config(['finance.admin_email' => 'admin.cleanup@ekantin.test']);
    $admin = User::factory()->create(['email' => 'admin.cleanup@ekantin.test']);
    $admin->forceFill(['role' => 'admin'])->save();

    [$kantin] = cleanupOrder($this->owner);

    Storage::disk('public')->put('feedbacks/orphan-review.jpg', 'dummy');
    $feedback = Feedback::create([
        'kantin_id' => $kantin->id,
        'user_name' => 'Siti Bersih',
        'message' => 'Ada fotonya',
        'rating' => 5,
        'feedback_image' => 'feedbacks/orphan-review.jpg',
    ]);

    $this->actingAs($admin)->delete("/feedbacks/{$feedback->id}")->assertRedirect();

    Storage::disk('public')->assertMissing('feedbacks/orphan-review.jpg');
    expect(Feedback::find($feedback->id))->toBeNull();
});

it('deletes a rejected refund with its proof but blocks approved refunds', function () {
    config(['finance.admin_email' => 'admin.cleanup@ekantin.test']);
    $admin = User::factory()->create(['email' => 'admin.cleanup@ekantin.test']);
    $admin->forceFill(['role' => 'admin'])->save();

    [, , $order] = cleanupOrder($this->owner);

    Storage::disk('public')->put('refunds/bukti-tolak.jpg', 'dummy');
    $rejected = Refund::create([
        'transaksi_id' => $order->id,
        'user_id' => $this->owner->id,
        'reason' => 'Makanan dingin',
        'status' => 'rejected',
        'refund_amount' => 12000,
        'proof_image' => 'refunds/bukti-tolak.jpg',
    ]);

    $this->actingAs($admin)->delete("/admin/refunds/{$rejected->id}")->assertRedirect();

    Storage::disk('public')->assertMissing('refunds/bukti-tolak.jpg');
    expect(Refund::find($rejected->id))->toBeNull();

    // Refund approved = jejak audit → tidak boleh dihapus.
    Storage::disk('public')->put('refunds/bukti-acc.jpg', 'dummy');
    $approved = Refund::create([
        'transaksi_id' => $order->id,
        'user_id' => $this->owner->id,
        'reason' => 'Sudah disetujui',
        'status' => 'approved',
        'refund_amount' => 12000,
        'proof_image' => 'refunds/bukti-acc.jpg',
    ]);

    $this->actingAs($admin)->delete("/admin/refunds/{$approved->id}")->assertRedirect();

    expect(Refund::find($approved->id))->not->toBeNull();
    Storage::disk('public')->assertExists('refunds/bukti-acc.jpg');
});

// ── Pembersihan file yatim ───────────────────────────────────────────────

it('removes only orphan images and keeps the referenced ones', function () {
    [$kantin] = cleanupOrder($this->owner);

    Storage::disk('public')->put('feedbacks/dipakai.jpg', 'valid');
    Storage::disk('public')->put('feedbacks/yatim.jpg', 'sampah');
    Storage::disk('public')->put('refunds/dipakai.jpg', 'valid');
    Storage::disk('public')->put('refunds/yatim.png', 'sampah');

    Feedback::create([
        'kantin_id' => $kantin->id,
        'user_name' => 'Siti Bersih',
        'message' => 'Punya foto',
        'rating' => 5,
        'feedback_image' => 'feedbacks/dipakai.jpg',
    ]);

    Refund::create([
        'transaksi_id' => Transaksi::first()->id,
        'user_id' => $this->owner->id,
        'reason' => 'Bukti',
        'status' => 'pending',
        'refund_amount' => 1000,
        'proof_image' => 'refunds/dipakai.jpg',
    ]);

    $service = app(StorageCleanupService::class);

    // Dry-run tidak boleh menghapus apa pun.
    $preview = $service->cleanup(true);
    expect($preview['files'])->toBe(2)
        ->and($preview['bytes'])->toBeGreaterThan(0);
    Storage::disk('public')->assertExists('feedbacks/yatim.jpg');

    $result = $service->cleanup(false);

    expect($result['files'])->toBe(2);
    Storage::disk('public')->assertMissing('feedbacks/yatim.jpg');
    Storage::disk('public')->assertMissing('refunds/yatim.png');
    Storage::disk('public')->assertExists('feedbacks/dipakai.jpg');
    Storage::disk('public')->assertExists('refunds/dipakai.jpg');
});

it('runs the cleanup artisan command', function () {
    Storage::disk('public')->put('feedbacks/yatim.jpg', str_repeat('x', 2048));

    $this->artisan('storage:cleanup-orphans')
        ->expectsOutputToContain('Berhasil menghapus 1 berkas gambar')
        ->assertSuccessful();

    Storage::disk('public')->assertMissing('feedbacks/yatim.jpg');
});

it('shows the maintenance page with storage stats to the super admin', function () {
    config(['finance.admin_email' => 'admin.cleanup@ekantin.test']);
    $admin = User::factory()->create(['email' => 'admin.cleanup@ekantin.test']);
    $admin->forceFill(['role' => 'admin'])->save();

    Storage::disk('public')->put('feedbacks/yatim.jpg', str_repeat('x', 1024));

    $this->actingAs($admin)->get('/admin/maintenance')
        ->assertOk()
        ->assertSee('Maintenance')
        ->assertSee('Bersihkan Gambar Sampah')
        ->assertSee('feedbacks')
        ->assertSee('yatim.jpg', false);
});
