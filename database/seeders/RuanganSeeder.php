<?php

namespace Database\Seeders;

use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class RuanganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rooms = [
            ['kode_ruangan' => 'R-301', 'nama_gedung' => 'Gedung Teknik Informatika Lt. 3'],
            ['kode_ruangan' => 'R-302', 'nama_gedung' => 'Gedung Teknik Informatika Lt. 3'],
            ['kode_ruangan' => 'R-303', 'nama_gedung' => 'Gedung Teknik Informatika Lt. 3'],
            ['kode_ruangan' => 'Lab RPL', 'nama_gedung' => 'Gedung Laboratorium Komputer Lt. 2'],
            ['kode_ruangan' => 'Lab Jaringan', 'nama_gedung' => 'Gedung Laboratorium Komputer Lt. 2'],
            ['kode_ruangan' => 'Ruang Sidang Utama', 'nama_gedung' => 'Gedung Utama Lt. 1'],
            ['kode_ruangan' => 'Ruang Seminar 1', 'nama_gedung' => 'Gedung Pascasarjana Lt. 2'],
            ['kode_ruangan' => 'Ruang Seminar 2', 'nama_gedung' => 'Gedung Pascasarjana Lt. 2'],
        ];

        foreach ($rooms as $room) {
            Ruangan::firstOrCreate(
                ['kode_ruangan' => $room['kode_ruangan']],
                ['nama_gedung' => $room['nama_gedung']],
            );
        }
    }
}
