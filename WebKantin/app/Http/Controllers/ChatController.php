<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(int $id): JsonResponse
    {
        $transaksi = Transaksi::findOrFail($id);
        $messages = Message::where('transaksi_id', $transaksi->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn (Message $msg) => [
                'id' => $msg->id,
                'transaksi_id' => $msg->transaksi_id,
                'sender_id' => $msg->sender_id,
                'is_admin' => (bool) $msg->is_admin,
                'message' => $msg->message,
                'created_at' => $msg->created_at?->toISOString(),
            ]);

        return response()->json(['success' => true, 'data' => $messages->values()]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $transaksi = Transaksi::findOrFail($id);
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $status = strtoupper((string) $transaksi->status);
        if (!in_array($status, ['PENDING', 'DIKEMAS'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Chat tidak aktif untuk status ini.',
            ], 403);
        }

        $msg = Message::create([
            'transaksi_id' => $transaksi->id,
            'sender_id' => auth()->id(),
            'is_admin' => true,
            'message' => trim($validated['message']),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $msg->id,
                'transaksi_id' => $msg->transaksi_id,
                'sender_id' => $msg->sender_id,
                'is_admin' => (bool) $msg->is_admin,
                'message' => $msg->message,
                'created_at' => $msg->created_at?->toISOString(),
            ],
        ], 201);
    }
}
