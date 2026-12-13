<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\User;
use Illuminate\Database\Seeder;

class DosenSeeder extends Seeder
{
    /**
     * Data contoh agar admin dapat mencoba plotting dosen setelah menjalankan db:seed.
     */
    public function run(): void
    {
        $dosens = [
            ['nama_dosen' => 'Mera Kartika Delimayanti, S.Si., M.T., Ph.D.', 'nidn' => '0015087301', 'kuota_bimbingan' => 4, 'role_1' => 'pembimbing', 'role_2' => 'penguji'],
            ['nama_dosen' => 'Dr. Anita Hidayati, S.Kom., M.Kom.', 'nidn' => '0023107602', 'kuota_bimbingan' => 5, 'role_1' => 'pembimbing', 'role_2' => 'penguji'],
            ['nama_dosen' => 'Dr. Hata Maulana, S.Si., M.T.', 'nidn' => '0012077803', 'kuota_bimbingan' => 3, 'role_1' => 'pembimbing', 'role_2' => 'penguji'],
            ['nama_dosen' => 'Bambang Warsuta, S.Kom., M.T.I.', 'nidn' => '0019057504', 'kuota_bimbingan' => 4, 'role_1' => 'pembimbing', 'role_2' => 'penguji'],
            ['nama_dosen' => 'Dewi Anggraini, S.Kom., M.Kom.', 'nidn' => '0021088205', 'kuota_bimbingan' => 3, 'role_1' => 'pembimbing', 'role_2' => 'penguji'],
            ['nama_dosen' => 'Ir. Rahmat Hidayat, M.Kom.', 'nidn' => '0014038006', 'kuota_bimbingan' => 4, 'role_1' => 'penguji', 'role_2' => 'pembimbing'],
            ['nama_dosen' => 'Dr. Siti Nurhayati, M.T.', 'nidn' => '0027098107', 'kuota_bimbingan' => 4, 'role_1' => 'penguji', 'role_2' => 'pembimbing'],
            ['nama_dosen' => 'Fajar Pratama, S.Kom., M.Cs.', 'nidn' => '0008118508', 'kuota_bimbingan' => 3, 'role_1' => 'penguji', 'role_2' => null],
        ];

        foreach ($dosens as $data) {
            $dosen = Dosen::where('nidn', $data['nidn'])
                ->orWhere('nama_dosen', $data['nama_dosen'])
                ->first();

            if ($dosen) {
                $dosen->update($data);
                continue;
            }

            $user = User::firstOrCreate(
                ['email' => $data['nidn'].'@laras.test'],
                ['role' => 'dosen', 'password' => 'password'],
            );

            Dosen::firstOrCreate(
                ['id_pengguna' => $user->id],
                $data,
            );
        }
    }
}
