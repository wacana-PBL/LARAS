<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SemproAdminVisibilityAndPlottingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('q', 32))]);
        $this->withoutVite();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{mahasiswa: Mahasiswa, dosen: Dosen, bimbingan: Pengajuan}
     */
    private function siapkanBimbinganDisetujui(string $nama, string $nim, bool $accPembimbing = true, int $jumlahKonsultasi = 3): array
    {
        $mahasiswa = Mahasiswa::factory()->create([
            'nama_mahasiswa' => $nama,
            'nim' => $nim,
            'program_studi' => 'Teknik Informatika',
        ]);
        $dosen = Dosen::factory()->create([
            'nama_dosen' => 'Pembimbing '.$nama,
            'kuota_bimbingan' => 10,
        ]);

        $bimbingan = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => $accPembimbing ? 'approved' : 'pending',
            'is_active' => true,
            'judul_penelitian' => 'Topik '.$nama,
            'semester' => 7,
            'tahun_ajaran' => 2026,
            'usulan_dosen_pembimbing' => [$dosen->nama_dosen],
            'id_pembimbing' => $dosen->id,
            'status_pembimbing' => $accPembimbing ? 'diterima' : 'pending',
        ]);

        Konsultasi::factory()->count($jumlahKonsultasi)->create([
            'id_pengajuan' => $bimbingan->id,
            'id_mahasiswa' => $mahasiswa->id,
            'id_dosen' => $dosen->id,
            'status_approval' => 'approved',
            'status_logbook' => 'approved',
            'status_presensi' => 'hadir',
        ]);

        return compact('mahasiswa', 'dosen', 'bimbingan');
    }

    public function test_dua_mahasiswa_daftar_sempro_mempertahankan_persetujuan_pembimbing_dan_status_dokumen_terpisah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ['mahasiswa' => $m1, 'dosen' => $d1] = $this->siapkanBimbinganDisetujui('Siti Pertama', '2507418001');
        ['mahasiswa' => $m2, 'dosen' => $d2] = $this->siapkanBimbinganDisetujui('Budi Kedua', '2507418002');

        $this->actingAs($m1->user)
            ->post(route('mahasiswa.pendaftaran.sempro.store'), [
                'judul_penelitian' => 'Proposal Sempro Siti Pertama',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($m2->user)
            ->post(route('mahasiswa.pendaftaran.sempro.store'), [
                'judul_penelitian' => 'Proposal Sempro Budi Kedua',
                'versi_dokumen' => 'v1',
                'file' => UploadedFile::fake()->create('proposal-budi-v1.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $semproM1 = Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->sole();
        $semproM2 = Pengajuan::where('id_mahasiswa', $m2->id)->where('jenis_pengajuan', 'seminar proposal')->sole();

        $this->assertSame('pending', $semproM1->status_pengajuan);
        $this->assertSame('diterima', $semproM1->status_pembimbing);
        $this->assertSame($d1->id, $semproM1->id_pembimbing);

        $this->assertSame('pending', $semproM2->status_pengajuan);
        $this->assertSame('diterima', $semproM2->status_pembimbing);
        $this->assertSame($d2->id, $semproM2->id_pembimbing);

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(2, $dashboard->viewData('counts')['pending']);

        $verifikasi = $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk();
        $this->assertSame(2, $verifikasi->viewData('pengajuans')->total());
        $verifikasi->assertSee('Siti Pertama')
            ->assertSee('Proposal Sempro Siti Pertama')
            ->assertSee('Budi Kedua')
            ->assertSee('Proposal Sempro Budi Kedua');

        // Unggah dokumen revisi tidak menggandakan Pengajuan dan tidak merusak status_pembimbing,
        // sementara status verifikasi berkas tetap diproses terpisah di tabel dokumens.
        $this->actingAs($m2->user)
            ->post(route('mahasiswa.pendaftaran.sempro.store'), [
                'judul_penelitian' => 'Proposal Sempro Budi Kedua',
                'versi_dokumen' => 'v2',
                'file' => UploadedFile::fake()->create('proposal-budi-v2.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, Pengajuan::where('id_mahasiswa', $m2->id)->where('jenis_pengajuan', 'seminar proposal')->count());
        $this->assertSame('diterima', $semproM2->fresh()->status_pembimbing);
        $this->assertSame('pending', $semproM2->fresh()->status_pengajuan);

        $dokumenTerbaru = $semproM2->dokumen()->latest('id')->firstOrFail();
        $this->assertSame('belum diverifikasi', $dokumenTerbaru->status_verifikasi);

        $this->actingAs($admin)
            ->patchJson(route('admin.dokumen.verify', $dokumenTerbaru), ['status_verifikasi' => 'diterima'])
            ->assertOk()
            ->assertJsonPath('data.status_verifikasi', 'diterima');
        $this->assertSame('pending', $semproM2->fresh()->status_pengajuan);
    }

    public function test_pending_pembimbing_sah_tetap_diblokir_dan_dashboard_selaras_dengan_antrean(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ['mahasiswa' => $m1, 'dosen' => $d1] = $this->siapkanBimbinganDisetujui('Siti Menunggu ACC', '2507418011', accPembimbing: false);
        ['mahasiswa' => $m2] = $this->siapkanBimbinganDisetujui('Budi Siap Verifikasi', '2507418012', accPembimbing: true);

        $this->actingAs($m1->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Sempro Menunggu Pembimbing',
        ])->assertRedirect();

        $this->actingAs($m2->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Sempro Sudah ACC Pembimbing',
        ])->assertRedirect();

        $semproM1 = Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->sole();
        $this->assertSame('pending', $semproM1->status_pembimbing);

        // Sebelum pembimbing ACC: M1 diblokir dari antrean admin maupun hitungan dashboard admin.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('counts', fn (array $counts) => $counts['pending'] === 1);
        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk()
            ->assertViewHas('pengajuans', fn ($paginator) => $paginator->total() === 1)
            ->assertSee('Budi Siap Verifikasi')
            ->assertDontSee('Siti Menunggu ACC');

        $this->actingAs($m1->user)->get(route('mahasiswa.pendaftaran.sempro'))->assertOk()
            ->assertSee('Menunggu ACC Pembimbing');
        $this->actingAs($m1->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('MENUNGGU ACC PEMBIMBING');

        // Setelah pembimbing M1 menyetujui penugasan, barulah dashboard & verifikasi keduanya menjadi 2.
        $this->actingAs($d1->user)
            ->patch(route('dosen.pengajuan.keputusan', $semproM1), ['status_plotting' => 'diterima'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('counts', fn (array $counts) => $counts['pending'] === 2);
        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk()
            ->assertViewHas('pengajuans', fn ($paginator) => $paginator->total() === 2)
            ->assertSee('Siti Menunggu ACC')
            ->assertSee('Budi Siap Verifikasi');

        $this->actingAs($m1->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('MENUNGGU VERIFIKASI');
    }

    public function test_pengajuan_nonaktif_tersaring_dari_antrean_dan_dashboard_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create();

        $mAktif = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Aktif']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mAktif->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
            'is_active' => true,
            'id_pembimbing' => $dosen->id,
            'status_pembimbing' => 'diterima',
            'judul_penelitian' => 'Sempro Aktif Tampil',
        ]);

        $mNonaktifNull = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Nonaktif Null']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mNonaktifNull->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'is_active' => false,
            'id_pembimbing' => null,
            'status_pembimbing' => null,
            'judul_penelitian' => 'Pengajuan Nonaktif Tanpa Pembimbing',
        ]);

        $mNonaktifDiterima = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Nonaktif Diterima']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mNonaktifDiterima->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
            'is_active' => false,
            'id_pembimbing' => $dosen->id,
            'status_pembimbing' => 'diterima',
            'judul_penelitian' => 'Sempro Nonaktif Diterima',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('counts', fn (array $counts) => $counts['pending'] === 1);

        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk()
            ->assertViewHas('pengajuans', fn ($paginator) => $paginator->total() === 1)
            ->assertSee('Mahasiswa Aktif')
            ->assertDontSee('Mahasiswa Nonaktif Null')
            ->assertDontSee('Mahasiswa Nonaktif Diterima');
    }

    public function test_pencarian_dan_filter_plotting_berjalan_server_side_melintasi_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create();
        $baseTime = Carbon::create(2026, 12, 14, 8, 0, 0);

        $m1 = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Andi Sempro Pertama', 'nim' => '2507418021']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $m1->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
            'is_active' => true,
            'judul_penelitian' => 'Deteksi Anomali Sempro Andi',
            'id_pembimbing' => null,
            'status_pembimbing' => null,
            'created_at' => $baseTime->copy()->addMinutes(1),
            'updated_at' => $baseTime->copy()->addMinutes(1),
        ]);

        // 11 sempro lain lebih baru + 1 pembimbing lebih baru => total 13 baris aktif (Andi berada di halaman 2 tanpa filter).
        for ($i = 2; $i <= 12; $i++) {
            $m = Mahasiswa::factory()->create(['nama_mahasiswa' => sprintf('Zaki Sempro %02d', $i), 'nim' => sprintf('2507418%03d', $i + 20)]);
            Pengajuan::factory()->create([
                'id_mahasiswa' => $m->id,
                'jenis_pengajuan' => 'seminar proposal',
                'status_pengajuan' => 'pending',
                'is_active' => true,
                'judul_penelitian' => 'Judul Sempro Zaki '.$i,
                'id_pembimbing' => $dosen->id,
                'status_pembimbing' => 'diterima',
                'created_at' => $baseTime->copy()->addMinutes($i * 2),
                'updated_at' => $baseTime->copy()->addMinutes($i * 2),
            ]);
        }

        $mBimbingan = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Bima Bimbingan Terbaru', 'nim' => '2507418099']);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mBimbingan->id,
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'judul_penelitian' => 'Judul Bimbingan Bima',
            'id_pembimbing' => $dosen->id,
            'status_pembimbing' => 'diterima',
            'created_at' => $baseTime->copy()->addMinutes(50),
            'updated_at' => $baseTime->copy()->addMinutes(50),
        ]);

        // Halaman 1 default hanya menampilkan 10 item terbaru (Andi ada di halaman 2).
        $defaultPage1 = $this->actingAs($admin)->get(route('admin.plotting'))->assertOk();
        $this->assertSame(13, $defaultPage1->viewData('pengajuans')->total());
        $defaultPage1->assertDontSee('Andi Sempro Pertama');

        // Filter jenis=seminar proposal + page=2 menemukan Andi serta menjaga query string pada pagination.
        $semproPage1 = $this->actingAs($admin)->get(route('admin.plotting', ['jenis' => 'seminar proposal']))->assertOk();
        $this->assertSame(12, $semproPage1->viewData('pengajuans')->total());
        $semproPage1->assertDontSee('Bima Bimbingan Terbaru')
            ->assertSee('page=2', false)
            ->assertSee('jenis=seminar', false);

        $this->actingAs($admin)->get(route('admin.plotting', ['jenis' => 'seminar proposal', 'page' => 2]))
            ->assertOk()
            ->assertSee('Andi Sempro Pertama');

        // Filter status=unassigned langsung mengangkat Andi ke halaman 1.
        $this->actingAs($admin)->get(route('admin.plotting', ['status' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('pengajuans', fn ($paginator) => $paginator->total() === 1)
            ->assertSee('Andi Sempro Pertama');

        // Pencarian case-insensitive menembus halaman 2 tanpa filter.
        $this->actingAs($admin)->get(route('admin.plotting', ['q' => 'andi sempro']))
            ->assertOk()
            ->assertViewHas('pengajuans', fn ($paginator) => $paginator->total() === 1)
            ->assertSee('Andi Sempro Pertama');

        // Urutkan nama A-Z menempatkan Andi Sempro Pertama pada halaman 1.
        $this->actingAs($admin)->get(route('admin.plotting', ['sort' => 'nama-asc']))
            ->assertOk()
            ->assertSee('Andi Sempro Pertama');

        // Parameter query malformed array tidak memicu error 500.
        $this->actingAs($admin)->get('/admin/plotting?q[]=bad&jenis[]=bad&status[]=bad&sort[]=bad')->assertOk();
    }

    public function test_ownership_otorisasi_dan_duplikasi_pengajuan_sempro_terjaga(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ['mahasiswa' => $m1, 'dosen' => $d1] = $this->siapkanBimbinganDisetujui('Siti Pemilik', '2507418051');
        ['mahasiswa' => $m2, 'dosen' => $d2] = $this->siapkanBimbinganDisetujui('Budi Lainnya', '2507418052');
        $tanpaProfil = User::factory()->create(['role' => 'mahasiswa']);

        // Guest dan non-mahasiswa ditolak pada endpoint daftar sempro.
        $this->post(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Tamu'])->assertRedirect(route('login'));
        $this->actingAs($admin)->post(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Admin'])->assertForbidden();
        $this->actingAs($d1->user)->post(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Dosen'])->assertForbidden();
        $this->actingAs($tanpaProfil)->post(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Orphan'])->assertForbidden();

        // Payload sisipan milik mahasiswa lain / auto-approved / ganti pembimbing diabaikan.
        $this->actingAs($m1->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Asli Siti',
            'id_mahasiswa' => $m2->id,
            'status_pengajuan' => 'approved',
            'id_pembimbing' => $d2->id,
            'status_pembimbing' => 'ditolak',
        ])->assertRedirect()->assertSessionHas('success');

        $semproM1 = Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->sole();
        $this->assertSame($d1->id, $semproM1->id_pembimbing);
        $this->assertSame('diterima', $semproM1->status_pembimbing);
        $this->assertSame('pending', $semproM1->status_pengajuan);
        $this->assertSame(0, Pengajuan::where('id_mahasiswa', $m2->id)->where('jenis_pengajuan', 'seminar proposal')->count());

        // Duplicate submit tanpa berkas ditolak oleh kedua endpoint tanpa membuat baris ganda.
        $this->actingAs($m1->user)
            ->post(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Duplikat Web'])
            ->assertRedirect()
            ->assertSessionHasErrors('pendaftaran');
        $this->actingAs($m1->user)
            ->postJson(route('mahasiswa.pendaftaran.sempro.store'), ['judul_penelitian' => 'Duplikat JSON'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pendaftaran');
        $this->actingAs($m1->user)
            ->postJson(route('mahasiswa.create.pengajuan.pembimbing'), [
                'jenis_pengajuan' => 'seminar proposal',
                'semester' => '7',
                'tahun_ajaran' => '2026',
                'status_pengajuan' => 'pending',
                'judul_penelitian' => 'Duplikat Endpoint Pembimbing',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pendaftaran');
        $this->assertSame(1, Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->count());

        // Upload berkas pada sempro yang sudah aktif hanya menambah Dokumen tanpa menggandakan Pengajuan.
        $this->actingAs($m1->user)->postJson(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Asli Siti',
            'versi_dokumen' => 'v1',
            'file' => UploadedFile::fake()->create('proposal-siti.pdf', 20, 'application/pdf'),
        ])->assertCreated();
        $this->assertSame(1, Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->count());
        $this->assertSame(1, Dokumen::where('id_pengajuan', $semproM1->id)->count());

        // Non-admin ditolak di halaman admin, dan dosen luar panel ditolak memutuskan penugasan.
        $this->actingAs($m1->user)->get(route('admin.verifikasi'))->assertForbidden();
        $this->actingAs($m1->user)->get(route('admin.plotting'))->assertForbidden();
        $this->actingAs($d1->user)->get(route('admin.verifikasi'))->assertForbidden();
        $this->actingAs($d2->user)
            ->patch(route('dosen.pengajuan.keputusan', $semproM1), ['status_plotting' => 'ditolak'])
            ->assertForbidden();
    }

    public function test_daftar_ulang_setelah_ditolak_mengikuti_alur_existing_dan_menghormati_penolakan_pembimbing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ['mahasiswa' => $m1, 'dosen' => $d1] = $this->siapkanBimbinganDisetujui('Siti Ditolak Admin', '2507418061');
        ['mahasiswa' => $m2, 'dosen' => $d2] = $this->siapkanBimbinganDisetujui('Tono Ditolak Pembimbing', '2507418062');

        // 1) Ditolak oleh admin: pengajuan ulang mengganti baris aktif lama menjadi nonaktif dan tetap membawa ACC pembimbing.
        $this->actingAs($m1->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Pertama Siti',
        ])->assertRedirect();
        $semproAwalM1 = Pengajuan::where('id_mahasiswa', $m1->id)->where('jenis_pengajuan', 'seminar proposal')->sole();

        $this->actingAs($admin)->patch(route('admin.verifikasi.decide', $semproAwalM1), [
            'status_pengajuan' => 'rejected',
            'alasan_penolakan' => 'Perbaiki bab 1.',
        ])->assertRedirect();

        $this->actingAs($m1->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Revisi Siti',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertFalse((bool) $semproAwalM1->fresh()->is_active);
        $semproBaruM1 = Pengajuan::where('id_mahasiswa', $m1->id)
            ->where('jenis_pengajuan', 'seminar proposal')
            ->where('is_active', true)
            ->sole();
        $this->assertNotSame($semproAwalM1->id, $semproBaruM1->id);
        $this->assertSame('pending', $semproBaruM1->status_pengajuan);
        $this->assertSame('diterima', $semproBaruM1->status_pembimbing);
        $this->assertSame('Proposal Revisi Siti', $semproBaruM1->judul_penelitian);

        // 2) Ditolak oleh pembimbing: pengajuan ulang wajib menunggu ACC pembimbing kembali sebelum tampil di antrean admin.
        $this->actingAs($m2->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Pertama Tono',
        ])->assertRedirect();
        $semproAwalM2 = Pengajuan::where('id_mahasiswa', $m2->id)->where('jenis_pengajuan', 'seminar proposal')->sole();

        $this->actingAs($d2->user)->patch(route('dosen.pengajuan.keputusan', $semproAwalM2), [
            'status_plotting' => 'ditolak',
        ])->assertRedirect();

        $this->actingAs($m2->user)->post(route('mahasiswa.pendaftaran.sempro.store'), [
            'judul_penelitian' => 'Proposal Revisi Tono',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertFalse((bool) $semproAwalM2->fresh()->is_active);
        $semproBaruM2 = Pengajuan::where('id_mahasiswa', $m2->id)
            ->where('jenis_pengajuan', 'seminar proposal')
            ->where('is_active', true)
            ->sole();
        $this->assertSame('pending', $semproBaruM2->status_pengajuan);
        $this->assertSame('pending', $semproBaruM2->status_pembimbing);

        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk()
            ->assertSee('Proposal Revisi Siti')
            ->assertDontSee('Proposal Revisi Tono');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('counts', fn (array $counts) => $counts['pending'] === 1);
    }
}
