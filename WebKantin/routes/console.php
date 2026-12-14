<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Penjadwalan (Fase 5.1)
|--------------------------------------------------------------------------
| Setiap menit, pesanan PENDING yang melewati SLA konfirmasi kantin dibatalkan,
| escrow-nya dikembalikan ke siswa, dan kantin menerima strike.
|
| Butuh cron di server:
|   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('orders:auto-cancel')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
