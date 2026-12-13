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

    public function test_input_array_saat_store_dan_update_ruangan_tidak_menyebabkan_error_500(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ruangan = Ruangan::factory()->create(['kode_ruangan' => 'R-401', 'nama_gedung' => 'Gedung Lama']);

        $this->actingAs($admin)
            ->from(route('admin.ruangan'))
            ->followingRedirects()
            ->post(route('admin.store.ruangan'), [
                'kode_ruangan' => ['R-ARR'],
                'nama_gedung' => ['Gedung Array'],
            ])
            ->assertOk()
            ->assertSee('Data ruangan belum tersimpan.')
            ->assertSee('role="alert"', false);

        $this->actingAs($admin)
            ->from(route('admin.create.ruangan.form'))
            ->followingRedirects()
            ->post(route('admin.store.ruangan'), [
                'kode_ruangan' => ['A', 'B'],
                'nama_gedung' => 'Gedung Valid',
            ])
            ->assertOk()
            ->assertSee('value="Gedung Valid"', false)
            ->assertSee('role="alert"', false);

        $this->actingAs($admin)
            ->from(route('admin.edit.ruangan', $ruangan))
            ->followingRedirects()
            ->put(route('admin.update.ruangan', $ruangan), [
                'kode_ruangan' => ['R-EDIT'],
                'nama_gedung' => ['Gedung Edit'],
            ])
            ->assertOk()
            ->assertSee('value="R-401"', false)
            ->assertSee('value="Gedung Lama"', false)
            ->assertSee('role="alert"', false);

        $this->assertDatabaseHas('ruangans', [
            'id' => $ruangan->id,
            'kode_ruangan' => 'R-401',
            'nama_gedung' => 'Gedung Lama',
        ]);
    }

    public function test_tampilan_responsif_dan_teks_panjang_ruangan_terjaga(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kodePanjang = str_repeat('R', 255);
        $gedungPanjang = str_repeat('G', 255);
        $ruanganBebas = Ruangan::factory()->create([
            'kode_ruangan' => $kodePanjang,
            'nama_gedung' => $gedungPanjang,
        ]);
        $ruanganDipakai = Ruangan::factory()->create([
            'kode_ruangan' => 'R-TERPAKAI',
            'nama_gedung' => 'Gedung B',
        ]);
        Jadwal::factory()->create(['id_ruangan' => $ruanganDipakai->id]);

        $this->actingAs($admin)
            ->get(route('admin.ruangan'))
            ->assertOk()
            ->assertSee('md:hidden', false)
            ->assertSee('table-fixed', false)
            ->assertSee('break-words', false)
            ->assertSee('flex-[1_1_12rem]', false)
            ->assertSee($kodePanjang)
            ->assertSee($gedungPanjang)
            ->assertSee(route('admin.edit.ruangan', $ruanganBebas), false)
            ->assertSee(route('admin.delete.ruangan', $ruanganBebas), false)
            ->assertDontSee(route('admin.delete.ruangan', $ruanganDipakai), false);

        $this->actingAs($admin)
            ->get(route('admin.create.ruangan.form'))
            ->assertOk()
            ->assertSee('flex-[1_1_12rem]', false)
            ->assertSee('max-w-full', false);

        $this->actingAs($admin)
            ->get(route('admin.edit.ruangan', $ruanganBebas))
            ->assertOk()
            ->assertSee('flex-[1_1_12rem]', false)
            ->assertSee('max-w-full', false);
    }
}
