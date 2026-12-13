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
            ->post(route('admin.store.account'), $payload + ['program_studi' => 'Sistem Informasi'])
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

    public function test_daftar_program_studi_sesuai_keputusan_owner(): void
    {
        $this->assertSame(
            ['Teknik Informatika', 'Teknik Multimedia dan Digital', 'Teknik Multimedia dan Jaringan'],
            Mahasiswa::PROGRAM_STUDI,
        );
    }

    public function test_edit_akun_mahasiswa_dengan_prodi_lama_tidak_rusak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = Mahasiswa::factory()->create(['program_studi' => 'Sistem Informasi', 'nim' => '2201002']);
        $user = $mahasiswa->user;
        $payload = [
            'email' => $user->email,
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Lama',
            'nim' => '2201002',
        ];

        $this->actingAs($admin)
            ->get(route('admin.account'))
            ->assertOk()
            ->assertSee('Sistem Informasi (prodi lama)')
            ->assertSee('Prodi lama tidak ada di daftar baru.');

        $this->actingAs($admin)
            ->put(route('admin.update.account', $user), $payload + ['program_studi' => 'Sistem Informasi'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Sistem Informasi', $mahasiswa->fresh()->program_studi);

        $this->actingAs($admin)
            ->put(route('admin.update.account', $user), $payload + ['program_studi' => 'Ilmu Komputer'])
            ->assertSessionHasErrors('program_studi');

        $this->actingAs($admin)
            ->put(route('admin.update.account', $user), $payload + ['program_studi' => 'Teknik Multimedia dan Jaringan'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Teknik Multimedia dan Jaringan', $mahasiswa->fresh()->program_studi);
    }

    public function test_profil_mahasiswa_memilih_prodi_dari_daftar(): void
    {
        $mahasiswa = Mahasiswa::factory()->create(['program_studi' => 'Teknik Informatika']);
        $payload = ['email' => $mahasiswa->user->email, 'nama_mahasiswa' => 'Mahasiswa Uji'];

        $this->actingAs($mahasiswa->user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('<option value="Teknik Multimedia dan Digital"', false);

        $this->actingAs($mahasiswa->user)
            ->patch('/profile', $payload + ['program_studi' => 'Ilmu Komputer'])
            ->assertSessionHasErrors('program_studi');

        $this->actingAs($mahasiswa->user)
            ->patch('/profile', $payload + ['program_studi' => 'Teknik Multimedia dan Digital'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Teknik Multimedia dan Digital', $mahasiswa->fresh()->program_studi);
    }
}
