<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        /*
         * Lapis 1 (SEBELUM framework boot): bila config ter-cache, phpunit.xml
         * tidak berpengaruh sehingga test berjalan di DATABASE DEV dan
         * RefreshDatabase akan menjalankan migrate:fresh di sana.
         * Pemeriksaan ini harus jalan sebelum parent::setUp().
         */
        if (is_file(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new RuntimeException(
                'Test dibatalkan: bootstrap/cache/config.php ada (konfigurasi ter-cache). '
                .'Jalankan `php artisan config:clear` lalu ulangi `php artisan test`. '
                .'Tanpa ini RefreshDatabase bisa menghapus database dev.'
            );
        }

        parent::setUp();

        // Lapis 2: pastikan memang berjalan di sqlite in-memory.
        $environment = app()->environment();
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        $isSafe = $environment === 'testing'
            && $connection === 'sqlite'
            && ($database === ':memory:' || str_contains($database, 'testing'));

        if (! $isSafe) {
            throw new RuntimeException(
                'Test dibatalkan untuk melindungi database: environment="'.$environment
                .'", connection="'.$connection.'", database="'.$database.'". '
                .'Jalankan `php artisan config:clear` lalu ulangi `php artisan test`.'
            );
        }
    }
}
