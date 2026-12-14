<?php

namespace App\Console\Commands;

use App\Models\Kantin;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Fase 6.2 — menyiapkan akun demo untuk Role Switcher Android.
 *
 * Akun yang dibuat (password dari config `demo.password`, default demo12345):
 *   siswa1@demo.ekantin.test  → siswa, saldo Rp100.000
 *   siswa2@demo.ekantin.test  → siswa, saldo Rp50.000
 *   kantinN@demo.ekantin.test → pemilik kantin ke-N (Kantin Barokah, dst.)
 *
 * Idempoten: akun yang sudah ada hanya diperbarui peran/saldonya.
 *
 *   php artisan demo:accounts
 */
class DemoAccounts extends Command
{
    protected $signature = 'demo:accounts {--saldo-siswa=100000 : Saldo awal siswa pertama}';

    protected $description = 'Buat/perbarui akun demo (siswa & kantin) untuk Role Switcher Android';

    public function handle(): int
    {
        $domain = strtolower(trim((string) config('demo.email_domain', 'demo.ekantin.test')));
        $password = (string) config('demo.password', 'demo12345');
        $saldoSiswa = (float) $this->option('saldo-siswa');

        $siswa = [
            ['Siswa Satu', "siswa1@{$domain}", $saldoSiswa],
            ['Siswa Dua', "siswa2@{$domain}", $saldoSiswa / 2],
        ];

        $rows = [];

        foreach ($siswa as [$nama, $email, $saldo]) {
            DB::transaction(function () use ($nama, $email, $password, $saldo) {
                $user = User::firstOrNew(['email' => $email]);
                $user->fill([
                    'name' => $nama,
                    'role' => User::ROLE_SISWA,
                    'is_active' => true,
                    'password' => Hash::make($password),
                ]);
                $user->email_verified_at = $user->email_verified_at ?? now();
                $user->save();

                Wallet::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'role' => Wallet::ROLE_SISWA,
                        'available_balance' => $saldo,
                        'balance' => $saldo,
                        'pending_balance' => 0,
                    ]
                );
            });

            $rows[] = [$email, 'siswa', $password];
        }

        // Satu akun pemilik untuk tiap kantin yang ada.
        $kantins = Kantin::orderBy('id')->get();

        foreach ($kantins as $index => $kantin) {
            $email = 'kantin'.($index + 1)."@{$domain}";

            DB::transaction(function () use ($kantin, $email, $password) {
                $user = User::firstOrNew(['email' => $email]);
                $user->fill([
                    'name' => 'Pengelola '.$kantin->nama,
                    'role' => User::ROLE_KANTIN,
                    'is_active' => true,
                    'password' => Hash::make($password),
                ]);
                $user->email_verified_at = $user->email_verified_at ?? now();
                $user->save();

                Wallet::updateOrCreate(
                    ['user_id' => $user->id],
                    ['role' => Wallet::ROLE_KANTIN, 'pending_balance' => 0]
                );

                // Bila kantin masih tanpa pemilik atau dipegang akun demo lain → pasang.
                if (! $kantin->user_id || User::whereKey($kantin->user_id)->whereRaw('LOWER(email) LIKE ?', ['%@'.config('demo.email_domain')])->exists()) {
                    $kantin->update(['user_id' => $user->id]);
                }
            });

            $rows[] = [$email, 'kantin → '.$kantin->nama, $password];
        }

        $this->table(['Email', 'Peran', 'Password'], $rows);
        $this->info('Akun demo siap dipakai Role Switcher Android.');

        return self::SUCCESS;
    }
}
