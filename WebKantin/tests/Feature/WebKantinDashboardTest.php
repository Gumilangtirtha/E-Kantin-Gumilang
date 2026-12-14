<?php

use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Strike;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\delete;

/**
 * Fase 5.3 — Web Kantin (dashboard pesanan) & panel strike admin.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['finance.admin_email' => 'admin@ekantin.test']);

    $this->finance = new FinancialService;

    $this->admin = User::factory()->create(['email' => 'admin@ekantin.test']);
    $this->student = User::factory()->create(['name' => 'Budi Siswa']);
    $this->owner = User::factory()->create(['name' => 'Ibu Kantin']);

    Wallet::create(['user_id' => $this->student->id, 'role' => Wallet::ROLE_SISWA, 'available_balance' => 100_000]);
    Wallet::create(['user_id' => $this->owner->id, 'role' => Wallet::ROLE_KANTIN]);
    Wallet::create(['user_id' => $this->admin->id, 'role' => Wallet::ROLE_ADMIN]);

    $this->kantin = Kantin::create([
        'user_id' => $this->owner->id,
        'nama' => 'Kantin Bu Sri',
        'is_open' => true,
        'platform_fee_percentage' => 10.00,
        'sla_accept_minutes' => 2,
    ]);

    $this->menu = Menu::create([
        'kantin_id' => $this->kantin->id,
        'nama_menu' => 'Bakso Uji',
        'harga' => 15_000,
        'stok' => 10,
    ]);
});

function webOrder(int $studentId, int $menuId, string $status = 'PENDING', ?string $pickup = null): Transaksi
{
    return Transaksi::create([
        'user_id' => $studentId,
        'nama_siswa' => 'Budi Siswa',
        'alamat' => 'Kelas 11',
        'menu_pesanan' => 'Bakso Uji',
        'jumlah' => 1,
        'nama_pemesan' => 'Budi Siswa',
        'total_harga' => 15_000,
        'status' => $status,
        'payment_status' => 'PAID',
        'metode_pembayaran' => 'KantinkuPay',
        'pickup_code' => $pickup,
        'detail_pesanan' => [[
            'menu_id' => $menuId,
            'nama_menu' => 'Bakso Uji',
            'harga' => 15_000,
            'jumlah' => 1,
        ]],
    ]);
}

// ── Dashboard kantin ─────────────────────────────────────────────────────

it('renders the kantin board with a countdown and an accept button', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'PENDING');

    actingAs($this->owner);
    $response = get('/kantin/orders');

    $response->assertOk()
        ->assertSee('Papan Pesanan Kantin')
        ->assertSee('Terima Pesanan')
        ->assertSee('data-countdown', false)
        ->assertSee('Kedaluwarsa (Auto-Cancel)')
        ->assertSee('#'.$order->id);
});

it('shows the pickup code input for a READY order', function () {
    webOrder($this->student->id, $this->menu->id, 'TIBA', 'A-007');

    actingAs($this->owner);
    get('/kantin/orders')
        ->assertOk()
        ->assertSee('Selesaikan Pesanan')
        ->assertSee('name="pickup_code"', false)
        ->assertSee('A-007');
});

it('accepts a pending order and assigns a queue number', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'PENDING');

    actingAs($this->owner);
    post("/kantin/orders/{$order->id}/accept")->assertRedirect();

    $order->refresh();
    expect(strtoupper((string) $order->status))->toBe('DIKEMAS')
        ->and($order->nomor_antrean)->not->toBeNull();
});

it('refuses to accept an order past the SLA window', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'PENDING');
    $order->created_at = now()->subMinutes(10);
    $order->save();

    actingAs($this->owner);
    post("/kantin/orders/{$order->id}/accept")->assertRedirect()->assertSessionHas('error');

    expect(strtoupper((string) $order->fresh()->status))->toBe('PENDING');
});

it('marks an order ready and issues a pickup code', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'DIKEMAS');

    actingAs($this->owner);
    post("/kantin/orders/{$order->id}/ready")->assertRedirect();

    $order->refresh();
    expect(strtoupper((string) $order->status))->toBe('TIBA')
        ->and($order->pickup_code)->toMatch('/^[A-Z]-\d{3}$/');
});

it('completes the order only with the correct pickup code', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'TIBA', 'A-042');
    $this->finance->holdEscrow($this->student->id, $this->kantin->id, 15_000, $order->id);

    actingAs($this->owner);

    post("/kantin/orders/{$order->id}/complete", ['pickup_code' => 'B-999'])
        ->assertRedirect()->assertSessionHas('error');
    expect(strtoupper((string) $order->fresh()->status))->toBe('TIBA');

    post("/kantin/orders/{$order->id}/complete", ['pickup_code' => 'a-042'])
        ->assertRedirect()->assertSessionHas('success');

    expect(strtoupper((string) $order->fresh()->status))->toBe('COMPLETED')
        ->and((float) Wallet::where('user_id', $this->owner->id)->value('available_balance'))->toBe(13_500.0)
        ->and(LedgerEntry::isBalanced($order->id))->toBeTrue();
});

it('blocks non-owners from the kantin board', function () {
    $order = webOrder($this->student->id, $this->menu->id, 'PENDING');

    actingAs($this->student);
    get('/kantin/orders')->assertForbidden();
    post("/kantin/orders/{$order->id}/accept")->assertForbidden();
});

it('lets the admin open the kantin board', function () {
    webOrder($this->student->id, $this->menu->id, 'PENDING');

    actingAs($this->admin);
    get('/kantin/orders')->assertOk();
});

// ── Panel strike admin ───────────────────────────────────────────────────

it('lists strikes with name, reason and expiry', function () {
    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Pesanan tidak diambil');

    actingAs($this->admin);
    get('/admin/strikes')
        ->assertOk()
        ->assertSee('Budi Siswa')
        ->assertSee('Pesanan tidak diambil')
        ->assertSee('Hapus Strike')
        ->assertSee('AKTIF');
});

it('deletes a strike when the admin forgives it', function () {
    $strike = Strike::give($this->student->id, Strike::ROLE_SISWA, 'Terlambat ambil');

    actingAs($this->admin);
    delete("/admin/strikes/{$strike->id}")->assertRedirect()->assertSessionHas('success');

    expect(Strike::count())->toBe(0);
});

it('filters strikes by role', function () {
    Strike::give($this->student->id, Strike::ROLE_SISWA, 'Alasan siswa');
    Strike::give($this->owner->id, Strike::ROLE_KANTIN, 'Alasan kantin');

    actingAs($this->admin);
    get('/admin/strikes?role=kantin')
        ->assertOk()
        ->assertSee('Alasan kantin')
        ->assertDontSee('Alasan siswa');
});

it('keeps the strike panel admin-only', function () {
    actingAs($this->owner);
    get('/admin/strikes')->assertForbidden();
});
