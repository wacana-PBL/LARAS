<?php

namespace Database\Seeders;

use App\Models\RubrikKriteria;
use App\Services\PenilaianSidang;
use Illuminate\Database\Seeder;

class RubrikKriteriaSeeder extends Seeder
{
    /**
     * Seed the default assessment rubric criteria idempotently.
     */
    public function run(): void
    {
        foreach (PenilaianSidang::DEFAULT_RUBRIK as $index => $row) {
            RubrikKriteria::firstOrCreate(
                ['kriteria_penilaian' => $row['kriteria_penilaian']],
                [
                    'ringkasan' => $row['ringkasan'],
                    'deskripsi' => $row['deskripsi'],
                    'bobot_penilaian' => $row['bobot_penilaian'],
                    'urutan' => $index + 1,
                ],
            );
        }
    }
}
