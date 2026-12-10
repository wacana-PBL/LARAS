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
        ])->assertRedirect()->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::latest('id')->firstOrFail();
        $this->assertSame('Judul dari form', $pengajuan->judul_penelitian);
        $this->assertSame(['Dosen Uji'], $pengajuan->usulan_dosen_pembimbing);
        $this->assertSame($dosen->id, Dosen::where('nama_dosen', 'Dosen Uji')->value('id'));
    }
}
