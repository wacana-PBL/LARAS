<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PenjadwalanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->withoutVite();
    }

    private function slot(string $jenis = 'sidang skripsi'): array
    {
        return [
            'id_pengajuan' => Pengajuan::factory()->create(['jenis_pengajuan' => $jenis])->id,
            'id_dosen' => Dosen::factory()->create()->id,
            'tanggal_jadwal' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'lokasi_jadwal' => 'A1',
        ];
    }

    public function test_room_conflicts_on_create_and_update_and_adjacent_slots(): void
    {
        $first = $this->slot();
        $second = $this->slot();
        $url = route('admin.store.jadwal');
        $this->post($url, $first)->assertSessionHasNoErrors();
        $second['waktu_mulai'] = '09:30';
        $second['lokasi_jadwal'] = 'a1';
        $this->post($url, $second)->assertSessionHasErrors('id_ruangan');
        $second['waktu_mulai'] = '10:00';
        $second['waktu_selesai'] = '11:00';
        $this->post($url, $second)->assertSessionHasNoErrors();
        $edit = route('admin.update.jadwal', Jadwal::latest('id')->first());
        $this->put($edit, $second)->assertSessionHasNoErrors();
        $second['waktu_mulai'] = '09:59';
        $this->put($edit, $second)->assertSessionHasErrors('id_ruangan');
        $this->get(route('admin.jadwal'))->assertOk()->assertSee('Tidak hadir');
        $this->get(route('admin.create.jadwal.form'))->assertOk();
    }

    public function test_database_rejects_same_room_date_and_start_with_different_end(): void
    {
        $this->post(route('admin.store.jadwal'), $this->slot())->assertSessionHasNoErrors();
        $duplicate = Jadwal::first()->getAttributes();
        unset($duplicate['id']);
        $duplicate['id_pengajuan'] = $this->slot()['id_pengajuan'];
        $duplicate['waktu_selesai'] = '12:00:00';
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('jadwals')->insert($duplicate);
    }

    public function test_changing_plotting_or_moving_a_schedule_cannot_double_book_an_examiner(): void
    {
        $first = $this->slot();
        $second = $this->slot();
        $second['lokasi_jadwal'] = 'B2';
        $this->post(route('admin.store.jadwal'), $first)->assertSessionHasNoErrors();
        $this->post(route('admin.store.jadwal'), $second)->assertSessionHasNoErrors();
        $plot = route('admin.plotting.update', $second['id_pengajuan']);
        $assignment = ['assignments' => ['penguji 2' => $first['id_dosen']]];
        $this->put($plot, $assignment)->assertSessionHasErrors('id_dosen');
        $this->assertNull(Pengajuan::findOrFail($second['id_pengajuan'])->id_penguji_2);
        $edit = route('admin.update.jadwal', Jadwal::where('id_pengajuan', $second['id_pengajuan'])->first());
        $second['tanggal_jadwal'] = now()->addDays(2)->toDateString();
        $this->put($edit, $second)->assertSessionHasNoErrors();
        $this->put($plot, $assignment)->assertSessionHasNoErrors();
        $second['tanggal_jadwal'] = $first['tanggal_jadwal'];
        $this->put($edit, $second)->assertSessionHasErrors('id_dosen');
    }

    public function test_migration_preserves_old_room_names_and_unknown_attendance(): void
    {
        $migration = require database_path('migrations/2026_12_03_000001_add_room_and_attendance_to_jadwals.php');
        $migration->down();
        $first = $this->slot();
        $second = $this->slot();
        $second['lokasi_jadwal'] = 'a1';
        $second['waktu_mulai'] = '11:00';
        $second['waktu_selesai'] = '12:00';
        DB::table('jadwals')->insert([$first, $second]);
        $migration->up();
        $this->assertDatabaseCount('ruangans', 1);
        $this->assertEquals(1, DB::table('jadwals')->distinct()->count('id_ruangan'));
        $this->assertDatabaseHas('jadwals', ['lokasi_jadwal' => 'A1', 'pembimbing_hadir' => null]);
    }

    public static function roles(): array
    {
        return [['penguji 1'], ['penguji 2'], ['penguji 3'], ['pembimbing']];
    }

    #[DataProvider('roles')]
    public function test_lecturer_conflicts_across_roles_and_rooms(string $role): void
    {
        $first = $this->slot();
        $second = $this->slot();
        $second['lokasi_jadwal'] = 'B1';
        $lecturer = Dosen::factory()->create();
        foreach ([[$first, $role], [$second, 'penguji 3']] as [$slot, $assignment]) {
            [$idColumn, $statusColumn] = Pengajuan::ROLE_COLUMNS[$assignment];
            Pengajuan::findOrFail($slot['id_pengajuan'])->update([
                $idColumn => $lecturer->id,
                $statusColumn => 'pending',
            ]);
        }
        $first['pembimbing_hadir'] = $role === 'pembimbing';
        $this->post(route('admin.store.jadwal'), $first)->assertSessionHasNoErrors();
        $this->post(route('admin.store.jadwal'), $second)->assertSessionHasErrors('id_dosen');
    }

    public function test_sempro_requires_an_assigned_present_supervisor_on_create_update_and_replot(): void
    {
        $slot = $this->slot('seminar proposal');
        $slot['pembimbing_hadir'] = true;
        $this->post(route('admin.store.jadwal'), $slot)->assertSessionHasErrors('pembimbing_hadir');
        $pengajuan = Pengajuan::findOrFail($slot['id_pengajuan']);
        $pengajuan->update(['id_pembimbing' => $slot['id_dosen'], 'status_pembimbing' => 'pending']);
        $this->post(route('admin.store.jadwal'), $slot)->assertSessionHasNoErrors();
        $slot['pembimbing_hadir'] = false;
        $this->put(route('admin.update.jadwal', Jadwal::first()), $slot)->assertSessionHasErrors('pembimbing_hadir');
        $this->put(route('admin.plotting.update', $pengajuan), ['assignments' => []])->assertSessionHasErrors('pembimbing_hadir');
        $this->put(route('admin.plotting.update', $pengajuan), ['assignments' => [
            'pembimbing' => $slot['id_dosen'], 'penguji 3' => $slot['id_dosen'],
        ]])->assertSessionHasErrors('assignments.penguji 3');
    }
}
