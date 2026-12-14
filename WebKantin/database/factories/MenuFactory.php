<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Kantin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Use existing kantin or create one
        $kantinId = Kantin::inRandomOrder()->value('id') ?? Kantin::factory()->create()->id;

        return [
            'kantin_id' => $kantinId,
            'nama_menu' => $this->faker->randomElement([
                'Nasi Goreng Spesial',
                'Ayam Bakar Madu',
                'Mie Goreng Telur',
                'Soto Ayam',
                'Gado-Gado',
                'Pecel Lele',
                'Bakso Kuah',
                'Kentang Goreng Keju',
                'Es Teh Manis Jumbo',
                'Es Jeruk Segar',
                'Jus Alpukat Kocok',
                'Es Campur',
            ]),
            'harga'     => $this->faker->randomElement([5000, 8000, 10000, 12000, 15000, 18000, 20000]),
            'deskripsi' => $this->faker->sentence(10),
            'gambar'    => null,
        ];
    }
}
