<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenRuanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_ruangan_admin_tampil_tanpa_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Ruangan::factory()->create(['kode_ruangan' => 'R-301', 'nama_gedung' => 'Gedung TIK']);

        $this->actingAs($admin)
            ->get(route('admin.ruangan'))
            ->assertOk()
            ->assertSee('Manajemen Ruangan')
            ->assertSee('R-301')
            ->assertSee('Gedung TIK');
    }

    public function test_form_tambah_dan_edit_ruangan_tampil_tanpa_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ruangan = Ruangan::factory()->create(['kode_ruangan' => 'R-302']);

        $this->actingAs($admin)->get(route('admin.create.ruangan.form'))->assertOk()->assertSee('Tambah Ruangan');

        $this->actingAs($admin)->get(route('admin.edit.ruangan', $ruangan))->assertOk()->assertSee('R-302');
    }

    public function test_halaman_ruangan_hanya_untuk_admin(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($mahasiswa)->get(route('admin.ruangan'))->assertForbidden();
    }

    public function test_ruangan_yang_dipakai_jadwal_tidak_dapat_dihapus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $jadwal = Jadwal::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.ruangan'))
            ->delete(route('admin.delete.ruangan', $jadwal->ruangan))
            ->assertRedirect(route('admin.ruangan'))
            ->assertSessionHas('error');

        $this->assertModelExists($jadwal->ruangan);
    }
}
