<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $orderId = $request->input('order_id');
            $statusCode = $request->input('status_code');
            $grossAmount = $request->input('gross_amount');
            $signature = $request->input('signature_key');
            $transactionStatus = $request->input('transaction_status');

            if (
                ! is_string($orderId)
                || ! is_string($statusCode)
                || ! is_string($grossAmount)
                || ! is_string($signature)
                || ! is_string($transactionStatus)
            ) {
                Log::warning('Midtrans webhook rejected: required fields are missing or invalid.', [
                    'order_id' => $orderId,
                ]);

                return response()->json(['status' => 'INVALID REQUEST'], 400);
            }

            $serverKey = (string) config('services.midtrans.server_key');
            $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

            if (! hash_equals($expectedSignature, $signature)) {
                Log::warning('Midtrans webhook rejected: signature verification failed.', [
                    'order_id' => $orderId,
                ]);

                return response()->json(['status' => 'INVALID SIGNATURE'], 403);
            }

            if (! preg_match('/^EKANTIN-(\d+)-\d+$/', $orderId, $orderIdParts)) {
                Log::warning('Midtrans webhook rejected: invalid order ID format.', [
                    'order_id' => $orderId,
                ]);

                return response()->json(['status' => 'INVALID ORDER ID'], 400);
            }

            if (! is_numeric($grossAmount) || ! is_finite((float) $grossAmount)) {
                Log::error('Midtrans webhook rejected: gross amount is invalid.', [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ]);

                return response()->json(['status' => 'INVALID AMOUNT'], 422);
            }

            return DB::transaction(function () use ($orderId, $orderIdParts, $grossAmount, $transactionStatus) {
                $transaksi = Transaksi::query()
                    ->lockForUpdate()
                    ->find($orderIdParts[1]);

                if (! $transaksi) {
                    Log::warning('Midtrans webhook received for an unknown order.', [
                        'order_id' => $orderId,
                        'transaction_id' => $orderIdParts[1],
                    ]);

                    return response()->json(['status' => 'ORDER NOT FOUND'], 404);
                }

                $receivedAmountInCents = (int) round((float) $grossAmount * 100);
                $expectedAmountInCents = (int) round((float) $transaksi->total_harga * 100);

                if ($receivedAmountInCents !== $expectedAmountInCents) {
                    Log::error('Midtrans webhook rejected: gross amount does not match the order.', [
                        'order_id' => $orderId,
                        'transaction_id' => $transaksi->id,
                        'expected_amount' => $transaksi->total_harga,
                        'received_amount' => $grossAmount,
                    ]);

                    return response()->json(['status' => 'INVALID AMOUNT'], 422);
                }

                if (strtoupper((string) $transaksi->payment_status) === 'PAID') {
                    Log::info('Duplicate Midtrans webhook ignored for an already-paid order.', [
                        'order_id' => $orderId,
                        'transaction_id' => $transaksi->id,
                        'transaction_status' => $transactionStatus,
                    ]);

                    return response()->json(['status' => 'OK']);
                }

                $normalizedStatus = strtolower($transactionStatus);

                if (in_array($normalizedStatus, ['settle', 'settlement', 'capture'], true)) {
                    $updates = [
                        'payment_status' => 'PAID',
                        'pembayaran_terverifikasi' => true,
                    ];
                    if (strtoupper((string) $transaksi->status) === 'PENDING') {
                        $updates['status'] = 'DIKEMAS';
                        if (empty($transaksi->nomor_antrean)) {
                            $today = now()->toDateString();
                            $countToday = Transaksi::whereDate('created_at', $today)
                                ->whereNotNull('nomor_antrean')
                                ->lockForUpdate()
                                ->count();
                            $updates['nomor_antrean'] = 'A-' . str_pad((string) ($countToday + 1), 2, '0', STR_PAD_LEFT);
                        }
                    }
                    $transaksi->update($updates);
                } elseif (in_array($normalizedStatus, ['cancel', 'deny', 'expire'], true)) {
                    $transaksi->update([
                        'payment_status' => 'FAILED',
                        'pembayaran_terverifikasi' => false,
                    ]);
                } elseif ($normalizedStatus === 'pending') {
                    $transaksi->update(['payment_status' => 'PENDING']);
                } else {
                    Log::info('Midtrans webhook status did not require an order update.', [
                        'order_id' => $orderId,
                        'transaction_id' => $transaksi->id,
                        'transaction_status' => $normalizedStatus,
                    ]);

                    return response()->json(['status' => 'OK']);
                }

                Log::info('Midtrans webhook processed successfully.', [
                    'order_id' => $orderId,
                    'transaction_id' => $transaksi->id,
                    'transaction_status' => $normalizedStatus,
                    'payment_status' => $transaksi->payment_status,
                    'order_status' => $transaksi->status,
                ]);

                return response()->json(['status' => 'OK']);
            });
        } catch (\Throwable $exception) {
            Log::error('Midtrans webhook processing failed.', [
                'order_id' => $request->input('order_id'),
                'exception' => $exception,
            ]);

            return response()->json(['status' => 'WEBHOOK_ERROR'], 500);
        }
    }
}