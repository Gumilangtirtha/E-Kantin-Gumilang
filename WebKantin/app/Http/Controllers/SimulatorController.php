<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\FinancialService;
use App\Services\OrderEscrowService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Fase 6.3 — Traffic Simulator (khusus admin platform).
 *
 * Tombol "Simulate Rush Hour" membuat 20–50 pesanan PENDING sekaligus:
 *   • 3 siswa acak yang punya saldo,
 *   • 2 menu acak dari tiap kantin yang buka,
 *   • stok menu ikut dipotong (kalau dibatasi),
 *   • dan SETIAP pesanan melewati FinancialService::holdEscrow() sehingga
 *     saldo siswa benar-benar berkurang dan dana masuk escrow kantin —
 *     bukan sekadar baris tabel palsu.
 *
 * Semua pesanan simulasi ditandai `[SIMULASI]` pada kolom `catatan` agar
 * bisa dibersihkan kembali lewat tombol "Hapus Data Simulasi".
 */
class SimulatorController extends Controller
{
    /** Penanda pesanan hasil simulator. */
    public const MARKER = '[SIMULASI]';

    private const MIN_ORDERS = 20;

    private const MAX_ORDERS = 50;

    public function __construct(
        private readonly FinancialService $finance,
        private readonly OrderEscrowService $escrow,
        private readonly StockService $stock,
        private readonly \App\Services\WalletService $wallet
    ) {
    }

    public function index(): View
    {
        $simulated = $this->simulatedQuery();

        return view('simulator.index', [
            'studentCount' => User::where('role', User::ROLE_SISWA)->where('is_active', true)->count(),
            'kantinCount' => Kantin::where('is_open', true)->count(),
            'pendingCount' => Transaksi::whereRaw('UPPER(status) = ?', ['PENDING'])->count(),
            'simulatedPending' => (clone $simulated)
                ->whereRaw('UPPER(status) = ?', ['PENDING'])->count(),
            'simulatedTotal' => (clone $simulated)->count(),
            'minOrders' => self::MIN_ORDERS,
            'maxOrders' => self::MAX_ORDERS,
        ]);
    }

