<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Fase 8 — fixture default dianggap sudah lolos verifikasi wajah agar
            // test lama (checkout/escrow) tidak perlu ikut mengunggah foto.
            // Test khusus gerbang memakai state ->unverifiedHuman().
            'is_verified_human' => true,
        ];
    }

    /** Fase 8 — akun yang BELUM menyelesaikan verifikasi wajah. */
    public function unverifiedHuman(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified_human' => false,
            'verified_at' => null,
            'verification_photo' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
