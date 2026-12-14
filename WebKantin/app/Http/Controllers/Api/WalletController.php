<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->getOrCreateWallet($request->user()->id);

        return response()->json([
            'success' => true,
            'data' => $wallet,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $wallet = $this->getOrCreateWallet($request->user()->id);
        $transactions = $wallet->transactions()->latest()->limit(100)->get();

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    public function topup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000', 'max:10000000'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $amount = round((float) $validated['amount'], 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => ['Jumlah top up tidak valid.']]);
        }
        $description = $validated['description'] ?? 'Top up saldo KantinkuPay';

        // Fase 4.4: seluruh mutasi saldo lewat WalletService + jurnal.
        [$wallet, $transaction] = $this->walletService->topUp(
            (int) $user->id,
            $amount,
            $description
        );

        Log::info('Wallet topup created', [
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'amount' => $amount,
            'transaction_id' => $transaction->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Top up berhasil.',
            'data' => [
                'wallet' => $wallet,
                'transaction' => $transaction,
            ],
        ], 201);
    }

    private function getOrCreateWallet(int $userId): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $userId],
            ['balance' => 0]
        );
    }
}
