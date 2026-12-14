<?php

namespace App\Console\Commands;

use App\Models\Kantin;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fase 5.4 — hubungkan setiap kantin ke akun User pengelolanya.
 *
 * Kantin yang `user_id`-nya masih NULL belum bisa membuka papan pesanan
 * (`/kantin/orders`) dan tidak bisa menerima strike/settlement karena tidak
 * ada pemilik. Command ini membuatkan akun login untuk kantin tersebut:
 *
 *   php artisan kantin:link-users --dry-run
 *   php artisan kantin:link-users
 *   php artisan kantin:link-users --password=Rahasia123
 *
 * Aman dijalankan berulang: hanya kantin tanpa `user_id` yang diproses.
 */
class LinkKantinUsers extends Command
{
    protected $signature = 'kantin:link-users
                            {--dry-run : Tampilkan rencana tanpa menulis ke database}
                            {--password= : Password seragam untuk semua akun baru (default: acak)}
                            {--domain=kantin.ekantin.local : Domain email akun kantin}';

    protected $description = 'Buatkan akun User untuk setiap kantin yang belum punya pemilik (kantins.user_id NULL)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $domain = trim((string) $this->option('domain')) ?: 'kantin.ekantin.local';
        $fixedPassword = $this->option('password');

        $kantins = Kantin::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->get();

        if ($kantins->isEmpty()) {
            $this->info('Semua kantin sudah terhubung ke akun user. Tidak ada yang perlu dikerjakan.');

            return self::SUCCESS;
        }

        $this->line(sprintf('Ditemukan %d kantin tanpa pemilik.', $kantins->count()));

        $rows = [];
        $created = 0;
        $failed = 0;

        foreach ($kantins as $kantin) {
            $email = $this->uniqueEmail($kantin->nama, $domain);
            $password = $fixedPassword ?: Str::password(16, true, true, false, false);

            if ($dryRun) {
                $rows[] = [$kantin->id, $kantin->nama, $email, '(dry-run)'];

                continue;
            }

            try {
                DB::transaction(function () use ($kantin, $email, $password) {
                    /** @var User $user */
                    $user = User::create([
                        'name' => 'Pengelola '.$kantin->nama,
                        'email' => $email,
                        'role' => User::ROLE_KANTIN,
                        'password' => Hash::make($password),
                        'email_verified_at' => now(),
                    ]);

                    // Dompet kantin wajib ada agar settlement escrow punya tujuan.
                    Wallet::firstOrCreate(
                        ['user_id' => $user->id],
                        ['role' => Wallet::ROLE_KANTIN, 'available_balance' => 0, 'pending_balance' => 0]
                    );

                    $kantin->update(['user_id' => $user->id]);
                });

                $rows[] = [$kantin->id, $kantin->nama, $email, $password];
                $created++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error(sprintf('  ✘ kantin #%d gagal: %s', $kantin->id, $e->getMessage()));
            }
        }

        $this->newLine();
        $this->table(['ID', 'Kantin', 'Email', 'Password'], $rows);

        if ($dryRun) {
            $this->warn('Mode dry-run: tidak ada perubahan yang disimpan.');

            return self::SUCCESS;
        }

        $this->info(sprintf('%d kantin dihubungkan ke akun user, %d gagal.', $created, $failed));

        if ($fixedPassword) {
            $this->line('Semua akun memakai password dari opsi --password.');
        } else {
            $this->warn('Simpan password di atas sekarang — password dibuat acak dan tidak bisa ditampilkan lagi.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Email unik berbasis nama kantin, mis. "kantin-barokah@kantin.ekantin.local". */
    private function uniqueEmail(string $namaKantin, string $domain): string
    {
        $slug = Str::slug($namaKantin);
        $slug = $slug !== '' ? $slug : 'kantin';

        $base = $slug;
        $counter = 1;

        while (User::where('email', "{$slug}@{$domain}")->exists()) {
            $counter++;
            $slug = $base.'-'.$counter;
        }

        return "{$slug}@{$domain}";
    }
}
