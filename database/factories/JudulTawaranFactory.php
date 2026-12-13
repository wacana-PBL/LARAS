<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\JudulTawaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JudulTawaran>
 */
class JudulTawaranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_dosen' => Dosen::factory(),
            'judul' => fake()->sentence(6),
            'deskripsi' => fake()->optional()->sentence(12),
            'is_active' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
