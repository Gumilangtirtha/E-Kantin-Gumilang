<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiController extends Controller
{
    /**
     * Store a new order from Android App Checkout.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nama_pemesan'    => 'required|string|max:255',
                'total_harga'     => 'required|numeric|min:0',
                'metode_pembayaran' => 'nullable|string',
                'catatan'         => 'nullable|string|max:500',
                'detail_pesanan'  => 'required|array|min:1',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data tidak valid.',
                'errors'  => $e->errors(),
            ], 422);
        }

        // Save order inside a transaction for safety
        $transaksi = DB::transaction(function () use ($validated) {
            return Transaksi::create([
                'nama_pemesan'   => $validated['nama_pemesan'],
                'total_harga'    => $validated['total_harga'],
                'status'         => 'PENDING',
                'detail_pesanan' => $validated['detail_pesanan'],  // automatically json-encoded by model cast
                'catatan'        => $validated['catatan'] ?? null,
                'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                'tanggal'        => now(),
            ]);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Pesanan berhasil dibuat!',
            'data'    => $transaksi
        ], 201);
    }

    /**
     * Get Order History for authenticated user (backward-compatible with legacy nama_pemesan rows).
     */
    public function riwayatSaya(Request $request): JsonResponse
    {
        $user = $request->user();
        $riwayat = Transaksi::with(['feedback', 'refund'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(function ($q2) use ($user) {
                      $q2->whereNull('user_id')->where('nama_pemesan', $user->name);
                  });
            })
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $riwayat,
        ]);
    }

    /**
     * @deprecated use riwayatSaya(). Get Order History by nama_pemesan.
     */
    public function riwayat(Request $request, string $nama_pemesan): JsonResponse
    {
        $user = $request->user();

        // IDOR protection: hanya boleh akses riwayat dengan nama sendiri
        if ($user && $nama_pemesan !== $user->name) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak mengakses riwayat pengguna lain.',
            ], 403);
        }

        $orders = Transaksi::with(['feedback', 'refund'])->where('nama_pemesan', $nama_pemesan)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'total'  => $orders->count(),
            'data'   => $orders,
        ]);
    }
}
