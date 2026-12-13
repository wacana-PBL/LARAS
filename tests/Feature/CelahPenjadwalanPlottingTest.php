<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CelahPenjadwalanPlottingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    /**
     * @return array<string, string>
     */
    private function slot(array $extra = []): array
    {
        return array_merge([
            'tanggal_jadwal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
        ], $extra);
    }

    public function test_a_mahasiswa_tidak_bisa_membuat_jadwal_sendiri(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $pengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'bimbingan', 'status_pengajuan' => 'pending']);

        $this->actingAs($mahasiswa->user)
            ->post('/mahasiswa/create/pengajuan/jadwal', $this->slot([
                'id_pengajuan' => $pengajuan->id,
                'id_dosen' => Dosen::factory()->create()->id,
                'lokasi_jadwal' => 'RUANG-MHS',
            ]))
            ->assertNotFound();
        $this->actingAs($mahasiswa->user)->get('/mahasiswa/pengajuan/jadwal')->assertNotFound();

        $this->assertFalse($mahasiswa->user->can('create', Jadwal::class));
        $this->assertFalse(Dosen::factory()->create()->user->can('create', Jadwal::class));
        $this->assertTrue(User::factory()->create(['role' => 'admin'])->can('create', Jadwal::class));
        $this->assertSame(0, Jadwal::count());
        $this->assertSame(0, Ruangan::where('kode_ruangan', 'RUANG-MHS')->count());
    }

    public function test_a_pengajuan_mahasiswa_dengan_isian_jadwal_tersimpan_tanpa_jadwal(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $pembimbing = Dosen::factory()->create();
        $bimbingan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'pembimbing', 'status_pengajuan' => 'approved', 'id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima']);
        Konsultasi::factory()->count(13)->create(['id_mahasiswa' => $mahasiswa->id, 'id_pengajuan' => $bimbingan->id, 'id_dosen' => $pembimbing->id, 'status_approval' => 'approved', 'status_logbook' => 'approved', 'status_presensi' => 'hadir']);
        $sempro = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved', 'id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima',
        ]);
        $sempro->beritaAcara()->create(['nomor' => 'BA-SCHEDULE', 'status' => 'terbit', 'keputusan' => 'lulus']);

        foreach (['bimbingan', 'sidang skripsi'] as $jenis) {
            $this->actingAs($mahasiswa->user)
                ->post(route('mahasiswa.create.pengajuan.pembimbing'), $this->slot([
                    'semester' => '1', 'tahun_ajaran' => '2026', 'judul_penelitian' => 'Judul', 'jenis_pengajuan' => $jenis,
                    'id_dosen' => Dosen::factory()->create()->id, 'lokasi_jadwal' => 'AULA',
                ]))
                ->assertRedirect(route($jenis === 'sidang skripsi' ? 'mahasiswa.pendaftaran.skripsi' : 'dashboard'))
                ->assertSessionHasNoErrors();

            $this->assertSame('pending', Pengajuan::where('jenis_pengajuan', $jenis)->sole()->status_pengajuan);
        }

        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.create.pengajuan.pembimbing'), [
                'semester' => '1', 'tahun_ajaran' => '2026', 'judul_penelitian' => 'Judul', 'jenis_pengajuan' => 'bimbingan',
                'tanggal_jadwal' => '2000-01-01', 'waktu_mulai' => '09:00', 'waktu_selesai' => '08:00',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(0, Jadwal::count());
        $this->assertSame(0, Ruangan::where('kode_ruangan', 'AULA')->count());
        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.pengajuan'))
            ->assertOk()
            ->assertDontSee('name="tanggal_jadwal"', false);
    }

    public function test_b_dosen_tidak_bisa_membuka_atau_mengubah_plotting(): void
    {
        $pembimbing = Dosen::factory()->create(['kuota_bimbingan' => 5]);
        $penyerang = Dosen::factory()->create(['kuota_bimbingan' => 5]);
        $pengajuan = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'is_active' => true, 'id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima']);

        $this->actingAs($penyerang->user)->get('/dosen/plotting')->assertNotFound();
        $this->actingAs($penyerang->user)
            ->put("/dosen/plotting/{$pengajuan->id}", ['assignments' => ['penguji 1' => $penyerang->id]])
            ->assertNotFound();
        $this->actingAs($penyerang->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'diterima'])
            ->assertForbidden();

        $this->assertNull($pengajuan->fresh()->id_penguji_1);
        $this->assertSame('diterima', $pengajuan->fresh()->status_pembimbing);
    }

    public function test_b_dosen_yang_ditugaskan_tetap_bisa_memutuskan(): void
    {
        $penguji = Dosen::factory()->create();
        $pengajuan = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'id_penguji_1' => $penguji->id, 'status_penguji_1' => 'pending']);

        $this->actingAs($penguji->user)
            ->patch(route('dosen.pengajuan.keputusan', $pengajuan), ['status_plotting' => 'diterima'])
            ->assertRedirect();

        $this->assertSame('diterima', $pengajuan->fresh()->status_penguji_1);
    }

    public function test_c_admin_input_tidak_valid_jadi_error_validasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pengajuan = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved']);

        $this->actingAs($admin)
            ->post(route('admin.store.jadwal'), $this->slot(['id_pengajuan' => 'abc', 'id_dosen' => 'xyz', 'lokasi_jadwal' => ['A1']]))
            ->assertRedirect()
            ->assertSessionHasErrors(['id_pengajuan', 'id_dosen', 'lokasi_jadwal']);
        $this->actingAs($admin)
            ->post(route('admin.store.jadwal'), $this->slot(['id_pengajuan' => $pengajuan->id, 'waktu_mulai' => '25:99', 'tanggal_jadwal' => 'besok', 'lokasi_jadwal' => 'A1']))
            ->assertRedirect()
            ->assertSessionHasErrors(['waktu_mulai', 'tanggal_jadwal']);

        $this->assertSame(0, Jadwal::count());
    }

    public function test_c_penjadwalan_admin_gagal_di_rollback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create();
        $pertama = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved']);
        $kedua = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved']);

        $this->actingAs($admin)
            ->post(route('admin.store.jadwal'), $this->slot(['id_pengajuan' => $pertama->id, 'id_dosen' => $dosen->id, 'lokasi_jadwal' => 'A1']))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post(route('admin.store.jadwal'), $this->slot(['id_pengajuan' => $kedua->id, 'id_dosen' => $dosen->id, 'lokasi_jadwal' => 'RUANG-BARU']))
            ->assertSessionHasErrors('id_dosen');

        $this->assertSame(1, Jadwal::count());
        $this->assertSame(0, Ruangan::where('kode_ruangan', 'RUANG-BARU')->count());
    }

    public function test_d_route_ubah_pengajuan_yang_tidak_dipakai_sudah_dihapus(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $dosen = Dosen::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $pengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'bimbingan', 'status_pengajuan' => 'pending', 'usulan_dosen_pembimbing' => [$dosen->nama_dosen]]);
        $judul = $pengajuan->judul_penelitian;
        $query = http_build_query(['semester' => '1', 'tahun_ajaran' => '2026', 'status_pengajuan' => 'approved', 'judul_penelitian' => 'DIUBAH', 'jenis_pengajuan' => 'bimbingan', 'id_mahasiswa' => $mahasiswa->id]);

        $this->actingAs($dosen->user)->get("/dosen/pengajuan/update/{$pengajuan->id}?{$query}")->assertNotFound();
        $this->actingAs($admin)->get("/admin/pengajuan/update/{$pengajuan->id}?{$query}")->assertNotFound();
        $this->actingAs($mahasiswa->user)->put('/mahasiswa/update/pengajuan/jadwal', ['judul_penelitian' => 'DIUBAH'])->assertNotFound();

        $this->assertSame($judul, $pengajuan->fresh()->judul_penelitian);
        $this->assertSame('pending', $pengajuan->fresh()->status_pengajuan);
    }
}
