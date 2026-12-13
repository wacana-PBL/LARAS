<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\PenilaianSidang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    public function test_dosen_tidak_ditugaskan_tidak_bisa_akses_atau_ubah_penilaian_sempro(): void
    {
        $assigned = Dosen::factory()->create();
        $outsider = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $assigned->id,
            'status_pembimbing' => 'diterima',
        ]);
        $jadwal = Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $assigned->id,
            'pembimbing_hadir' => true,
        ]);
        $criterion = $sempro->penilaians()->create([
            'kriteria_penilaian' => 'Metodologi',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        $url = route('dosen.detail-penilaian.form', $sempro);
        $submitUrl = route('dosen.detail-penilaian.update', $sempro);

        $this->actingAs($outsider->user)->get($url)->assertNotFound();
        $this->actingAs($outsider->user)->putJson($submitUrl, [
            'scores' => [$criterion->id => 85],
            'keputusan' => 'lulus',
        ])->assertNotFound();
        $this->assertDatabaseEmpty('detail__penilaians');

        $sempro->beritaAcara()->create([
            'nomor' => 'BA-SEMPRO-001',
            'status' => 'terbit',
            'nilai_akhir' => 85,
            'keputusan' => 'lulus',
            'published_at' => now(),
        ]);

        $this->actingAs($assigned->user)->putJson($submitUrl, [
            'scores' => [$criterion->id => 90],
            'keputusan' => 'lulus',
        ])->assertConflict();
    }

    public function test_plotting_update_mempertahankan_status_dosen_yang_tidak_berubah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pembimbing = Dosen::factory()->create(['kuota_bimbingan' => 5]);
        $pembimbingBaru = Dosen::factory()->create(['kuota_bimbingan' => 5]);
        $penguji1 = Dosen::factory()->create();

        $pengajuan = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.plotting.update', $pengajuan), [
                'assignments' => [
                    'pembimbing' => $pembimbing->id,
                    'penguji 1' => $penguji1->id,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame('diterima', $pengajuan->status_pembimbing);
        $this->assertSame('pending', $pengajuan->status_penguji_1);

        $this->actingAs($admin)
            ->put(route('admin.plotting.update', $pengajuan), [
                'assignments' => [
                    'pembimbing' => $pembimbingBaru->id,
                    'penguji 1' => $penguji1->id,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame($pembimbingBaru->id, $pengajuan->id_pembimbing);
        $this->assertSame('pending', $pengajuan->status_pembimbing);
    }

    public function test_nilai_akhir_dashboard_mahasiswa_sama_dengan_rekap_penilaian_sidang(): void
    {
        $student = Mahasiswa::factory()->create();
        $panel = [
            'penguji 1' => Dosen::factory()->create(),
            'penguji 2' => Dosen::factory()->create(),
            'penguji 3' => Dosen::factory()->create(),
            'pembimbing' => Dosen::factory()->create(),
        ];
        $sidang = Pengajuan::factory()->create([
            'id_mahasiswa' => $student->id,
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_penguji_1' => $panel['penguji 1']->id,
            'status_penguji_1' => 'diterima',
            'id_penguji_2' => $panel['penguji 2']->id,
            'status_penguji_2' => 'diterima',
            'id_penguji_3' => $panel['penguji 3']->id,
            'status_penguji_3' => 'diterima',
            'id_pembimbing' => $panel['pembimbing']->id,
            'status_pembimbing' => 'diterima',
        ]);
        $jadwal = Jadwal::factory()->create([
            'id_pengajuan' => $sidang->id,
            'id_dosen' => $panel['penguji 1']->id,
            'pembimbing_hadir' => true,
        ]);
        $criterion = $sidang->penilaians()->create([
            'kriteria_penilaian' => 'Keseluruhan',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        foreach (['penguji 1' => 80, 'penguji 2' => 60, 'penguji 3' => 80, 'pembimbing' => 80] as $role => $score) {
            $criterion->details()->create([
                'id_dosen' => $panel[$role]->id,
                'id_pengajuan' => $sidang->id,
                'nilai_skor' => $score,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => 'lulus',
                'catatan_revisi' => '',
            ]);
        }

        $rekap = app(PenilaianSidang::class)->rekap($sidang->fresh(PenilaianSidang::RELASI));
        $response = $this->actingAs($student->user)->get(route('mahasiswa.dashboard'))->assertOk();
        $rincian = $response->viewData('rincianNilai');

        $this->assertNotEmpty($rincian);
        $this->assertSame(75.0, (float) $rekap['nilai_akhir']);
        $this->assertSame((float) $rekap['nilai_akhir'], (float) $rincian[0]['nilai_akhir']);
    }

    public function test_penjadwalan_melewati_penguji_ditolak_saat_memilih_dosen_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penguji1Ditolak = Dosen::factory()->create();
        $penguji2Aktif = Dosen::factory()->create();
        $pengajuan = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_penguji_1' => $penguji1Ditolak->id,
            'status_penguji_1' => 'ditolak',
            'id_penguji_2' => $penguji2Aktif->id,
            'status_penguji_2' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.store.jadwal'), [
            'id_pengajuan' => $pengajuan->id,
            'tanggal_jadwal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'lokasi_jadwal' => 'R101',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jadwals', [
            'id_pengajuan' => $pengajuan->id,
            'id_dosen' => $penguji2Aktif->id,
        ]);
    }
}
