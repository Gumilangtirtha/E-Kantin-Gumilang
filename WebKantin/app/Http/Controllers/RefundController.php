<?php

namespace App\Http\Controllers;

use App\Models\Refund;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefundController extends Controller
{
    public function __construct(private readonly WalletService $walletService)
    {
    }
    public function index()
    {
        $refunds = Refund::with(['user', 'transaksi'])->latest()->paginate(15);

        return view('refunds.index', compact('refunds'));
    }

    public function show(int $id)
    {
        $refund = Refund::with(['user', 'transaksi'])->findOrFail($id);

        return view('refunds.show', compact('refund'));
    }

    public function approve(Request $request, int $id)
    {
        $refund = Refund::with('transaksi')->findOrFail($id);
        $orderStatus = strtoupper((string) ($refund->transaksi->status ?? ''));
        if ($orderStatus !== 'SELESAI') {
            return redirect()->route('admin.refunds.index')->withErrors([
                'refund' => 'Refund hanya dapat diproses untuk pesanan berstatus SELESAI.',
            ]);
        }

        if ($refund->status !== 'pending') {
            return redirect()->route('admin.refunds.index')->withErrors([
                'refund' => 'Pengajuan refund ini sudah diproses.',
            ]);
        }

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'refund_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $amount = round((float) $validated['refund_amount'], 2);

        DB::transaction(function () use ($refund, $validated, $amount) {
            // Fase 4.4: kredit saldo WAJIB lewat jurnal (bukan `balance` langsung).
            // WalletService::adjust() menambah available_balance dan mencatat
            // pasangan debit (suspense) / kredit (siswa).
            if ($amount > 0) {
                $this->walletService->adjust(
                    (int) $refund->user_id,
                    $amount,
                    'Refund pesanan #'.$refund->transaksi_id
                );
            }

            $wallet = Wallet::where('user_id', $refund->user_id)->first();

            if ($wallet) {
                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'refund',
                    'amount' => $amount,
                    'status' => 'success',
                    'description' => 'Refund pesanan #'.$refund->transaksi_id,
                ]);
            }

            $refund->update([
                'status' => 'approved',
                'admin_note' => $validated['admin_note'] ?? null,
                'refund_amount' => $amount,
            ]);
        });

        return redirect()->route('admin.refunds.index')->with('success', 'Pengajuan refund disetujui dan saldo KantinkuPay diperbarui.');
    }

    public function reject(Request $request, int $id)
    {
        $refund = Refund::with('transaksi')->findOrFail($id);
        $orderStatus = strtoupper((string) ($refund->transaksi->status ?? ''));
        if ($orderStatus !== 'SELESAI') {
            return redirect()->route('admin.refunds.index')->withErrors([
                'refund' => 'Refund hanya dapat diproses untuk pesanan berstatus SELESAI.',
            ]);
        }

        $validated = $request->validate([
            'admin_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'admin_note.required' => 'Alasan penolakan wajib diisi agar siswa tahu sebabnya.',
            'admin_note.min' => 'Alasan penolakan terlalu singkat (minimal 5 karakter).',
            'admin_note.max' => 'Alasan penolakan terlalu panjang (maksimal 1000 karakter).',
        ]);

        $refund->update([
            'status' => 'rejected',
            'admin_note' => trim($validated['admin_note']),
        ]);

        return redirect()->route('admin.refunds.index')
            ->with('success', 'Pengajuan refund #'.$refund->id.' ditolak. Alasan sudah disimpan dan dapat dilihat siswa.');
    }

    /**
     * Fase 12 — hapus data refund beserta bukti gambarnya.
     *
     * Hanya refund yang DITOLAK boleh dihapus: refund `approved` adalah bagian
     * jejak audit keuangan (sudah ada mutasi WalletService + jurnal), jadi
     * record-nya tidak boleh hilang.
     */
    public function destroy(int $id)
    {
        $refund = Refund::findOrFail($id);

        $status = strtolower((string) $refund->status);

        if ($status === 'approved') {
            return redirect()->route('admin.refunds.index')
                ->with('error', 'Refund yang sudah disetujui tidak dapat dihapus karena termasuk jejak audit keuangan.');
        }

        // Hapus berkas fisik dulu agar tidak menjadi sampah storage.
        $path = $refund->proofPath();

        if ($path) {
            try {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Refund: gagal hapus bukti', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Simpan jejak audit ringkas sebelum record dihapus.
        \Illuminate\Support\Facades\Log::info('Refund: data dihapus admin', [
            'refund_id' => $refund->id,
            'transaksi_id' => $refund->transaksi_id,
            'user_id' => $refund->user_id,
            'status' => $refund->status,
            'amount' => $refund->refund_amount,
            'had_proof' => $path !== null,
        ]);

        $refund->delete();

        return redirect()->route('admin.refunds.index')
            ->with('success', 'Refund #'.$id.' beserta bukti gambarnya berhasil dihapus.');
    }
}
