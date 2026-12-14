<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class FeedbackController extends Controller
{
    /**
     * POST /api/feedback
     * Upsert feedback untuk pesanan SELESAI.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaksi_id' => ['required', 'integer', 'exists:transaksis,id'],
            'message' => ['required', 'string', 'max:1000'],
            'rating' => ['required', 'integer', 'between:1,5'],
            /*
             * Fase 11 — satu foto opsional. Batas 2 MB di server adalah jaring
             * pengaman terakhir; Android sudah mengompres ke <= 500 KB lebih dulu
             * (ImageCompressor) supaya storage tidak membengkak.
             */
            'feedback_image' => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'feedback_image.image' => 'File harus berupa gambar.',
            'feedback_image.mimes' => 'Format foto harus JPG, JPEG, atau PNG.',
            'feedback_image.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
        $transaksi = Transaksi::with('feedback')->findOrFail($validated['transaksi_id']);

        // Audit Fase 8 — ulasan hanya boleh untuk pesanan milik sendiri.
        $actor = $request->user();
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));
        $isAdmin = $actor && $adminEmail !== ''
            && strtolower(trim((string) $actor->email)) === $adminEmail;

        if (! $isAdmin && (int) $transaksi->user_id !== (int) ($actor?->id ?? 0)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat memberi ulasan untuk pesanan Anda sendiri.',
            ], 403);
        }

        if (strtoupper((string) $transaksi->status) !== 'SELESAI') {
            return response()->json([
                'success' => false,
                'message' => 'Feedback hanya bisa diberikan untuk pesanan yang sudah SELESAI.',
            ], 403);
        }

        $details = $transaksi->detail_pesanan ?? [];
        $menuId = $details[0]['menu_id'] ?? null;
        $kantinId = $menuId ? Menu::whereKey($menuId)->value('kantin_id') : null;

        if (!$kantinId) {
            return response()->json([
                'success' => false,
                'message' => 'Kantin untuk pesanan ini tidak dapat ditemukan.',
            ], 422);
        }

        $existing = $transaksi->feedback;
        $payload = [
            'transaksi_id' => $transaksi->id,
            'kantin_id' => $kantinId,
            'user_name' => $transaksi->nama_pemesan ?: $transaksi->nama_siswa,
            'message' => $validated['message'],
            'rating' => $validated['rating'],
        ];

        // Fase 11 — simpan foto (opsional) ke storage/app/public/feedbacks.
        if ($request->hasFile('feedback_image')) {
            try {
                $path = $request->file('feedback_image')->store('feedbacks', 'public');
            } catch (\Throwable $e) {
                Log::error('Feedback: gagal menyimpan foto', ['error' => $e->getMessage()]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan foto ulasan. Coba lagi.',
                ], 422);
            }

            if ($path) {
                $payload['feedback_image'] = $path;
            }
        }

        if ($existing) {
            $oldImage = $existing->feedbackImagePath();

            $existing->fill($payload)->save();
            $feedback = $existing->fresh();
            $message = 'Ulasan berhasil diperbarui.';
            $statusCode = 200;

            // Foto lama dibuang supaya storage tidak menumpuk.
            if (isset($payload['feedback_image']) && $oldImage && $oldImage !== $payload['feedback_image']) {
                try {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldImage);
                } catch (\Throwable $e) {
                    Log::warning('Feedback: gagal menghapus foto lama', ['error' => $e->getMessage()]);
                }
            }
        } else {
            $feedback = Feedback::create($payload + ['is_approved' => false]);
            $message = 'Terima kasih! Feedback Anda sudah dikirim.';
            $statusCode = 201;
        }

        $this->recalculateKantinRating((int) $kantinId);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => array_merge($feedback->toArray(), [
                // URL relatif (host-agnostik) untuk ditampilkan di Android/web.
                'feedback_image_url' => $feedback->feedbackImageUrl(),
            ]),
        ], $statusCode);
    }

    /**
     * GET /api/feedback/kantin/{id}
     * Android lihat feedback yang sudah di-approve untuk kantin tertentu.
     */
    public function getByKantin(int $kantinId): JsonResponse
    {
        $kantin = Kantin::find($kantinId);

        if (!$kantin) {
            return response()->json([
                'success' => false,
                'message' => 'Kantin tidak ditemukan.',
            ], 404);
        }

        $feedbacks = Feedback::where('kantin_id', $kantinId)
            ->where('is_approved', true)
            ->select(['id', 'transaksi_id', 'user_name', 'rating', 'message', 'created_at'])
            ->latest()
            ->get();

        $avgRating = $feedbacks->avg('rating') ?? 0;

        return response()->json([
            'success' => true,
            'data'    => [
                'kantin'        => $kantin->nama,
                'average_rating'=> round($avgRating, 1),
                'total'         => $feedbacks->count(),
                'feedbacks'     => $feedbacks,
            ],
        ]);
    }

    /**
     * GET /api/feedback/check/{transaksi_id}
     * Android cek apakah sudah pernah kirim feedback untuk pesanan ini.
     */
    public function check(int $transaksiId, Request $request): JsonResponse
    {
        // Audit Fase 8 — isi ulasan tidak boleh dibaca publik / lintas-user.
        $transaksi = Transaksi::find($transaksiId);

        if (! $transaksi) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $actor = $request->user();
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));
        $isAdmin = $actor && $adminEmail !== ''
            && strtolower(trim((string) $actor->email)) === $adminEmail;

        if (! $isAdmin && (int) $transaksi->user_id !== (int) ($actor?->id ?? 0)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat melihat ulasan pesanan Anda sendiri.',
            ], 403);
        }

        $feedback = Feedback::where('transaksi_id', $transaksiId)->first();

        return response()->json([
            'success'    => true,
            'has_feedback' => $feedback !== null,
            'feedback'   => $feedback ? [
                'id' => $feedback->id,
                'transaksi_id' => $feedback->transaksi_id,
                'rating' => $feedback->rating,
                'message' => $feedback->message,
                'komentar' => $feedback->message,
            ] : null,
        ]);
    }

    private function recalculateKantinRating(int $kantinId): void
    {
        $avg = Feedback::where('kantin_id', $kantinId)->avg('rating');
        Kantin::whereKey($kantinId)->update(['rating' => round((float) ($avg ?? 0), 2)]);
    }
}