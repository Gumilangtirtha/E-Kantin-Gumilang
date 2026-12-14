<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\OrderEscrowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Fase 5.3 — Web Kantin.
 *
 * Halaman kerja untuk pemilik kantin:
 *   • daftar pesanan masuk + countdown SLA konfirmasi,
 *   • tombol "Terima Pesanan" (PENDING → DIKEMAS),
 *   • tombol "Siap Diambil" (→ TIBA, memicu pickup code),
 *   • input Pickup Code untuk menyelesaikan pesanan (TIBA → COMPLETED + settle).
 *
 * Akses: pemilik kantin yang bersangkutan, atau admin platform.
 */
class KantinDashboardController extends Controller
{
    /** Status yang masih ditampilkan di papan kerja kantin. */
    private const ACTIVE_STATUSES = ['PENDING', 'DIKEMAS', 'TRANSIT', 'TIBA'];

    public function __construct(private readonly OrderEscrowService $escrow)
    {
    }

    public function index(Request $request): View
    {
        $kantin = $this->resolveKantin($request);
        $slaMinutes = $this->slaMinutes($kantin);

        $menuIds = Menu::where('kantin_id', $kantin->id)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $orders = Transaksi::query()
            ->whereIn(DB::raw('UPPER(status)'), self::ACTIVE_STATUSES)
            ->orderByDesc('created_at')
            ->limit(300)
            ->get()
            ->filter(fn (Transaksi $order) => $this->orderBelongsToKantin($order, $menuIds))
            ->take(60)
            ->values();

        // Deadline SLA dihitung di server supaya countdown JS memakai jam server,
        // bukan jam perangkat kasir.
        $orders->each(function (Transaksi $order) use ($slaMinutes) {
            $deadline = $order->created_at?->copy()->addMinutes($slaMinutes);
            $order->sla_deadline_ms = $deadline?->getTimestamp() !== null
                ? $deadline->getTimestamp() * 1000
                : null;
        });

        return view('kantin.dashboard', [
            'kantin' => $kantin,
            'orders' => $orders,
            'slaMinutes' => $slaMinutes,
        ]);
    }

