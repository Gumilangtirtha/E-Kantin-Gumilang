<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Wallet;

/**
 * Fase 6.1 — dompet otomatis.
 *
 * Setiap user yang dibuat DENGAN peran eksplisit (mis. dari panel Super Admin)
 * langsung mendapat baris `wallets` sesuai perannya, sehingga tidak ada akun
 * yang bisa login tapi gagal saat bertransaksi karena dompetnya tidak ada.
 *
 * Catatan penting: user yang dibuat tanpa mengisi `role` (mis. seeder/factory
 * lama) TIDAK dibuatkan dompet di sini — banyak test membuat dompetnya sendiri,
 * dan `wallets.user_id` bersifat unik, jadi pembuatan otomatis akan bentrok.
 */
class UserObserver
{
    public function created(User $user): void
    {
        // `role` hanya ada di attributes bila pemanggil mengisinya secara eksplisit.
        if (! array_key_exists('role', $user->getAttributes())) {
            return;
        }

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'role' => $this->walletRole($user->role),
                'balance' => 0,
                'available_balance' => 0,
                'pending_balance' => 0,
            ]
        );
    }

    private function walletRole(?string $role): string
    {
        return match (strtolower((string) $role)) {
            User::ROLE_KANTIN => Wallet::ROLE_KANTIN,
            User::ROLE_ADMIN => Wallet::ROLE_ADMIN,
            default => Wallet::ROLE_SISWA,
        };
    }
}
