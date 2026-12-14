<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiNavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_lonceng_menampilkan_notifikasi_milik_pengguna_dengan_badge_belum_dibaca(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Notifikasi::factory()->create(['id_pengguna' => $mahasiswa->id_pengguna, 'judul' => 'Pengajuan disetujui', 'isi' => 'Pengajuan kamu disetujui.']);
        Notifikasi::factory()->dibaca()->create(['id_pengguna' => $mahasiswa->id_pengguna, 'judul' => 'Logbook disetujui']);
        Notifikasi::factory()->create(['judul' => 'Notifikasi orang lain']);

        $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan disetujui')
            ->assertSee('Pengajuan kamu disetujui.')
            ->assertSee('Logbook disetujui')
            ->assertDontSee('Notifikasi orang lain')
            ->assertSee('aria-label="Notifikasi, 1 belum dibaca"', false)
            ->assertSee('data-notif-read-all="'.route('notifikasi.baca-semua').'"', false);
    }

    public function test_membuka_notifikasi_menandai_dibaca_dan_mengarahkan_ke_tautan(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $notifikasi = Notifikasi::factory()->create(['id_pengguna' => $mahasiswa->id_pengguna, 'tautan' => '/mahasiswa/bimbingan']);

        $this->actingAs($mahasiswa->user)
            ->get(route('notifikasi.buka', $notifikasi))
            ->assertRedirect('/mahasiswa/bimbingan');

        $this->assertNotNull($notifikasi->fresh()->dibaca_pada);
    }

    public function test_tautan_luar_dan_notifikasi_orang_lain_ditolak(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $luar = Notifikasi::factory()->create(['id_pengguna' => $mahasiswa->id_pengguna, 'tautan' => '//contoh.com/jebakan']);
        $milikLain = Notifikasi::factory()->create();

        $this->actingAs($mahasiswa->user)
            ->get(route('notifikasi.buka', $luar))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($mahasiswa->user)
            ->get(route('notifikasi.buka', $milikLain))
            ->assertNotFound();

        $this->assertNull($milikLain->fresh()->dibaca_pada);
    }

    public function test_tandai_semua_dibaca_hanya_untuk_pengguna_yang_login(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Notifikasi::factory()->count(2)->create(['id_pengguna' => $mahasiswa->id_pengguna]);
        $milikLain = Notifikasi::factory()->create();

        $this->actingAs($mahasiswa->user)
            ->postJson(route('notifikasi.baca-semua'))
            ->assertOk()
            ->assertJson(['ditandai' => 2]);

        $this->assertSame(0, Notifikasi::where('id_pengguna', $mahasiswa->id_pengguna)->belumDibaca()->count());
        $this->assertNull($milikLain->fresh()->dibaca_pada);
    }
}
