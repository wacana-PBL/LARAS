<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use App\View\Components\Navbar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiNavbarMahasiswaDanDosenTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private const CONTOH_NOTIFIKASI_LAMA = [
        'Pendaftaran sidang perlu diperbaiki',
        'Lampiran hasil pengujian belum diunggah.',
        'Judul proposal disetujui',
        'Pengajuan judul kamu sudah diverifikasi Koordinator Program Studi.',
        'Jadwal sempro ditetapkan',
        'Seminar proposal: 24 November 2026, 09.00 WIB, Ruang 3.2.',
        'Catatan bimbingan baru',
        'Bambang Warsuta meminta revisi Bab 2 sebelum bimbingan berikutnya.',
        'Berkas terverifikasi',
        'KRS dan transkrip nilai semester 5 sudah diterima bagian akademik.',
    ];

    public function test_notifikasi_navbar_mahasiswa_tidak_memuat_data_contoh_dan_menampilkan_state_kosong(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();

        $this->assertNavbarNotifikasiKosong($mahasiswa->user, [
            route('mahasiswa.dashboard'),
            route('mahasiswa.pengajuan'),
            route('mahasiswa.bimbingan'),
            route('mahasiswa.jadwal'),
            route('mahasiswa.pendaftaran.sempro'),
            route('mahasiswa.pendaftaran.skripsi'),
            route('profile.edit'),
        ]);
    }

    public function test_notifikasi_navbar_dosen_tidak_memuat_data_contoh_dan_menampilkan_state_kosong(): void
    {
        $dosen = Dosen::factory()->create();

        $this->assertNavbarNotifikasiKosong($dosen->user, [
            route('dosen.dashboard'),
            route('dosen.bimbingan'),
            route('dosen.pengajuan'),
            route('dosen.judul-tawaran'),
            route('dosen.jadwal'),
            route('dosen.detail-penilaian'),
            route('dosen.pantauan-mahasiswa'),
            route('profile.edit'),
        ]);
    }

    public function test_komponen_navbar_mengembalikan_notifikasi_kosong_untuk_semua_role_dan_varian(): void
    {
        $roles = [
            Mahasiswa::factory()->create()->user,
            Dosen::factory()->create()->user,
            User::factory()->create(['role' => 'admin']),
        ];

        foreach ($roles as $user) {
            $this->actingAs($user);

            foreach (['default', 'orange', 'admin'] as $variant) {
                $navbar = new Navbar(variant: $variant);
                $this->assertSame([], $navbar->notifications);
            }
        }
    }

    /**
     * Memastikan navbar hanya merender state kosong tanpa badge angka maupun teks notifikasi contoh.
     *
     * @param  array<int, string>  $routes
     */
    private function assertNavbarNotifikasiKosong(User $user, array $routes): void
    {
        foreach ($routes as $url) {
            $response = $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertDontSee('data-notif-badge', false)
                ->assertDontSee('data-notif-read-all', false)
                ->assertDontSee('data-notif-item', false)
                ->assertDontSee('notif-perbaikan-skripsi', false)
                ->assertSee('aria-label="Notifikasi, tidak ada yang belum dibaca"', false)
                ->assertSee('Belum ada notifikasi.');

            foreach (self::CONTOH_NOTIFIKASI_LAMA as $teks) {
                $response->assertDontSee($teks);
            }
        }
    }
}
