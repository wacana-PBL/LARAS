<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JudulTawaran;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemuanQaItem14Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_berita_acara_terbit_menampilkan_nilai_dokumen_bukan_hitung_ulang(): void
    {
        [$penguji1, $penguji2] = [Dosen::factory()->create(), Dosen::factory()->create()];
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_penguji_1' => $penguji1->id,
            'status_penguji_1' => 'diterima',
            'id_penguji_2' => $penguji2->id,
            'status_penguji_2' => 'diterima',
        ]);
        $kriteria = $sempro->penilaians()->create(['kriteria_penilaian' => 'Metodologi', 'bobot_penilaian' => 100]);
        foreach ([[$penguji1, 70], [$penguji2, 80]] as [$dosen, $nilai]) {
            $kriteria->details()->create([
                'id_dosen' => $dosen->id,
                'id_pengajuan' => $sempro->id,
                'nilai_skor' => $nilai,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => 'lulus',
                'catatan_revisi' => '',
            ]);
        }
        $sempro->beritaAcara()->create([
            'nomor' => 'BA-SEMPRO-2026-1',
            'status' => 'terbit',
            'nilai_akhir' => 75.15,
            'keputusan' => 'lulus bersyarat',
            'published_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.berita-acara'))
            ->assertOk()
            ->assertSee('Lengkap · 75.15 · Lulus bersyarat')
            ->assertDontSee('Lengkap · 75.00');

        $this->actingAs($sempro->mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertViewHas('nilaiSempro', fn ($nilai) => (float) $nilai === 75.15)
            ->assertSee('75,15');
    }

    public function test_pesan_validasi_pengajuan_berbahasa_indonesia_walau_locale_inggris(): void
    {
        config(['app.locale' => 'en']);
        app()->setLocale('en');
        $mahasiswa = Mahasiswa::factory()->create();

        $this->actingAs($mahasiswa->user)
            ->from(route('mahasiswa.pengajuan'))
            ->post(route('mahasiswa.create.pengajuan.pembimbing'), [
                'jenis_pengajuan' => 'pembimbing',
                'id_judul_tawaran' => 'abc',
                'semester' => '7',
            ])
            ->assertSessionHasErrors([
                'id_judul_tawaran' => 'Judul tawaran tidak valid.',
                'tahun_ajaran' => 'Tahun ajaran wajib diisi.',
            ]);

        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.create.pengajuan.pembimbing'), [
                'jenis_pengajuan' => 'pembimbing',
                'semester' => '7',
                'tahun_ajaran' => '2026',
            ])
            ->assertSessionHasErrors(['judul_penelitian' => 'Judul penelitian wajib diisi bila tidak memilih judul tawaran dosen.']);
    }

    public function test_judul_tawaran_yang_ditolak_dosen_menjadi_ditolak_bukan_menunggu_verifikasi(): void
    {
        $dosen = Dosen::factory()->create();
        $judul = JudulTawaran::factory()->create(['id_dosen' => $dosen->id, 'judul' => 'Judul Tawaran QA', 'is_active' => true]);
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Ditolak QA']);

        $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), [
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'semester' => '7',
            'tahun_ajaran' => '2026',
            'id_judul_tawaran' => $judul->id,
        ])->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::where('id_judul_tawaran', $judul->id)->sole();

        $this->actingAs($dosen->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'ditolak'])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame('rejected', $pengajuan->status_pengajuan);
        $this->assertSame('ditolak', $pengajuan->status_pembimbing);
        $this->assertSame(Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN, $pengajuan->alasan_penolakan);
        $this->assertTrue(JudulTawaran::tersedia()->whereKey($judul->id)->exists());

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pengajuan'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee(Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN)
            ->assertDontSee('Menunggu Verifikasi');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.verifikasi'))
            ->assertOk()
            ->assertDontSee('Mahasiswa Ditolak QA');
    }

    public function test_data_lama_pending_yang_ditolak_semua_dosen_tidak_tampil_menunggu_verifikasi(): void
    {
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Data Lama QA']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'is_active' => true,
            'id_pembimbing' => Dosen::factory()->create()->id,
            'status_pembimbing' => 'ditolak',
            'usulan_dosen_pembimbing' => [],
        ]);

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pengajuan'))
            ->assertOk()
            ->assertSee(Pengajuan::ALASAN_DITOLAK_SEMUA_DOSEN)
            ->assertDontSee('Menunggu Verifikasi');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk()->assertDontSee('Mahasiswa Data Lama QA');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('counts', fn ($counts) => $counts['pending'] === 0);
    }
}
