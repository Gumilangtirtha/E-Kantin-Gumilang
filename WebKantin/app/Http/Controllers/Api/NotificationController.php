<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Refund;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class NotificationController extends Controller
{
    /**
     * GET /api/notifications/check
     * Returns notification events created/updated after last_checked_at for the authenticated user.
     */
    public function check(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $lastCheckedAtRaw = $request->query('last_checked_at');
        try {
            $lastCheckedAt = $lastCheckedAtRaw
                ? Carbon::parse($lastCheckedAtRaw)
                : now()->subDay();
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter last_checked_at tidak valid.',
                'events' => [],
            ], 422);
        }

        $userName = trim((string) $user->name);
        $events = collect()
            ->merge($this->orderStatusEvents($userName, $lastCheckedAt))
            ->merge($this->chatEvents($userName, $lastCheckedAt))
            ->merge($this->refundEvents((int) $user->id, $lastCheckedAt))
            ->sortByDesc('timestamp')
            ->take(50)
            ->values()
            ->map(fn (array $event) => [
                'type' => $event['type'],
                'title' => $event['title'],
                'message' => $event['message'],
                'reference_id' => $event['reference_id'],
            ])
            ->all();

        return response()->json([
            'success' => true,
            'server_time' => now()->toISOString(),
            'events' => $events,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function orderStatusEvents(string $userName, Carbon $lastCheckedAt)
    {
        if ($userName === '') {
            return collect();
        }

        $trackedStatuses = ['PENDING', 'DIKEMAS', 'TRANSIT', 'TIBA', 'SELESAI'];

        return Transaksi::query()
            ->where('nama_pemesan', $userName)
            ->whereIn('status', $trackedStatuses)
            ->where('updated_at', '>', $lastCheckedAt)
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get(['id', 'status', 'updated_at', 'created_at'])
            ->filter(function (Transaksi $order) {
                $status = strtoupper((string) $order->status);
                if ($status !== 'PENDING') {
                    return true;
                }

                return $order->updated_at && $order->created_at
                    ? $order->updated_at->gt($order->created_at)
                    : true;
            })
            ->map(function (Transaksi $order) {
                $status = strtoupper((string) $order->status);

                return [
                    'type' => 'order',
                    'title' => 'Status Pesanan #' . $order->id,
                    'message' => 'Pesanan Anda sekarang ' . $this->orderStatusLabel($status) . '.',
                    'reference_id' => (int) $order->id,
                    'timestamp' => optional($order->updated_at)->timestamp ?? 0,
                ];
            });
    }

    private function chatEvents(string $userName, Carbon $lastCheckedAt)
    {
        if ($userName === '') {
            return collect();
        }

        return Message::query()
            ->where('is_admin', true)
            ->where('created_at', '>', $lastCheckedAt)
            ->whereHas('transaksi', function ($query) use ($userName) {
                $query->where('nama_pemesan', $userName);
            })
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'transaksi_id', 'message', 'created_at'])
            ->map(function (Message $message) {
                $orderId = (int) $message->transaksi_id;
                $preview = trim((string) preg_replace('/\s+/', ' ', (string) $message->message));
                if ($preview === '') {
                    $preview = 'Anda menerima pesan baru dari admin.';
                }
                if (mb_strlen($preview) > 120) {
                    $preview = mb_substr($preview, 0, 117) . '...';
                }

                return [
                    'type' => 'chat',
                    'title' => 'Pesan Baru dari Admin',
                    'message' => 'Pesanan #' . $orderId . ': ' . $preview,
                    'reference_id' => $orderId,
                    'timestamp' => optional($message->created_at)->timestamp ?? 0,
                ];
            });
    }

    private function refundEvents(int $userId, Carbon $lastCheckedAt)
    {
        if ($userId <= 0) {
            return collect();
        }

        return Refund::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>', $lastCheckedAt)
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get(['id', 'transaksi_id', 'status', 'admin_note', 'updated_at'])
            ->map(function (Refund $refund) {
                $status = strtolower((string) $refund->status);
                $orderId = (int) $refund->transaksi_id;
                $isApproved = $status === 'approved';
                $message = $isApproved
                    ? 'Pengajuan refund untuk pesanan #' . $orderId . ' telah disetujui.'
                    : 'Pengajuan refund untuk pesanan #' . $orderId . ' ditolak.';

                $adminNote = trim((string) preg_replace('/\s+/', ' ', (string) ($refund->admin_note ?? '')));
                if ($adminNote !== '') {
                    if (mb_strlen($adminNote) > 80) {
                        $adminNote = mb_substr($adminNote, 0, 77) . '...';
                    }
                    $message .= ' Catatan: ' . $adminNote;
                }

                return [
                    'type' => 'refund',
                    'title' => $isApproved ? 'Refund Disetujui' : 'Refund Ditolak',
                    'message' => $message,
                    'reference_id' => $orderId,
                    'timestamp' => optional($refund->updated_at)->timestamp ?? 0,
                ];
            });
    }

    private function orderStatusLabel(string $status): string
    {
        return match ($status) {
            'PENDING' => 'menunggu konfirmasi',
            'DIKEMAS' => 'sedang dikemas',
            'TRANSIT' => 'sedang diantar',
            'TIBA' => 'siap diambil/tiba',
            'SELESAI' => 'selesai',
            'BATAL' => 'dibatalkan',
            default => strtolower($status),
        };
    }
}
