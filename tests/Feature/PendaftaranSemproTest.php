<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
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
        $bimbingan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'pembimbing']);
        $bimbingan->plotting_dosen_pengajuan()->create(['role' => 'pembimbing', 'id_dosen' => $pembimbing->id]);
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
            ->assertOk()->assertSee('2 / 3')->assertDontSee('Daftar Sempro');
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

        $this->post(route('mahasiswa.logbook.store'), [
            'id_pengajuan' => $bimbingan->id, 'tanggal_konsultasi' => '2026-12-08',
            'metode_konsultasi' => 'online', 'catatan_progress' => 'Pembahasan revisi', 'intent' => 'draft',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('konsultasis', [
            'id_pengajuan' => $bimbingan->id, 'id_mahasiswa' => $mahasiswa->id, 'status_logbook' => 'draft',
        ]);
    }
}
