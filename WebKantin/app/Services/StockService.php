<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Transaksi;

/**
 * Fase 5.4 — pengembalian stok saat pesanan dibatalkan.
 *
 * Aturan:
 *   • Hanya pesanan yang PERNAH memotong stok (`stock_reserved_at` terisi)
 *     yang stoknya dikembalikan — pesanan lama (sebelum Fase 5.2) tidak.
 *   • Hanya sekali per pesanan (`stock_restored_at` sebagai penanda).
 *   • Menu dengan `stok` NULL (tidak dibatasi) dilewati.
 *   • SEMUA penulisan memakai `lockForUpdate()` supaya tidak bentrok dengan
 *     checkout yang sedang memotong stok menu yang sama.
 *
 * Pemanggil WAJIB berada di dalam DB::transaction.
 */
class StockService
{
    /**
     * Kembalikan stok menu untuk pesanan yang dibatalkan.
     *
     * @return int jumlah unit yang dikembalikan ke stok
     */
    public function restoreForOrder(Transaksi $order): int
    {
        if ($order->stock_reserved_at === null || $order->stock_restored_at !== null) {
            return 0;
        }

        $needed = $this->aggregateQuantities($order->detail_pesanan ?? []);

        if ($needed === []) {
            // Tidak ada detail menu yang bisa dikembalikan; tetap tandai
            // selesai agar tidak dicoba berulang kali.
            $order->forceFill(['stock_restored_at' => now()])->save();

            return 0;
        }

        $menus = Menu::query()
            ->whereIn('id', array_keys($needed))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $restored = 0;

        foreach ($needed as $menuId => $qty) {
            $menu = $menus[$menuId] ?? null;

            // Menu dihapus atau stoknya tidak dibatasi → tidak perlu dikembalikan.
            if (! $menu || $menu->stok === null) {
                continue;
            }

            $menu->stok = (int) $menu->stok + $qty;
            $menu->save();

            $restored += $qty;
        }

        $order->forceFill(['stock_restored_at' => now()])->save();

        return $restored;
    }

    /**
     * Jumlah unit per menu dari `detail_pesanan`.
     *
     * @param  array<int, array<string, mixed>>  $detailPesanan
     * @return array<int, int>
     */
    private function aggregateQuantities(array $detailPesanan): array
    {
        $needed = [];

        foreach ($detailPesanan as $item) {
            $menuId = (int) ($item['menu_id'] ?? 0);
            $qty = (int) ($item['jumlah'] ?? 0);

            if ($menuId <= 0 || $qty <= 0) {
                continue;
            }

            $needed[$menuId] = ($needed[$menuId] ?? 0) + $qty;
        }

        return $needed;
    }

    /**
     * Tandai bahwa pesanan ini sudah memotong stok (dipanggil setelah checkout).
     */
    public function markReserved(Transaksi $order, array $reservedMenuIds): void
    {
        if ($reservedMenuIds === []) {
            return;
        }

        $order->forceFill(['stock_reserved_at' => now()])->save();
    }
}
