<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Throwable;

/** Ordered business scenario. Failed checkpoints stay failures; fixtures only unblock downstream coverage. */
class AlurEndToEndTest extends TestCase
{
    private array $evidence = [];

    private array $bridges = [];

    protected function setUp(): void
    {
        // Fail closed BEFORE application boot, including inherited shell environment.
        foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
        parent::setUp();
        if (app()->configurationIsCached()) {
            throw new \RuntimeException('Refusing cached configuration; no migrations executed.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null,
            'logging.default' => 'null', 'app.key' => 'base64:'.base64_encode(str_repeat('q', 32))]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        // No RefreshDatabase and no migrate:fresh: create schema only in the new in-memory connection.
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Storage::fake('local');
    }

    private function check(string $no, string $expected, \Closure $test): void
    {
        try {
            $actual = $test();
            $this->evidence[] = compact('no', 'expected') + ['result' => 'PASS', 'actual' => $actual];
        } catch (Throwable $e) {
            $this->evidence[] = compact('no', 'expected') + ['result' => 'FAIL', 'actual' => $e->getMessage()];
        }
    }

    private function pdf(string $name = 'proposal.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
    }

    private function proposal(): array
    {
        return ['judul_penelitian' => 'QA LARAS', 'versi_dokumen' => 'v1', 'file' => $this->pdf()];
    }

    private function application(Mahasiswa $student, string $type): Pengajuan
    {
        return Pengajuan::factory()->create(['id_mahasiswa' => $student->id, 'jenis_pengajuan' => $type,
            'status_pengajuan' => 'pending', 'is_active' => true, 'usulan_dosen_pembimbing' => []]);
    }

    private function logs(Pengajuan $application, Dosen $supervisor, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->actingAs($application->mahasiswa->user)->post('/mahasiswa/logbook', [
                'id_pengajuan' => $application->id, 'tanggal_konsultasi' => now()->toDateString(),
                'metode_konsultasi' => 'online', 'catatan_progress' => 'Konsultasi QA '.$i, 'intent' => 'submitted',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $log = Konsultasi::latest('id')->firstOrFail();
            $this->assertSame('submitted', $log->status_logbook);
            $this->actingAs($supervisor->user)->patch('/dosen/logbook/'.$log->id.'/review', ['status_approval' => 'approved'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->patch('/dosen/logbook/'.$log->id.'/presensi', ['status_presensi' => 'hadir'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('konsultasis', ['id' => $log->id, 'status_logbook' => 'approved', 'status_approval' => 'approved', 'status_presensi' => 'hadir']);
        }
    }

    public function test_alur_berurutan_dengan_guard_dan_bukti(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->check('1a', 'Admin membuat mahasiswa dan empat dosen via HTTP', function () use ($admin) {
            foreach (['mahasiswa', 'dosen', 'dosen', 'dosen', 'dosen'] as $i => $role) {
                $this->actingAs($admin)->post('/admin/store/account', [
                    'email' => "qa$i@example.test", 'password' => 'password123', 'password_confirmation' => 'password123',
                    'role' => $role, 'name' => "QA $i", 'nim' => 'QA001', 'program_studi' => 'Teknik Informatika',
                ])->assertRedirect()->assertSessionHasNoErrors();
            }
            $this->assertDatabaseCount('mahasiswas', 1);
            $this->assertDatabaseCount('dosens', 4);

            return 'HTTP 302 x5; mahasiswas=1, dosens=4';
        });
        $student = Mahasiswa::firstOrFail();
        $panel = Dosen::orderBy('id')->get();
        $supervisor = $panel[0];
        $this->check('1b', 'Admin membuat dua ruangan', function () use ($admin) {
            foreach (['QA-A', 'QA-B'] as $room) {
                $this->actingAs($admin)->post('/admin/store/ruangan', ['kode_ruangan' => $room, 'nama_gedung' => 'QA'])->assertRedirect()->assertSessionHasNoErrors();
            }
            $this->assertDatabaseCount('ruangans', 2);

            return 'HTTP 302; ruangans=2';
        });
        if (Ruangan::count() < 2) {
            $this->bridges[] = '1b: dua ruangan fixture dibuat karena POST admin ditolak; bukan keberhasilan pembuatan via HTTP.';
            foreach (['QA-A', 'QA-B'] as $room) {
                DB::table('ruangans')->insertOrIgnore(['kode_ruangan' => $room]);
            }
        }
        $rooms = Ruangan::orderBy('id')->get();
        $this->check('1c', 'Mahasiswa mengirim pengajuan pembimbing melalui endpoint aplikasi', function () use ($student, $supervisor) {
            $this->actingAs($student->user)->postJson('/mahasiswa/create/pengajuan/pembimbing', [
                'semester' => '7', 'tahun_ajaran' => '2026', 'jenis_pengajuan' => 'bimbingan', 'judul_penelitian' => 'QA LARAS',
                'status_pengajuan' => 'pending', 'id_mahasiswa' => $student->id, 'usulan_dosen_pembimbing' => $supervisor->nama_dosen,
            ])->assertRedirect();
            $this->assertDatabaseCount('pengajuans', 1);

            return 'HTTP 302; pengajuans=1';
        });
        $bimbingan = Pengajuan::first();
        if (! $bimbingan) {
            $bimbingan = $this->application($student, 'bimbingan');
            $this->bridges[] = '1c: pengajuan bimbingan fixture karena pendaftaran gagal.';
        }
        $quota = $supervisor->kuota_bimbingan;
        // Plotting dosen adalah langkah admin terpisah (/admin/plotting), bukan efek approval.
        $this->check('1d', 'Approval mengubah status menjadi approved tanpa mengubah kuota', function () use ($admin, $bimbingan, $supervisor, $quota) {
            $this->actingAs($admin)->patch('/admin/verifikasi/'.$bimbingan->id, ['status_pengajuan' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('approved', $bimbingan->fresh()->status_pengajuan);
            $this->assertEquals($quota, $supervisor->fresh()->kuota_bimbingan);

            return 'HTTP 302; approved; kuota='.$quota;
        });
        $this->bridges[] = 'Observasi approval: status='.$bimbingan->fresh()->status_pengajuan.'; pembimbing='.($bimbingan->fresh()->id_pembimbing ? 1 : 0).'; kuota '.$quota.' -> '.$supervisor->fresh()->kuota_bimbingan;
        if (! $bimbingan->fresh()->id_pembimbing) {
            $bimbingan->update(['id_pembimbing' => $supervisor->id, 'status_pembimbing' => 'pending']);
            $this->bridges[] = '1d: plotting pembimbing fixture ditambahkan supaya endpoint logbook dapat diuji.';
        }
        $this->check('3-neg', 'Kurang dari 3 konsultasi: 422 dan pesan validasi, tanpa dokumen', function () use ($student) {
            $this->actingAs($student->user)->postJson('/mahasiswa/pendaftaran/sempro', $this->proposal())->assertUnprocessable()->assertJsonValidationErrors('konsultasi');
            $this->assertDatabaseCount('dokumens', 0);

            return 'HTTP 422; errors.konsultasi; dokumens=0';
        });
        $this->check('2', '3 submitted -> approved + hadir; dashboard total=3 dan approved=3', function () use ($bimbingan, $supervisor, $student) {
            $this->logs($bimbingan, $supervisor, 3);
            $this->actingAs($student->user)->get('/mahasiswa/dashboard')->assertOk()->assertViewHas('totalLogbook', 3)->assertViewHas('logbookApproved', 3);

            return 'Logbook POST/review/presensi 302; DB approved/hadir=3; dashboard HTTP 200, 3/3';
        });
        $this->check('3', 'Pendaftaran sempro pending dan satu dokumen seminar_proposal', function () use ($student) {
            $r = $this->actingAs($student->user)->postJson('/mahasiswa/pendaftaran/sempro', $this->proposal())->assertCreated();
            $this->assertDatabaseHas('pengajuans', ['id' => $r->json('data.id_pengajuan'), 'jenis_pengajuan' => 'seminar proposal', 'status_pengajuan' => 'pending']);
            $this->assertDatabaseCount('dokumens', 1);
            $this->assertSame('seminar_proposal', $r->json('data.kategori_dokumen'));
            Storage::disk('local')->assertExists($r->json('data.file_path'));

            return 'HTTP 201; pending; dokumens=1 kategori seminar_proposal';
        });
        $sempro = Pengajuan::where('jenis_pengajuan', 'seminar proposal')->firstOrFail();
        // Explicit admin plotting is necessary because document registration does not copy assignments.
        $supervisor->update(['kuota_bimbingan' => 10]);
        $this->bridges[] = 'Kuota fixture diatur 0 -> 10 untuk plotting admin selanjutnya; bukan hasil approval.';
        $assignments = ['pembimbing' => $panel[0]->id, 'penguji 1' => $panel[1]->id, 'penguji 2' => $panel[2]->id, 'penguji 3' => $panel[3]->id];
        $slot = ['id_pengajuan' => $sempro->id, 'id_dosen' => $panel[1]->id, 'id_ruangan' => $rooms[0]->id,
            'tanggal_jadwal' => now()->addDay()->toDateString(), 'waktu_mulai' => '09:00', 'waktu_selesai' => '10:00', 'pembimbing_hadir' => true];
        $this->check('4', 'Approval dan jadwal sempro dengan pembimbing hadir', function () use ($admin, $sempro, $assignments, $slot) {
            $this->actingAs($admin)->patch('/admin/verifikasi/'.$sempro->id, ['status_pengajuan' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
            $this->put('/admin/plotting/'.$sempro->id, ['assignments' => $assignments])->assertRedirect()->assertSessionHasNoErrors();
            $this->post('/admin/store/jadwal', $slot)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('jadwals', ['id_pengajuan' => $sempro->id, 'pembimbing_hadir' => true]);

            return 'HTTP 302; approved; jadwal tersimpan pembimbing_hadir=1';
        });
        $other = $this->application(Mahasiswa::factory()->create(), 'sidang skripsi');
        foreach (['4-room' => ['id_ruangan', $rooms[0]->id], '4-dosen' => ['id_dosen', $rooms[1]->id]] as $no => [$error, $room]) {
            $this->check($no, 'Jadwal bentrok ditolak dan DB tidak berubah', function () use ($admin, $other, $slot, $room, $error) {
                $before = DB::table('jadwals')->count();
                $this->actingAs($admin)->post('/admin/store/jadwal', array_replace($slot, ['id_pengajuan' => $other->id, 'id_ruangan' => $room, 'pembimbing_hadir' => false]))
                    ->assertRedirect()->assertSessionHasErrors($error);
                $this->assertSame($before, DB::table('jadwals')->count());

                return 'HTTP 302; errors.'.$error.'; jadwals tetap '.$before;
            });
        }
        $this->check('5', 'Nilai akhir sempro berbobot tampil benar di dashboard; pembimbing tidak menilai sempro', function () use ($sempro, $supervisor, $panel, $student) {
            // No sempro rubric creation endpoint: establish four weighted criteria as test precondition.
            $scores = [];
            foreach ([30, 25, 20, 25] as $i => $weight) {
                $criterion = $sempro->penilaians()->create(['kriteria_penilaian' => 'QA '.($i + 1), 'bobot_penilaian' => $weight, 'id_jadwal' => $sempro->jadwal->id]);
                $scores[$criterion->id] = [100, 80, 70, 60][$i];
            }
            $this->actingAs($supervisor->user)->postJson('/dosen/detail-penilaian/'.$sempro->id, ['scores' => $scores, 'keputusan' => 'lulus'])
                ->assertNotFound();
            $this->actingAs($panel[1]->user)->postJson('/dosen/detail-penilaian/'.$sempro->id, ['scores' => $scores, 'keputusan' => 'lulus'])
                ->assertOk()->assertJsonPath('data.nilai_akhir', 79);
            $this->actingAs($student->user)->get('/mahasiswa/dashboard')->assertOk()->assertViewHas('nilaiSempro', fn ($value) => (float) $value === 79.0);

            return 'HTTP 404 pembimbing; HTTP 200 penguji 1; nilai akhir=79; dashboard=79';
        });
        $this->check('5b', 'Sempro dengan catatan valid menghasilkan 79 dan dashboard juga 79; dosen tidak bisa input ulang', function () use ($sempro, $panel, $student) {
            $scores = array_combine($sempro->penilaians()->orderBy('id')->pluck('id')->all(), [100, 80, 70, 60]);
            $this->actingAs($panel[1]->user)->postJson('/dosen/detail-penilaian/'.$sempro->id, ['scores' => $scores, 'keputusan' => 'lulus', 'catatan_revisi' => 'Ubah paksa'])
                ->assertConflict();
            $this->actingAs($panel[2]->user)->postJson('/dosen/detail-penilaian/'.$sempro->id, ['scores' => $scores, 'keputusan' => 'lulus', 'catatan_revisi' => 'Tidak ada revisi'])
                ->assertOk()->assertJsonPath('data.nilai_akhir', 79);
            $dashboard = $this->actingAs($student->user)->get('/mahasiswa/dashboard')->assertOk();
            $actual = $dashboard->viewData('nilaiSempro');
            $this->assertEquals(79, $actual, 'Nilai DB berbobot=79 tetapi dashboard='.var_export($actual, true));

            return 'HTTP 409 resubmit penguji 1; HTTP 200 penguji 2; DB dan dashboard=79';
        });
        $this->check('2-after-sempro', 'Dashboard mempertahankan 3 logbook setelah membuat pengajuan sempro', function () use ($student) {
            $r = $this->actingAs($student->user)->get('/mahasiswa/dashboard')->assertOk();
            $this->assertSame(3, $r->viewData('totalLogbook'), 'Setelah sempro, dashboard totalLogbook='.$r->viewData('totalLogbook'));
            $this->assertSame(3, $r->viewData('logbookApproved'));

            return 'HTTP 200; total=3 approved=3';
        });
        $this->check('5c', 'Penilaian sempro lengkap, pembimbing menerima dan BA lulus resmi terbit', function () use ($sempro, $panel, $supervisor, $admin) {
            $scores = array_combine($sempro->penilaians()->orderBy('id')->pluck('id')->all(), [100, 80, 70, 60]);
            $this->actingAs($panel[3]->user)->postJson('/dosen/detail-penilaian/'.$sempro->id, ['scores' => $scores, 'keputusan' => 'lulus'])
                ->assertOk();
            $this->actingAs($supervisor->user)->patch('/dosen/pengajuan/'.$sempro->id.'/keputusan', ['status_plotting' => 'diterima'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->actingAs($admin)->post('/admin/berita-acara/'.$sempro->id.'/draft')->assertRedirect()->assertSessionHasNoErrors();
            $this->post('/admin/berita-acara/'.$sempro->id.'/terbit')->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('berita_acaras', ['id_pengajuan' => $sempro->id, 'status' => 'terbit', 'keputusan' => 'lulus']);

            return 'BA sempro lulus terbit; penugasan pembimbing diterima';
        });
        $this->check('6a', '13 logbook tambahan submitted -> approved + hadir', function () use ($bimbingan, $supervisor) {
            $this->logs($bimbingan, $supervisor, 13);
            $this->assertSame(16, Konsultasi::where('id_mahasiswa', $bimbingan->id_mahasiswa)->where('status_approval', 'approved')->where('status_presensi', 'hadir')->count());

            return '16 logbook approved/hadir (3+13); seluruh POST/PATCH 302';
        });
        $this->check('6b', 'Presensi approved harus ditolak; hanya hadir/tidak_hadir valid', function () use ($supervisor) {
            $this->actingAs($supervisor->user)->patchJson('/dosen/logbook/'.Konsultasi::firstOrFail()->id.'/presensi', ['status_presensi' => 'approved'])
                ->assertUnprocessable()->assertJsonValidationErrors('status_presensi');

            return 'HTTP 422; approved tidak valid';
        });
        $this->check('6c', 'Mahasiswa dengan 16 konsultasi valid dapat mendaftar sidang', function () use ($student, $slot) {
            $this->actingAs($student->user)->postJson('/mahasiswa/create/pengajuan/pembimbing', array_replace($slot, [
                'semester' => '7', 'tahun_ajaran' => '2026', 'jenis_pengajuan' => 'sidang skripsi', 'judul_penelitian' => 'QA Sidang',
                'status_pengajuan' => 'pending', 'id_mahasiswa' => $student->id,
            ]))->assertRedirect();
            $this->assertDatabaseHas('pengajuans', ['id_mahasiswa' => $student->id, 'jenis_pengajuan' => 'sidang skripsi']);

            return 'HTTP 302; sidang pending tersimpan';
        });
        $this->check('6d', 'Query syarat sidang cocok dengan status presensi yang dapat dicapai', function () use ($student) {
            $eligible = Konsultasi::where('id_mahasiswa', $student->id)->where('status_approval', 'approved')->where('status_logbook', 'approved')
                ->where(fn ($query) => $query->whereNull('status_presensi')->orWhere('status_presensi', '!=', 'tidak_hadir'))->count();
            $this->assertGreaterThanOrEqual(13, $eligible, 'Syarat sidang: 16 approved/hadir tetapi query menghasilkan '.$eligible);

            return 'Eligible='.$eligible;
        });
        $sidang = Pengajuan::where('id_mahasiswa', $student->id)->where('jenis_pengajuan', 'sidang skripsi')->firstOrFail();
        $sidangSlot = array_replace($slot, ['id_pengajuan' => $sidang->id, 'tanggal_jadwal' => now()->addDays(2)->toDateString()]);
        $this->check('7', 'Admin approval, plotting 3 penguji+pembimbing, jadwal sidang', function () use ($admin, $sidang, $assignments, $sidangSlot) {
            $this->actingAs($admin)->patch('/admin/verifikasi/'.$sidang->id, ['status_pengajuan' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
            $this->put('/admin/plotting/'.$sidang->id, ['assignments' => $assignments])->assertRedirect()->assertSessionHasNoErrors();
            $this->post('/admin/store/jadwal', $sidangSlot)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame(4, $sidang->fresh()->assignedRoles()->count());

            return 'HTTP 302; approved; panel=4; jadwal tersimpan';
        });
        foreach (['7-room' => ['id_ruangan', $rooms[0]->id], '7-dosen' => ['id_dosen', $rooms[1]->id]] as $no => [$error, $room]) {
            $this->check($no, 'Bentrok jadwal sidang ditolak', function () use ($admin, $other, $sidangSlot, $room, $error) {
                $before = DB::table('jadwals')->count();
                $this->actingAs($admin)->post('/admin/store/jadwal', array_replace($sidangSlot, ['id_pengajuan' => $other->id, 'id_ruangan' => $room, 'pembimbing_hadir' => false]))->assertRedirect()->assertSessionHasErrors($error);
                $this->assertSame($before, DB::table('jadwals')->count());

                return 'HTTP 302; errors.'.$error.'; DB tetap';
            });
        }
        $url = '/dosen/penilaian/'.$sidang->id;
        $this->check('9-before', 'Tombol draf disabled dan server menolak sebelum nilai lengkap', function () use ($admin, $sidang) {
            $html = $this->actingAs($admin)->get('/admin/berita-acara')->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>\s*Buat draf PDF\s*<\/button>/s', $html);
            $this->postJson('/admin/berita-acara/'.$sidang->id.'/draft')->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
            $this->assertDatabaseMissing('berita_acaras', ['id_pengajuan' => $sidang->id]);

            return 'HTTP 200; button disabled; POST draft 422; BA sidang belum ada';
        });
        $this->check('8-guards', 'Rubrik !=100 dan skor -1/101 ditolak tanpa menyimpan nilai; nonpanel 404', function () use ($sidang, $panel, $url) {
            $outsider = Dosen::factory()->create();
            $this->actingAs($outsider->user)->getJson($url)->assertNotFound();
            $this->actingAs($panel[1]->user);
            $rubric = $this->getJson($url)->assertOk()->json('data.rubrik');
            $this->assertCount(4, $rubric);
            $this->assertEquals(100, array_sum(array_column($rubric, 'bobot')));
            foreach ([-1, 101] as $bad) {
                $this->postJson($url, ['scores' => array_fill_keys(array_keys($rubric), $bad), 'keputusan' => 'lulus'])->assertUnprocessable()->assertJsonValidationErrors('scores.'.array_key_first($rubric));
            }
            foreach ([30, 25, 20, 24] as $i => $weight) {
                $sidang->penilaians()->create(['kriteria_penilaian' => 'QA '.($i + 1), 'bobot_penilaian' => $weight, 'id_jadwal' => $sidang->jadwal->id]);
            }
            $ids = $sidang->penilaians()->orderBy('id')->pluck('id')->all();
            $this->postJson($url, ['scores' => array_fill_keys($ids, 80), 'keputusan' => 'lulus'])->assertUnprocessable()->assertJsonValidationErrors('scores');
            $this->assertSame(0, DB::table('detail__penilaians')->where('id_pengajuan', $sidang->id)->count());
            // Restore fixture rubric to 100 for the positive path, not an application fix.
            $sidang->penilaians()->latest('id')->first()->update(['bobot_penilaian' => 25]);

            return 'GET nonpanel 404; skor -1/101 422; bobot 99 422; detail sidang=0';
        });
        $this->check('8', 'Keempat panel membuka form dan menilai; nilai akhir hanya setelah lengkap', function () use ($panel, $url, $sidang, $admin) {
            foreach ([$panel[1], $panel[2], $panel[3], $panel[0]] as $i => $lecturer) {
                $this->actingAs($lecturer->user)->get($url)->assertOk();
                $rubric = $this->getJson($url)->assertOk()->json('data.rubrik');
                $this->postJson($url, ['scores' => array_fill_keys(array_keys($rubric), 80), 'keputusan' => 'lulus'])
                    ->assertOk()->assertJsonPath('data.lengkap', $i === 3)->assertJsonPath('data.nilai_akhir', $i === 3 ? 80 : null);
                if ($i === 2) {
                    $this->actingAs($admin)->postJson('/admin/berita-acara/'.$sidang->id.'/draft')->assertUnprocessable()->assertJsonValidationErrors('berita_acara');
                }
            }
            $this->assertSame(16, DB::table('detail__penilaians')->where('id_pengajuan', $sidang->id)->count());

            return 'GET/PUT 200 x4; 16 detail; nilai akhir null sampai panel terakhir, lalu 80';
        });
        $this->check('9', 'Draf PDF -> terbit; nilai/plotting/jadwal terkunci 409', function () use ($admin, $sidang, $panel, $url, $assignments, $sidangSlot) {
            $this->actingAs($admin)->post('/admin/berita-acara/'.$sidang->id.'/draft')->assertRedirect()->assertSessionHasNoErrors();
            $ba = $sidang->beritaAcara()->firstOrFail();
            $this->assertSame('draft', $ba->status);
            $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($ba->file_path));
            $this->post('/admin/berita-acara/'.$sidang->id.'/terbit')->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('terbit', $ba->fresh()->status);
            $this->assertNotNull($ba->fresh()->published_at);
            $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($ba->fresh()->file_path));
            $this->get('/admin/berita-acara/'.$sidang->id.'/unduh')->assertOk();
            $this->putJson('/admin/plotting/'.$sidang->id, ['assignments' => $assignments])->assertConflict();
            $this->putJson('/admin/update/jadwal/'.$sidang->jadwal->id, $sidangSlot)->assertConflict();
            $this->postJson('/admin/store/jadwal', $sidangSlot)->assertConflict();
            $keys = $sidang->penilaians()->pluck('id')->all();
            $this->actingAs($panel[1]->user)->postJson($url, ['scores' => array_fill_keys($keys, 90), 'keputusan' => 'lulus'])->assertConflict();
            $this->assertEquals(80, $sidang->penilaians()->first()->nilai_akhir);

            return 'Draf/terbit 302; PDF %PDF-; unduh 200; nilai/plotting/update+create jadwal 409; nilai tetap 80';
        });
        $this->check('10', 'Pending tidak boleh lulus; approved boleh lulus', function () use ($admin, $other, $sidang) {
            $this->actingAs($admin)->patch('/admin/kelulusan/'.$other->id, ['status_kelulusan' => 'lulus'])->assertRedirect()->assertSessionHasErrors('status_kelulusan');
            $this->assertNotSame('lulus', $other->fresh()->status_kelulusan);
            // Clear previous response validation flash before a separate successful request.
            session()->forget('errors');
            $this->patch('/admin/kelulusan/'.$sidang->id, ['status_kelulusan' => 'lulus'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('lulus', $sidang->fresh()->status_kelulusan);

            return 'Pending 302 + errors; approved 302, status=lulus';
        });
        $this->check('11-before', 'Upload sebelum lulus ditolak dan dokumen tidak bertambah', function () {
            $s = Mahasiswa::factory()->create();
            $p = $this->application($s, 'sidang skripsi');
            $before = Dokumen::count();
            $this->actingAs($s->user)->post('/mahasiswa/skripsi-final', ['file_skripsi' => $this->pdf('final.pdf')])->assertRedirect()->assertSessionHasErrors('file_skripsi');
            $this->assertSame($before, Dokumen::count());

            return 'HTTP 302; errors.file_skripsi; dokumen tetap';
        });
        $this->check('11', 'Dua upload final+bukti revisi: versi v1 -> v2; tepat satu is_final', function () use ($student, $sidang) {
            foreach (['v1', 'v2'] as $version) {
                session()->forget('errors');
                $this->actingAs($student->user)->post('/mahasiswa/skripsi-final', ['file_skripsi' => $this->pdf('final.pdf'), 'bukti_revisi' => $this->pdf('revisi.pdf')])->assertRedirect()->assertSessionHasNoErrors();
                $final = $sidang->dokumen()->where('is_final', true)->firstOrFail();
                $this->assertSame($version, $final->versi_dokumen, 'Versi diharapkan='.$version.' aktual='.$final->versi_dokumen);
                $this->assertSame(1, $sidang->dokumen()->where('is_final', true)->count());
            }
            $this->assertSame(4, $sidang->dokumen()->count());

            return 'HTTP 302 x2; 4 dokumen; v1 -> v2; is_final=1';
        });
        $this->check('11-final', 'Setelah dua upload: empat file tersimpan dan tepat satu is_final', function () use ($sidang) {
            $this->assertSame(4, $sidang->dokumen()->count());
            $this->assertSame(1, $sidang->dokumen()->where('is_final', true)->count());
            foreach ($sidang->dokumen()->get() as $document) {
                Storage::disk('local')->assertExists($document->file_path);
            }

            return 'DB dokumen=4; is_final=1; keempat file ada pada fake disk';
        });
        $this->check('12', 'Tolak wajib catatan dan tetap lulus; terima -> selesai + tanggal lulus', function () use ($admin, $sidang) {
            $final = $sidang->dokumen()->where('is_final', true)->latest('id')->firstOrFail();
            $this->actingAs($admin)->patchJson('/admin/dokumen/'.$final->id.'/kelulusan', ['status_verifikasi' => 'ditolak'])->assertUnprocessable()->assertJsonValidationErrors('catatan_verifikasi');
            $this->assertSame('belum diverifikasi', $final->fresh()->status_verifikasi);
            $this->patch('/admin/dokumen/'.$final->id.'/kelulusan', ['status_verifikasi' => 'ditolak', 'catatan_verifikasi' => 'Perbaiki format'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('ditolak', $final->fresh()->status_verifikasi);
            $this->assertSame('lulus', $sidang->fresh()->status_kelulusan);
            $this->patch('/admin/dokumen/'.$final->id.'/kelulusan', ['status_verifikasi' => 'diterima'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('selesai', $sidang->fresh()->status_kelulusan);
            $this->assertNotNull($sidang->fresh()->tanggal_lulus);

            return 'Tanpa catatan 422; tolak 302 status=lulus; terima 302 status=selesai, tanggal_lulus terisi';
        });
        $this->check('13', 'Lintas peran 403; nonpanel GET/PUT 404; dokumen mahasiswa lain 403', function () use ($student, $sidang, $url) {
            $this->actingAs($student->user);
            foreach (['/admin/dashboard', '/admin/account', '/admin/berita-acara', '/admin/plotting', '/admin/jadwal', '/admin/verifikasi'] as $path) {
                $this->get($path)->assertForbidden();
            }
            $this->postJson('/admin/store/account', [])->assertForbidden();
            $stranger = Mahasiswa::factory()->create();
            $document = $sidang->dokumen()->where('is_final', true)->firstOrFail();
            $this->actingAs($stranger->user)->get('/mahasiswa/dokumen/'.$document->id.'/unduh')->assertForbidden();
            $outsider = Dosen::factory()->create();
            $keys = $sidang->penilaians()->pluck('id')->all();
            $this->actingAs($outsider->user)->getJson($url)->assertNotFound();
            $this->postJson($url, ['scores' => array_fill_keys($keys, 80), 'keputusan' => 'lulus'])->assertNotFound();

            return 'Admin GET x6 + POST 403; unduh lintas mahasiswa 403; nonpanel GET/PUT 404';
        });
        $destination = getenv('LARAS_QA_OUTPUT');
        if ($destination) {
            file_put_contents($destination, json_encode(['database' => DB::connection()->getDatabaseName(), 'checkpoints' => $this->evidence, 'fixture_bridges' => $this->bridges], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $failed = array_filter($this->evidence, fn ($row) => $row['result'] === 'FAIL');
        $this->assertSame([], array_values(array_map(fn ($row) => $row['no'], $failed)), 'Checkpoint gagal; lihat bukti-alur.json untuk HTTP/DB dan exception lengkap.');
    }
}
