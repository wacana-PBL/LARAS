<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PengajuanFormIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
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
            'usulan_dosen_pembimbing' => ['Dosen Uji', '', ''],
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

        // Dosen yang menolak tetap melihat pengajuan itu di daftar penugasannya dengan status Ditolak.
        $this->actingAs($dosen1->user)->get('/dosen/pengajuan')->assertOk()
            ->assertSee('Skripsi Eskalasi Berurutan')
            ->assertSee('data-plot-status="ditolak"', false)
            ->assertDontSee('data-plot-status="pending"', false);
        $this->actingAs($dosen2->user)->get('/dosen/pengajuan')->assertOk()->assertSee('Skripsi Eskalasi Berurutan');

        $this->actingAs($dosen2->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'diterima'])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame($dosen2->id, $pengajuan->id_pembimbing);
        $this->assertSame('diterima', $pengajuan->status_pembimbing);
        $this->assertSame('approved', $pengajuan->status_pengajuan);
    }

    public function test_pengajuan_pembimbing_menolak_dosen_usulan_yang_sama(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        Dosen::factory()->create(['nama_dosen' => 'Dosen Uji']);

        $this->actingAs($user)->from(route('mahasiswa.pengajuan'))->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji', '', 'Dosen Uji']))
            ->assertRedirect(route('mahasiswa.pengajuan'))
            ->assertSessionHasErrors(['usulan_dosen_pembimbing.2' => 'Dosen usulan tidak boleh sama. Pilih dosen yang berbeda untuk setiap usulan.']);

        $this->assertSame(0, Pengajuan::count());
    }

    public function test_pengajuan_pembimbing_kedua_ditolak_selama_pengajuan_sebelumnya_pending_atau_disetujui(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $dosen = Dosen::factory()->create(['nama_dosen' => 'Dosen Uji']);

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji']))
            ->assertSessionHasNoErrors();
        $this->assertSame($dosen->id, Pengajuan::sole()->id_pembimbing);

        foreach (['pending', 'approved'] as $status) {
            Pengajuan::query()->update(['status_pengajuan' => $status]);

            $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji']))
                ->assertSessionHasErrors('pengajuan');

            $this->assertSame(1, Pengajuan::count());
        }
    }

    public function test_pengajuan_pembimbing_boleh_diajukan_ulang_setelah_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $dosen = Dosen::factory()->create(['nama_dosen' => 'Dosen Uji']);

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji']))
            ->assertSessionHasNoErrors();

        $this->actingAs($dosen->user)
            ->patch(route('dosen.pengajuan.keputusan', Pengajuan::sole()), ['status_plotting' => 'ditolak'])
            ->assertRedirect();
        $this->assertSame('ditolak', Pengajuan::sole()->status_pembimbing);

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Pengajuan::count());

        Pengajuan::latest('id')->firstOrFail()->update(['status_pengajuan' => 'rejected']);

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', $this->dataPengajuanPembimbing($mahasiswa, ['Dosen Uji']))
            ->assertSessionHasNoErrors();
        $this->assertSame(3, Pengajuan::count());
    }

    public function test_mahasiswa_tidak_bisa_mengajukan_atas_nama_mahasiswa_lain_atau_langsung_disetujui(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $mahasiswaLain = Mahasiswa::factory()->create();
        $dosen = Dosen::factory()->create(['nama_dosen' => 'Dosen Uji']);

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', array_replace($this->dataPengajuanPembimbing($mahasiswaLain, ['Dosen Uji']), [
            'status_pengajuan' => 'approved',
            'alasan_penolakan' => 'disisipkan',
            'is_active' => false,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => $dosen->id,
            'status_penguji_1' => 'diterima',
            'status_kelulusan' => 'lulus',
        ]))->assertRedirect(route('mahasiswa.pengajuan'))
            ->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::sole();
        $this->assertSame($mahasiswa->id, $pengajuan->id_mahasiswa);
        $this->assertSame('pending', $pengajuan->status_pengajuan);
        $this->assertSame('pending', $pengajuan->status_pembimbing);
        $this->assertNull($pengajuan->alasan_penolakan);
        $this->assertNull($pengajuan->id_penguji_1);
        $this->assertNull($pengajuan->status_penguji_1);
        $this->assertNotSame('lulus', $pengajuan->status_kelulusan);
        $this->assertTrue((bool) $pengajuan->is_active);
        $this->assertSame(0, Pengajuan::where('id_mahasiswa', $mahasiswaLain->id)->count());
    }

    public function test_mahasiswa_tidak_bisa_mengajukan_bimbingan_atas_nama_mahasiswa_lain_dengan_status_approved(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $mahasiswaLain = Mahasiswa::factory()->create();

        $this->actingAs($user)->post('/mahasiswa/create/pengajuan/pembimbing', [
            'jenis_pengajuan' => 'bimbingan',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Judul Bimbingan',
            'id_mahasiswa' => $mahasiswaLain->id,
            'semester' => '7',
            'tahun_ajaran' => '2026',
        ])->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::sole();
        $this->assertSame($mahasiswa->id, $pengajuan->id_mahasiswa);
        $this->assertSame('pending', $pengajuan->status_pengajuan);
    }

    /**
     * @param  array<int, string>  $usulan
     * @return array<string, mixed>
     */
    private function dataPengajuanPembimbing(Mahasiswa $mahasiswa, array $usulan): array
    {
        return [
            'jenis_pengajuan' => 'pembimbing',
            'status_pengajuan' => 'pending',
            'judul_penelitian' => 'Judul Uji Pembimbing',
            'id_mahasiswa' => $mahasiswa->id,
            'semester' => '7',
            'tahun_ajaran' => '2026',
            'usulan_dosen_pembimbing' => $usulan,
        ];
    }
}
