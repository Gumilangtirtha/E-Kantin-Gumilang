<?php

namespace App\Console\Commands;

use App\Models\Strike;
use App\Models\Transaksi;
use App\Services\OrderEscrowService;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fase 5.1 — pembatalan otomatis pesanan yang tidak direspons kantin.
 *
 * Aturan:
 *   • Kandidat: pesanan berstatus PENDING yang umurnya melewati
 *     `kantins.sla_accept_minutes` (fallback: config default).
 *   • Aksi 1: status → CANCELLED.
 *   • Aksi 2: escrow dikembalikan ke siswa (WAJIB bila sudah dibayar).
 *   • Aksi 3: kantin menerima 1 strike.
 *
 * Aman dijalankan setiap menit: status diperiksa ulang dengan lockForUpdate
 * sehingga pesanan yang baru saja diterima kantin tidak ikut dibatalkan.
 *
 *   php artisan orders:auto-cancel --dry-run
 *   php artisan orders:auto-cancel
 */
class AutoCancelStaleOrders extends Command
{
    protected $signature = 'orders:auto-cancel
                            {--dry-run : Hanya tampilkan pesanan yang akan dibatalkan}
                            {--limit=500 : Maksimum pesanan yang diperiksa per eksekusi}';

    protected $description = 'Batalkan pesanan PENDING yang melewati SLA konfirmasi kantin, refund escrow, dan beri strike';

    public function handle(OrderEscrowService $escrow): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(1, (int) $this->option('limit'));
        $defaultSla = max(1, (int) config('finance.default_sla_accept_minutes', 2));

        $orders = Transaksi::query()
            ->whereRaw('UPPER(status) = ?', ['PENDING'])
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($orders->isEmpty()) {
            $this->info('Tidak ada pesanan PENDING.');

            return self::SUCCESS;
        }

        $cancelled = 0;
        $skipped = 0;
        $failed = 0;
        $notifiedKantin = [];

        foreach ($orders as $order) {
            $kantin = $escrow->kantinFor($order);
            $sla = max(1, (int) ($kantin?->sla_accept_minutes ?? $defaultSla));

            $createdAt = $order->created_at;
            $deadline = $createdAt?->copy()->addMinutes($sla);

            // Belum lewat SLA → biarkan.
            if ($deadline === null || now()->lt($deadline)) {
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    '  [dry-run] pesanan #%d (kantin %s, SLA %d menit) akan dibatalkan',
                    $order->id,
                    $kantin?->nama ?? '-',
                    $sla
                ));
                $cancelled++;

                continue;
            }

            try {
                $didCancel = DB::transaction(function () use ($order, $escrow, $sla) {
                    /** @var Transaksi|null $fresh */
                    $fresh = Transaksi::whereKey($order->id)->lockForUpdate()->first();

                    // Sudah diproses pihak lain (mis. kantin menerima pesanan).
                    if (! $fresh || strtoupper((string) $fresh->status) !== 'PENDING') {
                        return false;
                    }

                    // WAJIB: kembalikan dana siswa bila escrow masih ditahan.
                    $refunded = $escrow->refundIfNeeded($fresh);

                    // Fase 5.4 — stok yang sudah dipotong saat checkout dikembalikan.
                    $restored = app(StockService::class)->restoreForOrder($fresh);

                    $fresh->update([
                        'status' => 'CANCELLED',
                        'balasan_admin' => sprintf(
                            'Dibatalkan otomatis: kantin tidak merespons dalam %d menit.%s%s',
                            $sla,
                            $refunded ? ' Dana telah dikembalikan ke saldo siswa.' : '',
                            $restored > 0 ? ' Stok menu dikembalikan.' : ''
                        ),
                    ]);

                    $kantin = $escrow->kantinFor($fresh);

                    if ($kantin?->user_id) {
                        Strike::give(
                            (int) $kantin->user_id,
                            Strike::ROLE_KANTIN,
                            sprintf('Tidak merespons pesanan #%d dalam %d menit', $fresh->id, $sla)
                        );
                    }

                    return true;
                });

                if ($didCancel) {
                    $cancelled++;
                    $kantinId = $kantin?->user_id;

                    if ($kantinId) {
                        $notifiedKantin[$kantinId] = Strike::activeCount((int) $kantinId);
                    }

                    $this->line(sprintf('  pesanan #%d dibatalkan (SLA %d menit)', $order->id, $sla));
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $failed++;
                $this->error(sprintf('  ✘ pesanan #%d gagal: %s', $order->id, $e->getMessage()));
            }
        }

        $this->newLine();
        $this->line(sprintf(
            '%s: %d dibatalkan, %d dilewati, %d gagal.',
            $dryRun ? 'RENCANA' : 'HASIL',
            $cancelled,
            $skipped,
            $failed
        ));

        foreach ($notifiedKantin as $userId => $strikes) {
            $this->line(sprintf('  kantin user #%d → %d strike aktif', $userId, $strikes));
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
