<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SidangSkripsiTest extends TestCase
{
    use RefreshDatabase;

    public function test_penilaian_panel_menyelesaikan_rekap_dan_admin_menerbitkan_pdf(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $sidang = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi']);
        Jadwal::factory()->create(['id_pengajuan' => $sidang->id, 'pembimbing_hadir' => true]);
        $panel = [];
        $updates = [];
        foreach (['penguji 1', 'penguji 2', 'penguji 3', 'pembimbing'] as $role) {
            $panel[$role] = Dosen::factory()->create();
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
            $updates[$idColumn] = $panel[$role]->id;
            $updates[$statusColumn] = 'pending';
        }
        $sidang->update($updates);
        $admin = User::factory()->create(['role' => 'admin']);
        $penilaian = route('dosen.penilaian.show', $sidang);
        $draft = route('admin.berita-acara.draft', $sidang);
        $terbit = route('admin.berita-acara.publish', $sidang);
        $unduh = route('admin.berita-acara.download', $sidang);

        $this->actingAs($admin)->get(route('admin.berita-acara'))->assertOk()->assertSee('Belum lengkap');
        $this->postJson($terbit)->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
        $this->postJson($draft)->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
        $this->get($unduh)->assertNotFound();
        $this->assertDatabaseEmpty('berita_acaras');

        $this->actingAs(Dosen::factory()->create()->user)->getJson($penilaian)->assertNotFound();
        $this->actingAs($panel['penguji 1']->user)->get(route('dosen.detail-penilaian'))->assertOk()->assertSee($sidang->judul_penelitian);
        $this->get($penilaian)->assertOk()->assertSee('Kualitas Konsep');
        $rubrikAwal = $this->getJson($penilaian)->assertOk()->json('data.rubrik');
        $this->postJson($penilaian, ['scores' => ['default-1' => 95], 'keputusan' => 'lulus'])
            ->assertUnprocessable()->assertJsonValidationErrors('scores');
        $this->assertDatabaseEmpty('detail__penilaians');

        foreach ($panel as $role => $dosen) {
            $this->actingAs($dosen->user);
            $rubrik = $role === 'penguji 2'
                ? $rubrikAwal
                : $this->getJson($penilaian)->assertOk()->json('data.rubrik');
            $bersyarat = $role === 'penguji 2';
            $scores = array_combine(array_keys($rubrik), $bersyarat ? [60, 60, 60, 60] : [100, 80, 70, 64]);
            $response = $this->postJson($penilaian, [
                'scores' => $scores,
                'keputusan' => $bersyarat ? 'lulus bersyarat' : 'lulus',
                'catatan_revisi' => $bersyarat ? 'Perbaiki analisis (Bab 4).' : null,
            ])->assertOk()->assertJsonPath('data.lengkap', $role === 'pembimbing');
            if ($role !== 'pembimbing') {
                $response->assertJsonPath('data.nilai_akhir', null);
            }
        }

        $this->assertDatabaseHas('penilaians', [
            'id_pengajuan' => $sidang->id, 'nilai_akhir' => 75, 'status_kelulusan' => 'lulus bersyarat',
        ]);
        $this->post($draft)->assertForbidden();
        $this->actingAs($admin)->postJson($terbit)->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
        $this->post($draft)->assertRedirect();
        $berita = $sidang->beritaAcara()->firstOrFail();
        $this->assertSame('draft', $berita->status);
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get($berita->file_path));
        $this->post($terbit)->assertRedirect();
        Storage::disk('local')->assertMissing($berita->file_path);
        $berita->refresh();
        $this->assertSame('terbit', $berita->status);
        $this->assertSame('75.00', $berita->nilai_akhir);
        $this->assertNotNull($berita->published_at);
        $this->assertStringContainsString('BERITA ACARA SIDANG SKRIPSI', Storage::disk('local')->get($berita->file_path));
        $this->get($unduh)->assertOk()->assertDownload($berita->nomor.'.pdf');
        $this->get(route('admin.berita-acara'))->assertOk()->assertSee('75.00')->assertSee('Lulus bersyarat');
        $this->actingAs($panel['penguji 1']->user)->postJson($penilaian, [
            'scores' => $scores, 'keputusan' => 'lulus',
        ])->assertConflict();
    }

    public function test_pembimbing_tanpa_presensi_tidak_ikut_menilai(): void
    {
        $sidang = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi']);
        Jadwal::factory()->create(['id_pengajuan' => $sidang->id, 'pembimbing_hadir' => false]);
        $pembimbing = Dosen::factory()->create();
        $sidang->update(['id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'pending']);
        $url = route('dosen.penilaian.show', $sidang);

        $this->actingAs($pembimbing->user)->getJson($url)->assertNotFound();
        foreach (['penguji 1', 'penguji 2', 'penguji 3'] as $role) {
            $dosen = Dosen::factory()->create();
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$role];
            $sidang->update([$idColumn => $dosen->id, $statusColumn => 'pending']);
            $keys = array_keys($this->actingAs($dosen->user)->getJson($url)->json('data.rubrik'));
            $this->postJson($url, ['scores' => array_fill_keys($keys, 90), 'keputusan' => 'lulus'])
                ->assertOk()->assertJsonPath('data.lengkap', $role === 'penguji 3');
        }
    }
}