    public function rushHour(Request $request): RedirectResponse
    {
        // 1. Tiga siswa acak yang punya saldo (kalau saldo habis, escrow gagal).
        $students = User::query()
            ->where('role', User::ROLE_SISWA)
            ->where('is_active', true)
            ->whereHas('wallet', fn ($query) => $query->where('available_balance', '>', 0))
            ->inRandomOrder()
            ->limit(3)
            ->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'Tidak ada siswa dengan saldo tersedia. Isi saldo demo dulu (php artisan demo:accounts).');
        }

        // 2. Dua menu acak dari setiap kantin yang buka & masih ada stok.
        $pool = [];

        foreach (Kantin::where('is_open', true)->orderBy('id')->get() as $kantin) {
            $menus = Menu::query()
                ->where('kantin_id', $kantin->id)
                ->where(function ($query) {
                    $query->whereNull('stok')->orWhere('stok', '>', 0);
                })
                ->inRandomOrder()
                ->limit(2)
                ->get();

            if ($menus->isNotEmpty()) {
                $pool[] = ['kantin' => $kantin, 'menus' => $menus];
            }
        }

        if ($pool === []) {
            return back()->with('error', 'Tidak ada kantin buka dengan menu bersisa. Buka kantin / isi stok terlebih dahulu.');
        }

        $target = random_int(self::MIN_ORDERS, self::MAX_ORDERS);

        // Opsional (default ON dari UI): pastikan saldo 3 siswa cukup agar
        // tombolnya benar-benar menghasilkan 20-50 pesanan, bukan 5.
        $topUp = 0.0;

        if ($request->boolean('topup')) {
            $targetSaldo = (float) config('demo.simulator_topup', 1_000_000);

            foreach ($students as $student) {
                $saldo = (float) ($student->wallet?->available_balance ?? 0);
                $diff = round($targetSaldo - $saldo, 2);

                if ($diff <= 0) {
                    continue;
                }

                try {
                    $this->wallet->adjust($student->id, $diff, 'Simulasi rush hour: isi saldo demo');
                    $topUp += $diff;
                } catch (\Throwable $e) {
                    \Log::warning('Simulator top-up gagal: '.$e->getMessage(), ['user_id' => $student->id]);
                }
            }
        }

        $created = 0;
        $skipped = 0;
        $omzet = 0.0;
        $alasan = [];

        for ($i = 0; $i < $target; $i++) {
            $entry = $pool[array_rand($pool)];
            $kantin = $entry['kantin'];

            /** @var \Illuminate\Support\Collection<int, Menu> $menus */
            $menus = $entry['menus'];
            $picked = $menus->shuffle()->take(random_int(1, $menus->count()));

            $detail = [];
            $total = 0.0;

            foreach ($picked as $menu) {
                $qty = random_int(1, 2);
                $detail[] = [
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama_menu,
                    'harga' => (float) $menu->harga,
                    'jumlah' => $qty,
                ];
                $total += (float) $menu->harga * $qty;
            }

            $student = $students->random();

            try {
                DB::transaction(function () use ($student, $kantin, $detail, $total) {
                    // Stok dikurangi lebih dulu, persis seperti checkout asli.
                    $reserved = $this->decrementStock($detail);

                    $order = Transaksi::create([
                        'user_id' => $student->id,
                        'nama_siswa' => $student->name,
                        'nama_pemesan' => $student->name,
                        'alamat' => 'Simulasi Kantin',
                        'menu_pesanan' => implode(', ', array_column($detail, 'nama_menu')),
                        'jumlah' => array_sum(array_column($detail, 'jumlah')),
                        'total_harga' => $total,
                        'status' => 'PENDING',
                        'payment_status' => 'PAID',
                        'metode_pembayaran' => 'KantinkuPay',
                        'pembayaran_terverifikasi' => true,
                        'detail_pesanan' => $detail,
                        'catatan' => self::MARKER.' Rush hour',
                        'tanggal' => now(),
                        'stock_reserved_at' => $reserved ? now() : null,
                    ]);

                    // Inti tugas: uang benar-benar berpindah lewat jurnal.
                    $this->finance->holdEscrow($student->id, $kantin->id, $total, $order->id);
                });

                $created++;
                $omzet += $total;
            } catch (\Throwable $e) {
                $skipped++;
                $alasan[$e->getMessage()] = ($alasan[$e->getMessage()] ?? 0) + 1;
            }
        }

        $this->log("Menjalankan simulasi rush hour: {$created} pesanan, Rp".number_format($omzet, 0, ',', '.'));

        $message = sprintf(
            'Simulasi selesai: %d pesanan dibuat (%d dilewati), total escrow Rp%s%s.',
            $created,
            $skipped,
            number_format($omzet, 0, ',', '.'),
            $topUp > 0 ? ', saldo demo ditambah Rp'.number_format($topUp, 0, ',', '.') : ''
        );

        if ($alasan !== []) {
            arsort($alasan);
            $message .= ' Alasan dilewati: '.collect(array_keys($alasan))->take(2)->implode('; ');
        }

        return $created > 0
            ? back()->with('success', $message)
            : back()->with('error', $message);
    }

    /** Batalkan pesanan hasil simulasi + kembalikan dana siswa & stok menu. */
    public function clear(): RedirectResponse
    {
        $orders = $this->simulatedQuery()
            ->whereRaw('UPPER(status) = ?', ['PENDING'])
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('info', 'Tidak ada pesanan simulasi yang masih PENDING.');
        }

        $refunded = 0;
        $failed = 0;

        foreach ($orders as $order) {
            try {
                DB::transaction(function () use ($order) {
                    /** @var Transaksi $fresh */
                    $fresh = Transaksi::whereKey($order->id)->lockForUpdate()->firstOrFail();

                    $this->escrow->refundIfNeeded($fresh);
                    $this->stock->restoreForOrder($fresh);

                    $fresh->update([
                        'status' => 'CANCELLED',
                        'balasan_admin' => 'Dibatalkan oleh Simulator: data demo dibersihkan.',
                    ]);
                });

                $refunded++;
            } catch (\Throwable $e) {
                $failed++;
                \Log::warning('Simulator clear gagal: '.$e->getMessage(), ['transaksi_id' => $order->id]);
            }
        }

        $this->log("Membersihkan data simulasi: {$refunded} pesanan dibatalkan");

        $message = "{$refunded} pesanan simulasi dibatalkan dan dananya dikembalikan ke siswa.";

        if ($failed > 0) {
            $message .= " {$failed} pesanan gagal diproses (lihat log).";
        }

        return back()->with($failed > 0 ? 'error' : 'success', $message);
    }

    // ─────────────────────────────────────────────────────────────────────

    private function simulatedQuery()
    {
        return Transaksi::query()->where('catatan', 'like', self::MARKER.'%');
    }

    /**
     * Kembalikan true bila ada menu berbatas stok yang dipotong.
     *
     * @param  array<int, array<string, mixed>>  $detail
     */
    private function decrementStock(array $detail): bool
    {
        $needed = [];

        foreach ($detail as $item) {
            $menuId = (int) ($item['menu_id'] ?? 0);
            $qty = (int) ($item['jumlah'] ?? 0);

            if ($menuId > 0 && $qty > 0) {
                $needed[$menuId] = ($needed[$menuId] ?? 0) + $qty;
            }
        }

        if ($needed === []) {
            return false;
        }

        $menus = Menu::query()
            ->whereIn('id', array_keys($needed))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $limited = false;

        foreach ($needed as $menuId => $qty) {
            $menu = $menus[$menuId] ?? null;

            if (! $menu || $menu->stok === null) {
                continue;
            }

            if ((int) $menu->stok < $qty) {
                throw new \RuntimeException('Stok habis: '.$menu->nama_menu);
            }

            $menu->stok = (int) $menu->stok - $qty;
            $menu->save();
            $limited = true;
        }

        return $limited;
    }

    private function log(string $description): void
    {
        \App\Models\ActivityLog::create([
            'user_id' => Auth::id(),
            'action_type' => 'update',
            'action_description' => $description,
        ]);
    }
}
