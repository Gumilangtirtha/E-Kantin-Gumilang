<?php

namespace App\Http\Controllers;

use App\Services\StorageCleanupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 12 — halaman Maintenance / Cleanup (khusus Super Admin).
 *
 * Menampilkan pemakaian storage gambar dan menyediakan tombol pembersihan
 * berkas yatim (orphan) di `storage/app/public/feedbacks` & `refunds`.
 */
class MaintenanceController extends Controller
{
    public function __construct(private readonly StorageCleanupService $cleanup)
    {
    }

    public function index()
    {
        $disk = Storage::disk('public');

        // Pratinjau (dry-run) supaya halaman bisa menampilkan jumlah orphan.
        $preview = $this->cleanup->cleanup(true);

        $folders = [];

        foreach ($this->cleanup->targets() as $folder => $meta) {
            $files = $disk->files($folder);
            $bytes = 0;

            foreach ($files as $file) {
                try {
                    $bytes += (int) $disk->size($file);
                } catch (\Throwable $e) {
                    // abaikan berkas yang tidak terbaca
                }
            }

            $folders[] = [
                'name' => $folder,
                'files' => count($files),
                'bytes' => $bytes,
                'human' => $this->cleanup->humanSize($bytes),
                'orphans' => (int) ($preview['folders'][$folder]['deleted'] ?? 0),
                'orphan_bytes' => (int) ($preview['folders'][$folder]['bytes'] ?? 0),
                'orphan_human' => $this->cleanup->humanSize((int) ($preview['folders'][$folder]['bytes'] ?? 0)),
            ];
        }

        return view('maintenance.index', [
            'folders' => $folders,
            'totalFiles' => (int) $preview['files'],
            'totalBytes' => (int) $preview['bytes'],
            'totalHuman' => $this->cleanup->humanSize((int) $preview['bytes']),
            'details' => array_slice($preview['details'], 0, 30),
        ]);
    }

    public function run(Request $request)
    {
        $dryRun = $request->boolean('dry_run');
        $result = $this->cleanup->cleanup($dryRun);

        return redirect()
            ->route('admin.maintenance.index')
            ->with('cleanup_result', [
                'dry_run' => $dryRun,
                'files' => $result['files'],
                'human' => $this->cleanup->humanSize($result['bytes']),
            ]);
    }
}
