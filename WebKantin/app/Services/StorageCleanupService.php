<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 12 — Pembersihan berkas yatim (orphan files).
 *
 * Latar belakang: foto ulasan, bukti refund, dan (jika ada) sisa unggahan lain
 * tersimpan di `storage/app/public/<folder>`. Saat record dihapus, berkas bisa
 * tertinggal karena kegagalan I/O, penghapusan manual di DB, atau bug lama.
 * Layanan ini membandingkan isi folder dengan kolom referensi di database
 * lalu menghapus berkas yang tidak dirujuk siapa pun.
 *
 * ATURAN KEAMANAN:
 *   • Hanya folder yang sudah didaftarkan pada [targets()] yang disentuh.
 *   • Hanya berekstensi gambar yang boleh dihapus.
 *   • Mode `dryRun` melaporkan tanpa menghapus apa pun.
 *   • Tidak pernah menyentuh tabel transaksi/ledger — hanya berkas gambar.
 */
class StorageCleanupService
{
    /** Folder yang aman dibersihkan → (tabel, kolom referensi). */
    public function targets(): array
    {
        return [
            'feedbacks' => ['table' => 'feedbacks', 'column' => 'feedback_image'],
            'refunds' => ['table' => 'refunds', 'column' => 'proof_image'],
        ];
    }

    /**
     * @return array{
     *   files: int, bytes: int, folders: array<string, array{years:int, deleted:int, bytes:int}>,
     *   dry_run: bool, details: array<int, string>
     * }
     */
    public function cleanup(bool $dryRun = false): array
    {
        $disk = Storage::disk('public');
        $totalFiles = 0;
        $totalBytes = 0;
        $folders = [];
        $details = [];

        foreach ($this->targets() as $folder => $meta) {
            $referenced = $this->referencedPaths($meta['table'], $meta['column']);
            $deletedHere = 0;
            $bytesHere = 0;

            foreach ($disk->files($folder) as $file) {
                if (! $this->isImage($file)) {
                    continue;
                }

                if ($referenced->has($this->normalize($file))) {
                    continue;
                }

                try {
                    $size = (int) $disk->size($file);
                } catch (\Throwable $e) {
                    $size = 0;
                }

                if ($dryRun) {
                    $deletedHere++;
                    $bytesHere += $size;
                    $details[] = '[dry-run] '.$file.' ('.$this->humanSize($size).')';
                    continue;
                }

                try {
                    $disk->delete($file);
                    $deletedHere++;
                    $bytesHere += $size;
                    $details[] = $file.' ('.$this->humanSize($size).')';
                } catch (\Throwable $e) {
                    Log::warning('StorageCleanup: gagal menghapus berkas', [
                        'file' => $file,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $folders[$folder] = ['deleted' => $deletedHere, 'bytes' => $bytesHere];
            $totalFiles += $deletedHere;
            $totalBytes += $bytesHere;
        }

        Log::info('StorageCleanup dijalankan', [
            'files' => $totalFiles,
            'bytes' => $totalBytes,
            'dry_run' => $dryRun,
        ]);

        return [
            'files' => $totalFiles,
            'bytes' => $totalBytes,
            'folders' => $folders,
            'dry_run' => $dryRun,
            'details' => $details,
        ];
    }

    /** Semua path yang masih dirujuk database (dinormalisasi). */
    private function referencedPaths(string $table, string $column): \Illuminate\Support\Collection
    {
        try {
            return DB::table($table)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->pluck($column)
                ->map(fn ($value) => $this->normalize((string) $value))
                ->filter()
                ->flip();
        } catch (\Throwable $e) {
            // Tabel/kolom belum ada: anggap tidak ada referensi, TAPI jangan
            // menghapus apa pun supaya aman.
            Log::warning('StorageCleanup: referensi tidak terbaca', [
                'table' => $table,
                'column' => $column,
                'error' => $e->getMessage(),
            ]);

            return collect(['__tidak_ada_referensi__' => 0]);
        }
    }

    /** `feedbacks/a.png`, `/storage/feedbacks/a.png`, dan URL absolut → `feedbacks/a.png`. */
    private function normalize(string $value): string
    {
        $value = str_replace('\\', '/', trim($value));

        if (preg_match('#^https?://#i', $value) === 1) {
            $value = parse_url($value, PHP_URL_PATH) ?: '';
        }

        $value = preg_replace('#^/storage/#', '', $value) ?? $value;
        $value = preg_replace('#^public/#', '', $value) ?? $value;

        return ltrim($value, '/');
    }

    private function isImage(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
