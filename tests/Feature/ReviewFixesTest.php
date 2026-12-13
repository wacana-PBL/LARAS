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
        $submitUrl = route('dosen.detail-penilaian.store', $sempro);

        $this->actingAs($outsider->user)->get($url)->assertNotFound();
        $this->actingAs($outsider->user)->postJson($submitUrl, [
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

        $this->actingAs($assigned->user)->postJson($submitUrl, [
            'scores' => [$criterion->id => 90],
            'keputusan' => 'lulus',
        ])->assertConflict();
    }

    public function test_penilaian_sempro_tanpa_keputusan_mengikuti_nilai_akhir(): void
    {
        $pembimbing = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        $jadwal = Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'pembimbing_hadir' => true,
        ]);
        $kriteria = $sempro->penilaians()->create([
            'kriteria_penilaian' => 'Metodologi',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        $this->actingAs($pembimbing->user)
            ->post(route('dosen.detail-penilaian.store', $sempro), [
                'scores' => [$kriteria->id => 50],
                'catatan_revisi' => 'Perbaiki metodologi.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('detail__penilaians', [
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'status_kelulusan' => 'tidak lulus',
        ]);
        $this->assertDatabaseHas('penilaians', [
            'id' => $kriteria->id,
            'status_kelulusan' => 'tidak lulus',
        ]);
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

    public function test_dosen_tidak_bisa_mengirim_ulang_penilaian_yang_sudah_dikirim(): void
    {
        $pembimbing = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        $jadwalSempro = Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'pembimbing_hadir' => true,
        ]);
        $criterionSempro = $sempro->penilaians()->create([
            'kriteria_penilaian' => 'Metodologi',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwalSempro->id,
        ]);

        $semproUpdateUrl = route('dosen.detail-penilaian.store', $sempro);
        $this->actingAs($pembimbing->user)
            ->post($semproUpdateUrl, ['scores' => [$criterionSempro->id => 90], 'keputusan' => 'lulus'])
            ->assertRedirect(route('dosen.detail-penilaian.form', $sempro->id))
            ->assertSessionHas('success');

        $this->actingAs($pembimbing->user)
            ->postJson($semproUpdateUrl, ['scores' => [$criterionSempro->id => 50], 'keputusan' => 'lulus'])
            ->assertConflict();

        $this->actingAs($pembimbing->user)
            ->post($semproUpdateUrl, ['scores' => [$criterionSempro->id => 50], 'keputusan' => 'lulus'])
            ->assertRedirect(route('dosen.detail-penilaian.form', $sempro->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('detail__penilaians', [
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'nilai_skor' => 90,
        ]);

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.detail-penilaian.form', $sempro))
            ->assertOk()
            ->assertSee('Penilaian Telah Dikirim');

        $penguji1 = Dosen::factory()->create();
        $sidang = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_penguji_1' => $penguji1->id,
            'status_penguji_1' => 'diterima',
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sidang->id,
            'id_dosen' => $penguji1->id,
            'pembimbing_hadir' => false,
        ]);

        $sidangShowUrl = route('dosen.penilaian.show', $sidang);
        $sidangUpdateUrl = route('dosen.penilaian.store', $sidang);
        $rubrik = $this->actingAs($penguji1->user)->getJson($sidangShowUrl)->assertOk()->json('data.rubrik');

        $this->actingAs($penguji1->user)
            ->post($sidangUpdateUrl, [
                'scores' => array_fill_keys(array_keys($rubrik), 85),
                'keputusan' => 'lulus',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $persistedKeys = $sidang->penilaians()->orderBy('id')->pluck('id')->all();
        $this->actingAs($penguji1->user)
            ->postJson($sidangUpdateUrl, [
                'scores' => array_fill_keys($persistedKeys, 40),
                'keputusan' => 'tidak lulus',
            ])
            ->assertConflict();

        $this->actingAs($penguji1->user)
            ->post($sidangUpdateUrl, [
                'scores' => array_fill_keys($persistedKeys, 40),
                'keputusan' => 'tidak lulus',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('detail__penilaians', [
            'id_pengajuan' => $sidang->id,
            'id_dosen' => $penguji1->id,
            'nilai_skor' => 85,
        ]);

        $this->actingAs($penguji1->user)
            ->get($sidangShowUrl)
            ->assertOk()
            ->assertSee('Penilaian Telah Dikirim');

        $this->actingAs($penguji1->user)
            ->get(route('dosen.detail-penilaian'))
            ->assertOk()
            ->assertSee('Lihat Penilaian')
            ->assertDontSee('Edit Penilaian');
    }

    public function test_notifikasi_berhasil_dirender_sebagai_flash_toast(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->patch('/profile', ['email' => 'admin.toast@example.com'])
            ->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-flash-toast="success"'));
        $this->assertStringContainsString('Data profil berhasil diperbarui.', $html);

        $student = Mahasiswa::factory()->create();
        $pengajuanHtml = $this->actingAs($student->user)
            ->withSession(['success' => 'Pengajuan pembimbing berhasil dikirim dan sedang menunggu verifikasi.'])
            ->get(route('mahasiswa.pengajuan'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($pengajuanHtml, 'data-flash-toast="success"'));
        $this->assertStringContainsString('Pengajuan pembimbing berhasil dikirim dan sedang menunggu verifikasi.', $pengajuanHtml);
    }

    public function test_dashboard_dosen_pembimbing_menampilkan_penilaian_belum_diinput_saat_pembimbing_hadir(): void
    {
        $student = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Nadra Zaki Saputra']);
        $pembimbing = Dosen::factory()->create();

        $sempro = Pengajuan::factory()->create([
            'id_mahasiswa' => $student->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);

        $jadwal = Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'pembimbing_hadir' => true,
        ]);

        $criterion = $sempro->penilaians()->create([
            'kriteria_penilaian' => 'Kualitas Konsep & Metodologi',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Tindakan Diperlukan!')
            ->assertSee('Nadra Zaki Saputra')
            ->assertSee('Seminar Proposal (Pembimbing)')
            ->assertSee(route('dosen.detail-penilaian.form', $sempro), false);

        $this->actingAs($pembimbing->user)
            ->post(route('dosen.detail-penilaian.store', $sempro), [
                'scores' => [$criterion->id => 88],
                'keputusan' => 'lulus',
            ])
            ->assertRedirect(route('dosen.detail-penilaian.form', $sempro));

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada nilai yang perlu diinput.')
            ->assertDontSee('Tindakan Diperlukan!');
    }
}
