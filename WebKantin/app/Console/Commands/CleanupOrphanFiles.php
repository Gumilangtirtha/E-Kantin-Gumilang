<?php

namespace App\Console\Commands;

use App\Services\StorageCleanupService;
use Illuminate\Console\Command;

/**
 * Fase 12 — hapus berkas gambar yang tidak lagi dirujuk database.
 *
 * Pemakaian:
 *   php artisan storage:cleanup-orphans --dry-run
 *   php artisan storage:cleanup-orphans
 */
class CleanupOrphanFiles extends Command
{
    protected $signature = 'storage:cleanup-orphans
                            {--dry-run : Hanya tampilkan berkas yang akan dihapus}';

    protected $description = 'Hapus gambar yatim (tidak punya relasi data) di storage/app/public/{feedbacks,refunds}';

    public function handle(StorageCleanupService $cleanup): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? 'Mode DRY-RUN (tidak ada yang dihapus).' : 'Membersihkan berkas yatim…');

        $result = $cleanup->cleanup($dryRun);

        foreach ($result['folders'] as $folder => $stat) {
            $this->line(sprintf(
                '  %-12s : %d berkas (%s)',
                $folder.'/',
                $stat['deleted'],
                $cleanup->humanSize($stat['bytes'])
            ));
        }

        if (! empty($result['details'])) {
            $this->newLine();
            foreach (array_slice($result['details'], 0, 50) as $line) {
                $this->line('  - '.$line);
            }

            if (count($result['details']) > 50) {
                $this->line('  … dan '.(count($result['details']) - 50).' berkas lain');
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s %d berkas gambar, menghemat %s storage.',
            $dryRun ? 'Akan menghapus' : 'Berhasil menghapus',
            $result['files'],
            $cleanup->humanSize($result['bytes'])
        ));

        return self::SUCCESS;
    }
}
