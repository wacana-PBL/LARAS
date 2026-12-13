<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JudulTawaran;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JudulTawaranDosenTest extends TestCase
{
    protected function setUp(): void
    {
        foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null,
            'logging.default' => 'null', 'app.key' => 'base64:'.base64_encode(str_repeat('j', 32))]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
    }

    /**
     * @return array<string, mixed>
     */
    private function formPembimbing(array $override = []): array
    {
        return [
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'semester' => '7',
            'tahun_ajaran' => '2026',
            ...$override,
        ];
    }

    public function test_dosen_dapat_menambah_mengubah_dan_menonaktifkan_judul_miliknya(): void
    {
        $dosen = Dosen::factory()->create();

        $this->actingAs($dosen->user)->get(route('dosen.judul-tawaran'))
            ->assertOk()
            ->assertSee('Belum ada judul yang Anda tawarkan.');

        $this->actingAs($dosen->user)->post(route('dosen.judul-tawaran.store'), [
            'judul' => 'Deteksi Hama Padi dengan CNN',
            'deskripsi' => 'Dataset citra daun.',
        ])->assertRedirect(route('dosen.judul-tawaran'))->assertSessionHasNoErrors();

        $judul = JudulTawaran::sole();
        $this->assertSame($dosen->id, $judul->id_dosen);
        $this->assertTrue($judul->is_active);

        $this->actingAs($dosen->user)->get(route('dosen.judul-tawaran.edit', $judul))
            ->assertOk()
            ->assertSee('Deteksi Hama Padi dengan CNN');

        $this->actingAs($dosen->user)->put(route('dosen.judul-tawaran.update', $judul), [
            'judul' => 'Deteksi Hama Padi dengan YOLO',
            'deskripsi' => '',
        ])->assertRedirect(route('dosen.judul-tawaran'));
        $this->assertSame('Deteksi Hama Padi dengan YOLO', $judul->fresh()->judul);

        $this->actingAs($dosen->user)->patch(route('dosen.judul-tawaran.status', $judul), ['is_active' => 0])
            ->assertRedirect(route('dosen.judul-tawaran'));
        $this->assertFalse($judul->fresh()->is_active);

        $this->actingAs($dosen->user)->get(route('dosen.judul-tawaran'))
            ->assertOk()
            ->assertSee('Deteksi Hama Padi dengan YOLO')
            ->assertSee('Nonaktif');
    }

    public function test_dosen_lain_dan_peran_lain_tidak_dapat_mengelola_judul(): void
    {
        $judul = JudulTawaran::factory()->create(['judul' => 'Judul Asli']);
        $dosenLain = Dosen::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();

        $this->actingAs($dosenLain->user)->get(route('dosen.judul-tawaran'))->assertOk()->assertDontSee('Judul Asli');
        $this->actingAs($dosenLain->user)->get(route('dosen.judul-tawaran.edit', $judul))->assertForbidden();
        $this->actingAs($dosenLain->user)->put(route('dosen.judul-tawaran.update', $judul), ['judul' => 'Dibajak'])->assertForbidden();
        $this->actingAs($dosenLain->user)->patch(route('dosen.judul-tawaran.status', $judul), ['is_active' => 0])->assertForbidden();
        $this->actingAs($mahasiswa->user)->post(route('dosen.judul-tawaran.store'), ['judul' => 'Dari mahasiswa'])->assertForbidden();

        $this->assertSame('Judul Asli', $judul->fresh()->judul);
        $this->assertTrue($judul->fresh()->is_active);
        $this->assertSame(1, JudulTawaran::count());
    }

    public function test_mahasiswa_memilih_judul_tawaran_mengusulkan_dosen_pemilik_dari_server(): void
    {
        $pemilik = Dosen::factory()->create(['nama_dosen' => 'Dosen Pemilik']);
        $dosenLain = Dosen::factory()->create(['nama_dosen' => 'Dosen Lain']);
        $judul = JudulTawaran::factory()->for($pemilik, 'dosen')->create(['judul' => 'Sistem Rekomendasi Skripsi']);
        JudulTawaran::factory()->for($pemilik, 'dosen')->nonaktif()->create(['judul' => 'Judul Nonaktif']);
        $mahasiswa = Mahasiswa::factory()->create();
        $mahasiswaLain = Mahasiswa::factory()->create();

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pengajuan'))
            ->assertOk()
            ->assertSee('Sistem Rekomendasi Skripsi')
            ->assertDontSee('Judul Nonaktif');

        $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
            'id_judul_tawaran' => $judul->id,
            'judul_penelitian' => 'Judul palsu dari form',
            'usulan_dosen_pembimbing' => ['Dosen Lain'],
            'id_mahasiswa' => $mahasiswaLain->id,
            'status_pengajuan' => 'approved',
            'id_pembimbing' => $dosenLain->id,
        ]))->assertRedirect(route('mahasiswa.pengajuan'))->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::sole();
        $this->assertSame($mahasiswa->id, $pengajuan->id_mahasiswa);
        $this->assertSame('pending', $pengajuan->status_pengajuan);
        $this->assertSame($judul->id, $pengajuan->id_judul_tawaran);
        $this->assertSame('Sistem Rekomendasi Skripsi', $pengajuan->judul_penelitian);
        $this->assertSame(['Dosen Pemilik'], $pengajuan->usulan_dosen_pembimbing);
        $this->assertSame($pemilik->id, $pengajuan->id_pembimbing);
        $this->assertSame('pending', $pengajuan->status_pembimbing);
    }

    public function test_judul_nonaktif_milik_dosen_lain_atau_tidak_ada_ditolak_server(): void
    {
        $nonaktif = JudulTawaran::factory()->nonaktif()->create();
        $mahasiswa = Mahasiswa::factory()->create();

        foreach ([$nonaktif->id, 999999] as $idJudul) {
            $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
                'id_judul_tawaran' => $idJudul,
            ]))->assertSessionHasErrors('id_judul_tawaran');
        }

        $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
            'jenis_pengajuan' => 'bimbingan',
            'judul_penelitian' => 'Bimbingan',
            'id_judul_tawaran' => JudulTawaran::factory()->create()->id,
        ]))->assertSessionHasErrors('id_judul_tawaran');

        $this->assertSame(0, Pengajuan::count());
    }

    public function test_judul_mandiri_tetap_bisa_diajukan_dan_tetap_wajib_judul(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Dosen::factory()->create(['nama_dosen' => 'Dosen Mandiri']);

        $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
            'usulan_dosen_pembimbing' => ['Dosen Mandiri'],
        ]))->assertSessionHasErrors('judul_penelitian');

        $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
            'judul_penelitian' => 'Judul Mandiri',
            'usulan_dosen_pembimbing' => ['Dosen Mandiri'],
        ]))->assertRedirect(route('mahasiswa.pengajuan'))->assertSessionHasNoErrors();

        $this->assertNull(Pengajuan::sole()->id_judul_tawaran);
    }

    public function test_judul_yang_disetujui_tidak_ditawarkan_lagi_dan_tidak_bisa_disetujui_dua_kali(): void
    {
        $pemilik = Dosen::factory()->create();
        $judul = JudulTawaran::factory()->for($pemilik, 'dosen')->create(['judul' => 'Judul Rebutan']);
        $mahasiswaA = Mahasiswa::factory()->create();
        $mahasiswaB = Mahasiswa::factory()->create();
        $mahasiswaC = Mahasiswa::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$mahasiswaA, $mahasiswaB] as $mahasiswa) {
            $this->actingAs($mahasiswa->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
                'id_judul_tawaran' => $judul->id,
            ]))->assertSessionHasNoErrors();
        }
        $pengajuanA = Pengajuan::where('id_mahasiswa', $mahasiswaA->id)->sole();
        $pengajuanB = Pengajuan::where('id_mahasiswa', $mahasiswaB->id)->sole();

        $this->actingAs($pemilik->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuanA), ['status_plotting' => 'diterima'])
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $pengajuanA->fresh()->status_pengajuan);

        $this->actingAs($mahasiswaC->user)->get(route('mahasiswa.pengajuan'))->assertOk()->assertDontSee('Judul Rebutan');
        $this->actingAs($mahasiswaC->user)->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->formPembimbing([
            'id_judul_tawaran' => $judul->id,
        ]))->assertSessionHasErrors('id_judul_tawaran');

        $this->actingAs($pemilik->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuanB), ['status_plotting' => 'diterima'])
            ->assertSessionHasErrors('status_plotting');
        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.decide', $pengajuanB), ['status_pengajuan' => 'approved'])
            ->assertSessionHasErrors('status_pengajuan');

        $pengajuanB->refresh();
        $this->assertSame('pending', $pengajuanB->status_pengajuan);
        $this->assertSame('pending', $pengajuanB->status_pembimbing);
    }

    public function test_menu_judul_tawaran_hanya_untuk_dosen(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $dosen = Dosen::factory()->create();

        $this->actingAs($dosen->user)->get(route('dosen.pengajuan'))->assertOk()->assertSee(route('dosen.judul-tawaran'), false);
        $this->actingAs($mahasiswa->user)->get(route('dosen.judul-tawaran'))->assertForbidden();
    }
}
