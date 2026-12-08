<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengajuan>
 */
class PengajuanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'semester' => fake()->numberBetween(1, 8),
            'status_pengajuan' => fake()->randomElement(['pending', 'approved', 'rejected']),
            'judul_penelitian' => fake()->sentence(4),
            'jenis_pengajuan' => fake()->randomElement(['seminar proposal', 'sidang skripsi', 'pembimbing', 'bimbingan', 'skripsi', 'dokumen']),
            'id_mahasiswa' => Mahasiswa::factory(),
            'tahun_ajaran' => fake()->numberBetween(2020, 2030),
            'usulan_dosen_pembimbing' => function () {
                    $ids = Dosen::inRandomOrder()->limit(2)->pluck('id')->all();

             return json_encode(
                !empty($ids) ? $ids : [Dosen::factory()->create()->id]
            );
        },
        ];
    }
}
