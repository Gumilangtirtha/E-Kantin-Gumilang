<?php

namespace App\Console\Commands;

use App\Models\LedgerEntry;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Console\Command;

/**
 * Fase 4.4 — pensiunkan kolom legacy `wallets.balance`.
 *
 * Kolom `balance` dulu ditulis langsung oleh WalletController tanpa jurnal.
 * Command ini memindahkan sisa dananya ke `available_balance` (yang tercatat
 * di jurnal) sebesar SELISIHNYA saja, sehingga aman dijalankan berulang kali:
 *
 *   delta = balance - available_balance
 *   • delta <= 0 → sudah termigrasi, cukup samakan cermin.
 *   • delta  > 0 → pindahkan delta dengan jurnal penyesuaian.
 *
 * Setelah migrasi, `balance` hanya menjadi cermin dari `available_balance`
 * (lihat Wallet::syncLegacyBalance()) — tidak lagi menjadi sumber kebenaran.
 *
 * Pemakaian:
 *   php artisan finance:migrate-balance --dry-run
 *   php artisan finance:migrate-balance
 */
class MigrateLegacyBalance extends Command
{
    protected $signature = 'finance:migrate-balance
                            {--dry-run : Tampilkan rencana migrasi tanpa mengubah data}';

    protected $description = 'Pindahkan saldo legacy (wallets.balance) ke available_balance dengan jurnal penyesuaian';

    public function handle(WalletService $wallets): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = Wallet::query()
            ->where('balance', '>', 0)
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            $this->info('Tidak ada dompet dengan saldo legacy > 0. Tidak ada yang perlu dimigrasikan.');

            return self::SUCCESS;
        }

        $this->line(sprintf('Memeriksa %d dompet dengan kolom balance > 0…', $candidates->count()));

        $migrated = 0;
        $skipped = 0;
        $failed = 0;
        $totalMoved = 0.0;

        foreach ($candidates as $wallet) {
            $legacy = round((float) $wallet->balance, 2);
            $available = round((float) $wallet->available_balance, 2);
            $delta = round($legacy - $available, 2);

            // Dana sudah pernah dipindahkan (atau available justru lebih besar):
            // cukup rapikan cerminnya, jangan tambah uang lagi.
            if ($delta <= 0) {
                if (! $dryRun && abs($legacy - $available) > 0.001) {
                    $wallet->syncLegacyBalance()->save();
                }

                $skipped++;

                continue;
            }

            $this->line(sprintf(
                '  wallet #%d (user %d): %s → %s (+%s)',
                $wallet->id,
                $wallet->user_id,
                number_format($available, 2, '.', ''),
                number_format($available + $delta, 2, '.', ''),
                number_format($delta, 2, '.', '')
            ));

            if ($dryRun) {
                $migrated++;
                $totalMoved += $delta;

                continue;
            }

            try {
                $wallets->adjust(
                    (int) $wallet->user_id,
                    $delta,
                    'Penyesuaian: migrasi saldo lama ke available_balance'
                );

                $migrated++;
                $totalMoved += $delta;
            } catch (\Throwable $e) {
                $failed++;
                $this->error(sprintf('  ✘ wallet #%d gagal: %s', $wallet->id, $e->getMessage()));
            }
        }

        $this->newLine();
        $this->line(sprintf(
            '%s: %d dompet diproses, %d dilewati (sudah termigrasi), %d gagal.',
            $dryRun ? 'RENCANA' : 'HASIL',
            $migrated,
            $skipped,
            $failed
        ));
        $this->line('Total dana dipindahkan: Rp' . number_format($totalMoved, 2, ',', '.'));

        if (! $dryRun) {
            $this->verifyLedgerBalance();
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Pastikan jurnal keseluruhan tetap seimbang setelah penyesuaian. */
    private function verifyLedgerBalance(): void
    {
        $debit = (float) LedgerEntry::where('type', LedgerEntry::TYPE_DEBIT)->sum('amount');
        $credit = (float) LedgerEntry::where('type', LedgerEntry::TYPE_CREDIT)->sum('amount');
        $diff = round($debit - $credit, 2);

        if (abs($diff) < 0.005) {
            $this->info(sprintf(
                'Jurnal seimbang: debit %s = kredit %s',
                number_format($debit, 2, '.', ''),
                number_format($credit, 2, '.', '')
            ));

            return;
        }

        $this->warn(sprintf(
            'PERHATIAN: jurnal tidak seimbang (selisih %s). Periksa entri lama.',
            number_format($diff, 2, '.', '')
        ));
    }
}
