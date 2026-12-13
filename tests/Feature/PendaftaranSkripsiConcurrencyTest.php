<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Pengajuan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PendaftaranSkripsiConcurrencyTest extends TestCase
{
    public function test_dua_proses_postgres_menghasilkan_tepat_satu_sidang_aktif(): void
    {
        if (! getenv('LARAS_CONCURRENCY_TEST') || DB::getDriverName() !== 'pgsql' || DB::getDatabaseName() !== 'laras_skripsi_test') {
            $this->markTestSkipped('Memerlukan PostgreSQL lokal khusus laras_skripsi_test dan LARAS_CONCURRENCY_TEST=1; tidak dijalankan pada database aplikasi.');
        }
        $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
        $sempro = Pengajuan::factory()->create([
            'jenis_pengajuan' => 'seminar proposal', 'status_pengajuan' => 'approved',
            'id_pembimbing' => Dosen::factory(), 'status_pembimbing' => 'diterima',
        ]);
        $sempro->beritaAcara()->create(['nomor' => 'BA-RACE', 'status' => 'terbit', 'keputusan' => 'lulus']);
        Konsultasi::factory()->count(13)->create([
            'id_pengajuan' => $sempro->id, 'id_mahasiswa' => $sempro->id_mahasiswa,
            'id_dosen' => $sempro->id_pembimbing, 'status_approval' => 'approved',
            'status_logbook' => 'approved', 'status_presensi' => 'hadir',
        ]);
        $db = config('database.connections.pgsql');
        $env = [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql', 'DB_URL' => '',
            'DB_HOST' => $db['host'], 'DB_PORT' => (string) $db['port'], 'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password'], 'DB_SSLMODE' => $db['sslmode'],
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array',
        ];
        $script = base_path('tests/Fixtures/register-skripsi-concurrently.php');
        $input = new InputStream;
        $first = new Process([PHP_BINARY, $script, (string) $sempro->id_mahasiswa, 'hold'], base_path(), $env, $input, 15);
        $second = new Process([PHP_BINARY, $script, (string) $sempro->id_mahasiswa, 'compete'], base_path(), $env, null, 15);

        try {
            $first->start();
            $this->assertTrue($first->waitUntil(fn ($type, $output) => str_contains($output, 'LOCKED')), $first->getErrorOutput());
            $second->start();
            // Tunggu bukti dari PostgreSQL bahwa proses kedua benar-benar berebut row lock yang sama.
            $waiting = false;
            for ($i = 0; $i < 200 && ! $waiting; $i++) {
                $waiting = (bool) DB::selectOne("select exists(select 1 from pg_stat_activity where application_name = 'laras-skripsi-race-second' and wait_event_type = 'Lock') as waiting")->waiting;
                if (! $waiting) {
                    usleep(10000);
                }
            }
            $this->assertTrue($waiting, 'Proses kedua harus menunggu row lock mahasiswa. '.$second->getErrorOutput());
            $input->write("release\n");
            $input->close();
            $this->assertSame(0, $first->wait(), $first->getErrorOutput());
            $this->assertSame(0, $second->wait(), $second->getErrorOutput());
            $this->assertStringContainsString('CREATED', $first->getOutput());
            $this->assertStringContainsString('BLOCKED', $second->getOutput());
            $this->assertStringContainsString('Pendaftaran sidang skripsi masih aktif.', $second->getOutput());
            $this->assertSame(1, Pengajuan::where('id_mahasiswa', $sempro->id_mahasiswa)->where('jenis_pengajuan', 'sidang skripsi')->where('is_active', true)->count());
        } finally {
            $first->stop();
            $second->stop();
        }

    }
}
