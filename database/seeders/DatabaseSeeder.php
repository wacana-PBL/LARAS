<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\AdminFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'role' => 'mahasiswa',
            'password'=> '12345',
        ]);

        AdminFactory::new()->create();

        $this->call([
            MahasiswaSeeder::class,
            DosenSeeder::class,
            RubrikKriteriaSeeder::class,
            PenilaianSeeder::class,
            PengajuanSeeder::class,
            RuanganSeeder::class,
            KonsultasiSeeder::class,
            JadwalSeeder::class,
            SeminarProposalSeeder::class,
            SkripsiSeeder::class,
            DokumenSeeder::class,
            DetailPenilaianSeeder::class,
        ]);
    }
}