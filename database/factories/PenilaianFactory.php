<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Penilaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penilaian>
 */
class PenilaianFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_jadwal' => fn () => Jadwal::inRandomOrder()->value('id') ?? Jadwal::factory(),
            'kriteria_penilaian' => fake()->sentence(3),
            'bobot_penilaian' => fake()->numberBetween(1, 100),
            'id_penguji_1' => Dosen::factory(),
            'id_penguji_2' => Dosen::factory(),
            'id_penguji_3' => Dosen::factory(),
        ];
    }
}
