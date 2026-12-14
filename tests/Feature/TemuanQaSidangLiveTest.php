<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\Penjadwalan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TemuanQaSidangLiveTest extends TestCase
{
    use RefreshDatabase;

    private function sidang(array $attributes = []): Pengajuan
    {
        return Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function beritaAcaraTerbit(Pengajuan $pengajuan, string $keputusan = 'lulus'): void
    {
        $pengajuan->beritaAcara()->create([
            'nomor' => 'BA-SIDANG-2026-'.$pengajuan->id,
            'status' => 'terbit',
            'keputusan' => $keputusan,
            'nilai_akhir' => 80,
            'published_at' => now(),
        ]);
    }

    public function test_status_lulus_ditolak_sebelum_berita_acara_terbit(): void
    {
        $pengajuan = $this->sidang();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $pengajuan), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasErrors('status_kelulusan');

        $this->assertSame('belum lulus', $pengajuan->fresh()->status_kelulusan);

        $this->beritaAcaraTerbit($pengajuan);

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $pengajuan), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('lulus', $pengajuan->fresh()->status_kelulusan);
    }

    public function test_status_selesai_tidak_bisa_diubah_lagi(): void
    {
        $pengajuan = $this->sidang(['status_kelulusan' => 'selesai']);
        $this->beritaAcaraTerbit($pengajuan);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.kelulusan.tetapkan', $pengajuan), ['status_kelulusan' => 'belum lulus'])
            ->assertRedirect()
            ->assertSessionHasErrors('status_kelulusan');

        $this->assertSame('selesai', $pengajuan->fresh()->status_kelulusan);
    }

    public function test_penguji_utama_jadwal_ikut_tercatat_di_plotting_dan_bisa_menilai(): void
    {
        $pembimbing = Dosen::factory()->create();
        $penguji = Dosen::factory()->create();
        $pengajuan = $this->sidang(['id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima']);

        app(Penjadwalan::class)->simpan([
            'id_pengajuan' => $pengajuan->id,
            'tanggal_jadwal' => '2026-12-28',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'id_dosen' => $penguji->id,
            'lokasi_jadwal' => 'R-301',
            'pembimbing_hadir' => true,
        ]);

        $pengajuan->refresh();
        $this->assertSame($penguji->id, (int) $pengajuan->id_penguji_1);
        $this->assertSame('pending', $pengajuan->status_penguji_1);

        $this->actingAs($penguji->user)
            ->getJson(route('dosen.penilaian.show', $pengajuan))
            ->assertOk();
    }

    public function test_penguji_utama_di_luar_plotting_ditolak(): void
    {
        $pembimbing = Dosen::factory()->create();
        $pengajuan = $this->sidang(['id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima']);

        $plotting = [];
        foreach (['penguji 1', 'penguji 2', 'penguji 3'] as $role) {
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
            $plotting[$idColumn] = Dosen::factory()->create()->id;
            $plotting[$statusColumn] = 'pending';
        }
        $pengajuan->update($plotting);

        $this->expectException(ValidationException::class);

        app(Penjadwalan::class)->simpan([
            'id_pengajuan' => $pengajuan->id,
            'tanggal_jadwal' => '2026-12-29',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'id_dosen' => Dosen::factory()->create()->id,
            'lokasi_jadwal' => 'R-302',
            'pembimbing_hadir' => true,
        ]);
    }

    public function test_dashboard_admin_dan_dosen_menampilkan_status_kelulusan_skripsi(): void
    {
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Demo']);
        $pembimbing = Dosen::factory()->create();
        $this->sidang([
            'id_mahasiswa' => $mahasiswa->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'status_kelulusan' => 'selesai',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Status Akhir Skripsi')
            ->assertSee('Mahasiswa Demo')
            ->assertDontSee('Data kelulusan belum tersedia.');

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa Demo')
            ->assertDontSee('Data kelulusan belum tersedia.');
    }

    public function test_detail_verifikasi_sidang_menampilkan_rekap_bimbingan(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $dosen = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'id_mahasiswa' => $mahasiswa->id,
        ]);

        foreach (range(1, 2) as $urutan) {
            Konsultasi::factory()->create([
                'id_pengajuan' => $sempro->id,
                'id_mahasiswa' => $mahasiswa->id,
                'id_dosen' => $dosen->id,
                'status_approval' => 'approved',
                'status_logbook' => 'approved',
                'status_presensi' => 'hadir',
            ]);
        }

        $sidang = $this->sidang(['id_mahasiswa' => $mahasiswa->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.verifikasi.detail', $sidang))
            ->assertOk()
            ->assertSee('2 bimbingan valid dari 2 catatan konsultasi.');
    }
}
