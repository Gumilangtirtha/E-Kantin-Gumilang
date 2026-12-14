<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    /**
     * Display a listing of all transactions.
     */
    public function index()
    {
        $transaksis = Transaksi::latest('tanggal')->paginate(20);
        return view('transaksi.index', compact('transaksis'));
    }

    public function show(int $id)
    {
        $transaksi = Transaksi::with('feedback')->findOrFail($id);

        return view('transaksi.show', compact('transaksi'));
    }

    public function verifyPayment(int $id)
    {
        $transaksi = Transaksi::findOrFail($id);

        $metodeRaw = trim((string) $transaksi->metode_pembayaran);
        $metode = strtoupper($metodeRaw);
        $metodeNormalized = strtoupper(preg_replace('/[\s\-_]+/', '', $metodeRaw));
        $isCash = $metode === 'CASH';
        $isQris = $metode === 'QRIS';
        $isKantinkuPay = str_contains($metodeNormalized, 'KANTINKUPAY');
        $isEWalletManual = $metode !== '' && !$isCash && !$isQris && !$isKantinkuPay;
        $isVerifiable = $isCash || $isQris || $isEWalletManual;

        if (!$isVerifiable) {
            return back()->withErrors([
                'pembayaran' => 'Metode pembayaran ini tidak mendukung verifikasi manual.',
            ]);
        }

        $status = strtoupper((string) $transaksi->status);
        $isPaid = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID')) === 'PAID'
            || (bool) $transaksi->pembayaran_terverifikasi;

        if ($isPaid) {
            return back()->withErrors([
                'pembayaran' => 'Pesanan ini sudah terverifikasi/lunas.',
            ]);
        }

        if (in_array($status, ['SELESAI', 'BATAL'], true)) {
            return back()->withErrors([
                'pembayaran' => 'Pembayaran tidak dapat diverifikasi untuk pesanan yang sudah selesai atau dibatalkan.',
            ]);
        }

        $transaksi->update([
            'pembayaran_terverifikasi' => true,
            'payment_status' => 'PAID',
        ]);

        $labelMetode = match (true) {
            $isQris => 'QRIS',
            $isCash => 'Cash',
            $isEWalletManual => 'E-Wallet',
            default => 'Pembayaran',
        };

        return back()->with('success', "Pembayaran {$labelMetode} berhasil diverifikasi.");
    }

    public function updateStatusEnterprise(Request $request, int $id)
    {
        $transaksi = Transaksi::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:PENDING,DIKEMAS,TRANSIT,TIBA,SELESAI,BATAL',
            'balasan_admin' => 'nullable|string|max:2000',
            'alasan_penolakan' => 'required_if:status,BATAL|nullable|string|max:500',
        ]);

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
            return back()->withErrors([
                'status' => "Transisi status dari {$currentStatus} ke {$nextStatus} tidak diizinkan.",
            ])->withInput();
        }

        $metodeRaw = trim((string) $transaksi->metode_pembayaran);
        $metode = strtoupper($metodeRaw);
        $metodeNormalized = strtoupper(preg_replace('/[\s\-_]+/', '', $metodeRaw));
        $isCash = $metode === 'CASH';
        $isQris = $metode === 'QRIS';
        $isKantinkuPay = str_contains($metodeNormalized, 'KANTINKUPAY');
        $isEWalletManual = $metode !== '' && !$isCash && !$isQris && !$isKantinkuPay;
        $needsManualVerification = $isCash || $isQris || $isEWalletManual;

        if (
            $nextStatus === 'DIKEMAS' &&
            $needsManualVerification &&
            !$transaksi->pembayaran_terverifikasi
        ) {
            $labelMetode = $isQris ? 'QRIS' : ($isCash ? 'Cash' : 'E-Wallet');
            return back()->withErrors([
                'status' => "Verifikasi pembayaran {$labelMetode} sebelum menerima dan memproses pesanan.",
            ])->withInput();
        }

        $updates = ['status' => $nextStatus];
        if (array_key_exists('balasan_admin', $validated)) {
            $updates['balasan_admin'] = $validated['balasan_admin'];
        }
        if ($nextStatus === 'BATAL') {
            $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));
            if ($paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi) {
                return back()->withErrors(['status' => 'Pesanan yang sudah dibayar tidak dapat dibatalkan.'])->withInput();
            }
            if ($paymentStatus === 'PENDING' && !empty($transaksi->snap_token)) {
                return back()->withErrors(['status' => 'Pembatalan tidak diizinkan saat pembayaran Midtrans sedang diproses.'])->withInput();
            }
            $updates['balasan_admin'] = 'Pesanan ditolak: '.$validated['alasan_penolakan'];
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

            // Fase 5.4 — pembatalan lewat panel admin mengembalikan stok.
            if (in_array($nextStatus, ['BATAL', 'CANCELLED'], true)) {
                app(StockService::class)->restoreForOrder($locked);
            }

            $locked->update($updates);
        });

        return redirect()->route('transaksis.show', $transaksi->id)
            ->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function updateAdminReply(Request $request, int $id)
    {
        $validated = $request->validate([
            'balasan_admin' => 'nullable|string|max:2000',
        ]);

        $transaksi = Transaksi::findOrFail($id);
        $transaksi->update(['balasan_admin' => $validated['balasan_admin'] ?? null]);

        return redirect()->route('transaksis.show', $transaksi->id)
            ->with('success', 'Balasan untuk pelanggan berhasil disimpan.');
    }

    public function approveCancel(int $id)
    {
        $transaksi = Transaksi::findOrFail($id);
        $status = strtoupper((string) $transaksi->status);
        $cancelStatus = strtolower((string) ($transaksi->cancel_status ?: 'none'));

        if ($cancelStatus !== 'requested' || !in_array($status, ['PENDING', 'DIKEMAS'], true)) {
            return back()->withErrors(['cancel' => 'Pengajuan pembatalan tidak valid atau sudah diproses.']);
        }

        $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));
        if ($paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi) {
            return back()->withErrors(['cancel' => 'Pesanan yang sudah dibayar tidak dapat dibatalkan.']);
        }
        if ($paymentStatus === 'PENDING' && !empty($transaksi->snap_token)) {
            return back()->withErrors(['cancel' => 'Pembatalan tidak diizinkan saat pembayaran Midtrans sedang diproses.']);
        }

        $reason = trim((string) ($transaksi->cancel_reason ?: 'Diminta pelanggan'));

        // Fase 5.4 — pembatalan admin mengembalikan stok yang sudah dipotong.
        DB::transaction(function () use ($transaksi, $reason) {
            /** @var Transaksi $locked */
            $locked = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            app(StockService::class)->restoreForOrder($locked);

            $locked->update([
                'status' => 'BATAL',
                'cancel_status' => 'approved',
                'balasan_admin' => 'Pesanan dibatalkan: ' . $reason,
            ]);
        });

        $transaksi->refresh();

        return redirect()->route('transaksis.show', $transaksi->id)
            ->with('success', 'Pengajuan pembatalan disetujui. Pesanan dibatalkan.');
    }

    public function rejectCancel(int $id)
    {
        $transaksi = Transaksi::findOrFail($id);
        $status = strtoupper((string) $transaksi->status);
        $cancelStatus = strtolower((string) ($transaksi->cancel_status ?: 'none'));

        if ($cancelStatus !== 'requested' || !in_array($status, ['PENDING', 'DIKEMAS'], true)) {
            return back()->withErrors(['cancel' => 'Pengajuan pembatalan tidak valid atau sudah diproses.']);
        }

        $transaksi->update(['cancel_status' => 'rejected']);

        return redirect()->route('transaksis.show', $transaksi->id)
            ->with('success', 'Pengajuan pembatalan ditolak. Pesanan dilanjutkan.');
    }

    /**
     * Update the status of a transaction.
     */
    public function updateStatus(Request $request, $id)
    {
        return $this->updateStatusEnterprise($request, (int) $id);
    }
}