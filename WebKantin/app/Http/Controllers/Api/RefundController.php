<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefundController extends Controller
{
    public function store(Request $request, int $transaksiId): JsonResponse
    {
        $user = $request->user();
        $transaksi = Transaksi::with('refund')->find($transaksiId);

        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ((int) $transaksi->user_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengajukan refund untuk pesanan ini.'], 403);
        }

        $status = strtoupper((string) $transaksi->status);
        $paymentStatus = strtoupper((string) ($transaksi->payment_status ?: 'UNPAID'));
        $isPaid = $paymentStatus === 'PAID' || (bool) $transaksi->pembayaran_terverifikasi;

        if ($status !== 'SELESAI') {
            return response()->json([
                'success' => false,
                'message' => 'Refund hanya dapat diajukan untuk pesanan yang telah selesai.',
            ], 422);
        }

        if (!$isPaid) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan belum dibayar, tidak dapat mengajukan refund.',
            ], 422);
        }

        if ($transaksi->refund) {
            return response()->json([
                'success' => false,
                'message' => 'Refund untuk pesanan ini sudah pernah diajukan.',
                'data' => $transaksi->refund,
            ], 422);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            // Fase 7 — validasi berkas diperketat: hanya gambar, 2 MB, dimensi wajar.
            'proof_image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
                'dimensions:max_width=4000,max_height=4000',
            ],
        ], [
            'reason.required' => 'Alasan pengajuan refund wajib diisi.',
            'reason.max' => 'Alasan pengajuan terlalu panjang (maks 1000 karakter).',
            'proof_image.file' => 'Bukti harus berupa berkas yang valid.',
            'proof_image.image' => 'Bukti harus berupa gambar.',
            'proof_image.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau WEBP.',
            'proof_image.mimetypes' => 'Isi berkas tidak cocok dengan format gambar yang diizinkan.',
            'proof_image.max' => 'Ukuran gambar bukti maksimal 2 MB.',
            'proof_image.dimensions' => 'Dimensi gambar terlalu besar (maksimal 4000 x 4000 piksel).',
        ]);

        $proofPath = null;

        if ($request->hasFile('proof_image')) {
            try {
                // Nama berkas diacak oleh Laravel (hash) dan ekstensi mengikuti MIME,
                // sehingga nama berbahaya dari klien tidak pernah dipakai.
                $proofPath = $request->file('proof_image')->store('refunds', 'public');
            } catch (\Throwable $e) {
                \Log::error('Refund: gagal menyimpan bukti', ['error' => $e->getMessage()]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan gambar bukti. Coba unggah ulang.',
                ], 422);
            }

            if (! $proofPath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan gambar bukti. Coba unggah ulang.',
                ], 422);
            }
        }

        try {
            $refund = DB::transaction(function () use ($transaksi, $user, $validated, $proofPath) {
                $locked = Transaksi::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
                $existing = Refund::where('transaksi_id', $locked->id)->first();
                if ($existing) {
                    return $existing;
                }

                return Refund::create([
                    'transaksi_id' => $locked->id,
                    'user_id' => $user->id,
                    'reason' => $validated['reason'],
                    'proof_image' => $proofPath,
                    'status' => 'pending',
                    'refund_amount' => $locked->total_harga,
                ]);
            });
        } catch (QueryException $e) {
            $existing = Refund::where('transaksi_id', $transaksi->id)->first();
            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund untuk pesanan ini sudah pernah diajukan.',
                    'data' => $existing,
                ], 422);
            }
            throw $e;
        }

        if ($refund->wasRecentlyCreated === false) {
            // Berkas barusan diunggah tapi refund sudah ada → buang agar tidak menumpuk.
            if ($proofPath) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($proofPath);
            }

            return response()->json([
                'success' => false,
                'message' => 'Refund untuk pesanan ini sudah pernah diajukan.',
                'data' => $refund,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan refund berhasil dikirim. Dana akan dikembalikan ke saldo KantinkuPay Anda setelah disetujui.',
            'data' => array_merge($refund->toArray(), [
                // URL relatif: aman diakses dari host mana pun (127.0.0.1/LAN/tunnel).
                'proof_url' => $refund->proofUrl(),
            ]),
        ], 201);
    }

    public function show(Request $request, int $transaksiId): JsonResponse
    {
        $user = $request->user();
        $transaksi = Transaksi::find($transaksiId);
        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ((int) $transaksi->user_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak berhak mengakses refund pesanan ini.'], 403);
        }

        $refund = Refund::where('transaksi_id', $transaksiId)->first();
        if (!$refund) {
            return response()->json(['success' => false, 'message' => 'Data refund tidak ditemukan.', 'data' => null], 404);
        }

        return response()->json([
            'success' => true,
            'data' => array_merge($refund->toArray(), [
                'proof_url' => $refund->proofUrl(),
            ]),
        ]);
    }
}
