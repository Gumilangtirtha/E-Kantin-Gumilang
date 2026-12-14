<?php

namespace App\Console\Commands;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BackfillTransaksiUserId extends Command
{
    protected $signature = 'transaksi:backfill-user-id {--dry-run}';
    protected $description = 'Backfill transaksis.user_id from nama_pemesan (only if unique match)';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $transaksis = Transaksi::whereNull('user_id')->get();
        $this->info("Found {$transaksis->count()} transaksis without user_id");

        $matched = 0;
        $skippedAmbiguous = 0;
        $skippedNoMatch = 0;

        foreach ($transaksis as $trx) {
            $name = $trx->nama_pemesan ?? $trx->nama_siswa ?? null;
            if (!$name) {
                $skippedNoMatch++;
                continue;
            }
            $users = User::where('name', $name)->get();
            if ($users->count() === 1) {
                if (!$dryRun) {
                    $trx->update(['user_id' => $users->first()->id]);
                }
                $matched++;
            } elseif ($users->count() > 1) {
                Log::warning("Transaksi {$trx->id} nama '{$name}' ambigu ({$users->count()} users)");
                $skippedAmbiguous++;
            } else {
                $skippedNoMatch++;
            }
        }

        $this->info("Matched: {$matched}, Ambiguous: {$skippedAmbiguous}, No match: {$skippedNoMatch}");
        $this->info($dryRun ? 'DRY RUN — no changes made' : 'Backfill complete');
        return self::SUCCESS;
    }
}