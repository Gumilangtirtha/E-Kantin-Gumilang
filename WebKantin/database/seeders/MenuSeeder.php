<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    /**
     * Seed the menus table.
     * Relies on KantinSeeder having been run first (kantin_id 1-4 must exist).
     */
    public function run(): void
    {
        DB::table('menus')->truncate();

        DB::table('menus')->insert([
            // ── Kantin Barokah (id: 1) ──────────────────────────────────────────
            [
                'kantin_id' => 1,
                'nama_menu' => 'Nasi Goreng Spesial',
                'harga'     => 15000,
                'deskripsi' => 'Nasi goreng lezat dengan bumbu rahasia warisan leluhur, disajikan dengan telur mata sapi setengah matang dan kerupuk udang renyah.',
                'gambar'    => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=400&q=80',
            ],
            [
                'kantin_id' => 1,
                'nama_menu' => 'Ayam Bakar Madu',
                'harga'     => 18000,
                'deskripsi' => 'Potongan ayam pilihan yang diungkep dengan rempah, lalu dibakar dengan olesan madu murni dan kecap manis. Empuk sampai ke tulang!',
                'gambar'    => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?w=400&q=80',
            ],
            [
                'kantin_id' => 1,
                'nama_menu' => 'Es Teh Manis Jumbo',
                'harga'     => 5000,
                'deskripsi' => 'Teh melati asli yang diseduh pekat dengan gula pasir alami. Disajikan dalam gelas jumbo super segar untuk melepas dahaga.',
                'gambar'    => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&q=80',
            ],

            // ── Kantin Sejahtera (id: 2) ─────────────────────────────────────────
            [
                'kantin_id' => 2,
                'nama_menu' => 'Mie Goreng Komplit',
                'harga'     => 12000,
                'deskripsi' => 'Mie kuning pilihan yang digoreng kering dengan bumbu khas, disajikan dengan telur, irisan ayam, dan sayuran segar.',
                'gambar'    => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&q=80',
            ],
            [
                'kantin_id' => 2,
                'nama_menu' => 'Kentang Goreng Keju',
                'harga'     => 10000,
                'deskripsi' => 'Stik kentang goreng premium yang renyah di luar lembut di dalam, ditaburi bumbu keju gurih yang melimpah.',
                'gambar'    => 'https://images.unsplash.com/photo-1585109649139-366815a0d713?w=400&q=80',
            ],
            [
                'kantin_id' => 2,
                'nama_menu' => 'Jus Alpukat Kocok',
                'harga'     => 12000,
                'deskripsi' => 'Alpukat mentega matang sempurna dikocok kasar, ditambah susu kental manis coklat dan es serut halus. Creamy dan menyegarkan!',
                'gambar'    => 'https://images.unsplash.com/photo-1638176066666-ffb2f013c7dd?w=400&q=80',
            ],

            // ── Kantin Bu Sari (id: 3) ───────────────────────────────────────────
            [
                'kantin_id' => 3,
                'nama_menu' => 'Soto Ayam Lamongan',
                'harga'     => 13000,
                'deskripsi' => 'Soto kuning gurih khas Lamongan dengan suwiran ayam kampung, telur rebus, perkedel, dan taburan bawang goreng harum.',
                'gambar'    => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=400&q=80',
            ],
            [
                'kantin_id' => 3,
                'nama_menu' => 'Gado-Gado Spesial',
                'harga'     => 11000,
                'deskripsi' => 'Sayuran rebus segar (kangkung, kol, tauge, kacang panjang) disiram saus kacang kental yang gurih dan pedas. Lengkap dengan lontong dan kerupuk.',
                'gambar'    => 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?w=400&q=80',
            ],
            [
                'kantin_id' => 3,
                'nama_menu' => 'Es Jeruk Peras Segar',
                'harga'     => 7000,
                'deskripsi' => 'Jeruk manis pilihan yang diperas langsung dan dicampur es batu. Segar, alami, tanpa pemanis buatan.',
                'gambar'    => 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=400&q=80',
            ],

            // ── Kantin Pak Budi (id: 4) ──────────────────────────────────────────
            [
                'kantin_id' => 4,
                'nama_menu' => 'Pecel Lele Jumbo',
                'harga'     => 15000,
                'deskripsi' => 'Lele segar ukuran besar digoreng hingga garing sempurna, disajikan dengan nasi putih, lalap, dan sambal terasi pedas nampol.',
                'gambar'    => 'https://images.unsplash.com/photo-1606491956689-2ea866880c84?w=400&q=80',
            ],
            [
                'kantin_id' => 4,
                'nama_menu' => 'Bakso Kuah Spesial',
                'harga'     => 14000,
                'deskripsi' => 'Bakso daging sapi asli ukuran besar dalam kuah bening yang gurih, dilengkapi mie, bihun, tahu, dan taburan seledri harum.',
                'gambar'    => 'https://images.unsplash.com/photo-1598514982901-e1f31bbd91f5?w=400&q=80',
            ],
            [
                'kantin_id' => 4,
                'nama_menu' => 'Es Campur Spesial',
                'harga'     => 8000,
                'deskripsi' => 'Perpaduan cincau hitam, kolang-kaling, nata de coco, dan jeli warni-warni dalam sirup merah manis dengan es serut halus.',
                'gambar'    => 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?w=400&q=80',
            ],
        ]);
    }
}