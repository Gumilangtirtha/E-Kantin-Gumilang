<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;

class CheckNewOrdersController extends Controller
{
    /**
     * GET /api/check-new-orders
     * Returns only order metadata required by the admin polling UI.
     */
    public function index(): JsonResponse
    {
        $latestOrderId = (int) (Transaksi::max('id') ?? 0);
        $latestPendingOrderId = (int) (
            Transaksi::where('status', 'PENDING')->max('id') ?? 0
        );
        $pendingCount = Transaksi::where('status', 'PENDING')->count();

        return response()->json([
            'pending_count' => $pendingCount,
            'latest_order_id' => $latestOrderId,
            'latest_pending_order_id' => $latestPendingOrderId,
            'last_id' => $latestOrderId,
            'message'       => $latestPendingOrderId > 0
                ? "Pesanan #{$latestPendingOrderId} menunggu diproses."
                : 'Tidak ada pesanan yang menunggu diproses.',
        ])->header('Cache-Control', 'no-store, private');
    }
}
