<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerbaikanError500AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_edit_dan_update_dosen_admin_berjalan_normal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create(['nama_dosen' => 'Dr. Lama']);

        $this->actingAs($admin)
            ->get(route('admin.edit.dosen', $dosen))
            ->assertOk()
            ->assertSee('Detail &amp; Edit Data Dosen', false)
            ->assertSee(route('admin.update.dosen', $dosen), false)
            ->assertSee(route('admin.daftar-dosen'), false)
            ->assertDontSee(route('dosen.dashboard'), false);

        $this->actingAs($admin)
            ->put(route('admin.update.dosen', $dosen), [
                'nama_dosen' => 'Dr. Baru',
                'email' => 'dosen.baru@laras.test',
                'password' => 'sandibaru123',
            ])
            ->assertRedirect(route('admin.edit.dosen', $dosen))
            ->assertSessionHas('success', 'Dosen berhasil diperbarui.');

        $this->actingAs($admin)
            ->get(route('admin.edit.dosen', $dosen))
            ->assertOk()
            ->assertSee('value="Dr. Baru"', false)
            ->assertSee('value="dosen.baru@laras.test"', false);

        $dosen->refresh();
        $this->assertSame('Dr. Baru', $dosen->nama_dosen);
        $this->assertSame('dosen.baru@laras.test', $dosen->user->email);
        $this->assertTrue(Hash::check('sandibaru123', $dosen->user->password));

        $this->actingAs($admin)
            ->put(route('admin.update.dosen', $dosen), [
                'nama_dosen' => 'Dr. Tanpa Sandi',
                'email' => 'dosen.baru@laras.test',
            ])
            ->assertRedirect(route('admin.edit.dosen', $dosen))
            ->assertSessionHasNoErrors();

        $dosen->refresh();
        $this->assertSame('Dr. Tanpa Sandi', $dosen->nama_dosen);
        $this->assertTrue(Hash::check('sandibaru123', $dosen->user->password));

        $this->actingAs($admin)
            ->from(route('admin.edit.dosen', $dosen))
            ->followingRedirects()
            ->put(route('admin.update.dosen', $dosen), [
                'nama_dosen' => ['Array'],
                'email' => ['arr@laras.test'],
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('value="Dr. Tanpa Sandi"', false);
    }

    public function test_akses_edit_dan_update_dosen_ditutup_untuk_non_admin(): void
    {
        $dosen = Dosen::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();
        $payload = [
            'nama_dosen' => 'Nama Baru',
            'email' => 'baru@laras.test',
        ];

        $this->get(route('admin.edit.dosen', $dosen))->assertRedirect(route('login'));
        $this->put(route('admin.update.dosen', $dosen), $payload)->assertRedirect(route('login'));

        $this->actingAs($dosen->user)->get(route('admin.edit.dosen', $dosen))->assertForbidden();
        $this->actingAs($dosen->user)->put(route('admin.update.dosen', $dosen), $payload)->assertForbidden();

        $this->actingAs($mahasiswa->user)->get(route('admin.edit.dosen', $dosen))->assertForbidden();
        $this->actingAs($mahasiswa->user)->put(route('admin.update.dosen', $dosen), $payload)->assertForbidden();
    }

    public function test_jadwal_bulanan_admin_memfilter_tanggal_dan_menolak_format_tidak_valid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();

        $pengajuanDesember = Pengajuan::factory()->create(['judul_penelitian' => 'Sidang Bulan Desember']);
        Jadwal::factory()->create([
            'id_pengajuan' => $pengajuanDesember->id,
            'tanggal_jadwal' => '2026-12-15',
        ]);

        $pengajuanNovember = Pengajuan::factory()->create(['judul_penelitian' => 'Sidang Bulan November']);
        Jadwal::factory()->create([
            'id_pengajuan' => $pengajuanNovember->id,
            'tanggal_jadwal' => '2026-11-20',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.bulan', '2026-12'))
            ->assertOk()
            ->assertSee('Sidang Bulan Desember')
            ->assertDontSee('Sidang Bulan November')
            ->assertSee(route('admin.jadwal'), false);

        foreach (['abc', '2026-13', '2026-00', '2026-1', '2026-12-01'] as $tanggalTidakValid) {
            $this->actingAs($admin)
                ->get(route('admin.jadwal.bulan', $tanggalTidakValid))
                ->assertNotFound();
        }

        $this->actingAs($dosen->user)->get(route('admin.jadwal.bulan', '2026-12'))->assertForbidden();
        $this->actingAs($mahasiswa->user)->get(route('admin.jadwal.bulan', '2026-12'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.jadwal.bulan', '2026-12'))->assertRedirect(route('login'));
    }

    public function test_dokumen_show_admin_mengembalikan_404_jika_file_hilang_dan_unduh_jika_ada(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $dosen = Dosen::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();

        $hilang = Dokumen::factory()->create([
            'file_path' => 'dokumen/tidak-ada.pdf',
            'nama_file' => 'hilang.pdf',
        ]);
        $kosong = Dokumen::factory()->create([
            'file_path' => '',
            'nama_file' => 'kosong.pdf',
        ]);

        Storage::disk('local')->put('dokumen/lokal.pdf', 'isi-pdf-lokal');
        $lokal = Dokumen::factory()->create([
            'file_path' => 'dokumen/lokal.pdf',
            'nama_file' => 'berkas-lokal.pdf',
        ]);

        Storage::disk('public')->put('dokumen/publik.pdf', 'isi-pdf-publik');
        $publik = Dokumen::factory()->create([
            'file_path' => 'dokumen/publik.pdf',
            'nama_file' => 'berkas-publik.pdf',
        ]);

        $this->actingAs($admin)->get(route('admin.dokumen.show', $hilang))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.dokumen.show', $kosong))->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.dokumen.show', $lokal))
            ->assertOk()
            ->assertDownload('berkas-lokal.pdf');

        $this->actingAs($admin)
            ->get(route('admin.dokumen.show', $publik))
            ->assertOk()
            ->assertDownload('berkas-publik.pdf');

        $this->actingAs($dosen->user)->get(route('admin.dokumen.show', $lokal))->assertForbidden();
        $this->actingAs($mahasiswa->user)->get(route('admin.dokumen.show', $lokal))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.dokumen.show', $lokal))->assertRedirect(route('login'));
    }
}
