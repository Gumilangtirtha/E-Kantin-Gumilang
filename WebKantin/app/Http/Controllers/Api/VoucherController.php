<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fase 18 — Voucher & KantinCoins untuk checkout (TAHAP C).
 *
 *   GET  /api/vouchers            → daftar voucher milik user + saldo coins
 *   POST /api/vouchers/validate   → cek satu kode voucher sebelum checkout
 *
 * Endpoint di sini hanya MEMBACA. Pemotongan coins & penandaan voucher
 * terpakai tetap dilakukan atomik di dalam [CheckoutController::store()]
 * / [CheckoutController::payWithWallet()] bersama escrow.
 */
class VoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir, silakan login ulang.',
            ], 401);
        }

        $vouchers = Voucher::query()
            ->where('user_id', $user->id)
            ->where('is_used', false)
            ->orderBy('expired_at')
            ->get()
            ->filter(fn (Voucher $voucher) => $voucher->isAvailable())
            ->map(fn (Voucher $voucher) => [
                'code' => $voucher->code,
                'discount_amount' => (float) $voucher->discount_amount,
                'expired_at' => $voucher->expired_at?->toIso8601String(),
            ])
            ->values();

        $wallet = Wallet::query()->where('user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'coins' => (int) ($wallet->coins ?? 0),
                'coin_to_rupiah' => (int) config('features.coin_to_rupiah', 100),
                'vouchers' => $vouchers,
            ],
        ]);
    }

    public function validateCode(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir, silakan login ulang.',
            ], 401);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $code = strtoupper(trim((string) $validated['code']));

        $voucher = Voucher::query()
            ->where('user_id', $user->id)
            ->where('code', $code)
            ->first();

        if (! $voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Kode voucher tidak ditemukan.',
            ], 422);
        }

        if ($voucher->is_used) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher ini sudah Anda pakai.',
            ], 422);
        }

        if ($voucher->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher ini sudah kedaluwarsa.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Voucher valid.',
            'data' => [
                'code' => $voucher->code,
                'discount_amount' => (float) $voucher->discount_amount,
                'expired_at' => $voucher->expired_at?->toIso8601String(),
            ],
        ]);
    }
}
