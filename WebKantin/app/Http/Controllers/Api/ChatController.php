<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Transaksi;
use App\Services\OrderEscrowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);
        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        // Audit: chat pesanan hanya untuk siswa pemilik, kantin terkait, admin.
        if ($denied = $this->authorizeParticipant($request, $transaksi)) {
            return $denied;
        }

        $messages = Message::where('transaksi_id', $transaksi->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn (Message $msg) => $this->formatMessage($msg));

        return response()->json(['success' => true, 'data' => $messages->values()]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::find($id);
        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ($denied = $this->authorizeParticipant($request, $transaksi)) {
            return $denied;
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $status = strtoupper((string) $transaksi->status);
        if (!in_array($status, ['PENDING', 'DIKEMAS'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Chat hanya tersedia saat pesanan menunggu konfirmasi atau diproses.',
            ], 403);
        }

        $msg = Message::create([
            'transaksi_id' => $transaksi->id,
            'sender_id' => $request->user()?->id,
            'is_admin' => false,
            'message' => trim($validated['message']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim.',
            'data' => $this->formatMessage($msg),
        ], 201);
    }

    /**
     * Audit (Fase 8) — pesan pesanan hanya boleh dibaca/ditulis oleh siswa
     * pemilik, pemilik kantin terkait, atau admin platform.
     */
    private function authorizeParticipant(Request $request, Transaksi $transaksi): ?JsonResponse
    {
        $actor = $request->user();

        if (! $actor) {
            return response()->json([
                'success' => false,
                'message' => 'Autentikasi diperlukan.',
            ], 401);
        }

        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        if ($adminEmail !== '' && strtolower(trim((string) $actor->email)) === $adminEmail) {
            return null;
        }

        if ($transaksi->user_id && (int) $transaksi->user_id === (int) $actor->id) {
            return null;
        }

        $kantin = app(OrderEscrowService::class)->kantinFor($transaksi);

        if ($kantin && $kantin->user_id && (int) $kantin->user_id === (int) $actor->id) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak berhak mengakses chat pesanan ini.',
        ], 403);
    }

    private function formatMessage(Message $msg): array
    {
        return [
            'id' => $msg->id,
            'transaksi_id' => $msg->transaksi_id,
            'sender_id' => $msg->sender_id,
            'is_admin' => (bool) $msg->is_admin,
            'message' => $msg->message,
            'created_at' => $msg->created_at?->toISOString(),
        ];
    }
}
