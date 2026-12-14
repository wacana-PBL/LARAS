<?php

namespace Database\Factories;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notifikasi>
 */
class NotifikasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pengguna' => User::factory(),
            'judul' => fake()->sentence(3),
            'isi' => fake()->sentence(),
            'tautan' => '/dashboard',
            'dibaca_pada' => null,
        ];
    }

    public function dibaca(): static
    {
        return $this->state(fn (array $attributes) => ['dibaca_pada' => now()]);
    }
}
