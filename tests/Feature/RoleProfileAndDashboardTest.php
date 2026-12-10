<?php

namespace Tests\Feature;

use App\Models\Detail_Penilaian;
use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Plotting_Dosen_Pengajuan;
use App\Models\Seminar_Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleProfileAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_profile_reads_and_updates_the_student_record(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create([
            'id_pengguna' => $user->id,
            'nama_mahasiswa' => 'Nadra Zaki Saputra',
            'nim' => '2507411071',
            'program_studi' => 'SI Teknik Informatika',
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Nadra Zaki Saputra')
            ->assertSee('2507411071')
            ->assertSee('SI Teknik Informatika');

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => 'nadra@example.com',
                'nama_mahasiswa' => 'Nadra Saputra',
                'program_studi' => 'SI Teknik Informatika',
                'no_hp' => '08123456789',
                'kontak_darurat' => '08987654321 (Bapak)',
                'alamat' => 'Jl. Margonda Raya No. 45, Depok',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('nadra@example.com', $user->fresh()->email);
        $this->assertSame('Nadra Saputra', $mahasiswa->fresh()->nama_mahasiswa);
        $this->assertSame('08123456789', $mahasiswa->fresh()->no_hp);
    }

    public function test_dosen_profile_reads_and_updates_the_lecturer_record(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::factory()->create([
            'id_pengguna' => $user->id,
            'nama_dosen' => 'Bambang Warsuta',
            'nidn' => '0019057504',
            'kuota_bimbingan' => 5,
        ]);

        $this->actingAs($user)
            ->get('/dosen/profil')
            ->assertOk()
            ->assertSee('Bambang Warsuta')
            ->assertSee('0019057504');

        $this->actingAs($user)
            ->patch('/profile', [
                'email' => $user->email,
                'nama_dosen' => 'Bambang Warsuta, S.Kom., M.T.I.',
                'nidn' => '0019057504',
                'kuota_bimbingan' => 8,
                'no_hp' => '081211112222',
                'alamat' => 'Depok',
                'keahlian' => 'Web Development',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame(8, $dosen->fresh()->kuota_bimbingan);
        $this->assertSame('Web Development', $dosen->fresh()->keahlian);
    }

    public function test_admin_profile_uses_the_laras_page_and_updates_the_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.laras@example.com']);

        $this->actingAs($admin)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Profil Admin')
            ->assertSee('admin.laras@example.com')
            ->assertDontSee('Profile Information');

        $this->actingAs($admin)
            ->patch('/profile', ['email' => 'koordinator.laras@example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('koordinator.laras@example.com', $admin->fresh()->email);
    }

    public function test_mahasiswa_dashboard_uses_the_active_pengajuan(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::factory()->create(['id_pengguna' => $user->id]);
        $pembimbing = Dosen::factory()->create(['nama_dosen' => 'Bambang Warsuta']);

        $pengajuan = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'judul_penelitian' => 'Sistem Manajemen Sidang LARAS',
        ]);

        Plotting_Dosen_Pengajuan::factory()->create([
            'id_pengajuan' => $pengajuan->id,
            'id_dosen' => $pembimbing->id,
            'role' => 'pembimbing',
            'status_plotting' => 'diterima',
        ]);

        Konsultasi::factory()->create([
            'id_pengajuan' => $pengajuan->id,
            'id_dosen' => $pembimbing->id,
            'status_logbook' => 'approved',
            'status_approval' => 'approved',
        ]);

        foreach ([85, 95] as $nilai) {
            Detail_Penilaian::factory()->create([
                'id_pengajuan' => $pengajuan->id,
                'id_dosen' => $pembimbing->id,
                'nilai_skor' => $nilai,
            ]);
        }

        Seminar_Proposal::factory()->create([
            'id_pengajuan' => $pengajuan->id,
            'tanggal_sidang' => '2026-12-15',
        ]);

        $this->actingAs($user)
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('Sistem Manajemen Sidang LARAS')
            ->assertSee('ACC FULL')
            ->assertSee('90')
            ->assertSee('1 / 1')
            ->assertSee('Bambang Warsuta')
            ->assertSee('15 Des 2026');
    }

    public function test_dosen_dashboard_counts_mentees_and_pending_logbooks(): void
    {
        $user = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::factory()->create(['id_pengguna' => $user->id]);
        $pengajuan = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'bimbingan',
            'status_pengajuan' => 'approved',
        ]);

        Plotting_Dosen_Pengajuan::factory()->create([
            'id_pengajuan' => $pengajuan->id,
            'id_dosen' => $dosen->id,
            'role' => 'pembimbing',
            'status_plotting' => 'diterima',
        ]);

        Konsultasi::factory()->create([
            'id_pengajuan' => $pengajuan->id,
            'id_dosen' => $dosen->id,
            'status_logbook' => 'submitted',
            'status_approval' => 'pending',
        ]);

        $this->actingAs($user)
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('Total Anak Didik (Aktif)')
            ->assertSee('Perlu ACC Bimbingan')
            ->assertSee('Logbook menunggu review')
            ->assertSee('Tidak ada nilai yang perlu diinput.');
    }

    public function test_admin_dashboard_lists_recent_pengajuan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Nadra Zaki Saputra']);

        Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Nadra Zaki Saputra mengirim pengajuan Seminar Proposal.');
    }
}