    /**
     * Fase 6.3 — feed ringan untuk auto-refresh papan pesanan.
     * Hanya mengembalikan angka, bukan HTML, supaya polling 5 detik murah.
     */
    public function feed(Request $request): JsonResponse
    {
        $kantin = $this->resolveKantin($request);
        $menuIds = Menu::where('kantin_id', $kantin->id)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $orders = Transaksi::query()
            ->whereIn(DB::raw('UPPER(status)'), self::ACTIVE_STATUSES)
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->filter(fn (Transaksi $order) => $this->orderBelongsToKantin($order, $menuIds));

        return response()->json([
            'count' => $orders->count(),
            'latest_id' => (int) ($orders->max('id') ?? 0),
            'pending' => $orders->filter(fn (Transaksi $o) => strtoupper((string) $o->status) === 'PENDING')->count(),
            'ready' => $orders->filter(fn (Transaksi $o) => Transaksi::isReadyStatus(strtoupper((string) $o->status)))->count(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /** PENDING → DIKEMAS (kantin menerima pesanan). */
    public function accept(Request $request, int $id): RedirectResponse
    {
        $kantin = $this->resolveKantin($request);
        $order = $this->findKantinOrder($kantin, $id);

        if (strtoupper((string) $order->status) !== 'PENDING') {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        $slaMinutes = $this->slaMinutes($kantin);
        $deadline = $order->created_at?->copy()->addMinutes($slaMinutes);

        if ($deadline !== null && now()->gt($deadline)) {
            return back()->with('error', 'Waktu konfirmasi sudah habis. Pesanan akan dibatalkan otomatis.');
        }

        DB::transaction(function () use ($order) {
            /** @var Transaksi $fresh */
            $fresh = Transaksi::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (strtoupper((string) $fresh->status) !== 'PENDING') {
                return;
            }

            $updates = ['status' => 'DIKEMAS'];

            if (empty($fresh->nomor_antrean)) {
                $today = now()->toDateString();
                $count = Transaksi::whereDate('created_at', $today)
                    ->whereNotNull('nomor_antrean')
                    ->count();
                $updates['nomor_antrean'] = 'A-'.str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT);
            }

            $fresh->update($updates);
        });

        return back()->with('success', "Pesanan #{$order->id} diterima dan mulai diproses.");
    }

    /** DIKEMAS/TRANSIT → TIBA (siap diambil + terbitkan pickup code). */
    public function ready(Request $request, int $id): RedirectResponse
    {
        $kantin = $this->resolveKantin($request);
        $order = $this->findKantinOrder($kantin, $id);

        if (! in_array(strtoupper((string) $order->status), ['DIKEMAS', 'TRANSIT', 'PENDING'], true)) {
            return back()->with('error', 'Status pesanan tidak dapat diubah menjadi siap diambil.');
        }

        DB::transaction(function () use ($order) {
            /** @var Transaksi $fresh */
            $fresh = Transaksi::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $updates = ['status' => 'TIBA'];

            if (blank($fresh->pickup_code)) {
                $updates['pickup_code'] = Transaksi::generatePickupCode();
            }

            $fresh->update($updates);
        });

        $code = $order->fresh()->pickup_code;

        return back()->with('success', "Pesanan #{$order->id} siap diambil. Kode pickup: {$code}");
    }

    /** TIBA → COMPLETED setelah kode pickup cocok (settle escrow). */
    public function complete(Request $request, int $id): RedirectResponse
    {
        $kantin = $this->resolveKantin($request);
        $order = $this->findKantinOrder($kantin, $id);

        $submitted = strtoupper(trim((string) $request->input('pickup_code', '')));
        $expected = strtoupper(trim((string) $order->pickup_code));

        if ($expected === '') {
            return back()->with('error', 'Pesanan belum memiliki kode pickup.');
        }

        if ($submitted === '') {
            return back()->with('error', 'Masukkan kode pickup terlebih dahulu.');
        }

        if ($submitted !== $expected) {
            return back()->with('error', 'Kode pickup tidak cocok.');
        }

        if (strtoupper((string) $order->status) === 'COMPLETED') {
            return back()->with('success', 'Pesanan ini sudah diselesaikan.');
        }

        try {
            DB::transaction(function () use ($order) {
                /** @var Transaksi $fresh */
                $fresh = Transaksi::whereKey($order->id)->lockForUpdate()->firstOrFail();

                $this->escrow->settleIfNeeded($fresh);

                $fresh->update(['status' => 'COMPLETED']);
            });
        } catch (\Throwable $e) {
            \Log::error('Kantin complete gagal: '.$e->getMessage(), ['transaksi_id' => $id]);

            return back()->with('error', 'Gagal menyelesaikan pesanan: '.$e->getMessage());
        }

        return back()->with('success', "Pesanan #{$order->id} selesai dan dana diteruskan ke kantin.");
    }

    // ─────────────────────────────────────────────────────────────────────
    // Helper
    // ─────────────────────────────────────────────────────────────────────

    /** Kantin milik user yang login; admin boleh memilih kantin mana pun. */
    private function resolveKantin(Request $request): Kantin
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $kantin = Kantin::where('user_id', $user->id)->first();

        if ($kantin) {
            return $kantin;
        }

        // Admin platform: gunakan kantin pertama yang punya pemilik.
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        if (strtolower(trim((string) $user->email)) === $adminEmail) {
            $fallback = Kantin::whereNotNull('user_id')->orderBy('id')->first()
                ?? Kantin::orderBy('id')->first();

            abort_if(! $fallback, 404, 'Belum ada kantin yang terdaftar.');

            return $fallback;
        }

        abort(403, 'Halaman ini hanya untuk pemilik kantin.');
    }

    private function slaMinutes(Kantin $kantin): int
    {
        return max(1, (int) ($kantin->sla_accept_minutes
            ?: config('finance.default_sla_accept_minutes', 2)));
    }

    /** Pastikan pesanan ini memang milik kantin yang sedang dibuka. */
    private function findKantinOrder(Kantin $kantin, int $id): Transaksi
    {
        $order = Transaksi::findOrFail($id);
        $menuIds = Menu::where('kantin_id', $kantin->id)->pluck('id')->map(fn ($mid) => (int) $mid)->all();

        abort_unless($this->orderBelongsToKantin($order, $menuIds), 403, 'Pesanan ini bukan milik kantin Anda.');

        return $order;
    }

    /** @param  array<int, int>  $menuIds */
    private function orderBelongsToKantin(Transaksi $order, array $menuIds): bool
    {
        $orderMenuIds = collect($order->detail_pesanan ?? [])
            ->pluck('menu_id')
            ->map(fn ($mid) => (int) $mid);

        return $orderMenuIds->intersect($menuIds)->isNotEmpty();
    }
}
