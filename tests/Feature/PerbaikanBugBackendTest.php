<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Seminar_Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PerbaikanBugBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{0: Pengajuan, 1: Dosen, 2: Dosen}
     */
    private function sidangTerjadwal(bool $pembimbingHadir): array
    {
        $pembimbing = Dosen::factory()->create();
        $penguji = Dosen::factory()->create();
        $sidang = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'is_active' => true,
            'id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima',
            'id_penguji_1' => $penguji->id, 'status_penguji_1' => 'diterima',
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sidang->id, 'id_dosen' => $penguji->id, 'pembimbing_hadir' => $pembimbingHadir,
            'tanggal_jadwal' => now()->addDay()->toDateString(), 'waktu_mulai' => '09:00:00', 'waktu_selesai' => '10:00:00',
        ]);

        return [$sidang, $pembimbing, $penguji];
    }

    public function test_tombol_input_nilai_hanya_untuk_dosen_penilai_dan_tidak_berujung_404(): void
    {
        [$sidang, $pembimbing, $penguji] = $this->sidangTerjadwal(pembimbingHadir: false);
        $urlPenilaian = route('dosen.penilaian.show', $sidang);

        // Sebelumnya pembimbing yang tidak hadir tetap mendapat tombol "Input Nilai" yang berakhir 404.
        $this->actingAs($pembimbing->user)->get(route('dosen.jadwal'))->assertOk()
            ->assertSee($sidang->judul_penelitian)
            ->assertDontSee($urlPenilaian)
            ->assertSee('Anda tidak termasuk penilai jadwal ini');
        // Otorisasi tidak dilonggarkan: pembimbing yang tidak hadir tetap tidak boleh menilai.
        $this->actingAs($pembimbing->user)->get($urlPenilaian)->assertNotFound();

        $this->actingAs($penguji->user)->get(route('dosen.jadwal'))->assertOk()->assertSee($urlPenilaian);
        $this->actingAs($penguji->user)->get($urlPenilaian)->assertOk();
    }

    public function test_pembimbing_yang_hadir_mendapat_tombol_input_nilai(): void
    {
        [$sidang, $pembimbing] = $this->sidangTerjadwal(pembimbingHadir: true);

        $this->actingAs($pembimbing->user)->get(route('dosen.jadwal'))->assertOk()
            ->assertSee(route('dosen.penilaian.show', $sidang));
        $this->actingAs($pembimbing->user)->get(route('dosen.penilaian.show', $sidang))->assertOk();
    }

    public function test_penilaian_dikirim_lewat_post_store_dan_put_lama_ditolak(): void
    {
        [$sidang, , $penguji] = $this->sidangTerjadwal(pembimbingHadir: false);
        $scores = ['default-1' => 80, 'default-2' => 80, 'default-3' => 80, 'default-4' => 80];

        $this->actingAs($penguji->user)->putJson(route('dosen.penilaian.store', $sidang), ['scores' => $scores, 'keputusan' => 'lulus'])
            ->assertMethodNotAllowed();
        $this->actingAs($penguji->user)->postJson(route('dosen.penilaian.store', $sidang), ['scores' => $scores, 'keputusan' => 'lulus'])
            ->assertOk();
        // Penilaian final: kiriman kedua ditolak, bukan dianggap update.
        $this->actingAs($penguji->user)->postJson(route('dosen.penilaian.store', $sidang), ['scores' => $scores, 'keputusan' => 'lulus'])
            ->assertConflict();
    }

    public function test_penguji_yang_menolak_lalu_diganti_admin_tetap_melihat_penugasan_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pembimbing = Dosen::factory()->create();
        $pengujiLama = Dosen::factory()->create();
        $pengujiBaru = Dosen::factory()->create();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal', 'status_pengajuan' => 'approved', 'is_active' => true,
            'judul_penelitian' => 'Judul Penugasan Ditolak',
            'id_pembimbing' => $pembimbing->id, 'status_pembimbing' => 'diterima',
            'id_penguji_1' => $pengujiLama->id, 'status_penguji_1' => 'pending',
        ]);

        $this->actingAs($pengujiLama->user)
            ->patch(route('dosen.pengajuan.keputusan', $sempro), ['status_plotting' => 'ditolak'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->put(route('admin.plotting.update', $sempro), ['assignments' => ['pembimbing' => $pembimbing->id, 'penguji 1' => $pengujiBaru->id]])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($pengujiLama->user)->get(route('dosen.pengajuan'))->assertOk()
            ->assertSee('Judul Penugasan Ditolak')
            ->assertSee('data-plot-status="ditolak"', false)
            ->assertDontSee(route('dosen.pengajuan.keputusan', $sempro));
        // Dosen yang sudah diganti tidak bisa lagi mengubah keputusan penugasan.
        $this->actingAs($pengujiLama->user)
            ->patch(route('dosen.pengajuan.keputusan', $sempro), ['status_plotting' => 'diterima'])
            ->assertForbidden();
        $this->assertSame($pengujiBaru->id, (int) $sempro->fresh()->id_penguji_1);
    }

    public function test_dashboard_admin_dan_mahasiswa_memakai_data_jadwal_yang_sama_dengan_halaman_jadwal(): void
    {
        // Aplikasi memakai zona waktu Asia/Jakarta, jadi tengah malam WIB sudah tanggal 16.
        Carbon::setTestNow('2026-12-16 00:30:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Mahasiswa Terjadwal']);
        $sempro = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'seminar proposal', 'status_pengajuan' => 'approved', 'is_active' => true,
        ]);
        Jadwal::factory()->create([
            'id_pengajuan' => $sempro->id, 'tanggal_jadwal' => '2026-12-16', 'waktu_mulai' => '09:00:00', 'waktu_selesai' => '10:00:00',
        ]);
        // Pengajuan aktif yang lebih baru tanpa jadwal: dulu membuat dashboard mahasiswa "Belum dijadwalkan".
        Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'pending', 'is_active' => true,
        ]);
        // Data lama tabel seminar__proposals tidak tampil di halaman Jadwal, jadi tidak ikut dihitung.
        Seminar_Proposal::factory()->create(['tanggal_sidang' => '2026-12-16']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('counts', fn (array $counts) => $counts['today'] === 1)
            ->assertViewHas('agenda', fn (array $agenda) => count($agenda) === 1 && $agenda[0]['name'] === 'Mahasiswa Terjadwal');

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertViewHas('jadwalSidang', '16 Des 2026');
        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.jadwal'))->assertOk()->assertSee('16');
    }
}
