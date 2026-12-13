<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PantauanMahasiswaDanNotifikasiAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_pantauan_mahasiswa_menampilkan_bimbingan_dosen_login_dan_ringkasan_akurat(): void
    {
        $dosenA = Dosen::factory()->create();
        $dosenB = Dosen::factory()->create();

        $mhsSiap = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Raka Pratama', 'nim' => '2507411001']);
        $bimbinganSiap = Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsSiap->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Judul Awal Lama',
            'id_pembimbing' => $dosenA->id,
            'status_pembimbing' => 'diterima',
            'is_active' => false,
        ]);
        $semproSiap = Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsSiap->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Deteksi Anomali Jaringan Kampus',
            'id_pembimbing' => $dosenA->id,
            'status_pembimbing' => 'diterima',
            'is_active' => true,
        ]);
        $semproSiap->beritaAcara()->create([
            'nomor' => 'BA-'.$semproSiap->id,
            'status' => 'terbit',
            'keputusan' => 'lulus',
            'nilai_akhir' => 88,
        ]);
        Konsultasi::factory()->count(10)->create([
            'id_pengajuan' => $semproSiap->id,
            'id_mahasiswa' => $mhsSiap->id,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'hadir',
        ]);
        Konsultasi::factory()->count(3)->create([
            'id_pengajuan' => $bimbinganSiap->id,
            'id_mahasiswa' => null,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'hadir',
        ]);

        $mhsLulusBersyarat = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Nadia Kusuma', 'nim' => '2507411002']);
        $semproBersyarat = Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsLulusBersyarat->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Klasifikasi Dokumen Akademik',
            'id_pembimbing' => $dosenA->id,
            'status_pembimbing' => 'diterima',
            'is_active' => true,
        ]);
        $semproBersyarat->beritaAcara()->create([
            'nomor' => 'BA-'.$semproBersyarat->id,
            'status' => 'terbit',
            'keputusan' => 'lulus bersyarat',
            'nilai_akhir' => 80,
        ]);
        Konsultasi::factory()->count(13)->create([
            'id_pengajuan' => $semproBersyarat->id,
            'id_mahasiswa' => $mhsLulusBersyarat->id,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'hadir',
        ]);

        $mhsDalamBimbingan = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Bagas Ramadhan', 'nim' => '2507411003']);
        $semproBimbingan = Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsDalamBimbingan->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Sistem Rekomendasi Pustaka',
            'id_pembimbing' => $dosenA->id,
            'status_pembimbing' => 'diterima',
            'is_active' => true,
        ]);
        $semproBimbingan->beritaAcara()->create([
            'nomor' => 'BA-'.$semproBimbingan->id,
            'status' => 'terbit',
            'keputusan' => 'lulus',
            'nilai_akhir' => 84,
        ]);
        Konsultasi::factory()->count(12)->create([
            'id_pengajuan' => $semproBimbingan->id,
            'id_mahasiswa' => $mhsDalamBimbingan->id,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'hadir',
        ]);
        Konsultasi::factory()->create([
            'id_pengajuan' => $semproBimbingan->id,
            'id_mahasiswa' => $mhsDalamBimbingan->id,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'tidak_hadir',
        ]);
        Konsultasi::factory()->count(2)->create([
            'id_pengajuan' => $semproBimbingan->id,
            'id_mahasiswa' => $mhsDalamBimbingan->id,
            'id_dosen' => $dosenA->id,
            'status_approval' => 'pending',
            'status_logbook' => 'submitted',
            'status_presensi' => 'pending',
        ]);

        $mhsPendingPembimbing = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Dina Pending', 'nim' => '2507411901']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsPendingPembimbing->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'id_pembimbing' => $dosenA->id,
            'status_pembimbing' => 'pending',
        ]);

        $mhsPengujiOnly = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Eko Penguji', 'nim' => '2507411902']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsPengujiOnly->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'id_pembimbing' => $dosenB->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => $dosenA->id,
            'status_penguji_1' => 'diterima',
        ]);

        $mhsDosenLain = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Fajar Lain', 'nim' => '2507411903']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsDosenLain->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'id_pembimbing' => $dosenB->id,
            'status_pembimbing' => 'diterima',
        ]);

        $response = $this->actingAs($dosenA->user)
            ->get(route('dosen.pantauan-mahasiswa'))
            ->assertOk()
            ->assertViewHas('ringkasan', [
                'total' => 3,
                'siap_sidang' => 2,
                'menunggu_acc' => 2,
            ])
            ->assertSee('3 Mahasiswa')
            ->assertSee('Raka Pratama')
            ->assertSee('2507411001')
            ->assertSee('Deteksi Anomali Jaringan Kampus')
            ->assertSee('13/13 bimbingan valid')
            ->assertDontSee('Judul Awal Lama')
            ->assertSee('Nadia Kusuma')
            ->assertSee('2507411002')
            ->assertSee('Klasifikasi Dokumen Akademik')
            ->assertSee('Bagas Ramadhan')
            ->assertSee('2507411003')
            ->assertSee('Sistem Rekomendasi Pustaka')
            ->assertSee('12/13 bimbingan valid')
            ->assertSee('Dalam Bimbingan')
            ->assertSee('Siap Sidang')
            ->assertDontSee('Dina Pending')
            ->assertDontSee('Eko Penguji')
            ->assertDontSee('Fajar Lain')
            ->assertDontSee('Asfar Azuria')
            ->assertDontSee('Bintang Pratama')
            ->assertDontSee('Citra Lestari')
            ->assertDontSee('Dr. Ahmad Fauzi')
            ->assertDontSee('ACC Sidang')
            ->assertDontSee('ACC Semua Sidang')
            ->assertDontSee('filter-dosen', false)
            ->assertDontSee('ui-avatars.com', false);

        $this->assertSame(1, substr_count($response->getContent(), '>Raka Pratama</h3>'));
    }

    public function test_pantauan_mahasiswa_menangani_kondisi_kosong_dan_dosen_tanpa_profil(): void
    {
        $dosen = Dosen::factory()->create();

        $this->actingAs($dosen->user)
            ->get(route('dosen.pantauan-mahasiswa'))
            ->assertOk()
            ->assertSee('Belum ada mahasiswa bimbingan.')
            ->assertSee('0 Mahasiswa')
            ->assertViewHas('ringkasan', [
                'total' => 0,
                'siap_sidang' => 0,
                'menunggu_acc' => 0,
            ])
            ->assertDontSee('Asfar Azuria');

        $dosenTanpaProfil = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($dosenTanpaProfil)
            ->get(route('dosen.pantauan-mahasiswa'))
            ->assertOk()
            ->assertSee('Belum ada mahasiswa bimbingan.')
            ->assertSee('0 Mahasiswa')
            ->assertViewHas('ringkasan', [
                'total' => 0,
                'siap_sidang' => 0,
                'menunggu_acc' => 0,
            ]);
    }

    public function test_pantauan_mahasiswa_membatasi_akses_hanya_role_dosen(): void
    {
        $this->get(route('dosen.pantauan-mahasiswa'))->assertRedirect(route('login'));

        $mahasiswa = Mahasiswa::factory()->create();
        $this->actingAs($mahasiswa->user)
            ->get(route('dosen.pantauan-mahasiswa'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dosen.pantauan-mahasiswa'))
            ->assertForbidden();
    }

    public function test_notifikasi_navbar_admin_tidak_memuat_data_contoh_dan_menampilkan_state_kosong(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contohLama = [
            'Pengajuan judul baru',
            'Nadra Saputra mengajukan judul skripsi dan menunggu verifikasi.',
            'Berkas sempro masuk',
            'Tiga mahasiswa mengunggah berkas pendaftaran seminar proposal.',
            'Berita acara belum lengkap',
            'Permintaan ganti jadwal',
            'Bambang Warsuta mengajukan penggeseran jadwal bimbingan.',
        ];

        $routes = [
            route('admin.dashboard'),
            route('admin.verifikasi'),
            route('profile.edit'),
            route('admin.create.dosen.form'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertDontSee('data-notif-badge', false)
                ->assertDontSee('data-notif-read-all', false)
                ->assertDontSee('data-notif-item', false)
                ->assertSee('aria-label="Notifikasi, tidak ada yang belum dibaca"', false)
                ->assertSee('Belum ada notifikasi.');

            foreach ($contohLama as $teks) {
                $response->assertDontSee($teks);
            }
        }
    }
}
