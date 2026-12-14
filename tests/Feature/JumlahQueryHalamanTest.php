<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Menjaga jumlah query halaman yang dilaporkan lambat agar tidak tumbuh mengikuti jumlah data (N+1).
 * Database produksi berjarak ~0,7 detik per query, jadi setiap query tambahan terasa.
 */
class JumlahQueryHalamanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Batas query per halaman (tanpa query sesi/autentikasi). Sebelum perbaikan: dashboard admin 12,
     * plotting 15, berita acara 11 + 1 per pengajuan, jadwal admin 9, jadwal dosen 10, dashboard mahasiswa 19.
     */
    private const BATAS_QUERY = [
        'admin.dashboard' => 11, // +2: ringkasan status kelulusan skripsi; +1: notifikasi lonceng navbar.
        'admin.plotting' => 6, // +1: notifikasi lonceng navbar.
        'admin.berita-acara' => 10,
        'admin.jadwal' => 8, // +1: notifikasi lonceng navbar.
        'dosen.dashboard' => 10, // +1: notifikasi lonceng navbar.
        'dosen.pantauan-mahasiswa' => 9,
        'dosen.pengajuan' => 6, // +1: notifikasi lonceng navbar.
        'dosen.jadwal' => 8, // +1: notifikasi lonceng navbar.
        'dosen.detail-penilaian' => 6, // +1: notifikasi lonceng navbar.
        'mahasiswa.dashboard' => 11, // +1: eager load beritaAcara untuk nilai BA terbit; +1: notifikasi lonceng navbar.
    ];

    private User $admin;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
    }

    private function isiData(int $jumlahMahasiswa): void
    {
        $this->admin = User::factory()->create(['role' => 'admin']);
        $dosens = Dosen::factory()->count(5)->create();
        $this->dosen = $dosens[0];
        $ruangan = Ruangan::factory()->create();

        foreach (range(1, $jumlahMahasiswa) as $i) {
            $mahasiswa = Mahasiswa::factory()->create();
            $bimbingan = Pengajuan::factory()->create([
                'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => 'pembimbing', 'status_pengajuan' => 'approved',
                'id_pembimbing' => $dosens[0]->id, 'status_pembimbing' => 'diterima', 'is_active' => false,
            ]);
            Konsultasi::factory()->count(2)->create([
                'id_mahasiswa' => $mahasiswa->id, 'id_pengajuan' => $bimbingan->id, 'id_dosen' => $dosens[0]->id,
            ]);
            $sidang = Pengajuan::factory()->create([
                'id_mahasiswa' => $mahasiswa->id, 'jenis_pengajuan' => $i % 2 ? 'seminar proposal' : 'sidang skripsi',
                'status_pengajuan' => 'approved', 'is_active' => true,
                'id_pembimbing' => $dosens[0]->id, 'status_pembimbing' => 'diterima',
                'id_penguji_1' => $dosens[1]->id, 'status_penguji_1' => 'diterima',
                'id_penguji_2' => $dosens[0]->id === $dosens[2]->id ? null : $dosens[2]->id, 'status_penguji_2' => 'pending',
                'usulan_dosen_pembimbing' => [],
            ]);
            Jadwal::factory()->create([
                'id_pengajuan' => $sidang->id, 'id_dosen' => $dosens[1]->id, 'id_ruangan' => $ruangan->id,
                'tanggal_jadwal' => now()->addDays($i)->toDateString(), 'waktu_mulai' => '09:00:00', 'waktu_selesai' => '10:00:00',
                'pembimbing_hadir' => true,
            ]);
            $this->mahasiswa = $mahasiswa;
        }
    }

    private function hitungQuery(User $user, string $url): int
    {
        $this->app['auth']->forgetGuards();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get($url)->assertOk();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlah;
    }

    /**
     * @return array<string, int>
     */
    private function ukurSemuaHalaman(): array
    {
        return [
            'admin.dashboard' => $this->hitungQuery($this->admin, route('admin.dashboard')),
            'admin.plotting' => $this->hitungQuery($this->admin, route('admin.plotting')),
            'admin.berita-acara' => $this->hitungQuery($this->admin, route('admin.berita-acara')),
            'admin.jadwal' => $this->hitungQuery($this->admin, route('admin.jadwal')),
            'dosen.dashboard' => $this->hitungQuery($this->dosen->user, route('dosen.dashboard')),
            'dosen.pantauan-mahasiswa' => $this->hitungQuery($this->dosen->user, route('dosen.pantauan-mahasiswa')),
            'dosen.pengajuan' => $this->hitungQuery($this->dosen->user, route('dosen.pengajuan')),
            'dosen.jadwal' => $this->hitungQuery($this->dosen->user, route('dosen.jadwal')),
            'dosen.detail-penilaian' => $this->hitungQuery($this->dosen->user, route('dosen.detail-penilaian')),
            'mahasiswa.dashboard' => $this->hitungQuery($this->mahasiswa->user, route('mahasiswa.dashboard')),
        ];
    }

    public function test_jumlah_query_halaman_tidak_bertambah_mengikuti_jumlah_data(): void
    {
        $this->isiData(4);
        $sedikit = $this->ukurSemuaHalaman();
        $this->isiData(12);
        $banyak = $this->ukurSemuaHalaman();

        foreach ($banyak as $halaman => $jumlah) {
            $this->assertLessThanOrEqual(self::BATAS_QUERY[$halaman], $jumlah, "Jumlah query {$halaman} melebihi batas.");
        }
        foreach ($sedikit as $halaman => $jumlah) {
            $this->assertLessThanOrEqual($jumlah, $banyak[$halaman], "Jumlah query {$halaman} bertambah mengikuti jumlah data (N+1).");
        }
    }
}
