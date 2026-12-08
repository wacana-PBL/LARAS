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
            'nama_penguji_1' => fn () => Dosen::inRandomOrder()->value('nama_dosen') ?? Dosen::factory(),
            'nama_penguji_2' => fn () => Dosen::inRandomOrder()->value('nama_dosen') ?? Dosen::factory(),
            'nama_penguji_3' => fn () => Dosen::inRandomOrder()->value('nama_dosen') ?? Dosen::factory(),
        ];
    }
}
