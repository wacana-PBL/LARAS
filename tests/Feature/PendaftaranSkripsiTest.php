<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\PersyaratanSkripsi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PendaftaranSkripsiTest extends TestCase
{
    use RefreshDatabase;

    private function sempro(int $jumlah = 13): Pengajuan
    {
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal', 'status_pengajuan' => 'approved',
            'is_active' => true, 'status_pembimbing' => 'diterima',
            'id_pembimbing' => Dosen::factory(), 'semester' => '7', 'tahun_ajaran' => '2026',
            'judul_penelitian' => 'Judul resmi sempro',
        ]);
        $sempro->beritaAcara()->create([
            'nomor' => 'BA-'.$sempro->id, 'status' => 'terbit', 'keputusan' => 'lulus', 'nilai_akhir' => 85,
        ]);
        if ($jumlah > 0) {
            Konsultasi::factory()->count($jumlah)->create([
                'id_pengajuan' => $sempro->id, 'id_mahasiswa' => $sempro->id_mahasiswa,
                'id_dosen' => $sempro->id_pembimbing, 'status_approval' => 'approved',
                'status_logbook' => 'approved', 'status_presensi' => 'hadir',
            ]);
        }

        return $sempro;
    }

    #[TestWith([12, false])]
    #[TestWith([13, true])]
    #[TestWith([14, true])]
    public function test_boundary_get_dashboard_dan_post_konsisten(int $jumlah, bool $boleh): void
    {
        $sempro = $this->sempro($jumlah);
        $this->actingAs($sempro->mahasiswa->user);
        $page = $this->get(route('mahasiswa.pendaftaran.skripsi'))->assertOk()
            ->assertSee($jumlah.' / 13 bimbingan valid total, termasuk seminar proposal.')
            ->assertSee('Judul resmi sempro');
        $dashboard = $this->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('Status Pengajuan Sempro')->assertSee($jumlah.' / 13');

        if (! $boleh) {
            $page->assertDontSee('id="form-pendaftaran-skripsi"', false);
            $this->assertMatchesRegularExpression('/id="skripsi-daftar"\s+disabled/', $page->getContent());
            $dashboard->assertSee($jumlah.' / 13 bimbingan valid total, termasuk seminar proposal.');
            $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'))->assertUnprocessable()
                ->assertJsonValidationErrors('pendaftaran');
            $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);

            return;
        }

        $page->assertSee('id="form-pendaftaran-skripsi"', false)->assertSee('notif-konfirmasi-sidang');
        $dashboard->assertSee('Siap mendaftar sidang skripsi');
        $this->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertRedirect(route('mahasiswa.pendaftaran.skripsi'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengajuans', [
            'jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $sempro->id_mahasiswa,
            'semester' => '7', 'tahun_ajaran' => '2026', 'judul_penelitian' => 'Judul resmi sempro',
            'id_pembimbing' => $sempro->id_pembimbing, 'status_pembimbing' => 'diterima',
            'status_pengajuan' => 'pending', 'is_active' => true,
        ]);
        $this->assertDatabaseEmpty('jadwals');
        $this->assertDatabaseEmpty('dokumens');
    }

    #[TestWith(['approved', 'approved', 'hadir', true])]
    #[TestWith(['approved', 'approved', null, true])]
    #[TestWith(['approved', 'approved', 'pending', true])]
    #[TestWith(['approved', 'approved', 'tidak_hadir', false])]
    #[TestWith(['pending', 'approved', 'hadir', false])]
    #[TestWith(['rejected', 'approved', 'hadir', false])]
    #[TestWith(['approved', 'submitted', 'hadir', false])]
    #[TestWith(['approved', 'draft', 'hadir', false])]
    #[TestWith(['approved', 'rejected', 'hadir', false])]
    public function test_filter_status_bimbingan_total(string $approval, string $logbook, ?string $presensi, bool $valid): void
    {
        $sempro = $this->sempro(12);
        if ($presensi === null) {
            // Hanya fixture ini meniru schema legacy; migration aplikasi tetap NOT NULL.
            Schema::table('konsultasis', fn (Blueprint $table) => $table->string('status_presensi')->nullable()->change());
        }
        Konsultasi::factory()->create([
            'id_pengajuan' => $sempro->id, 'id_mahasiswa' => $sempro->id_mahasiswa,
            'id_dosen' => $sempro->id_pembimbing, 'status_approval' => $approval,
            'status_logbook' => $logbook, 'status_presensi' => $presensi,
        ]);

        $kesiapan = app(PersyaratanSkripsi::class)->periksa($sempro->mahasiswa);

        $this->assertSame($valid ? 13 : 12, $kesiapan['jumlah_konsultasi']);
        $this->assertSame($valid, $kesiapan['boleh_daftar']);
    }

    #[TestWith(['draft', 'lulus', 'diterima', 'sempro'])]
    #[TestWith(['terbit', 'tidak lulus', 'diterima', 'sempro'])]
    #[TestWith(['terbit', 'lulus', 'pending', 'acc_pembimbing'])]
    #[TestWith(['terbit', 'lulus', 'ditolak', 'acc_pembimbing'])]
    public function test_syarat_ba_dan_pembimbing_memblokir_get_post_dan_generic(string $status, string $keputusan, string $acc, string $kode): void
    {
        $sempro = $this->sempro();
        $sempro->beritaAcara->update(['status' => $status, 'keputusan' => $keputusan]);
        $sempro->update(['status_pembimbing' => $acc]);
        $this->actingAs($sempro->mahasiswa->user);
        $catatan = app(PersyaratanSkripsi::class)->periksa($sempro->mahasiswa)['syarat'][$kode]['catatan'];

        $this->get(route('mahasiswa.pendaftaran.skripsi'))->assertOk()->assertSee($catatan)
            ->assertDontSee('id="form-pendaftaran-skripsi"', false);
        $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'))->assertUnprocessable()
            ->assertJsonPath('errors.pendaftaran.0', $catatan);
        $this->postJson(route('mahasiswa.create.pengajuan.pembimbing'), ['jenis_pengajuan' => 'sidang skripsi'])
            ->assertUnprocessable()->assertJsonPath('errors.pendaftaran.0', $catatan);
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
    }

    public function test_post_memeriksa_ulang_setelah_get_dan_tidak_mempercayai_payload(): void
    {
        $sempro = $this->sempro();
        $lain = Mahasiswa::factory()->create();
        $this->actingAs($sempro->mahasiswa->user)->get(route('mahasiswa.pendaftaran.skripsi'))
            ->assertOk()->assertSee('id="form-pendaftaran-skripsi"', false);
        $sempro->konsultasi()->first()->update(['status_presensi' => 'tidak_hadir']);

        $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'), ['id_mahasiswa' => $lain->id, 'syarat' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
    }

    #[TestWith(['lulus', true])]
    #[TestWith(['lulus bersyarat', true])]
    #[TestWith(['tidak lulus', false])]
    public function test_keputusan_ba_resmi_menentukan_kelayakan_tanpa_mengubah_riwayat(string $keputusan, bool $boleh): void
    {
        $sempro = $this->sempro();
        $sempro->beritaAcara->update(['keputusan' => $keputusan]);
        $this->actingAs($sempro->mahasiswa->user);

        $this->get(route('mahasiswa.pendaftaran.skripsi'))->assertOk()
            ->assertViewHas('syarat', fn ($syarat) => $syarat['sempro']['terpenuhi'] === $boleh);
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee(ucfirst($keputusan));
        if ($boleh) {
            $this->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('pengajuans', ['id_mahasiswa' => $sempro->id_mahasiswa, 'jenis_pengajuan' => 'sidang skripsi']);
        } else {
            $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'))->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
            $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
        }
        $this->assertSame($keputusan, $sempro->beritaAcara->fresh()->keputusan);
        $this->assertSame('terbit', $sempro->beritaAcara->fresh()->status);
    }

    public function test_mahasiswa_lain_tidak_bisa_memakai_kelayakan_pemilik_sempro(): void
    {
        $sempro = $this->sempro();
        $lain = Mahasiswa::factory()->create();
        $this->actingAs($lain->user)->postJson(route('mahasiswa.pendaftaran.skripsi.store'), ['id_mahasiswa' => $sempro->id_mahasiswa])
            ->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->postJson(route('mahasiswa.create.pengajuan.pembimbing'), ['jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $sempro->id_mahasiswa])
            ->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
    }

    #[TestWith(['mahasiswa.pendaftaran.skripsi.store'])]
    #[TestWith(['mahasiswa.create.pengajuan.pembimbing'])]
    public function test_nim_otomatis_dari_profil_di_halaman_dan_dialog_tidak_dapat_diganti_payload(string $endpoint): void
    {
        $sempro = $this->sempro();
        $sempro->mahasiswa->update(['nim' => 'QA-NIM-PEMILIK']);
        $lain = Mahasiswa::factory()->create(['nim' => 'QA-NIM-LAIN']);

        $this->actingAs($sempro->mahasiswa->user)->get(route('mahasiswa.pendaftaran.skripsi', [
            'id_mahasiswa' => $lain->id, 'nim' => 'QA-NIM-LAIN',
        ]))->assertOk()->assertSee('NIM: QA-NIM-PEMILIK')->assertDontSee('QA-NIM-LAIN')
            ->assertDontSee('name="nim"', false);
        $this->post(route($endpoint), [
            'jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $lain->id, 'nim' => 'QA-NIM-LAIN',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengajuans', ['jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $sempro->id_mahasiswa]);
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $lain->id]);
        $this->assertSame('QA-NIM-PEMILIK', $sempro->mahasiswa->fresh()->nim);
        $this->assertSame('QA-NIM-LAIN', $lain->fresh()->nim);
    }

    public function test_generic_memakai_identitas_dan_metadata_server_serta_menolak_duplikat_lintas_endpoint(): void
    {
        $sempro = $this->sempro();
        $lain = Mahasiswa::factory()->create();
        $this->actingAs($sempro->mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), [
            'jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $lain->id,
            'judul_penelitian' => 'Judul palsu', 'semester' => '1', 'tahun_ajaran' => '1999',
            'status_pengajuan' => 'approved', 'id_pembimbing' => null,
        ])->assertRedirect(route('mahasiswa.pendaftaran.skripsi'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengajuans', [
            'jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $sempro->id_mahasiswa,
            'judul_penelitian' => 'Judul resmi sempro', 'semester' => '7', 'tahun_ajaran' => '2026',
            'status_pengajuan' => 'pending', 'id_pembimbing' => $sempro->id_pembimbing,
        ]);
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi', 'id_mahasiswa' => $lain->id]);
        $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'))->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->postJson(route('mahasiswa.create.pengajuan.pembimbing'), ['jenis_pengajuan' => 'sidang skripsi'])
            ->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->get(route('mahasiswa.pendaftaran.skripsi'))->assertOk()->assertSee('Pendaftaran sidang skripsi masih aktif.')
            ->assertDontSee('id="form-pendaftaran-skripsi"', false);
        $this->assertSame(1, Pengajuan::where('jenis_pengajuan', 'sidang skripsi')->count());
    }

    public function test_konsultasi_sempro_dan_pembimbing_legacy_dihitung_tanpa_duplikasi_atau_data_mahasiswa_lain(): void
    {
        $sempro = $this->sempro(3);
        $bimbingan = Pengajuan::factory()->create(['id_mahasiswa' => $sempro->id_mahasiswa, 'jenis_pengajuan' => 'pembimbing']);
        Konsultasi::factory()->count(10)->create([
            'id_pengajuan' => $bimbingan->id, 'id_mahasiswa' => null, 'id_dosen' => $sempro->id_pembimbing,
            'status_approval' => 'approved', 'status_logbook' => 'approved', 'status_presensi' => 'hadir',
        ]);
        $other = $this->sempro(14);

        $this->assertSame(13, app(PersyaratanSkripsi::class)->periksa($sempro->mahasiswa)['jumlah_konsultasi']);
        $this->actingAs($sempro->mahasiswa->user)->get(route('mahasiswa.pendaftaran.skripsi', ['id_mahasiswa' => $other->id_mahasiswa]))
            ->assertOk()->assertViewHas('mahasiswa', fn ($m) => $m->id === $sempro->id_mahasiswa);
        $this->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertRedirect()->assertSessionHasNoErrors();
    }

    #[TestWith(['pending', true, false])]
    #[TestWith(['approved', true, false])]
    #[TestWith(['rejected', true, true])]
    #[TestWith(['approved', false, true])]
    public function test_hanya_sidang_aktif_pending_atau_approved_memblokir(string $status, bool $aktif, bool $boleh): void
    {
        $sempro = $this->sempro();
        Pengajuan::factory()->create([
            'id_mahasiswa' => $sempro->id_mahasiswa, 'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => $status, 'is_active' => $aktif,
        ]);

        $this->assertSame($boleh, app(PersyaratanSkripsi::class)->periksa($sempro->mahasiswa)['boleh_daftar']);
    }

    public function test_tanpa_sempro_dan_tanpa_ba_tidak_dapat_mendaftar(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pendaftaran.skripsi'))->assertOk()
            ->assertDontSee('id="form-pendaftaran-skripsi"', false);
        $this->postJson(route('mahasiswa.pendaftaran.skripsi.store'))->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $sempro = $this->sempro();
        $sempro->beritaAcara->delete();
        $this->actingAs($sempro->mahasiswa->user)->postJson(route('mahasiswa.pendaftaran.skripsi.store'))
            ->assertUnprocessable()->assertJsonValidationErrors('pendaftaran');
        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
    }

    public function test_status_diterima_tanpa_identitas_pembimbing_tetap_diblokir(): void
    {
        $sempro = $this->sempro();
        $sempro->update(['id_pembimbing' => null]);

        $this->actingAs($sempro->mahasiswa->user)->postJson(route('mahasiswa.pendaftaran.skripsi.store'))
            ->assertUnprocessable()->assertJsonPath('errors.pendaftaran.0', 'Penugasan pembimbing seminar proposal belum diterima.');

        $this->assertDatabaseMissing('pengajuans', ['jenis_pengajuan' => 'sidang skripsi']);
    }

    public function test_guest_role_lain_dan_mahasiswa_tanpa_profil_tidak_dapat_mendaftar(): void
    {
        $this->get(route('mahasiswa.pendaftaran.skripsi'))->assertRedirect(route('login'));
        $this->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'dosen']))
            ->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'mahasiswa']))
            ->get(route('mahasiswa.pendaftaran.skripsi'))->assertForbidden();
        $this->post(route('mahasiswa.pendaftaran.skripsi.store'))->assertForbidden();

        $this->assertDatabaseEmpty('pengajuans');
    }
}
