<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BeritaAcaraDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = User::updateOrCreate(
                ['email' => 'admin.ba@laras.test'],
                ['password' => 'password', 'role' => 'admin'],
            );

            $ruangan = Ruangan::updateOrCreate(
                ['kode_ruangan' => '3.2'],
                ['nama_gedung' => 'Gedung A'],
            );

            $dosen = [];
            foreach ([
                'ketua' => ['email' => 'ketua.ba@laras.test', 'nama' => 'Dr. Demo Ketua Sidang, M.Kom.', 'nidn' => '9000000001'],
                'penguji2' => ['email' => 'penguji2.ba@laras.test', 'nama' => 'Demo Penguji Dua, M.Kom.', 'nidn' => '9000000002'],
                'penguji3' => ['email' => 'penguji3.ba@laras.test', 'nama' => 'Demo Penguji Tiga, M.Kom.', 'nidn' => '9000000003'],
                'pembimbing' => ['email' => 'pembimbing.ba@laras.test', 'nama' => 'Demo Pembimbing, M.Kom.', 'nidn' => '9000000004'],
            ] as $kunci => $data) {
                $user = User::updateOrCreate(
                    ['email' => $data['email']],
                    ['password' => 'password', 'role' => 'dosen'],
                );

                $dosen[$kunci] = Dosen::updateOrCreate(
                    ['id_pengguna' => $user->id],
                    ['nama_dosen' => $data['nama'], 'nidn' => $data['nidn'], 'kuota_bimbingan' => 5],
                );
            }

            $mahasiswa = Mahasiswa::whereHas('user', fn ($query) => $query->where('email', 'nadra.zaki.saputra.tik25@stu.pnj.ac.id'))->first();

            if (! $mahasiswa) {
                $user = User::updateOrCreate(
                    ['email' => 'nadra.zaki.saputra.tik25@stu.pnj.ac.id'],
                    ['password' => 'password', 'role' => 'mahasiswa'],
                );
                $mahasiswa = Mahasiswa::updateOrCreate(
                    ['id_pengguna' => $user->id],
                    [
                        'nama_mahasiswa' => 'Nadra Zaki Saputra',
                        'nim' => '2507411068',
                        'program_studi' => 'Teknik Informatika',
                    ],
                );
            }

            $sempro = Pengajuan::updateOrCreate(
                [
                    'id_mahasiswa' => $mahasiswa->id,
                    'jenis_pengajuan' => 'seminar proposal',
                    'judul_penelitian' => 'Demo Berita Acara Seminar Proposal',
                ],
                [
                    'semester' => 7,
                    'tahun_ajaran' => 2026,
                    'status_pengajuan' => 'approved',
                    'is_active' => true,
                    'usulan_dosen_pembimbing' => [$dosen['pembimbing']->nama_dosen],
                ],
            );
            $sempro->update([
                'id_pembimbing' => $dosen['pembimbing']->id,
                'status_pembimbing' => 'pending',
                'id_penguji_1' => $dosen['ketua']->id,
                'status_penguji_1' => 'pending',
                'id_penguji_2' => $dosen['penguji2']->id,
                'status_penguji_2' => 'pending',
                'id_penguji_3' => $dosen['penguji3']->id,
                'status_penguji_3' => 'pending',
            ]);

            $jadwalSempro = Jadwal::updateOrCreate(
                ['id_pengajuan' => $sempro->id],
                [
                    'tanggal_jadwal' => '2026-12-20',
                    'waktu_mulai' => '09:00',
                    'waktu_selesai' => '10:00',
                    'lokasi_jadwal' => 'Ruang 3.2',
                    'id_ruangan' => $ruangan->id,
                    'id_dosen' => $dosen['ketua']->id,
                    'pembimbing_hadir' => false,
                ],
            );

            $this->nilai(
                $sempro,
                $jadwalSempro,
                [
                    [$dosen['ketua'], 85, 'lulus', ''],
                    [$dosen['penguji2'], 90, 'lulus', ''],
                    [$dosen['penguji3'], 88, 'lulus', ''],
                ],
            );

            $sidang = Pengajuan::updateOrCreate(
                [
                    'id_mahasiswa' => $mahasiswa->id,
                    'jenis_pengajuan' => 'sidang skripsi',
                    'judul_penelitian' => 'Demo Berita Acara Sidang Skripsi',
                ],
                [
                    'semester' => 8,
                    'tahun_ajaran' => 2026,
                    'status_pengajuan' => 'approved',
                    'is_active' => true,
                    'usulan_dosen_pembimbing' => [$dosen['pembimbing']->nama_dosen],
                ],
            );
            $sidang->update([
                'id_pembimbing' => $dosen['pembimbing']->id,
                'status_pembimbing' => 'pending',
                'id_penguji_1' => $dosen['ketua']->id,
                'status_penguji_1' => 'pending',
                'id_penguji_2' => $dosen['penguji2']->id,
                'status_penguji_2' => 'pending',
                'id_penguji_3' => $dosen['penguji3']->id,
                'status_penguji_3' => 'pending',
            ]);

            $jadwalSidang = Jadwal::updateOrCreate(
                ['id_pengajuan' => $sidang->id],
                [
                    'tanggal_jadwal' => '2026-12-21',
                    'waktu_mulai' => '13:00',
                    'waktu_selesai' => '14:00',
                    'lokasi_jadwal' => 'Ruang 3.2',
                    'id_ruangan' => $ruangan->id,
                    'id_dosen' => $dosen['ketua']->id,
                    'pembimbing_hadir' => true,
                ],
            );

            $this->nilai(
                $sidang,
                $jadwalSidang,
                [
                    [$dosen['ketua'], 80, 'lulus', ''],
                    [$dosen['penguji2'], 82, 'lulus bersyarat', 'Perbaiki analisis pada Bab 4.'],
                    [$dosen['penguji3'], 85, 'lulus', ''],
                    [$dosen['pembimbing'], 88, 'lulus', ''],
                ],
            );

            $this->command?->info('Data demo berita acara siap.');
            $this->command?->info('Login admin: admin.ba@laras.test / password');
            $this->command?->info('Akun mahasiswa demo: '.$mahasiswa->user?->email.' ('.$mahasiswa->nim.')');
            $this->command?->info('Sempro: '.$sempro->judul_penelitian.' (pengajuan #'.$sempro->id.')');
            $this->command?->info('Sidang: '.$sidang->judul_penelitian.' (pengajuan #'.$sidang->id.')');
        });
    }

    /**
     * @param  array<int, array{0: Dosen, 1: int, 2: string, 3: string}>  $nilai
     */
    private function nilai(Pengajuan $pengajuan, Jadwal $jadwal, array $nilai): void
    {
        foreach ($pengajuan->penilaians()->get() as $penilaian) {
            $penilaian->details()->delete();
            $penilaian->delete();
        }

        $penilaian = $pengajuan->penilaians()->create([
            'kriteria_penilaian' => 'Penilaian '.ucfirst($pengajuan->jenis_pengajuan),
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        foreach ($nilai as [$dosen, $skor, $status, $catatan]) {
            $penilaian->details()->create([
                'id_pengajuan' => $pengajuan->id,
                'id_dosen' => $dosen->id,
                'nilai_skor' => $skor,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => $status,
                'catatan_revisi' => $catatan,
            ]);
        }
    }
}
