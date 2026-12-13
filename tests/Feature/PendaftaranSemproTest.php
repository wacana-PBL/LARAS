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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendaftaranSemproTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_mengisi_mahasiswa_dari_pengajuan_logbook_lama(): void
    {
        $migration = require database_path('migrations/2026_12_08_000001_add_student_to_konsultasis.php');
        $migration->down();
        $bimbingan = Pengajuan::factory()->create();
        $konsultasi = Konsultasi::factory()->create(['id_pengajuan' => $bimbingan->id]);

        $migration->up();

        $this->assertSame($bimbingan->id_mahasiswa, $konsultasi->fresh()->mahasiswa->id);
    }

    public function test_dua_konsultasi_ditolak_dan_tepat_tiga_disetujui_bisa_mendaftar(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $mahasiswa = Mahasiswa::factory()->create();
        $pembimbing = Dosen::factory()->create();
        $bimbingan = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'pembimbing',
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'pending',
        ]);
        $data = [
            'id_pengajuan' => $bimbingan->id, 'id_dosen' => $pembimbing->id,
            'status_logbook' => 'approved', 'status_approval' => 'approved', 'status_presensi' => 'hadir',
        ];
        Konsultasi::factory()->count(2)->create($data);
        Konsultasi::factory()->create(array_replace($data, ['status_presensi' => 'tidak_hadir']));
        $draft = Konsultasi::factory()->create(array_replace($data, ['status_approval' => 'pending', 'status_logbook' => 'submitted']));
        $url = route('mahasiswa.pendaftaran.sempro.store');
        $form = fn () => [
            'judul_penelitian' => 'Judul proposal',
            'versi_dokumen' => '1',
            'file' => UploadedFile::fake()->create('proposal.pdf', 20, 'application/pdf'),
        ];

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pendaftaran.sempro'))
            ->assertOk()
            ->assertSee('2 / 3')
            ->assertSee('Kamu belum pernah mendaftar Sempro.')
            ->assertDontSee('Daftar Sempro');
        $this->postJson($url, $form())->assertUnprocessable()->assertJsonValidationErrors('konsultasi');
        $this->assertDatabaseEmpty('dokumens');

        $this->actingAs($pembimbing->user)->patch(route('dosen.logbook.review', $draft), [
            'status_approval' => 'approved',
        ])->assertRedirect();

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pendaftaran.sempro'))
            ->assertOk()->assertSee('3 / 3')->assertSee('Daftar Sempro');
        $dokumen = $this->postJson($url, $form())->assertCreated()->json('data');
        Storage::disk('local')->assertExists($dokumen['file_path']);
        $this->assertDatabaseHas('pengajuans', [
            'id' => $dokumen['id_pengajuan'], 'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal',
        ]);
        $this->get(route('mahasiswa.pendaftaran.sempro'))
            ->assertOk()
            ->assertSee('proposal.pdf')
            ->assertSee('Belum diverifikasi');

        $this->post(route('mahasiswa.logbook.store'), [
            'id_pengajuan' => $bimbingan->id, 'tanggal_konsultasi' => '2026-12-08',
            'metode_konsultasi' => 'online', 'catatan_progress' => 'Pembahasan revisi', 'intent' => 'draft',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('konsultasis', [
            'id_pengajuan' => $bimbingan->id, 'id_mahasiswa' => $mahasiswa->id, 'status_logbook' => 'draft',
        ]);
    }

    public function test_mahasiswa_melihat_riwayat_dan_hasil_verifikasi_milik_sendiri(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $terdahulu = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'judul_penelitian' => 'Proposal Sebelumnya',
            'is_active' => false,
        ]);
        $terbaru = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'judul_penelitian' => 'Proposal Terbaru',
        ]);
        $berkasLama = Dokumen::factory()->for($terdahulu, 'pengajuan')->create([
            'kategori_dokumen' => 'seminar_proposal',
            'nama_file' => 'proposal-lama.pdf',
        ]);
        $berkasBaru = Dokumen::factory()->for($terbaru, 'pengajuan')->create([
            'kategori_dokumen' => 'seminar_proposal',
            'nama_file' => 'proposal-revisi.pdf',
        ]);
        $pengajuanLain = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'judul_penelitian' => 'Proposal Mahasiswa Lain',
        ]);
        Dokumen::factory()->for($pengajuanLain, 'pengajuan')->create([
            'kategori_dokumen' => 'seminar_proposal',
            'nama_file' => 'proposal-mahasiswa-lain.pdf',
        ]);
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'bimbingan',
            'judul_penelitian' => 'Judul Pengajuan Bimbingan',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patchJson(route('admin.dokumen.verify', $berkasLama), [
            'status_verifikasi' => 'ditolak',
            'alasan_verifikasi' => 'Lampiran belum lengkap.',
        ])->assertOk();
        $this->patchJson(route('admin.dokumen.verify', $berkasBaru), [
            'status_verifikasi' => 'diterima',
        ])->assertOk();

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pendaftaran.sempro'))
            ->assertOk()
            ->assertSeeInOrder([
                'Riwayat Pendaftaran',
                'Proposal Terbaru',
                'proposal-revisi.pdf',
                'Diterima',
                'Proposal Sebelumnya',
                'proposal-lama.pdf',
                'Ditolak',
                'Lampiran belum lengkap.',
            ])
            ->assertDontSee('Proposal Mahasiswa Lain')
            ->assertDontSee('proposal-mahasiswa-lain.pdf')
            ->assertDontSee('Judul Pengajuan Bimbingan');
    }
}
