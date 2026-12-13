<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenAkunDanNavbarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_reset_kata_sandi_lewat_edit_akun_memberi_pesan_khusus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'admin', 'email' => 'lama@laras.test']);

        $this->actingAs($admin)
            ->from(route('admin.account'))
            ->put(route('admin.update.account', $target), [
                'email' => 'lama@laras.test',
                'role' => 'admin',
                'name' => 'Admin Lama',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])
            ->assertRedirect(route('admin.account'))
            ->assertSessionHas('success', 'Akun berhasil diperbarui dan kata sandi telah direset.');

        $this->actingAs($admin)
            ->from(route('admin.account'))
            ->put(route('admin.update.account', $target), [
                'email' => 'lama@laras.test',
                'role' => 'admin',
                'name' => 'Admin Lama',
            ])
            ->assertSessionHas('success', 'Akun berhasil diperbarui.');
    }

    public function test_program_studi_akun_mahasiswa_mengikuti_daftar_bersama(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payload = [
            'email' => 'mhs.baru@laras.test',
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Baru',
            'nim' => '2201001',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        $this->actingAs($admin)
            ->post(route('admin.store.account'), $payload + ['program_studi' => 'Prodi Karangan'])
            ->assertSessionHasErrors('program_studi');

        $this->actingAs($admin)
            ->post(route('admin.store.account'), $payload + ['program_studi' => Mahasiswa::PROGRAM_STUDI[0]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mahasiswas', ['nim' => '2201001', 'program_studi' => Mahasiswa::PROGRAM_STUDI[0]]);

        $page = $this->actingAs($admin)->get(route('admin.account'))->assertOk();
        foreach (Mahasiswa::PROGRAM_STUDI as $programStudi) {
            $page->assertSee('<option value="'.$programStudi.'"', false);
        }
        $page->assertSee('data-password-toggle="akun-sandi"', false);
    }

    public function test_navbar_mahasiswa_tidak_lagi_punya_menu_pendaftaran_ganda(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();

        $html = $this->actingAs($mahasiswa->user)
            ->get(route('mahasiswa.pendaftaran.skripsi'))
            ->assertOk()
            ->assertDontSee('data-nav-dropdown-toggle', false)
            ->assertSee('href="'.route('mahasiswa.pendaftaran.sempro').'"', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '#href="'.preg_quote(route('mahasiswa.pengajuan'), '#').'"\s+aria-current="page"\s*>Pengajuan</a>#',
            $html,
        );
    }
}
