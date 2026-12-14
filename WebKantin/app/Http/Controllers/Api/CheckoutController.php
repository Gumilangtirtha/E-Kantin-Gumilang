<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Menu;
use App\Models\Strike;
use App\Models\Transaksi;
use App\Models\Voucher;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\FinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    public function __construct(private readonly FinancialService $finance)
    {
    }

    /**
     * Metode pembayaran yang dananya diambil dari saldo dompet siswa,
     * sehingga wajib melalui escrow (bukan ditagih lewat Midtrans).
     *
     * Catatan: "E-Wallet" (GoPay/OVO/Dana) BUKAN saldo E-Kantin, jadi tidak
     * termasuk — dananya tidak pernah berada di dompet siswa.
     */
    private const WALLET_PAYMENT_METHODS = [
        'kantinkupay',
        'saldo',
        'wallet',
        'saldo kantinkupay',
        'saldo e-kantin',
        'e-kantin',
    ];

    private function isWalletPayment(?string $method): bool
    {
        return in_array(strtolower(trim((string) $method)), self::WALLET_PAYMENT_METHODS, true);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi Anda telah berakhir, silakan login ulang.'], 401);
        }

        // Fase 8 — gerbang verifikasi wajah sebelum pesanan dibuat.
        if ($blocked = $this->faceVerificationGate($user)) {
            return $blocked;
        }

        // Fase 5.1 — akun dengan 3 strike aktif tidak boleh membuat pesanan.
        if (Strike::isBanned((int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dibekukan sementara karena melanggar aturan.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'nama_pemesan'                 => 'required|string|max:255',
                'total_harga'                 => 'required|numeric|min:0',
                'metode_pembayaran'           => 'nullable|string',
                'catatan'                     => 'nullable|string|max:500',
                'address_id'                  => 'nullable|integer|exists:addresses,id',
                'detail_pesanan'              => 'required|array|min:1',
                'detail_pesanan.*.menu_id'    => 'required|integer|exists:menus,id',
                'detail_pesanan.*.nama_menu'  => 'required|string|max:255',
                'detail_pesanan.*.harga'      => 'required|numeric|min:0',
                'detail_pesanan.*.jumlah'     => 'required|integer|min:1',
                // Fase 18 — potongan harga (coins & voucher), keduanya opsional.
                'use_coins'                   => 'nullable|boolean',
                'voucher_code'                => 'nullable|string|max:32',
            ]);

            $delivery = $this->resolveDeliveryAddress($request, $validated);

            $menuIds = collect($validated['detail_pesanan'])->pluck('menu_id')->map(fn ($id) => (int) $id)->unique()->values();
            $closedMenus = \App\Models\Menu::with('kantin')->whereIn('id', $menuIds)->get()->filter(function ($menu) {
                return $menu->kantin && !$menu->kantin->isCurrentlyOpen();
            });
            if ($closedMenus->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal: Salah satu kantin dalam pesanan Anda sedang tutup.',
                ], 422);
            }

            // Fase 18 — nominal dasar mengikuti perilaku lama endpoint ini
            // (total dari klien, sudah termasuk biaya layanan bila ada).
            // Potongan coins/voucher dihitung dari nominal tersebut.
            $totalAmount = round((float) $validated['total_harga'], 2);

            // 1. Simpan Transaksi ke Database
            $result = DB::transaction(function () use ($request, $validated, $delivery, $totalAmount, $user) {
                // Fase 5.4 — jalur /api/checkout juga WAJIB memotong stok,
                // sebelumnya hanya pay-with-wallet yang melakukannya.
                $reserved = $this->reserveStock($validated['detail_pesanan']);

                // Fase 18 — potongan coins & voucher SEBELUM escrow.
                // Nominal `$totalAmount` dihitung server dari detail pesanan
                // (bukan dari klien), lalu didiskon di sini. Wallet & voucher
                // dikunci agar tidak bisa dipakai dua checkout bersamaan.
                $discount = $this->applyDiscounts(
                    (int) $user->id,
                    (float) $totalAmount,
                    (bool) ($validated['use_coins'] ?? false),
                    $validated['voucher_code'] ?? null
                );

                $menuPesanan = implode(', ', array_column($validated['detail_pesanan'], 'nama_menu'));
                $jumlah = array_sum(array_column($validated['detail_pesanan'], 'jumlah'));

                $order = Transaksi::create([
                    'user_id'        => $request->user()?->id,
                    'nama_siswa'     => $validated['nama_pemesan'],
                    'alamat'         => $delivery['alamat'],
                    'alamat_pengiriman' => $delivery['alamat_pengiriman'],
                    'penerima_nama'  => $delivery['penerima_nama'],
                    'penerima_hp'    => $delivery['penerima_hp'],
                    'menu_pesanan'   => $menuPesanan,
                    'jumlah'         => $jumlah,
                    'nama_pemesan'   => $validated['nama_pemesan'],
                    'total_harga'    => $discount['total'],
                    'coins_used'     => $discount['coins_used'],
                    'voucher_discount' => $discount['voucher_discount'],
                    'voucher_code'   => $discount['voucher']?->code,
                    'status'         => 'PENDING',
                    'pembayaran_terverifikasi' => false,
                    'payment_status' => 'UNPAID',
                    'detail_pesanan' => $validated['detail_pesanan'],
                    'catatan'        => $validated['catatan'] ?? null,
                    'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                    'tanggal'        => now(),
                    'stock_reserved_at' => $reserved === [] ? null : now(),
                ]);

                return [
                    'transaksi' => $order,
                    'discount'  => $discount,
                    'subtotal'  => (float) $totalAmount,
                ];
            });

            $transaksi = $result['transaksi'];
            $discount = $result['discount'];
            $subtotal = $result['subtotal'];

            // Fase 18 — diskon penuh (Total Akhir Rp 0): tidak ada dana yang
            // perlu ditahan dan Midtrans tidak bisa membuat tagihan Rp 0.
            // Pesanan tetap dibuat dengan escrow 0 dan tanpa baris jurnal baru.
            if ((float) $transaksi->total_harga <= 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pesanan berhasil dibuat. Total Rp 0 karena potongan penuh.',
                    'data' => $this->orderResponseData($transaksi, $discount, $subtotal),
                ], 201);
            }

            // 1b. ESCROW (Fase 4): tahan dana siswa lebih dulu untuk pesanan
            //     yang dibayar dari saldo dompet. Midtrans/QRIS/Cash tidak
            //     melewati escrow karena dananya belum ada di dompet siswa.
            if ($this->isWalletPayment($validated['metode_pembayaran'] ?? null)) {
                try {
                    $kantinId = $this->resolveKantinId($validated['detail_pesanan']);

                    if ($kantinId === null) {
                        throw new \RuntimeException('Kantin pada pesanan tidak ditemukan.');
                    }

                    $this->finance->holdEscrow(
                        (int) $request->user()->id,
                        $kantinId,
                        (float) $transaksi->total_harga,
                        (int) $transaksi->id
                    );
                } catch (\Throwable $e) {
                    // Jangan tinggalkan pesanan PENDING tanpa dana tertahan.
                    // Fase 18 — coins & voucher yang sudah dipotong dikembalikan
                    // agar siswa tidak kehilangan potongan karena escrow gagal.
                    $this->restoreDiscounts((int) $user->id, $discount);

                    $transaksi->update([
                        'status' => 'BATAL',
                        'balasan_admin' => 'Checkout dibatalkan: '.$e->getMessage(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                    ], 422);
                }
            }

            // 2. Konfigurasi Midtrans
            Config::$serverKey = config('services.midtrans.server_key');
            Config::$isProduction = config('services.midtrans.is_production');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $params = [
                'transaction_details' => [
                    // ID unik untuk Midtrans (EKANTIN-ID-Timestamp)
                    'order_id' => 'EKANTIN-' . $transaksi->id . '-' . time(),
                    'gross_amount' => (int) $transaksi->total_harga,
                ],
                'customer_details' => [
                    'first_name' => $validated['nama_pemesan'],
                ],
                'callbacks' => [
                    'finish' => 'ekantin://payment-callback',
                ]
            ];

            if (strtolower(trim((string) ($validated['metode_pembayaran'] ?? ''))) === 'gopay') {
                $params['gopay'] = [
                    'enable_callback' => true,
                ];
            }

            try {
                // Buat transaksi dan dapatkan token & URL
                $snapResponse = Snap::createTransaction($params);
                $snapToken = $snapResponse->token;
                $snapUrl = $snapResponse->redirect_url;

                // Simpan token & URL ke database
                $transaksi->update([
                    'snap_token' => $snapToken,
                    'snap_url'   => $snapUrl
                ]);

            } catch (\Exception $e) {
                \Log::error('Checkout Error: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
                return response()->json([
                    'success' => false,
                    'message' => 'Server Error: ' . $e->getMessage(),
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran.',
                'data'    => $this->orderResponseData($transaksi, $discount, $subtotal),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid. Periksa kembali input pesanan.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\RuntimeException $e) {
            // Termasuk "Stok habis": seluruh DB::transaction sudah di-rollback.
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            \Log::error('Checkout Error: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fase 5.2 — kurangi stok menu secara aman (anti-overselling).
     *
     * Dipanggil DI DALAM DB::transaction pemanggil, sehingga bila stok kurang
     * seluruh pesanan dibatalkan (stok yang sudah dikurangi ikut di-rollback).
     *
     * `stok` NULL = tidak dibatasi (menu lama yang belum diisi stoknya).
     *
     * @param  array<int, array<string, mixed>>  $detailPesanan
     *
     * @throws \RuntimeException bila stok tidak mencukupi.
     */
    private function reserveStock(array $detailPesanan): array
    {
        // Gabungkan kuantitas bila menu yang sama muncul lebih dari sekali.
        $needed = [];

        foreach ($detailPesanan as $item) {
            $menuId = (int) ($item['menu_id'] ?? 0);
            $qty = (int) ($item['jumlah'] ?? 0);

            if ($menuId <= 0 || $qty <= 0) {
                continue;
            }

            $needed[$menuId] = ($needed[$menuId] ?? 0) + $qty;
        }

        if ($needed === []) {
            return [];
        }

        // Kunci baris menu berurutan agar dua checkout bersamaan tidak oversell.
        $menus = Menu::query()
            ->whereIn('id', array_keys($needed))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $reserved = [];

        foreach ($needed as $menuId => $qty) {
            $menu = $menus[$menuId] ?? null;

            if (! $menu) {
                throw new \RuntimeException('Menu pada pesanan tidak ditemukan.');
            }

            // Tanpa batas stok.
            if ($menu->stok === null) {
                continue;
            }

            if ((int) $menu->stok < $qty) {
                throw new \RuntimeException(
                    'Stok habis: '.$menu->nama_menu.' (tersisa '.(int) $menu->stok.', diminta '.$qty.').'
                );
            }

            $menu->stok = (int) $menu->stok - $qty;
            $menu->save();

            $reserved[] = $menuId;
        }

        return $reserved;
    }

    /**
     * Kantin pemilik pesanan (dari menu pertama).
     *
     * @param  array<int, array<string, mixed>>  $detailPesanan
     */
    private function resolveKantinId(array $detailPesanan): ?int
    {
        $menuId = collect($detailPesanan)->pluck('menu_id')->filter()->first();

        if ($menuId === null) {
            return null;
        }

        $kantinId = Menu::whereKey($menuId)->value('kantin_id');

        return $kantinId !== null ? (int) $kantinId : null;
    }

    public function simulateQrisPayment(int $id): JsonResponse
    {
        if (! app()->environment(['local', 'testing'])) {
            return response()->json([
                'success' => false,
                'message' => 'Simulasi pembayaran hanya tersedia di lingkungan pengembangan.',
            ], 404);
        }

        $transaksi = DB::transaction(function () use ($id) {
            $transaksi = Transaksi::query()->lockForUpdate()->findOrFail($id);

            if (strtoupper(trim((string) $transaksi->metode_pembayaran)) !== 'QRIS') {
                throw ValidationException::withMessages([
                    'metode_pembayaran' => ['Simulasi ini hanya berlaku untuk pembayaran QRIS.'],
                ]);
            }

            if (strtoupper((string) $transaksi->payment_status) !== 'PAID') {
                $transaksi->update([
                    'payment_status' => 'PAID',
                    'pembayaran_terverifikasi' => true,
                ]);
            }

            return $transaksi->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran QRIS berhasil disimulasikan.',
            'data' => [
                'id' => $transaksi->id,
                'payment_status' => $transaksi->payment_status,
                'pembayaran_terverifikasi' => (bool) $transaksi->pembayaran_terverifikasi,
            ],
        ]);
    }

    public function payWithWallet(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesi Anda telah berakhir, silakan login ulang.'], 401);
        }

        // Fase 8 — gerbang verifikasi wajah sebelum saldo dipotong.
        if ($blocked = $this->faceVerificationGate($user)) {
            return $blocked;
        }

        // Fase 5.1 — akun dengan 3 strike aktif tidak boleh checkout.
        if (Strike::isBanned((int) $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dibekukan sementara karena melanggar aturan.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'nama_pemesan'                 => 'required|string|max:255',
                'total_harga'                 => 'required|numeric|min:0',
                'metode_pembayaran'           => 'nullable|string',
                'catatan'                     => 'nullable|string|max:500',
                'address_id'                  => 'nullable|integer|exists:addresses,id',
                'detail_pesanan'              => 'required|array|min:1',
                'detail_pesanan.*.menu_id'    => 'required|integer|exists:menus,id',
                'detail_pesanan.*.nama_menu'  => 'required|string|max:255',
                'detail_pesanan.*.harga'      => 'required|numeric|min:0',
                'detail_pesanan.*.jumlah'     => 'required|integer|min:1',
                // Fase 18 — potongan harga (coins & voucher), keduanya opsional.
                'use_coins'                   => 'nullable|boolean',
                'voucher_code'                => 'nullable|string|max:32',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid. Periksa kembali input pesanan.',
                'errors'  => $e->errors(),
            ], 422);
        }

        try {
            $delivery = $this->resolveDeliveryAddress($request, $validated);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid. Periksa kembali input pesanan.',
                'errors' => $e->errors(),
            ], 422);
        }

        $menuIds = collect($validated['detail_pesanan'])->pluck('menu_id')->map(fn ($id) => (int) $id)->unique()->values();
        $closedMenus = \App\Models\Menu::with('kantin')->whereIn('id', $menuIds)->get()->filter(function ($menu) {
            return $menu->kantin && ! $menu->kantin->isCurrentlyOpen();
        });
        if ($closedMenus->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal: Salah satu kantin dalam pesanan Anda sedang tutup.',
            ], 422);
        }

        $serviceFee = 2000.0;
        $computedTotal = round(collect($validated['detail_pesanan'])->sum(fn ($item) => ((float) $item['harga']) * ((int) $item['jumlah'])) + $serviceFee, 2);
        $requestTotal = round((float) $validated['total_harga'], 2);
        $totalAmount = abs($computedTotal - $requestTotal) <= 1.0 ? $requestTotal : $computedTotal;

        try {
            $result = DB::transaction(function () use ($user, $validated, $totalAmount, $delivery) {
                // Fase 5.2 — kurangi stok lebih dulu (lockForUpdate) agar tidak oversell.
                $reserved = $this->reserveStock($validated['detail_pesanan']);

                // Fase 18 — potongan coins & voucher SEBELUM escrow. Nominal
                // dasar tetap dihitung server dari detail pesanan (anti-tamper),
                // bukan dari `total_harga` yang dikirim klien.
                $discount = $this->applyDiscounts(
                    (int) $user->id,
                    (float) $totalAmount,
                    (bool) ($validated['use_coins'] ?? false),
                    $validated['voucher_code'] ?? null
                );

                $menuPesanan = implode(', ', array_column($validated['detail_pesanan'], 'nama_menu'));
                $jumlah = array_sum(array_column($validated['detail_pesanan'], 'jumlah'));
                $today = now()->toDateString();
                $countToday = Transaksi::whereDate('created_at', $today)->whereNotNull('nomor_antrean')->lockForUpdate()->count();
                $nomorAntrean = 'A-' . str_pad((string) ($countToday + 1), 2, '0', STR_PAD_LEFT);

                $transaksi = Transaksi::create([
                    'user_id' => $user->id,
                    'nama_siswa' => $validated['nama_pemesan'],
                    'alamat' => $delivery['alamat'],
                    'alamat_pengiriman' => $delivery['alamat_pengiriman'],
                    'penerima_nama' => $delivery['penerima_nama'],
                    'penerima_hp' => $delivery['penerima_hp'],
                    'menu_pesanan' => $menuPesanan,
                    'jumlah' => $jumlah,
                    'nama_pemesan' => $validated['nama_pemesan'],
                    'total_harga' => $discount['total'],
                    'coins_used' => $discount['coins_used'],
                    'voucher_discount' => $discount['voucher_discount'],
                    'voucher_code' => $discount['voucher']?->code,
                    'status' => 'PENDING',
                    'nomor_antrean' => $nomorAntrean,
                    'pembayaran_terverifikasi' => true,
                    'payment_status' => 'PAID',
                    'detail_pesanan' => $validated['detail_pesanan'],
                    'catatan' => $validated['catatan'] ?? null,
                    'metode_pembayaran' => 'KantinkuPay',
                    'tanggal' => now(),
                    'stock_reserved_at' => $reserved === [] ? null : now(),
                ]);

                // Fase 4.4: dana siswa DITAHAN lewat FinancialService (escrow).
                // available_balance berkurang, pending_balance kantin bertambah,
                // dan pasangan jurnal tercatat. Melempar RuntimeException bila
                // saldo kurang / kantin tutup → ditangkap sebagai 422 di bawah.
                // Fase 18 — bila diskon penuh (total 0) tidak ada dana untuk
                // ditahan: lewati escrow, jurnal tidak dikotori nominal 0.
                if ((float) $discount['total'] > 0) {
                    $kantinId = $this->resolveKantinId($validated['detail_pesanan']);

                    if ($kantinId === null) {
                        throw new \RuntimeException('Kantin pada pesanan tidak ditemukan.');
                    }

                    $this->finance->holdEscrow(
                        (int) $user->id,
                        $kantinId,
                        (float) $discount['total'],
                        (int) $transaksi->id
                    );

                    // Jejak riwayat wallet — dibaca layar "Riwayat Saldo" di Android.
                    $wallet = Wallet::where('user_id', $user->id)->first();
                    if ($wallet) {
                        WalletTransaction::create([
                            'wallet_id' => $wallet->id,
                            'type' => 'payment',
                            'amount' => $discount['total'],
                            'status' => 'success',
                            'description' => 'Pembayaran pesanan #'.$transaksi->id.' (ditahan di escrow)',
                        ]);
                    }
                }

                return [
                    'transaksi' => $transaksi,
                    'discount' => $discount,
                    'subtotal' => (float) $totalAmount,
                ];
            });
        } catch (\RuntimeException $e) {
            // Saldo tidak mencukupi / kantin tutup / voucher tidak valid.
            // Seluruh DB::transaction (termasuk potongan coins/voucher) sudah
            // di-rollback, jadi tidak ada potongan yang tertinggal.
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            \Log::error('Checkout Error: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => (float) $result['transaksi']->total_harga <= 0
                ? 'Pesanan berhasil dibuat. Total Rp 0 karena potongan penuh.'
                : 'Pembayaran dengan KantinkuPay berhasil.',
            'data' => $this->orderResponseData($result['transaksi'], $result['discount'], $result['subtotal']),
        ], 201);
    }

    /**
     * Bentuk data pesanan yang dikirim ke Android (termasuk rincian potongan).
     *
     * @param  array<string, mixed>  $discount
     * @return array<string, mixed>
     */
    private function orderResponseData(Transaksi $transaksi, array $discount, float $subtotal): array
    {
        return [
            'id'                => $transaksi->id,
            'nama_pemesan'      => $transaksi->nama_pemesan,
            'subtotal'          => round($subtotal, 2),
            'coins_used'        => (int) $discount['coins_used'],
            'potongan_coins'    => round((float) $discount['coins_discount'], 2),
            'voucher_code'      => $discount['voucher']?->code,
            'potongan_voucher'  => round((float) $discount['voucher_discount'], 2),
            'total_harga'       => (float) $transaksi->total_harga,
            'status'            => $transaksi->status,
            'snap_token'        => $transaksi->snap_token,
            'snap_url'          => $transaksi->snap_url,
            'detail_pesanan'    => $transaksi->detail_pesanan,
            'payment_status'    => $transaksi->payment_status,
        ];
    }

    /**
     * Fase 18 — hitung & terapkan potongan harga (voucher lalu coins).
     *
     * ATURAN:
     *   • Hanya memotong HARGA. Tidak ada baris `ledger_entries` di sini dan
     *     `available_balance`/`pending_balance` tidak disentuh — escrow nanti
     *     menerima nominal final sehingga jurnal tetap seimbang.
     *   • WAJIB dipanggil di dalam `DB::transaction()` pemanggil. Wallet dan
     *     voucher dikunci dengan `lockForUpdate()` agar dua checkout
     *     bersamaan tidak bisa memakai coins/voucher yang sama dua kali.
     *   • Voucher dipakai lebih dulu (nominal tetap), lalu coins melunasi
     *     sisanya. Coins yang dipakai selalu dibatasi saldo & sisa tagihan.
     *   • Coins bukan uang: tidak pernah masuk `available_balance`.
     *
     * @return array{coins_used:int, coins_discount:float, voucher:?Voucher, voucher_discount:float, total:float}
     *
     * @throws \RuntimeException bila kode voucher tidak valid/kedaluwarsa.
     */
    private function applyDiscounts(
        int $userId,
        float $grossTotal,
        bool $useCoins,
        ?string $voucherCode
    ): array {
        $gross = round(max(0.0, $grossTotal), 2);

        $coinsUsed = 0;
        $coinsDiscount = 0.0;
        $voucher = null;
        $voucherDiscount = 0.0;

        // ── 1. Voucher (potongan tetap milik user) ────────────────────────
        $code = strtoupper(trim((string) $voucherCode));

        if ($code !== '') {
            $voucher = Voucher::query()
                ->where('user_id', $userId)
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if (! $voucher) {
                throw new \RuntimeException('Kode voucher tidak ditemukan.');
            }

            if ($voucher->is_used) {
                throw new \RuntimeException('Voucher ini sudah Anda pakai.');
            }

            if ($voucher->isExpired()) {
                throw new \RuntimeException('Voucher ini sudah kedaluwarsa.');
            }

            $voucherDiscount = round(min((float) $voucher->discount_amount, $gross), 2);
        }

        $remaining = round($gross - $voucherDiscount, 2);

        // ── 2. KantinCoins (1 coin = Rp X, lihat config/features.php) ───────
        if ($useCoins && $remaining > 0) {
            $rate = max(1, (int) config('features.coin_to_rupiah', 100));

            $coinWallet = Wallet::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            $availableCoins = (int) ($coinWallet->coins ?? 0);
            $maxCoinsForBill = (int) floor($remaining / $rate);
            $coinsUsed = max(0, min($availableCoins, $maxCoinsForBill));

            if ($coinsUsed > 0 && $coinWallet) {
                $coinWallet->coins = $availableCoins - $coinsUsed;
                $coinWallet->save();

                $coinsDiscount = round($coinsUsed * $rate, 2);
            } else {
                $coinsUsed = 0;
            }
        }

        // ── 3. Tandai voucher terpakai (hanya bila benar-benar memotong) ────
        if ($voucher && $voucherDiscount > 0) {
            $voucher->is_used = true;
            $voucher->save();
        }

        $total = round(max(0.0, $gross - $voucherDiscount - $coinsDiscount), 2);

        return [
            'coins_used' => $coinsUsed,
            'coins_discount' => $coinsDiscount,
            'voucher' => $voucher,
            'voucher_discount' => $voucherDiscount,
            'total' => $total,
        ];
    }

    /**
     * Fase 18 — kembalikan coins & voucher bila escrow gagal setelah potongan.
     *
     * Tanpa ini siswa bisa kehilangan coins/potongan padahal pesanan BATAL.
     *
     * @param  array<string, mixed>  $discount
     */
    private function restoreDiscounts(int $userId, array $discount): void
    {
        $coinsUsed = (int) ($discount['coins_used'] ?? 0);
        $voucher = $discount['voucher'] ?? null;

        if ($coinsUsed <= 0 && ! $voucher instanceof Voucher) {
            return;
        }

        DB::transaction(function () use ($userId, $coinsUsed, $voucher) {
            if ($coinsUsed > 0) {
                $wallet = Wallet::query()->where('user_id', $userId)->lockForUpdate()->first();

                if ($wallet) {
                    $wallet->coins = (int) $wallet->coins + $coinsUsed;
                    $wallet->save();
                }
            }

            if ($voucher instanceof Voucher && $voucher->is_used) {
                Voucher::query()->whereKey($voucher->id)->update(['is_used' => false]);
            }
        });
    }

    /**
     * @param array<string, mixed> $validated
     * @return array{alamat:?string, alamat_pengiriman:?string, penerima_nama:?string, penerima_hp:?string}
     */
    private function resolveDeliveryAddress(Request $request, array $validated): array
    {
        $addressId = $validated['address_id'] ?? null;
        $snapshot = [
            'alamat' => null,
            'alamat_pengiriman' => null,
            'penerima_nama' => null,
            'penerima_hp' => null,
        ];

        if (!$addressId) {
            return $snapshot;
        }

        $user = $request->user();
        if (!$user) {
            throw ValidationException::withMessages([
                'address_id' => ['Autentikasi diperlukan untuk menggunakan alamat tersimpan.'],
            ]);
        }

        $address = Address::query()
            ->where('id', $addressId)
            ->where('user_id', $user->id)
            ->first();

        if (!$address) {
            throw ValidationException::withMessages([
                'address_id' => ['Alamat tidak ditemukan atau bukan milik Anda.'],
            ]);
        }

        return [
            'alamat' => $address->alamat_lengkap,
            'alamat_pengiriman' => $address->alamat_lengkap,
            'penerima_nama' => $address->nama_penerima,
            'penerima_hp' => $address->no_hp,
        ];
    }

    /**
     * Fase 8 — gerbang verifikasi wajah (Liveness Detection).
     *
     * Mengembalikan JsonResponse 422 bila akun belum terverifikasi, atau null
     * bila boleh lanjut. Bisa dimatikan lewat config('features.require_face_verification')
     * / FACE_VERIFICATION_REQUIRED=false.
     */
    private function faceVerificationGate($user): ?JsonResponse
    {
        if (! config('features.require_face_verification', true)) {
            return null;
        }

        if (! $user || (bool) $user->is_verified_human) {
            return null;
        }

        return response()->json([
            'success' => false,
            'requires_face_verification' => true,
            'message' => 'Selesaikan verifikasi wajah terlebih dahulu.',
        ], 422);
    }
}