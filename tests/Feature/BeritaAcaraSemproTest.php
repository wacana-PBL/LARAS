<?php

namespace Tests\Feature;

use App\Mail\BeritaAcaraTerbitMail;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeritaAcaraSemproTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menerbitkan_berita_acara_seminar_proposal(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        Mail::fake();

        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        $jadwal = Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id,
            'pembimbing_hadir' => false,
            'lokasi_jadwal' => 'Ruang 3.2',
            'tanggal_jadwal' => '2026-12-20',
        ]);
        $panel = [Dosen::factory()->create(), Dosen::factory()->create(), Dosen::factory()->create()];
        foreach ($panel as $index => $dosen) {
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS['penguji '.($index + 1)];
            $sempro->update([$idColumn => $dosen->id, $statusColumn => 'pending']);
        }
        $kriteria = $sempro->penilaians()->create([
            'kriteria_penilaian' => 'Metodologi',
            'bobot_penilaian' => 100,
            'id_jadwal' => $jadwal->id,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.berita-acara'))
            ->assertOk()->assertSee('Seminar Proposal')->assertSee('Belum lengkap');
        $this->postJson(route('admin.berita-acara.draft', $sempro))
            ->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
        $this->assertDatabaseEmpty('berita_acaras');

        foreach ([80, 90, 85] as $index => $nilai) {
            $kriteria->details()->create([
                'id_dosen' => $panel[$index]->id,
                'id_pengajuan' => $sempro->id,
                'nilai_skor' => $nilai,
                'jenis_penilaian' => 'a',
                'status_kelulusan' => $index === 2 ? 'lulus bersyarat' : 'lulus',
                'catatan_revisi' => $index === 2 ? 'Perbaiki Bab 3.' : '',
            ]);
        }

        $this->post(route('admin.berita-acara.draft', $sempro))
            ->assertRedirect()->assertSessionHasNoErrors();

        $berita = $sempro->beritaAcara()->firstOrFail();
        $this->assertSame('draft', $berita->status);
        $this->assertStringStartsWith('BA-SEMPRO-', $berita->nomor);
        $this->assertSame('85.00', $berita->nilai_akhir);
        $pdf = Storage::disk('local')->get($berita->file_path);
        $this->assertStringContainsString('BERITA ACARA PROPOSAL SKRIPSI', $pdf);
        $this->assertStringContainsString('F3', $pdf);
        $this->assertStringContainsString('Ketua / Penguji - 1', $pdf);
        $this->assertStringContainsString('Pembimbing - 1', $pdf);
        $this->assertStringContainsString($sempro->mahasiswa->nim, $pdf);
        $this->assertStringContainsString('Minggu, tanggal 20, bulan Desember, tahun 2026', $pdf);
        $this->assertStringContainsString('DRAF', $pdf);
        Mail::assertNothingSent();

        $preview = $this->get(route('admin.berita-acara.preview', $sempro))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $preview->headers->get('content-disposition'));

        $this->post(route('admin.berita-acara.publish', $sempro))
            ->assertRedirect()->assertSessionHasNoErrors();

        $berita->refresh();
        $this->assertSame('terbit', $berita->status);

        Mail::assertSent(BeritaAcaraTerbitMail::class, function (BeritaAcaraTerbitMail $mail) use ($sempro, $berita) {
            return $mail->hasTo($sempro->mahasiswa->user->email)
                && $mail->berita->nomor === $berita->nomor
                && count($mail->attachments()) === 1
                && str_contains($mail->render(), 'Berita Acara Seminar Proposal')
                && str_contains($mail->render(), $sempro->mahasiswa->nama_mahasiswa);
        });
        $this->get(route('admin.berita-acara.download', $sempro))
            ->assertOk()->assertDownload($berita->nomor.'.pdf');

        $this->post(route('admin.berita-acara.email', $sempro))
            ->assertRedirect()->assertSessionHasNoErrors();
        Mail::assertSent(BeritaAcaraTerbitMail::class, 2);
    }
}
