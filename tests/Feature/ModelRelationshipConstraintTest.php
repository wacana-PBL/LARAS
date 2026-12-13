<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_proposal_and_schedule_relations_follow_the_foreign_keys(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $pengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id]);
        $jadwal = Jadwal::factory()->create(['id_pengajuan' => $pengajuan->id]);

        $mahasiswa->load('user', 'pengajuan');
        $jadwal->load('pengajuan.mahasiswa.user', 'dosen');

        $this->assertSame($mahasiswa->id_pengguna, $mahasiswa->user->id);
        $this->assertTrue($mahasiswa->pengajuan->sole()->is($pengajuan));
        $this->assertTrue($jadwal->pengajuan->is($pengajuan));
        $this->assertTrue($jadwal->pengajuan->mahasiswa->is($mahasiswa));
        $this->assertNotNull($jadwal->dosen);
    }

    public function test_pengajuan_role_columns_resolve_assigned_dosen_and_clear_on_delete(): void
    {
        $pembimbing = Dosen::factory()->create();
        $penguji1 = Dosen::factory()->create();
        $pengajuan = Pengajuan::factory()->create([
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
            'id_penguji_1' => $penguji1->id,
            'status_penguji_1' => 'pending',
        ]);

        $this->assertTrue($pengajuan->pembimbing->is($pembimbing));
        $this->assertTrue($pengajuan->penguji1->is($penguji1));
        $this->assertSame('pembimbing', $pengajuan->roleForDosen($pembimbing->id));
        $this->assertSame('penguji 1', $pengajuan->roleForDosen($penguji1->id));
        $this->assertSame(2, $pengajuan->assignedRoles()->count());

        $penguji1->delete();
        $this->assertNull($pengajuan->fresh()->id_penguji_1);
    }

    public function test_deleting_a_student_account_cascades_only_through_its_owned_records(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        $pengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $mahasiswa->id]);
        $jadwal = Jadwal::factory()->create(['id_pengajuan' => $pengajuan->id]);
        $otherMahasiswa = Mahasiswa::factory()->create();
        $otherPengajuan = Pengajuan::factory()->create(['id_mahasiswa' => $otherMahasiswa->id]);

        $mahasiswa->user->delete();

        $this->assertDatabaseMissing('mahasiswas', ['id' => $mahasiswa->id]);
        $this->assertDatabaseMissing('pengajuans', ['id' => $pengajuan->id]);
        $this->assertDatabaseMissing('jadwals', ['id' => $jadwal->id]);
        $this->assertDatabaseHas('pengajuans', ['id' => $otherPengajuan->id]);
    }
}
