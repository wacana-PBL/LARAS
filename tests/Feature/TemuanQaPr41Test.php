<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\PenilaianSidang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TemuanQaPr41Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_alamat_antrean_lama_dialihkan_ke_verifikasi_tanpa_melonggarkan_akses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/pengajuan/antrean')->assertRedirect('/admin/verifikasi');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.verifikasi'), false);

        $this->actingAs(Dosen::factory()->create()->user)->get('/admin/pengajuan/antrean')->assertForbidden();
    }

    public function test_sempro_dua_penguji_bisa_dibuat_berita_acaranya_tanpa_nilai_pembimbing(): void
    {
        Storage::fake('local');
        $pembimbing = Dosen::factory()->create();
        [$penguji1, $penguji2] = [Dosen::factory()->create(), Dosen::factory()->create()];
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => $penguji1->id,
            'status_penguji_1' => 'diterima',
            'id_penguji_2' => $penguji2->id,
            'status_penguji_2' => 'diterima',
        ]);
        $jadwal = Jadwal::factory()->create(['id_pengajuan' => $sempro->id, 'pembimbing_hadir' => true]);
        $kriteria = $sempro->penilaians()->create(['kriteria_penilaian' => 'Metodologi', 'bobot_penilaian' => 100, 'id_jadwal' => $jadwal->id]);

        // Nilai pembimbing dari aturan lama tetap tersimpan, tetapi tidak dihitung.
        foreach ([[$pembimbing, 40], [$penguji1, 80], [$penguji2, 90]] as [$dosen, $nilai]) {
            $kriteria->details()->create([
                'id_dosen' => $dosen->id,
                'id_pengajuan' => $sempro->id,
                'nilai_skor' => $nilai,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => 'lulus',
                'catatan_revisi' => '',
            ]);
        }

        $rekap = app(PenilaianSidang::class)->rekap($sempro->fresh()->load(PenilaianSidang::RELASI));
        $this->assertSame(['penguji 1', 'penguji 2'], $rekap['panel']->keys()->all());
        $this->assertTrue($rekap['lengkap']);
        $this->assertEquals(85, $rekap['nilai_akhir']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.berita-acara'))->assertOk()->assertSee('Buat draf PDF');
        $this->post(route('admin.berita-acara.draft', $sempro))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('85.00', $sempro->beritaAcara()->firstOrFail()->nilai_akhir);
        $this->assertDatabaseHas('detail__penilaians', ['id_dosen' => $pembimbing->id, 'id_pengajuan' => $sempro->id]);

        $this->actingAs($sempro->mahasiswa->user)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertViewHas('nilaiSempro', fn ($nilai) => (float) $nilai === 85.0)
            ->assertSee('Lengkap (2 / 2 penilai)');
    }

    public function test_pembimbing_sempro_tidak_menilai_walau_hadir(): void
    {
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Sempro QA']);
        $pembimbing = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        $jadwal = Jadwal::factory()->create(['id_pengajuan' => $sempro->id, 'pembimbing_hadir' => true]);
        $kriteria = $sempro->penilaians()->create(['kriteria_penilaian' => 'Metodologi', 'bobot_penilaian' => 100, 'id_jadwal' => $jadwal->id]);

        $this->assertNull(app(PenilaianSidang::class)->urlPenilaian($sempro, $pembimbing->id));
        $this->actingAs($pembimbing->user)->get(route('dosen.detail-penilaian.form', $sempro))->assertNotFound();
        $this->actingAs($pembimbing->user)
            ->postJson(route('dosen.detail-penilaian.store', $sempro), ['scores' => [$kriteria->id => 90], 'keputusan' => 'lulus'])
            ->assertNotFound();
        $this->assertDatabaseEmpty('detail__penilaians');

        $this->actingAs($pembimbing->user)->get(route('dosen.detail-penilaian'))->assertOk()->assertDontSee('Mahasiswa Sempro QA');
        $this->actingAs($pembimbing->user)->get(route('dosen.dashboard'))->assertOk()->assertDontSee('Tindakan Diperlukan!');
    }

    public function test_sidang_skripsi_tetap_mensyaratkan_tiga_penguji_dan_pembimbing_hadir(): void
    {
        $pembimbing = Dosen::factory()->create();
        $sidang = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => Dosen::factory()->create()->id,
            'id_penguji_2' => Dosen::factory()->create()->id,
        ]);
        Jadwal::factory()->create(['id_pengajuan' => $sidang->id, 'pembimbing_hadir' => true]);

        $panel = app(PenilaianSidang::class)->panel($sidang->fresh());
        $this->assertSame(['penguji 1', 'penguji 2', 'penguji 3', 'pembimbing'], $panel->keys()->all());
        $this->assertNull($panel['penguji 3']);
        $this->assertTrue(app(PenilaianSidang::class)->bolehMenilai($sidang->fresh(), $pembimbing->id));
    }

    public function test_jadwal_mahasiswa_menampilkan_jadwal_berikutnya_lebih_dulu(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 10)->setTime(10, 0));
        $mahasiswa = Mahasiswa::factory()->create();
        $tanggal = ['2026-12-01', '2026-12-15', '2026-11-20', '2026-12-20'];
        foreach ($tanggal as $hari) {
            $pengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal']);
            Jadwal::factory()->create(['id_pengajuan' => $pengajuan->id, 'tanggal_jadwal' => $hari]);
        }

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.jadwal'))
            ->assertOk()
            ->assertViewHas('jadwals', fn ($jadwals) => $jadwals->map(fn (Jadwal $jadwal) => $jadwal->tanggal_jadwal->toDateString())->all()
                === ['2026-12-15', '2026-12-20', '2026-12-01', '2026-11-20']);
    }
}
