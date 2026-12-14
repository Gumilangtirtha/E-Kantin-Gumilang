<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 8 — Verifikasi Wajah (Liveness Detection).
 *
 * Aplikasi Android menjalankan deteksi wajah di perangkat (CameraX + ML Kit):
 * hadap depan → kiri → kanan, lalu mengambil satu frame. Frame itulah yang
 * diunggah ke endpoint ini sebagai bukti bahwa akun dipakai manusia.
 *
 * Endpoint: POST /api/verify-face  (auth:sanctum)
 *   body (multipart): photo=@file.jpg
 *   response: { success, message, data: { is_verified_human, verified_at, photo_url } }
 */
class FaceVerificationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $maxKb = (int) config('features.face_photo_max_kb', 3072);

        $validated = $request->validate([
            'photo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.$maxKb,
                'dimensions:min_width=160,min_height=160,max_width=4000,max_height=4000',
            ],
        ], [
            'photo.required' => 'Foto verifikasi wajah wajib dikirim.',
            'photo.image' => 'Berkas verifikasi harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.mimetypes' => 'Isi berkas tidak cocok dengan format gambar yang diizinkan.',
            'photo.max' => 'Ukuran foto verifikasi maksimal '.$maxKb.' KB.',
            'photo.dimensions' => 'Ukuran foto verifikasi tidak wajar (minimal 160x160, maksimal 4000x4000).',
        ]);

        $user = $request->user();

        try {
            // Nama berkas diacak Laravel (hash) + ekstensi mengikuti MIME.
            $path = $request->file('photo')->store('verifications', 'public');
        } catch (\Throwable $e) {
            Log::error('FaceVerification: gagal menyimpan foto', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan foto verifikasi. Coba lagi.',
            ], 422);
        }

        if (! $path) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan foto verifikasi. Coba lagi.',
            ], 422);
        }

        // Foto lama dibuang supaya tidak menumpuk.
        $oldPath = $user->verificationPhotoPath();

        $user->forceFill([
            'verification_photo' => $path,
            'is_verified_human' => true,
            'verified_at' => now(),
        ])->save();

        if ($oldPath && $oldPath !== $path) {
            try {
                Storage::disk('public')->delete($oldPath);
            } catch (\Throwable $e) {
                Log::warning('FaceVerification: gagal menghapus foto lama', ['error' => $e->getMessage()]);
            }
        }

        Log::info('FaceVerification: pengguna terverifikasi', ['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi wajah berhasil. Akun Anda sudah terverifikasi.',
            'data' => [
                'is_verified_human' => true,
                'verified_at' => $user->verified_at?->toIso8601String(),
                'photo_url' => $user->verificationPhotoUrl(),
            ],
        ], 201);
    }

    /** Status verifikasi pemanggil (dipakai layar Profil Android). */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'is_verified_human' => (bool) $user->is_verified_human,
                'verified_at' => $user->verified_at?->toIso8601String(),
                'photo_url' => $user->verificationPhotoUrl(),
            ],
        ]);
    }
}
