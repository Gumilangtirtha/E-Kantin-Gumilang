<?php

namespace App\Console\Commands;

use App\Services\E2ee\E2eeKeyService;
use Illuminate\Console\Command;

/**
 * Generate "Server KeyPair" untuk E2EE lalu simpan ke .env.
 *
 * Pemakaian:
 *   php artisan e2ee:generate-server-key            # buat bila belum ada
 *   php artisan e2ee:generate-server-key --force    # rotasi kunci (key lama hangus)
 *   php artisan e2ee:generate-server-key --show     # tampilkan kunci di terminal
 *
 * Kunci disimpan sebagai Base64 satu baris sehingga aman di .env.
 */
class GenerateServerKeyPair extends Command
{
    protected $signature = 'e2ee:generate-server-key
                            {--bits=2048 : Panjang kunci RSA (minimal 1024)}
                            {--force : Timpa kunci yang sudah ada di .env}
                            {--show : Tampilkan kunci (hati-hati: rahasia)}';

    protected $description = 'Generate pasangan kunci RSA server untuk E2EE dan simpan ke .env';

    public function handle(E2eeKeyService $keys): int
    {
        $envPath = base_path('.env');

        if (! is_file($envPath)) {
            $this->error('File .env tidak ditemukan di ' . $envPath);

            return self::FAILURE;
        }

        $existing = $keys->serverPublicKeyBase64();

        if ($existing !== null && ! $this->option('force')) {
            $this->warn('Kunci server sudah ada di .env (' . $keys->fingerprint($existing) . ').');
            $this->line('Pakai --force kalau memang ingin membuat kunci baru (kunci lama tidak bisa dipakai lagi).');

            return self::SUCCESS;
        }

        $bits = max(1024, (int) $this->option('bits'));

        $this->line('Membuat pasangan kunci RSA ' . $bits . ' bit...');
        $pair = $keys->generateServerKeyPair($bits);

        $env = (string) file_get_contents($envPath);
        $env = $this->putEnv($env, 'E2EE_ALGORITHM', $pair['algorithm']);
        $env = $this->putEnv($env, 'E2EE_SERVER_PRIVATE_KEY', $pair['private_key']);
        $env = $this->putEnv($env, 'E2EE_SERVER_PUBLIC_KEY', $pair['public_key']);

        file_put_contents($envPath, $env);

        // Config di-cache mungkin menyimpan nilai lama, jadi bersihkan agar langsung terpakai.
        $this->callSilently('config:clear');

        $this->info('✔ Server keypair tersimpan di .env');
        $this->line('  Algoritma   : ' . $pair['algorithm']);
        $this->line('  Fingerprint : ' . $keys->fingerprint($pair['public_key']));

        if ($this->option('show')) {
            $this->line('');
            $this->line('E2EE_SERVER_PRIVATE_KEY=' . $pair['private_key']);
            $this->line('E2EE_SERVER_PUBLIC_KEY=' . $pair['public_key']);
        }

        return self::SUCCESS;
    }

    private function putEnv(string $env, string $key, string $value): string
    {
        $line = $key . '=' . $value;
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $env) === 1) {
            return (string) preg_replace($pattern, $line, $env, 1);
        }

        return rtrim($env, "\r\n") . PHP_EOL . $line . PHP_EOL;
    }
}
