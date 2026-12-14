<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kantin;
use App\Models\LedgerEntry;
use App\Models\Menu;
use App\Models\Strike;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\FinancialService;
use App\Services\OrderEscrowService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;

/**
 * API Controller for the E-Kantin Android App.
 *
 * Endpoints:
 *   GET    /api/kantins              → List all kantins
 *   GET    /api/kantins/{id}/menus   → List menus of a specific kantin
 *   GET    /api/menus                → List all menus (with kantin info)
 *   POST   /api/pesan                → Place a new order (checkout)
 *   GET    /api/riwayat/{nama}       → Get order history for a customer name
 *   GET    /api/orders/{id}          → Get a specific order detail
 *   PATCH  /api/orders/{id}/status   → Update order status (for admin)
 */
class OrderController extends Controller
{
    // ──────────────────────────────────────────────────────────────────────────
    // KANTIN ENDPOINTS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET /api/kantins
     * Returns all kantins with their menu count.
     */
    public function kantins(): JsonResponse
    {
        $kantins = Kantin::withCount('menus')->get();

        return response()->json([
            'status' => 'success',
            'data'   => $kantins,
        ]);
    }

    /**
     * GET /api/kantins/{id}/menus
     * Returns all menus for a specific kantin.
     */
    public function kantinMenus(int $id): JsonResponse
    {
        $kantin = Kantin::with('menus')->find($id);

        if (!$kantin) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kantin tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $kantin,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // MENU ENDPOINTS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * GET /api/menus
     * Returns all menus with their kantin information.
     * Supports optional ?kantin_id= filter.
     */
    public function menus(Request $request): JsonResponse
    {
        $query = Menu::with('kantin');

        if ($request->has('kantin_id')) {
            $query->where('kantin_id', (int) $request->kantin_id);
        }

        $menus = $query->get();

        return response()->json([
            'status' => 'success',
            'data'   => $menus,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // ORDER ENDPOINTS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * POST /api/pesan
     * Place a new order from the Android app.
     *
     * Expected JSON body:
     * {
     *   "nama_pemesan": "Budi Santoso",
     *   "total_harga": 43000,
     *   "catatan": "Tidak pedas ya",          // optional
     *   "detail_pesanan": [
     *     {
     *       "menu_id": 1,
     *       "nama_menu": "Nasi Goreng Spesial",
     *       "harga": 15000,
     *       "jumlah": 2
     *     },
     *     {
     *       "menu_id": 3,
     *       "nama_menu": "Es Teh Manis Jumbo",
     *       "harga": 5000,
     *       "jumlah": 1
     *     }
     *   ]
     * }
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nama_pemesan'               => 'required|string|max:255',
                'total_harga'               => 'required|numeric|min:0',
                'catatan'                   => 'nullable|string|max:500',
                'detail_pesanan'            => 'required|array|min:1',
                'detail_pesanan.*.menu_id'  => 'required|integer|exists:menus,id',
                'detail_pesanan.*.nama_menu'=> 'required|string',
                'detail_pesanan.*.harga'    => 'required|numeric|min:0',
                'detail_pesanan.*.jumlah'   => 'required|integer|min:1',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data tidak valid.',
                'errors'  => $e->errors(),
            ], 422);
        }

        $menuIds = collect($validated['detail_pesanan'])->pluck('menu_id')->map(fn ($id) => (int) $id)->unique()->values();
        $closedMenus = Menu::with('kantin')->whereIn('id', $menuIds)->get()->filter(function ($menu) {
            return $menu->kantin && !$menu->kantin->isCurrentlyOpen();
        });
        if ($closedMenus->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal: Salah satu kantin dalam pesanan Anda sedang tutup.',
            ], 422);
        }

        $transaksi = DB::transaction(function () use ($validated) {
            return Transaksi::create([
                'nama_pemesan'   => $validated['nama_pemesan'],
                'total_harga'   => $validated['total_harga'],
                'status'        => 'PENDING',
                'detail_pesanan'=> $validated['detail_pesanan'],  // auto JSON-encoded by cast
                'catatan'       => $validated['catatan'] ?? null,
                'cancel_status' => 'none',
                'tanggal'       => now(),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Pesanan berhasil dibuat! Silakan tunggu konfirmasi dari kantin.',
            'data'    => $this->formatOrder($transaksi),
        ], 201);
    }

    /**
     * GET /api/riwayat/{nama_pemesan}
     * Returns order history for a given customer name (from Android app).
     * Orders are sorted newest first.
     */
    public function riwayat(string $namaPemesan): JsonResponse
    {
        if (empty(trim($namaPemesan))) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama pemesan tidak boleh kosong.',
            ], 400);
        }

        $orders = Transaksi::with(['feedback', 'refund'])->where('nama_pemesan', $namaPemesan)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (Transaksi $t) => $this->formatOrder($t));

        return response()->json([
            'status' => 'success',
            'total'  => $orders->count(),
            'data'   => $orders,
        ]);
    }

    /**
     * GET /api/orders/{id}
     * Returns detail for a specific order by ID.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $transaksi = Transaksi::with(['feedback', 'refund'])->find($id);

            if (!$transaksi) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);
            }

            // Audit: endpoint ini dulu publik sehingga siapa pun bisa membaca
            // pesanan orang lain (nama, alamat, no. HP, refund).
            if ($denied = $this->authorizeOrderParticipant($request, $transaksi)) {
                return $denied;
            }

            return response()->json([
                'status' => 'success',
                'data'   => $this->formatOrder($transaksi),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Order Detail Error: ' . $e->getMessage(), [
                'order_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/orders/{id}/cancel-request
     * Customer requests order cancellation; admin must approve.
     */
    public function cancelRequest(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);
        if (!$transaksi) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        // Audit: pengajuan pembatalan hanya oleh pihak yang berhak.
        if ($denied = $this->authorizeOrderParticipant($request, $transaksi)) {
            return $denied;
        }

        try {
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Alasan pembatalan wajib diisi.',
                'errors' => $e->errors(),
            ], 422);
        }

        $status = strtoupper((string) $transaksi->status);
        $cancelStatus = strtolower((string) ($transaksi->cancel_status ?: 'none'));
        $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));

        if (!in_array($status, ['PENDING', 'DIKEMAS'], true)) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pembatalan hanya bisa diajukan saat pesanan PENDING atau DIKEMAS.'], 422);
        }
        if ($cancelStatus === 'requested') {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pengajuan pembatalan sedang menunggu persetujuan admin.'], 422);
        }
        if ($paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pesanan yang sudah dibayar tidak dapat dibatalkan.'], 422);
        }
        if ($paymentStatus === 'PENDING' && !empty($transaksi->snap_token)) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pembatalan tidak diizinkan saat pembayaran Midtrans sedang diproses. Silakan selesaikan atau tunggu status pembayaran.'], 422);
        }

        $transaksi->update([
            'cancel_status' => 'requested',
            'cancel_reason' => trim($validated['reason']),
        ]);

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => 'Pengajuan pembatalan berhasil dikirim. Menunggu persetujuan admin.',
            'data' => $this->formatOrder($transaksi->fresh()),
        ]);
    }

    /**
     * POST /api/orders/{id}/midtrans-token
     * Generate Midtrans Snap token for an existing order.
     */
    public function midtransToken(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);
        if (!$transaksi) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        // Audit Fase 8 — token pembayaran hanya untuk pihak pesanan
        // (sebelumnya siapa pun bisa membuat token untuk pesanan orang lain).
        if ($denied = $this->authorizeOrderParticipant($request, $transaksi)) {
            return $denied;
        }

        $status = strtoupper((string) $transaksi->status);
        $cancelStatus = strtolower((string) ($transaksi->cancel_status ?: 'none'));
        $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));

        if (in_array($status, ['BATAL', 'SELESAI'], true)) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Token pembayaran tidak dapat dibuat untuk pesanan yang sudah batal atau selesai.'], 422);
        }

        if (in_array($cancelStatus, ['requested', 'approved'], true)) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Token pembayaran tidak dapat dibuat karena pesanan sedang/dalam proses pembatalan.'], 422);
        }

        if ($paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pesanan ini sudah lunas.'], 422);
        }

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $orderId = 'EKANTIN-' . $transaksi->id . '-' . time();
        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $transaksi->total_harga,
            ],
            'customer_details' => [
                'first_name' => $transaksi->nama_pemesan ?: 'Pelanggan',
            ],
            'callbacks' => ['finish' => 'ekantin://payment-callback'],
        ];

        if (strtolower(trim((string) ($transaksi->metode_pembayaran ?? ''))) === 'gopay') {
            $params['gopay'] = ['enable_callback' => true];
        }

        try {
            $snapResponse = Snap::createTransaction($params);
            $transaksi->update([
                'snap_token' => $snapResponse->token,
                'snap_url' => $snapResponse->redirect_url,
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'data' => [
                    'id' => $transaksi->id,
                    'snap_token' => $snapResponse->token,
                    'snap_url' => $snapResponse->redirect_url,
                    'order_id' => $orderId,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Gagal membuat token Midtrans: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/orders/{id}/confirm
     * Customer confirms order received (TIBA -> SELESAI).
     */
    public function confirm(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);
        if (!$transaksi) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        // Audit: siapa pun dulu bisa menandai pesanan orang lain SELESAI.
        if ($denied = $this->authorizeOrderParticipant($request, $transaksi)) {
            return $denied;
        }

        $currentStatus = strtoupper((string) $transaksi->status);
        if ($currentStatus !== 'TIBA') {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Pesanan hanya dapat dikonfirmasi saat status TIBA.',
            ], 422);
        }

        $transaksi->update(['status' => 'SELESAI']);
        $transaksi->refresh();

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => 'Pesanan berhasil dikonfirmasi diterima.',
            'data' => $this->formatOrder($transaksi),
        ]);
    }

    /**
     * PATCH /api/orders/{id}/status
     * Admin endpoint to update order status.
     * Used by the web dashboard.
     *
     * Body: { "status": "PENDING" | "DIKEMAS" | "TRANSIT" | "TIBA" | "SELESAI" | "BATAL" }
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (!$transaksi) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        try {
            $validated = $request->validate([
                'status'        => 'required|in:PENDING,DIKEMAS,TRANSIT,TIBA,SELESAI,BATAL',
                'balasan_admin' => 'nullable|string|max:2000',
                'alasan_penolakan' => 'nullable|string|max:500',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Status tidak valid. Gunakan: PENDING, DIKEMAS, TRANSIT, TIBA, SELESAI, atau BATAL.',
                'errors'  => $e->errors(),
            ], 422);
        }

        if (
            $validated['status'] === 'BATAL' &&
            trim((string) ($validated['alasan_penolakan'] ?? $validated['balasan_admin'] ?? '')) === ''
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Alasan penolakan wajib diisi.',
                'errors' => ['alasan_penolakan' => ['Alasan penolakan wajib diisi.']],
            ], 422);
        }

        // Fase 5.4 — endpoint ini dulu terbuka tanpa autentikasi. Sekarang hanya
        // siswa pemilik pesanan, kantin terkait, atau admin platform.
        $actor = $request->user();

        if (! $actor) {
            return response()->json([
                'status' => 'error',
                'message' => 'Autentikasi diperlukan.',
            ], 401);
        }

        $authError = $this->authorizeStatusChange($actor, $transaksi, $validated['status']);

        if ($authError !== null) {
            return response()->json([
                'status' => 'error',
                'message' => $authError,
            ], 403);
        }

        $currentStatus = strtoupper((string) $transaksi->status);
        $nextStatus = $validated['status'];
        $allowedTransitions = [
            'PENDING' => ['PENDING', 'DIKEMAS', 'BATAL'],
            'DIKEMAS' => ['DIKEMAS', 'TRANSIT'],
            'TRANSIT' => ['TRANSIT', 'TIBA'],
            'TIBA' => ['TIBA', 'SELESAI'],
            'SELESAI' => ['SELESAI'],
            'BATAL' => ['BATAL'],
        ];

        if (!in_array($nextStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
            return response()->json([
                'status' => 'error',
                'message' => "Transisi status dari {$currentStatus} ke {$nextStatus} tidak diizinkan.",
            ], 422);
        }

        if (
            $nextStatus === 'DIKEMAS' &&
            strtoupper((string) $transaksi->metode_pembayaran) === 'QRIS' &&
            strtoupper((string) $transaksi->payment_status) !== 'PAID' &&
            !$transaksi->pembayaran_terverifikasi
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Verifikasi pembayaran QRIS sebelum menerima dan memproses pesanan.',
            ], 422);
        }

        $updates = ['status' => $nextStatus];
        if (array_key_exists('balasan_admin', $validated)) {
            $updates['balasan_admin'] = $validated['balasan_admin'];
        }
        if ($nextStatus === 'BATAL') {
            $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));
            if ($paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi) {
                return response()->json(['status' => 'error', 'message' => 'Pesanan yang sudah dibayar tidak dapat dibatalkan.'], 422);
            }
            if ($paymentStatus === 'PENDING' && !empty($transaksi->snap_token)) {
                return response()->json(['status' => 'error', 'message' => 'Pembatalan tidak diizinkan saat pembayaran Midtrans sedang diproses.'], 422);
            }
            $reason = $validated['alasan_penolakan'] ?? $validated['balasan_admin'];
            $updates['balasan_admin'] = 'Pesanan ditolak: '.$reason;
            if (strtolower((string) ($transaksi->cancel_status ?: 'none')) === 'requested') {
                $updates['cancel_status'] = 'approved';
            }
        }
        DB::transaction(function () use ($transaksi, $currentStatus, $nextStatus, $updates) {
            /** @var Transaksi $locked */
            $locked = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            if ($currentStatus === 'PENDING' && $nextStatus === 'DIKEMAS' && empty($transaksi->nomor_antrean)) {
                $today = now()->toDateString();
                $countToday = Transaksi::whereDate('created_at', $today)
                    ->whereNotNull('nomor_antrean')
                    ->lockForUpdate()
                    ->count();
                $updates['nomor_antrean'] = 'A-' . str_pad((string) ($countToday + 1), 2, '0', STR_PAD_LEFT);
            }

            // Fase 5.2 — begitu pesanan READY, terbitkan kode pengambilan unik.
            if (Transaksi::isReadyStatus($nextStatus) && blank($transaksi->pickup_code)) {
                $updates['pickup_code'] = Transaksi::generatePickupCode();
            }

            // Fase 5.4 — pembatalan lewat PATCH status juga mengembalikan stok.
            if (in_array($nextStatus, ['BATAL', 'CANCELLED'], true)) {
                app(StockService::class)->restoreForOrder($locked);
            }

            $locked->update($updates);
        });

        $transaksi->refresh();

        return response()->json([
            'status'  => 'success',
            'message' => "Status pesanan #{$id} diubah menjadi {$validated['status']}.",
            'data'    => $this->formatOrder($transaksi->fresh()),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Fase 4.3 — Settlement & Refund (Escrow)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * POST /api/orders/{id}/complete
     *
     * Menyelesaikan pesanan: escrow dilepas ke kantin (dipotong komisi) lalu
     * status menjadi COMPLETED. Idempoten: pemanggilan ulang tidak menggandakan
     * pelunasan.
     */
    public function complete(Request $request, int $id, OrderEscrowService $escrow): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $status = strtoupper((string) $transaksi->status);

        if (in_array($status, ['CANCELLED', 'BATAL'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah dibatalkan sehingga tidak bisa diselesaikan.',
            ], 422);
        }

        if ($status === 'COMPLETED') {
            return response()->json([
                'success' => true,
                'message' => 'Pesanan sudah berstatus COMPLETED.',
                'data' => ['id' => $transaksi->id, 'status' => $transaksi->status],
            ]);
        }

        // Fase 5.2 — bila KANTIN yang menyelesaikan, kode pengambilan wajib cocok
        // sebagai bukti barang benar-benar diserahkan ke siswa.
        $kantin = $escrow->kantinFor($transaksi);
        $user = $request->user();
        $isKantin = $kantin && $kantin->user_id && $user
            && (int) $kantin->user_id === (int) $user->id;

        if ($isKantin) {
            $submittedCode = strtoupper(trim((string) $request->input('pickup_code', '')));
            $expectedCode = strtoupper(trim((string) $transaksi->pickup_code));

            if ($expectedCode === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesanan belum memiliki kode pickup (status belum READY).',
                ], 422);
            }

            if ($submittedCode === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode pickup wajib diisi oleh kantin.',
                    'requires_pickup_code' => true,
                ], 422);
            }

            if ($submittedCode !== $expectedCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode pickup tidak cocok.',
                ], 422);
            }
        }

        $summary = null;

        try {
            $summary = $escrow->settleIfNeeded($transaksi);
        } catch (\Throwable $e) {
            \Log::error('Settlement gagal: '.$e->getMessage(), ['transaksi_id' => $id]);

            return response()->json([
                'success' => false,
                'message' => 'Pelunasan gagal: '.$e->getMessage(),
            ], 422);
        }

        $transaksi->update(['status' => 'COMPLETED']);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan diselesaikan dan dana diteruskan ke kantin.',
            'data' => [
                'id' => $transaksi->id,
                'status' => $transaksi->status,
                'pickup_code' => $transaksi->pickup_code,
                'settlement' => $summary,
            ],
        ]);
    }

    /**
     * POST /api/orders/{id}/cancel
     *
     * Membatalkan pesanan: dana escrow dikembalikan ke siswa, status CANCELLED.
     */
    public function cancelOrder(int $id, OrderEscrowService $escrow): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $status = strtoupper((string) $transaksi->status);

        if (in_array($status, ['CANCELLED', 'BATAL'], true)) {
            // Fase 5.4 — tetap coba kembalikan stok; idempoten lewat penanda
            // `stock_restored_at`, jadi aman dipanggil berkali-kali.
            DB::transaction(fn () => app(StockService::class)->restoreForOrder($transaksi));

            $transaksi->update(['status' => 'CANCELLED']);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan sudah dibatalkan sebelumnya.',
                'data' => ['id' => $transaksi->id, 'status' => 'CANCELLED'],
            ]);
        }

        if ($status === 'COMPLETED') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah selesai; gunakan alur refund, bukan pembatalan.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($transaksi, $escrow) {
                /** @var Transaksi $fresh */
                $fresh = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

                $escrow->refundIfNeeded($fresh);

                // Fase 5.4 — stok yang terlanjur dipotong dikembalikan.
                app(StockService::class)->restoreForOrder($fresh);

                $fresh->update([
                    'status' => 'CANCELLED',
                    'balasan_admin' => $fresh->balasan_admin ?: 'Pesanan dibatalkan; dana dikembalikan ke saldo siswa.',
                ]);
            });
        } catch (\Throwable $e) {
            \Log::error('Refund escrow gagal: '.$e->getMessage(), ['transaksi_id' => $id]);

            return response()->json([
                'success' => false,
                'message' => 'Pembatalan gagal: '.$e->getMessage(),
            ], 422);
        }

        $transaksi->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Pesanan dibatalkan dan dana dikembalikan ke saldo siswa.',
            'data' => ['id' => $transaksi->id, 'status' => 'CANCELLED'],
        ]);
    }

    /** Status pesanan yang berarti "siap diambil siswa". */
    private const READY_STATUSES = ['TIBA', 'READY', 'SIAP'];

    /**
     * POST /api/orders/{id}/no-show
     *
     * Dipanggil KANTIN ketika siswa tidak mengambil pesanan yang sudah siap.
     * Karena makanan sudah dibuat:
     *   • escrow DILEPAS ke kantin (potong komisi) — bukan dikembalikan,
     *   • status pesanan menjadi COMPLETED,
     *   • siswa menerima 1 strike.
     */
    public function noShow(Request $request, int $id, OrderEscrowService $escrow): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $status = strtoupper((string) $transaksi->status);

        if (in_array($status, ['COMPLETED', 'CANCELLED', 'BATAL', 'SELESAI'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah selesai atau dibatalkan; tidak bisa ditandai no-show.',
            ], 422);
        }

        if (! in_array($status, self::READY_STATUSES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'No-show hanya berlaku untuk pesanan yang sudah siap diambil (status TIBA/READY).',
            ], 422);
        }

        $user = $request->user();
        $kantin = $escrow->kantinFor($transaksi);
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        $isOwner = $kantin && $kantin->user_id && (int) $kantin->user_id === (int) $user->id;
        $isAdmin = strtolower(trim((string) $user->email)) === $adminEmail;

        if (! $isOwner && ! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya kantin pemilik pesanan atau admin yang dapat menandai no-show.',
            ], 403);
        }

        try {
            $summary = DB::transaction(function () use ($transaksi, $escrow) {
                $settlement = $escrow->settleIfNeeded($transaksi);

                $transaksi->update([
                    'status' => 'COMPLETED',
                    'balasan_admin' => 'Siswa tidak mengambil pesanan (no-show); dana diteruskan ke kantin.',
                ]);

                if ($transaksi->user_id) {
                    Strike::give(
                        (int) $transaksi->user_id,
                        Strike::ROLE_SISWA,
                        'Tidak mengambil pesanan #'.$transaksi->id.' yang sudah siap'
                    );
                }

                return $settlement;
            });
        } catch (\Throwable $e) {
            \Log::error('No-show gagal: '.$e->getMessage(), ['transaksi_id' => $id]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses no-show: '.$e->getMessage(),
            ], 422);
        }

        $studentId = (int) $transaksi->user_id;

        return response()->json([
            'success' => true,
            'message' => 'Pesanan ditandai no-show; dana diteruskan ke kantin dan siswa menerima strike.',
            'data' => [
                'id' => $transaksi->id,
                'status' => $transaksi->status,
                'settlement' => $summary,
                'student_strikes' => $studentId > 0 ? Strike::activeCount($studentId) : 0,
                'student_banned' => $studentId > 0 ? Strike::isBanned($studentId) : false,
            ],
        ]);
    }

    /**
     * Fase 5.4 — otorisasi perubahan status pesanan.
     *
     * Boleh: admin platform (semua transisi), kantin pemilik pesanan (semua
     * transisi), siswa pemilik pesanan (hanya SELESAI / BATAL pesanannya
     * sendiri). Mengembalikan pesan error bila ditolak, null bila boleh.
     */
    private function authorizeStatusChange(User $actor, Transaksi $transaksi, string $nextStatus): ?string
    {
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));
        $actorEmail = strtolower(trim((string) $actor->email));

        if ($adminEmail !== '' && $actorEmail === $adminEmail) {
            return null;
        }

        $kantin = app(OrderEscrowService::class)->kantinFor($transaksi);
        $isKantinOwner = $kantin && $kantin->user_id && (int) $kantin->user_id === (int) $actor->id;

        if ($isKantinOwner) {
            return null;
        }

        $isStudentOwner = $transaksi->user_id && (int) $transaksi->user_id === (int) $actor->id;

        if ($isStudentOwner) {
            if (in_array($nextStatus, ['SELESAI', 'BATAL'], true)) {
                return null;
            }

            return 'Siswa hanya dapat menandai pesanannya sebagai SELESAI atau membatalkannya.';
        }

        return 'Anda tidak berhak mengubah status pesanan ini.';
    }

    /**
     * Audit (Fase 8) — hanya siswa pemilik, kantin terkait, dan admin yang
     * boleh membaca/mengubah pesanan. Mengembalikan response penolakan atau null.
     */
    /**
     * Fase 12 — hapus pesanan dari riwayat pengguna (SOFT DELETE).
     *
     * Baris `transaksis` dan seluruh jurnal keuangan TIDAK dihapus: hanya
     * tanggal `deleted_at` yang diisi sehingga pesanan hilang dari riwayat.
     * Hanya pesanan berstatus final yang boleh dihapus.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);

        if (! $transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        $actor = $request->user();
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));
        $isAdmin = $actor && $adminEmail !== ''
            && strtolower(trim((string) $actor->email)) === $adminEmail;

        if (! $isAdmin && (int) $transaksi->user_id !== (int) ($actor?->id ?? 0)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat menghapus pesanan Anda sendiri.',
            ], 403);
        }

        $status = strtoupper((string) $transaksi->status);

        if (! in_array($status, Transaksi::DELETABLE_STATUSES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan yang masih berjalan tidak dapat dihapus. Selesaikan atau batalkan dulu.',
            ], 422);
        }

        // Soft delete: baris tetap ada untuk audit ledger & escrow.
        $transaksi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pesanan dihapus dari riwayat Anda.',
            'data' => [
                'id' => $id,
                'deleted_at' => $transaksi->deleted_at?->toIso8601String(),
            ],
        ]);
    }

    private function authorizeOrderParticipant(Request $request, Transaksi $transaksi): ?JsonResponse
    {        $actor = $request->user();

        if (! $actor) {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Autentikasi diperlukan.',
            ], 401);
        }

        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        if ($adminEmail !== '' && strtolower(trim((string) $actor->email)) === $adminEmail) {
            return null;
        }

        if ($transaksi->user_id && (int) $transaksi->user_id === (int) $actor->id) {
            return null;
        }

        $kantin = app(OrderEscrowService::class)->kantinFor($transaksi);

        if ($kantin && $kantin->user_id && (int) $kantin->user_id === (int) $actor->id) {
            return null;
        }

        return response()->json([
            'status' => 'error',
            'success' => false,
            'message' => 'Anda tidak berhak mengakses pesanan ini.',
        ], 403);
    }

    private function formatOrder(Transaksi $transaksi): array
    {
        $transaksi->loadMissing(['feedback', 'refund']);
        $refund = $transaksi->refund;

        return [
            'id'             => $transaksi->id,
            'nama_pemesan'   => $transaksi->nama_pemesan,
            'total_harga'   => (float) $transaksi->total_harga,
            'status'        => $transaksi->status,
            'nomor_antrean' => $transaksi->nomor_antrean,
            // Fase 5.2 — kode pengambilan untuk ditunjukkan siswa di kantin.
            'pickup_code'   => $transaksi->pickup_code,
            'metode_pembayaran' => $transaksi->metode_pembayaran,
            'pembayaran_terverifikasi' => (bool) $transaksi->pembayaran_terverifikasi,
            'payment_status' => $transaksi->payment_status ?: 'UNPAID',
            'catatan'       => $transaksi->catatan,
            'balasan_admin' => $transaksi->balasan_admin,
            'cancel_status' => $transaksi->cancel_status ?: 'none',
            'cancel_reason' => $transaksi->cancel_reason,
            'alamat_pengiriman' => $transaksi->alamat_pengiriman ?? $transaksi->alamat,
            'penerima_nama' => $transaksi->penerima_nama,
            'penerima_hp' => $transaksi->penerima_hp,
            'detail_pesanan'=> $transaksi->detail_pesanan,
            'feedback'      => $transaksi->feedback ? [
                'id' => $transaksi->feedback->id,
                'feedback_id' => $transaksi->feedback->id,
                'rating' => $transaksi->feedback->rating,
                'message' => $transaksi->feedback->message,
                'komentar' => $transaksi->feedback->message,
            ] : null,
            'refund'        => $refund ? [
                'id' => $refund->id,
                'transaksi_id' => $refund->transaksi_id,
                'user_id' => $refund->user_id,
                'status' => $refund->status,
                'admin_note' => $refund->admin_note,
                'refund_amount' => $refund->refund_amount !== null ? (float) $refund->refund_amount : null,
                'reason' => $refund->reason,
                'proof_image' => $refund->proof_image,
            ] : null,
            'tanggal'       => $transaksi->tanggal,
            'created_at'    => $transaksi->created_at,
            'updated_at'    => $transaksi->updated_at,
        ];
    }
}
