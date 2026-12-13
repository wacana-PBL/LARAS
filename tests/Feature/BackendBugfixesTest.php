<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\RubrikKriteria;
use App\Models\Seminar_Proposal;
use App\Models\User;
use App\Services\PenilaianSidang;
use App\Services\Penjadwalan;
use Database\Seeders\DosenSeeder;
use Database\Seeders\RuanganSeeder;
use Database\Seeders\RubrikKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BackendBugfixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    public function test_bug1_web_plotting_conflict_redirects_friendly_while_json_stays_409_and_dosen_seeder_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pembimbing = Dosen::factory()->create();
        $penguji1 = Dosen::factory()->create();

        $pengajuan = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'id_pembimbing' => $pembimbing->id,
            'status_pembimbing' => 'diterima',
        ]);

        $pengajuan->beritaAcara()->create([
            'nomor' => 'BA-SIDANG-2026-'.$pengajuan->id,
            'status' => 'terbit',
            'nilai_akhir' => 82,
            'keputusan' => 'lulus',
            'published_at' => now(),
        ]);

        $payload = [
            'assignments' => [
                'pembimbing' => $pembimbing->id,
                'penguji 1' => $penguji1->id,
            ],
        ];

        $this->actingAs($admin)
            ->from(route('admin.plotting'))
            ->put(route('admin.plotting.update', $pengajuan), $payload)
            ->assertRedirect(route('admin.plotting'))
            ->assertSessionHas('error', 'Penugasan tidak dapat diubah karena berita acara sidang sudah terbit.');

        $this->actingAs($admin)
            ->putJson(route('admin.plotting.update', $pengajuan), $payload)
            ->assertConflict()
            ->assertJsonPath('message', 'Penugasan tidak dapat diubah karena berita acara sidang sudah terbit.');

        $unlocked = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.plotting'))
            ->put(route('admin.plotting.update', $unlocked), [
                'assignments' => [
                    'pembimbing' => $pembimbing->id,
                    'penguji 1' => $pembimbing->id,
                ],
            ])
            ->assertRedirect(route('admin.plotting'))
            ->assertSessionHasErrors([
                'assignments.penguji 1' => 'Satu dosen tidak dapat mengisi lebih dari satu peran pada pengajuan yang sama.',
            ]);

        $beforeCount = Dosen::count();
        $this->seed(DosenSeeder::class);
        $afterFirstSeed = Dosen::count();
        $this->assertSame($beforeCount + 8, $afterFirstSeed);
        $this->assertGreaterThanOrEqual(3, Dosen::where('role_1', 'penguji')->orWhere('role_2', 'penguji')->count());

        $this->seed(DosenSeeder::class);
        $this->assertSame($afterFirstSeed, Dosen::count());
    }

    public function test_bug2_dashboard_and_jadwal_share_consistent_siap_dijadwalkan_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = Mahasiswa::factory()->create(['nama_mahasiswa' => 'Budi Santoso']);

        $semproSiap = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'judul_penelitian' => 'Analisis Kinerja Query Neon',
        ]);

        $sidangSiap = Pengajuan::factory()->create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
            'judul_penelitian' => 'Implementasi Sistem LARAS',
        ]);

        // Must be excluded from "Siap Dijadwalkan"
        Pengajuan::factory()->create([
            'jenis_pengajuan' => 'bimbingan',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'pending',
            'is_active' => true,
        ]);
        Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'rejected',
            'is_active' => true,
        ]);
        Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => false,
        ]);

        $alreadyScheduled = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'sidang skripsi',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        Jadwal::factory()->create(['id_pengajuan' => $alreadyScheduled->id]);

        $legacySempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal',
            'status_pengajuan' => 'approved',
            'is_active' => true,
        ]);
        Seminar_Proposal::factory()->create(['id_pengajuan' => $legacySempro->id]);

        $expectedIds = [$sidangSiap->id, $semproSiap->id];

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(2, $dashboard->viewData('counts')['approved']);

        $jadwalIndex = $this->actingAs($admin)->get(route('admin.jadwal'))->assertOk();
        $this->assertSame($expectedIds, $jadwalIndex->viewData('siapDijadwalkan')->pluck('id')->all());
        $jadwalIndex->assertSee('Analisis Kinerja Query Neon')
            ->assertSee('Implementasi Sistem LARAS')
            ->assertSee(route('admin.create.jadwal.form', ['pengajuan' => $semproSiap->id]), false)
            ->assertSee(route('admin.create.jadwal.form', ['pengajuan' => $sidangSiap->id]), false);

        $jadwalCreate = $this->actingAs($admin)->get(route('admin.create.jadwal.form'))->assertOk();
        $this->assertSame($expectedIds, $jadwalCreate->viewData('pengajuans')->pluck('id')->all());
    }

    public function test_bug3_root_and_login_execute_zero_database_queries_and_file_defaults_configured(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertRedirect('login');
        $this->assertCount(0, DB::getQueryLog());

        DB::flushQueryLog();
        $this->get('/login')->assertOk();
        $this->assertCount(0, DB::getQueryLog());

        DB::disableQueryLog();

        $this->assertStringContainsString("env('SESSION_DRIVER', 'file')", file_get_contents(config_path('session.php')));
        $this->assertStringContainsString("env('CACHE_STORE', 'file')", file_get_contents(config_path('cache.php')));
    }

    public function test_bug4_ruangan_seeder_and_manual_lokasi_input_work_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->seed(RuanganSeeder::class);
        $this->assertSame(8, Ruangan::count());
        $this->seed(RuanganSeeder::class);
        $this->assertSame(8, Ruangan::count());

        $seededRoom = Ruangan::where('kode_ruangan', 'R-301')->firstOrFail();
        $dosen1 = Dosen::factory()->create();
        $dosen2 = Dosen::factory()->create();
        $dosen3 = Dosen::factory()->create();

        $p1 = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'is_active' => true]);
        $p2 = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'is_active' => true]);
        $p3 = Pengajuan::factory()->create(['jenis_pengajuan' => 'sidang skripsi', 'status_pengajuan' => 'approved', 'is_active' => true]);

        $date = now()->addDays(2)->toDateString();

        // Validation when neither id_ruangan nor lokasi_jadwal is provided
        $this->actingAs($admin)->post(route('admin.store.jadwal'), [
            'id_pengajuan' => $p1->id,
            'id_dosen' => $dosen1->id,
            'tanggal_jadwal' => $date,
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
        ])->assertSessionHasErrors('lokasi_jadwal');

        // Select seeded room via id_ruangan without lokasi_jadwal
        $this->actingAs($admin)->post(route('admin.store.jadwal'), [
            'id_pengajuan' => $p1->id,
            'id_dosen' => $dosen1->id,
            'id_ruangan' => $seededRoom->id,
            'tanggal_jadwal' => $date,
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jadwals', [
            'id_pengajuan' => $p1->id,
            'id_ruangan' => $seededRoom->id,
            'lokasi_jadwal' => 'R-301',
        ]);

        // Typing seeded room code with different casing reuses existing room & catches conflict
        $this->actingAs($admin)->post(route('admin.store.jadwal'), [
            'id_pengajuan' => $p2->id,
            'id_dosen' => $dosen2->id,
            'lokasi_jadwal' => 'r-301',
            'tanggal_jadwal' => $date,
            'waktu_mulai' => '09:30',
            'waktu_selesai' => '10:30',
        ])->assertSessionHasErrors('id_ruangan');
        $this->assertSame(8, Ruangan::count());

        // Typing a brand-new manual room preserves casing and stores room + schedule cleanly
        $this->actingAs($admin)->post(route('admin.store.jadwal'), [
            'id_pengajuan' => $p3->id,
            'id_dosen' => $dosen3->id,
            'lokasi_jadwal' => 'Ruang Sidang 3.2',
            'tanggal_jadwal' => $date,
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ruangans', ['kode_ruangan' => 'Ruang Sidang 3.2']);
        $this->assertDatabaseHas('jadwals', ['id_pengajuan' => $p3->id, 'lokasi_jadwal' => 'Ruang Sidang 3.2']);

        // Null id_ruangan fallback in Penjadwalan::periksa allows different manual locations and catches same manual location
        $nullRoomSchedule = Jadwal::factory()->create([
            'id_ruangan' => null,
            'lokasi_jadwal' => 'Aula Gedung A',
            'tanggal_jadwal' => now()->addDays(4)->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'id_dosen' => $dosen1->id,
        ]);

        $differentManual = new Jadwal([
            'id_ruangan' => null,
            'lokasi_jadwal' => 'Aula Gedung B',
            'tanggal_jadwal' => $nullRoomSchedule->tanggal_jadwal,
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'id_dosen' => $dosen2->id,
            'pembimbing_hadir' => false,
        ]);
        app(Penjadwalan::class)->periksa($differentManual, $p2, collect());

        $sameManual = new Jadwal([
            'id_ruangan' => null,
            'lokasi_jadwal' => 'aula gedung a',
            'tanggal_jadwal' => $nullRoomSchedule->tanggal_jadwal,
            'waktu_mulai' => '13:30:00',
            'waktu_selesai' => '14:30:00',
            'id_dosen' => $dosen2->id,
            'pembimbing_hadir' => false,
        ]);

        $this->expectException(ValidationException::class);
        app(Penjadwalan::class)->periksa($sameManual, $p2, collect());
    }

    public function test_bug5_admin_rubrik_persists_validates_weight_and_feeds_default_rubric(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->seed(RubrikKriteriaSeeder::class);
        $this->assertSame(4, RubrikKriteria::count());
        $this->seed(RubrikKriteriaSeeder::class);
        $this->assertSame(4, RubrikKriteria::count());

        $response = $this->actingAs($admin)->get(route('admin.rubrik'))->assertOk();
        $rubrik = $response->viewData('rubrik');
        $this->assertCount(4, $rubrik);
        $this->assertSame(100, $rubrik->sum('bobot_penilaian'));

        // Reject total weight != 100
        $this->actingAs($admin)->put(route('admin.rubrik.update'), [
            'kriteria' => [
                ['kriteria_penilaian' => 'Metodologi', 'bobot_penilaian' => 50],
                ['kriteria_penilaian' => 'Presentasi', 'bobot_penilaian' => 40],
            ],
        ])->assertSessionHasErrors('kriteria');

        // Reject duplicate criterion names
        $this->actingAs($admin)->put(route('admin.rubrik.update'), [
            'kriteria' => [
                ['kriteria_penilaian' => 'Metodologi', 'bobot_penilaian' => 50],
                ['kriteria_penilaian' => 'metodologi', 'bobot_penilaian' => 50],
            ],
        ])->assertSessionHasErrors('kriteria.1.kriteria_penilaian');

        $firstExisting = RubrikKriteria::orderBy('urutan')->firstOrFail();

        // Update existing, delete others, and add a new criterion totaling 100%
        $this->actingAs($admin)->put(route('admin.rubrik.update'), [
            'kriteria' => [
                [
                    'id' => $firstExisting->id,
                    'kriteria_penilaian' => 'Kualitas Konsep & Riset',
                    'ringkasan' => 'Kedalaman landasan teori.',
                    'deskripsi' => 'Dinilai dari orisinalitas dan ketepatan metode.',
                    'bobot_penilaian' => 60,
                ],
                [
                    'id' => 'custom-new-1',
                    'kriteria_penilaian' => 'Inovasi & Implementasi Sistem',
                    'ringkasan' => 'Kualitas prototipe dan demo.',
                    'deskripsi' => 'Dinilai dari keandalan demo aplikasi saat sidang.',
                    'bobot_penilaian' => 40,
                ],
            ],
        ])->assertRedirect(route('admin.rubrik'))->assertSessionHas('success');

        $this->assertSame(2, RubrikKriteria::count());
        $this->assertDatabaseHas('rubrik_kriterias', [
            'id' => $firstExisting->id,
            'kriteria_penilaian' => 'Kualitas Konsep & Riset',
            'bobot_penilaian' => 60,
        ]);
        $this->assertDatabaseHas('rubrik_kriterias', [
            'kriteria_penilaian' => 'Inovasi & Implementasi Sistem',
            'bobot_penilaian' => 40,
        ]);

        $bawaan = app(PenilaianSidang::class)->rubrikBawaan();
        $this->assertCount(2, $bawaan);
        $this->assertSame(['Kualitas Konsep & Riset', 'Inovasi & Implementasi Sistem'], $bawaan->pluck('kriteria_penilaian')->all());
        $this->assertSame(100, $bawaan->sum('bobot_penilaian'));
    }
}
