<?php

namespace Tests\Feature;

use App\Models\{Dosen, Mahasiswa, Pengajuan, User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PengajuanFormIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
            putenv("$key=$value"); $_ENV[$key] = $_SERVER[$key] = $value;
        }
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null,
            'logging.default' => 'null', 'app.key' => 'base64:'.base64_encode(str_repeat('q', 32))]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
    }

    public function test_form_pengajuan_terkirim_ke_database(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $dosen = Dosen::factory()->create(['nama_dosen' => 'Dosen Uji']);

        $this->actingAs($user)->get('/mahasiswa/pengajuan')
            ->assertOk()
            ->assertSee('action="'.route('mahasiswa.create.pengajuan.pembimbing').'"', false)
            ->assertSee('Dosen Uji');

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', [
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'judul_penelitian' => 'Judul dari form',
            'id_mahasiswa' => $mahasiswa->id,
            'semester' => '5',
            'tahun_ajaran' => '2026',
            'usulan_dosen_pembimbing' => ['Dosen Uji', '', 'Dosen Uji'],
        ])->assertRedirect(route('mahasiswa.pengajuan'))
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::latest('id')->firstOrFail();
        $this->assertSame('Judul dari form', $pengajuan->judul_penelitian);
        $this->assertSame(['Dosen Uji'], $pengajuan->usulan_dosen_pembimbing);
        $this->assertSame($dosen->id, Dosen::where('nama_dosen', 'Dosen Uji')->value('id'));
    }

    public function test_pengajuan_pembimbing_eskalasi_berurutan_saat_dosen_pertama_menolak(): void
    {
        $studentUser = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $studentUser->id]);
        $dosen1 = Dosen::factory()->create(['nama_dosen' => 'Dosen Usulan 1']);
        $dosen2 = Dosen::factory()->create(['nama_dosen' => 'Dosen Usulan 2']);

        $this->actingAs($studentUser)->post('/mahasiswa/create/pengajuan/pembimbing', [
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'judul_penelitian' => 'Skripsi Eskalasi Berurutan',
            'id_mahasiswa' => $mahasiswa->id,
            'semester' => '7',
            'tahun_ajaran' => '2026',
            'usulan_dosen_pembimbing' => [$dosen1->nama_dosen, $dosen2->nama_dosen],
        ])->assertRedirect(route('mahasiswa.pengajuan'));

        $pengajuan = Pengajuan::latest('id')->firstOrFail();

        $this->actingAs($dosen1->user)->get('/dosen/pengajuan')->assertOk()->assertSee('Skripsi Eskalasi Berurutan');
        $this->actingAs($dosen2->user)->get('/dosen/pengajuan')->assertOk()->assertDontSee('Skripsi Eskalasi Berurutan');

        $this->actingAs($dosen1->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'ditolak'])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame($dosen2->id, $pengajuan->id_pembimbing);
        $this->assertSame('pending', $pengajuan->status_pembimbing);

        $this->actingAs($dosen1->user)->get('/dosen/pengajuan')->assertOk()->assertDontSee('Skripsi Eskalasi Berurutan');
        $this->actingAs($dosen2->user)->get('/dosen/pengajuan')->assertOk()->assertSee('Skripsi Eskalasi Berurutan');

        $this->actingAs($dosen2->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'diterima'])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame($dosen2->id, $pengajuan->id_pembimbing);
        $this->assertSame('diterima', $pengajuan->status_pembimbing);
        $this->assertSame('approved', $pengajuan->status_pengajuan);
    }
}
