<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\Penjadwalan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TemuanQaSidangLiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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

        // Jika Penguji 1 sebelumnya ditolak, penguji utama jadwal mengisi slot Penguji 1.
        $pengujiDitolak = Dosen::factory()->create();
        $pengujiPengganti = Dosen::factory()->create();
        $pengajuanDitolak = $this->sidang([
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => $pengujiDitolak->id,
            'status_penguji_1' => 'ditolak',
        ]);

        app(Penjadwalan::class)->simpan([
            'id_pengajuan' => $pengajuanDitolak->id,
            'tanggal_jadwal' => '2026-12-30',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'id_dosen' => $pengujiPengganti->id,
            'lokasi_jadwal' => 'R-303',
            'pembimbing_hadir' => true,
        ]);

        $pengajuanDitolak->refresh();
        $this->assertSame($pengujiPengganti->id, (int) $pengajuanDitolak->id_penguji_1);
        $this->assertSame('pending', $pengajuanDitolak->status_penguji_1);

        // Jika Penguji Utama adalah pembimbing sendiri, ia tidak boleh masuk ke slot penguji 1.
        $sidangPembimbingUtama = $this->sidang([
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        app(Penjadwalan::class)->simpan([
            'id_pengajuan' => $sidangPembimbingUtama->id,
            'tanggal_jadwal' => '2026-12-31',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'id_dosen' => $pembimbing->id,
            'lokasi_jadwal' => 'R-304',
            'pembimbing_hadir' => true,
        ]);
        $this->assertNull($sidangPembimbingUtama->fresh()->id_penguji_1);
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

    public function test_kuota_pembimbing_hitung_mahasiswa_aktif_unik_dan_lewati_jika_pembimbing_tidak_berubah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pembimbing = Dosen::factory()->create(['nama_dosen' => 'Bambang QA', 'kuota_bimbingan' => 3]);
        $pembimbingPenuh = Dosen::factory()->create(['nama_dosen' => 'Dosen Penuh', 'kuota_bimbingan' => 1]);
        $penguji1 = Dosen::factory()->create();
        $penguji2 = Dosen::factory()->create();
        $penguji3 = Dosen::factory()->create();

        // 1 mahasiswa aktif melewati bimbingan + sempro + sidang skripsi = 1 slot (bukan 3).
        $mhsUtama = Mahasiswa::factory()->create();
        foreach (['pembimbing', 'seminar proposal'] as $jenis) {
            Pengajuan::factory()->create([
                'id_mahasiswa' => $mhsUtama->id,
                'jenis_pengajuan' => $jenis,
                'status_pengajuan' => 'approved',
                'is_active' => true,
                'id_pembimbing' => $pembimbing->id,
                'status_pembimbing' => 'diterima',
            ]);
        }
        $sidangUtama = $this->sidang([
            'id_mahasiswa' => $mhsUtama->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);

        // Mahasiswa yang sudah selesai (walau pengajuan lama masih is_active) dan pengajuan ditolak tidak dihitung.
        $mhsSelesai = Mahasiswa::factory()->create();
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mhsSelesai->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        $this->sidang([
            'id_mahasiswa' => $mhsSelesai->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'status_kelulusan' => 'selesai',
        ]);
        $this->sidang([
            'status_pengajuan' => 'rejected',
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);

        // Tambah 3 mahasiswa aktif lain sehingga kuota Bambang 4/3 (melebihi batas).
        foreach (range(1, 3) as $idx) {
            $this->sidang([
                'id_pembimbing' => $pembimbing->id,
                'status_pembimbing' => 'diterima',
            ]);
        }

        $this->assertSame(4, $pembimbing->hitungKuotaTerpakai());

        $this->actingAs($admin)
            ->get(route('admin.plotting', ['q' => $mhsUtama->nim]))
            ->assertOk()
            ->assertSee('Bambang QA · Kuota 4/3');

        $this->actingAs($admin)
            ->get(route('admin.daftar-dosen'))
            ->assertOk()
            ->assertSee('4 / 3');

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.profil'))
            ->assertOk()
            ->assertSee('4 / 3 mahasiswa bimbingan');

        // Menyimpan penguji 1-3 dengan pembimbing tetap Bambang harus berhasil walau kuota 4/3.
        $this->actingAs($admin)
            ->put(route('admin.plotting.update', $sidangUtama), [
                'assignments' => [
                    'pembimbing' => $pembimbing->id,
                    'penguji 1' => $penguji1->id,
                    'penguji 2' => $penguji2->id,
                    'penguji 3' => $penguji3->id,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sidangUtama->refresh();
        $this->assertSame($penguji1->id, (int) $sidangUtama->id_penguji_1);
        $this->assertSame($penguji2->id, (int) $sidangUtama->id_penguji_2);
        $this->assertSame($penguji3->id, (int) $sidangUtama->id_penguji_3);

        // Mengganti pembimbing ke dosen lain yang kuota unik aktifnya sudah penuh (1/1) tetap ditolak.
        $this->sidang([
            'id_pembimbing' => $pembimbingPenuh->id,
            'status_pembimbing' => 'diterima',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.plotting.update', $sidangUtama), [
                'assignments' => [
                    'pembimbing' => $pembimbingPenuh->id,
                    'penguji 1' => $penguji1->id,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('assignments.pembimbing');
    }

    public function test_unduh_skripsi_final_dan_bukti_revisi_mengembalikan_200_dan_menjaga_rbac(): void
    {
        Storage::fake('local');

        $mahasiswa = Mahasiswa::factory()->create();
        $mahasiswaLain = Mahasiswa::factory()->create();
        $userTanpaProfil = User::factory()->create(['role' => 'mahasiswa']);
        $pembimbing = Dosen::factory()->create();
        $dosenLain = Dosen::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $sidang = $this->sidang([
            'id_mahasiswa' => $mahasiswa->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'status_kelulusan' => 'lulus',
        ]);

        $pdf = UploadedFile::fake()->createWithContent('QA-SIDANG-LIVE-skripsi-final-dummy.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        $revisi = UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF\n");

        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.skripsi-final.store'), [
                'file_skripsi' => $pdf,
                'bukti_revisi' => $revisi,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $dokumenFinal = Dokumen::where('id_pengajuan', $sidang->id)->where('is_final', true)->firstOrFail();
        $dokumenRevisi = Dokumen::where('id_pengajuan', $sidang->id)->where('is_final', false)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dokumen.unduh', $dokumenFinal))
            ->assertOk()
            ->assertDownload('QA-SIDANG-LIVE-skripsi-final-dummy.pdf');
        $this->actingAs($admin)->get(route('admin.dokumen.unduh', $dokumenRevisi))
            ->assertOk();

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.dokumen.unduh', $dokumenFinal))
            ->assertOk()
            ->assertDownload('QA-SIDANG-LIVE-skripsi-final-dummy.pdf');
        $this->actingAs($mahasiswaLain->user)->get(route('mahasiswa.dokumen.unduh', $dokumenFinal))
            ->assertForbidden();
        $this->actingAs($userTanpaProfil)->get(route('mahasiswa.dokumen.unduh', $dokumenFinal))
            ->assertForbidden();
        $this->actingAs($dosenLain->user)->get(route('admin.dokumen.unduh', $dokumenFinal))
            ->assertForbidden();

        Storage::disk('local')->delete($dokumenFinal->file_path);
        $this->actingAs($admin)->get(route('admin.dokumen.unduh', $dokumenFinal))->assertNotFound();
    }

    public function test_aturan_tetapkan_dan_batalkan_lulus_di_server_dan_ui(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Pengajuan non-sidang skripsi (sempro) tidak bisa ditetapkan lulus.
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        $this->beritaAcaraTerbit($sempro, 'lulus');

        $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $sempro))
            ->assertOk()
            ->assertDontSee('Tetapkan Lulus')
            ->assertDontSee('Batalkan Lulus');

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $sempro), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasErrors('status_kelulusan');
        $this->assertSame('belum lulus', $sempro->fresh()->status_kelulusan);

        // Sidang dengan BA terbit keputusan "tidak lulus" ditolak dan tombol dinonaktifkan.
        $tidakLulus = $this->sidang();
        $this->beritaAcaraTerbit($tidakLulus, 'tidak lulus');

        $htmlTidakLulus = $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $tidakLulus))
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>Tetapkan Lulus<\/button>/', $htmlTidakLulus);
        $this->assertStringNotContainsString('Batalkan Lulus', $htmlTidakLulus);

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $tidakLulus), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasErrors('status_kelulusan');

        // Sidang dengan BA terbit keputusan "lulus bersyarat" boleh ditetapkan lulus dan muncul konfirmasi.
        $bersyarat = $this->sidang();
        $this->beritaAcaraTerbit($bersyarat, 'lulus bersyarat');

        $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $bersyarat))
            ->assertOk()
            ->assertSee('data-notif-open="notif-konfirmasi-tetapkan-lulus"', false)
            ->assertDontSee('Batalkan Lulus');

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $bersyarat), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('lulus', $bersyarat->fresh()->status_kelulusan);

        // Saat berstatus lulus: hanya tombol Batalkan Lulus dengan konfirmasi yang muncul.
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $bersyarat))
            ->assertOk()
            ->assertSee('data-notif-open="notif-konfirmasi-batalkan-lulus"', false)
            ->assertDontSee('Tetapkan Lulus');

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $bersyarat), ['status_kelulusan' => 'belum lulus'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('belum lulus', $bersyarat->fresh()->status_kelulusan);
        $this->assertNull($bersyarat->fresh()->tanggal_lulus);

        // Saat sudah selesai: kedua tombol disembunyikan dan PATCH ditolak.
        $bersyarat->update(['status_kelulusan' => 'selesai']);
        $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $bersyarat))
            ->assertOk()
            ->assertDontSee('Tetapkan Lulus')
            ->assertDontSee('Batalkan Lulus');
        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $bersyarat), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasErrors('status_kelulusan');
    }

    public function test_jadwal_lama_yang_tidak_sinkron_memberi_akses_penilaian_ke_penguji_utama(): void
    {
        $pembimbing = Dosen::factory()->create(['nama_dosen' => 'Bambang Warsuta']);
        $pengujiUtama = Dosen::factory()->create(['nama_dosen' => 'Euis Oktavianti']);
        $penguji2 = Dosen::factory()->create();
        $penguji3 = Dosen::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Daffa QA']);

        // Simulasi jadwal produksi lama: id_dosen terisi di jadwals, namun id_penguji_1 masih null.
        $sidang = $this->sidang([
            'id_mahasiswa' => $mahasiswa->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => null,
            'id_penguji_2' => $penguji2->id,
            'status_penguji_2' => 'diterima',
            'id_penguji_3' => $penguji3->id,
            'status_penguji_3' => 'diterima',
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sidang->id,
            'id_dosen' => $pengujiUtama->id,
            'tanggal_jadwal' => '2026-12-28',
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '11:30:00',
            'pembimbing_hadir' => true,
        ]);

        // Pembimbing tidak boleh otomatis menjadi penguji 1 walau pernah dipilih di jadwal sempro.
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'id_dosen' => $pembimbing->id,
            'pembimbing_hadir' => true,
        ]);
        $this->actingAs($pembimbing->user)->get(route('dosen.detail-penilaian.form', $sempro))->assertNotFound();

        $this->actingAs($pengujiUtama->user)
            ->get(route('dosen.jadwal'))
            ->assertOk()
            ->assertSee(route('dosen.penilaian.show', $sidang), false)
            ->assertDontSee('Anda tidak termasuk penilai jadwal ini');

        $this->actingAs($pengujiUtama->user)
            ->get(route('dosen.detail-penilaian'))
            ->assertOk()
            ->assertSee($sidang->judul_penelitian);

        $this->actingAs($pengujiUtama->user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Tindakan Diperlukan!')
            ->assertSee('Sidang Skripsi (Penguji 1)');

        $rubrik = $this->actingAs($pengujiUtama->user)
            ->getJson(route('dosen.penilaian.show', $sidang))
            ->assertOk()
            ->json('data.rubrik');

        $this->actingAs($pengujiUtama->user)
            ->post(route('dosen.penilaian.store', $sidang), [
                'scores' => array_fill_keys(array_keys($rubrik), 88),
                'keputusan' => 'lulus',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Dewan Penguji Skripsi')
            ->assertSee('Ketua Penguji')
            ->assertSee('Euis Oktavianti');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.jadwal'))
            ->assertOk()
            ->assertSee('Penguji 1: Euis Oktavianti');

        // Sisa panel (penguji 2, penguji 3, pembimbing) mengisi nilai agar BA dapat dibuat & mencantumkan Euis sebagai Penguji 1.
        Storage::fake('local');
        foreach ([$penguji2, $penguji3, $pembimbing] as $dosenPanel) {
            $rubrikPanel = $this->actingAs($dosenPanel->user)
                ->getJson(route('dosen.penilaian.show', $sidang))
                ->assertOk()
                ->json('data.rubrik');

            $this->actingAs($dosenPanel->user)
                ->postJson(route('dosen.penilaian.store', $sidang), [
                    'scores' => array_fill_keys(array_keys($rubrikPanel), 84),
                    'keputusan' => 'lulus',
                ])
                ->assertOk();
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.berita-acara.draft', $sidang))->assertRedirect()->assertSessionHasNoErrors();
        $berita = $sidang->beritaAcara()->firstOrFail();
        $this->assertStringContainsString('Euis Oktavianti', Storage::disk('local')->get($berita->file_path));
    }

    public function test_zona_waktu_wib_mencegah_pergeseran_tanggal_pagi_hari(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        // 13 Des 2026 23:15 UTC = 14 Des 2026 06:15 WIB.
        Carbon::setTestNow(Carbon::parse('2026-12-13 23:15:00', 'UTC'));

        $admin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = Mahasiswa::factory()->create();
        $sidang = $this->sidang([
            'id_mahasiswa' => $mahasiswa->id,
        ]);
        $this->beritaAcaraTerbit($sidang, 'lulus');

        $this->actingAs($admin)
            ->patch(route('admin.kelulusan.tetapkan', $sidang), ['status_kelulusan' => 'lulus'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-14', $sidang->fresh()->tanggal_lulus?->toDateString());

        $this->actingAs($admin)
            ->get(route('admin.verifikasi.detail', $sidang))
            ->assertOk()
            ->assertSee('14 Dec 2026 06:15')
            ->assertSee('Tanggal lulus 14 Dec 2026');

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.pendaftaran.skripsi'))
            ->assertOk()
            ->assertSee('14/12/2026');
    }

    public function test_dashboard_mahasiswa_memisahkan_jadwal_sempro_selesai_dari_sidang_skripsi(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'tanggal_jadwal' => '2026-12-21',
        ]);
        $this->beritaAcaraTerbit($sempro, 'lulus');

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Dewan Penguji Sempro')
            ->assertViewHas('jadwalSidang', '21 Des 2026');

        // Setelah mendaftar sidang skripsi dan sebelum sidang dijadwalkan, jadwal sempro tidak boleh tampil.
        $sidang = $this->sidang([
            'id_mahasiswa' => $mahasiswa->id,
        ]);

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Dewan Penguji Skripsi')
            ->assertViewHas('jadwalSidang', 'Belum dijadwalkan');

        Jadwal::factory()->create([
            'id_pengajuan' => $sidang->id,
            'tanggal_jadwal' => '2026-12-28',
        ]);

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertViewHas('jadwalSidang', '28 Des 2026');

        $this->beritaAcaraTerbit($sidang, 'lulus');

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertViewHas('jadwalSidang', '28 Des 2026');
    }

    public function test_dashboard_admin_dan_dosen_tanpa_profil_tidak_menampilkan_fallback_belum_tersedia(): void
    {
        $pembimbing = Dosen::factory()->create();
        $pembimbingLain = Dosen::factory()->create();

        $mhsMilikSendiri = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Sendiri']);
        $mhsMilikLain = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Dosen Lain']);
        $mhsDitolak = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Ditolak']);

        $this->sidang([
            'id_mahasiswa' => $mhsMilikSendiri->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'status_kelulusan' => 'lulus',
        ]);
        $this->sidang([
            'id_mahasiswa' => $mhsMilikLain->id,
            'id_pembimbing' => $pembimbingLain->id,
            'status_pembimbing' => 'diterima',
            'status_kelulusan' => 'selesai',
        ]);
        $this->sidang([
            'id_mahasiswa' => $mhsDitolak->id,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'status_pengajuan' => 'rejected',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('kelulusanDashboard', fn (array $data) => $data['jumlah'] === ['belum lulus' => 0, 'lulus' => 1, 'selesai' => 1]
                && collect($data['mahasiswa'])->pluck('nama_mahasiswa')->all() === ['Mahasiswa Dosen Lain', 'Mahasiswa Sendiri'])
            ->assertSee('Mahasiswa Sendiri')
            ->assertSee('Mahasiswa Dosen Lain')
            ->assertDontSee('Data kelulusan belum tersedia.');

        $this->actingAs($pembimbing->user)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertViewHas('kelulusanDashboard', fn (array $data) => $data['jumlah'] === ['belum lulus' => 0, 'lulus' => 1, 'selesai' => 0]
                && collect($data['mahasiswa'])->pluck('nama_mahasiswa')->all() === ['Mahasiswa Sendiri'])
            ->assertSee('Mahasiswa Sendiri')
            ->assertDontSee('Mahasiswa Dosen Lain')
            ->assertDontSee('Mahasiswa Ditolak')
            ->assertDontSee('Data kelulusan belum tersedia.');

        $dosenTanpaProfil = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($dosenTanpaProfil)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pengajuan skripsi.')
            ->assertDontSee('Data kelulusan belum tersedia.');
    }
}
