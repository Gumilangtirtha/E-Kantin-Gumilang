<?php

namespace Database\Factories;

use App\Models\Kantin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Kantin>
 */
class KantinFactory extends Factory
{
    protected $model = Kantin::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kantins = [
            [
                'nama'     => 'Kantin Barokah',
                'deskripsi'=> 'Menyajikan masakan rumahan yang lezat dengan cita rasa autentik. Spesialis nasi goreng dan ayam bakar.',
                'rating'   => 4.5,
                'gambar'   => 'https://images.unsplash.com/photo-1567521464027-f127ff144326?w=400',
            ],
            [
                'nama'     => 'Kantin Sejahtera',
                'deskripsi'=> 'Pilihan favorit siswa dengan menu lengkap dan harga terjangkau. Berbagai minuman segar tersedia.',
                'rating'   => 4.2,
                'gambar'   => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=400',
            ],
            [
                'nama'     => 'Kantin Bu Sari',
                'deskripsi'=> 'Kantin legendaris dengan bumbu spesial turun-temurun. Wajib coba soto dan gado-gadonya!',
                'rating'   => 4.7,
                'gambar'   => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=400',
            ],
            [
                'nama'     => 'Kantin Pak Budi',
                'deskripsi'=> 'Spesialis makanan berat dengan porsi jumbo. Cocok untuk yang butuh energi banyak.',
                'rating'   => 4.0,
                'gambar'   => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400',
            ],
        ];

        $item = $this->faker->randomElement($kantins);

        return [
            'nama'     => $item['nama'],
            'deskripsi'=> $item['deskripsi'],
            'rating'   => $item['rating'],
            'gambar'   => $item['gambar'],
        ];
    }
}
