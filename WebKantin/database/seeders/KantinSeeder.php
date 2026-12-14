<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KantinSeeder extends Seeder
{
    /**
     * Seed the kantins table with realistic school cafeteria data.
     */
    public function run(): void
    {
        // Truncate dependent tables first due to foreign keys
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('menus')->truncate();
        DB::table('kantins')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        DB::table('kantins')->insert([
            [
                'id'       => 1,
                'nama'     => 'Kantin Barokah',
                'deskripsi'=> 'Menyajikan masakan rumahan yang lezat dengan cita rasa autentik. Spesialis nasi goreng dan ayam bakar pilihan.',
                'rating'   => 4.5,
                'gambar'   => 'https://images.unsplash.com/photo-1567521464027-f127ff144326?w=400&q=80',
            ],
            [
                'id'       => 2,
                'nama'     => 'Kantin Sejahtera',
                'deskripsi'=> 'Pilihan favorit siswa dengan menu lengkap dan harga terjangkau. Berbagai minuman segar dan snack tersedia setiap hari.',
                'rating'   => 4.2,
                'gambar'   => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=400&q=80',
            ],
            [
                'id'       => 3,
                'nama'     => 'Kantin Bu Sari',
                'deskripsi'=> 'Kantin legendaris dengan bumbu spesial turun-temurun selama 10 tahun. Wajib coba soto dan gado-gadonya!',
                'rating'   => 4.7,
                'gambar'   => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=400&q=80',
            ],
            [
                'id'       => 4,
                'nama'     => 'Kantin Pak Budi',
                'deskripsi'=> 'Spesialis makanan berat dengan porsi jumbo dan harga bersahabat. Cocok untuk yang butuh tenaga ekstra setelah olahraga.',
                'rating'   => 4.0,
                'gambar'   => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400&q=80',
            ],
        ]);
    }
}
