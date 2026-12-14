<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDosenRequest;
use App\Http\Requests\UpdateDosenRequest;
use App\Models\Dosen;
use App\Models\Konsultasi;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\PersyaratanSkripsi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DosenController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $dosen = Dosen::with('user')->get();

        return view('dosen.dashboard', [
            'dosen' => $dosen,
            'metrics' => [
                ['label' => 'Total Anak Didik (Aktif)', 'value' => 0, 'note' => 'Mahasiswa bimbingan aktif', 'icon' => 'inbox'],
                ['label' => 'Perlu ACC Bimbingan', 'value' => 0, 'note' => 'Logbook menunggu review', 'icon' => 'schedule'],
                ['label' => 'Disetujui Lanjut Sidang', 'value' => 0, 'note' => 'Pengajuan disetujui', 'icon' => null],
            ],
            'activities' => [],
            'pendingGrades' => [],
            'kelulusanDashboard' => Pengajuan::ringkasKelulusan(null, new EloquentCollection),
        ]);
    }

    /**
     * Dashboard data for the authenticated lecturer.
     */
    public function dashboard(Request $request)
    {
        $dosen = $request->user()->dosen;

        if (! $dosen) {
            return view('dosen.dashboard', [
                'dosen' => null,
                'metrics' => [
                    ['label' => 'Total Anak Didik (Aktif)', 'value' => 0, 'note' => 'Mahasiswa bimbingan aktif', 'icon' => 'inbox'],
                    ['label' => 'Perlu ACC Bimbingan', 'value' => 0, 'note' => 'Logbook menunggu review', 'icon' => 'schedule'],
                    ['label' => 'Disetujui Lanjut Sidang', 'value' => 0, 'note' => 'Pengajuan disetujui', 'icon' => null],
                ],
                'activities' => [],
                'pendingGrades' => [],
                'kelulusanDashboard' => Pengajuan::ringkasKelulusan(null, new EloquentCollection),
            ]);
        }

        $pembimbing = $dosen->pengajuanPembimbing()
            ->where('status_pembimbing', 'diterima')
            ->with('mahasiswa')
            ->latest('id')
            ->get();

        $menungguAcc = Konsultasi::where('id_dosen', $dosen->id)
            ->where('status_logbook', 'submitted')
            ->where('status_approval', 'pending')
            ->count();

        $lanjutSidang = $pembimbing
            ->filter(fn ($pengajuan) => $pengajuan->status_pengajuan === 'approved')
            ->count();

        $metrics = [
            ['label' => 'Total Anak Didik (Aktif)', 'value' => $pembimbing->count(), 'note' => 'Mahasiswa bimbingan aktif', 'icon' => 'inbox'],
            ['label' => 'Perlu ACC Bimbingan', 'value' => $menungguAcc, 'note' => 'Logbook menunggu review', 'icon' => 'schedule'],
            ['label' => 'Disetujui Lanjut Sidang', 'value' => $lanjutSidang, 'note' => 'Pengajuan disetujui', 'icon' => null],
        ];

        $activities = Konsultasi::with('pengajuan.mahasiswa')
            ->where('id_dosen', $dosen->id)
            ->latest('tanggal_konsultasi')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn (Konsultasi $konsultasi) => [
                'name' => $konsultasi->pengajuan?->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                'project' => Str::limit((string) $konsultasi->catatan_progress, 70),
            ])
            ->all();

        $pendingGrades = Pengajuan::whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->where(function ($query) use ($dosen) {
                $query->where(function ($examinerQuery) use ($dosen) {
                    $examinerQuery->forExaminer($dosen->id)
                        ->whereHas('jadwal');
                })->orWhere(function ($supervisorQuery) use ($dosen) {
                    $supervisorQuery->where('jenis_pengajuan', 'sidang skripsi')
                        ->whereHas('jadwal', fn ($jadwal) => $jadwal->where('pembimbing_hadir', true))
                        ->withActivePembimbing($dosen->id);
                });
            })
            ->whereDoesntHave('Detail_penilaian', fn ($query) => $query->where('id_dosen', $dosen->id))
            ->whereDoesntHave('beritaAcara', fn ($query) => $query->where('status', 'terbit'))
            ->with('mahasiswa')
            ->latest('id')
            ->get()
            ->map(function (Pengajuan $pengajuan) use ($dosen) {
                $role = $pengajuan->roleForDosen($dosen->id) ?? 'penguji 1';

                return [
                    'id' => $pengajuan->id,
                    'name' => $pengajuan->mahasiswa?->nama_mahasiswa ?? 'Mahasiswa',
                    'exam' => Str::headline($pengajuan->jenis_pengajuan ?? 'Sidang').' ('.Str::headline($role).')',
                    'status_kelulusan' => $pengajuan->status_kelulusan,
                    'url' => $pengajuan->jenis_pengajuan === 'sidang skripsi'
                        ? route('dosen.penilaian.show', $pengajuan)
                        : route('dosen.detail-penilaian.form', $pengajuan),
                ];
            })
            ->all();

        $kelulusanDashboard = Pengajuan::ringkasKelulusan(null, $pembimbing);

        return view('dosen.dashboard', compact('dosen', 'metrics', 'activities', 'pendingGrades', 'kelulusanDashboard'));
    }

    /**
     * Daftar mahasiswa bimbingan milik dosen yang login, memakai relasi pembimbing yang sama dengan dashboard.
     */
    public function pantauanMahasiswa(Request $request, PersyaratanSkripsi $persyaratanSkripsi): View
    {
        $dosen = $request->user()->dosen;

        $pengajuanTerbaru = $dosen
            ? $dosen->pengajuanPembimbing()
                ->where('status_pembimbing', 'diterima')
                ->with('mahasiswa')
                ->latest('id')
                ->get()
                ->filter(fn (Pengajuan $pengajuan) => $pengajuan->mahasiswa !== null)
                ->unique('id_mahasiswa')
                ->values()
            : collect();

        $kesiapanPerMahasiswa = $persyaratanSkripsi->periksaBanyak($pengajuanTerbaru->pluck('mahasiswa'));

        $mahasiswaBimbingan = $pengajuanTerbaru->map(function (Pengajuan $pengajuan) use ($kesiapanPerMahasiswa) {
            $kesiapan = $kesiapanPerMahasiswa[$pengajuan->id_mahasiswa] ?? null;
            $siapSidang = $kesiapan !== null
                && collect($kesiapan['syarat'])->every(fn (array $item) => $item['terpenuhi']);

            return [
                'nama' => $pengajuan->mahasiswa->nama_mahasiswa ?? 'Mahasiswa',
                'nim' => $pengajuan->mahasiswa->nim ?? '-',
                'judul' => $pengajuan->judul_penelitian ?? '-',
                'tahap' => Str::headline($pengajuan->jenis_pengajuan ?? 'Pengajuan'),
                'bimbingan_valid' => $kesiapan['jumlah_konsultasi'] ?? 0,
                'status' => $siapSidang ? 'Siap Sidang' : 'Dalam Bimbingan',
            ];
        });

        $ringkasan = [
            'total' => $mahasiswaBimbingan->count(),
            'siap_sidang' => $mahasiswaBimbingan->where('status', 'Siap Sidang')->count(),
            'menunggu_acc' => $dosen
                ? Konsultasi::where('id_dosen', $dosen->id)
                    ->where('status_logbook', 'submitted')
                    ->where('status_approval', 'pending')
                    ->count()
                : 0,
        ];

        return view('dosen.pantauan-mahasiswa', [
            'mahasiswaBimbingan' => $mahasiswaBimbingan->all(),
            'ringkasan' => $ringkasan,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.createFormDosen');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDosenRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'dosen',
            ]);

            Dosen::create([
                'nama_dosen' => $validated['nama_dosen'],
                'id_pengguna' => $user->id,
                'kuota_bimbingan' => 0,
            ]);
        });

        return redirect()->route('admin.dashboard')->with('success', 'Dosen berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Dosen $dosen, $id) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Dosen $dosen)
    {
        $dosen->loadMissing('user');

        return view('dosen.show', compact('dosen'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDosenRequest $request, Dosen $dosen)
    {
        $validated = $request->validated();
        $dosen->loadMissing('user');

        DB::transaction(function () use ($validated, $dosen) {
            if ($dosen->user) {
                $userData = ['email' => $validated['email']];

                if (filled($validated['password'] ?? null)) {
                    $userData['password'] = Hash::make($validated['password']);
                }

                $dosen->user->update($userData);
            }

            $dosen->update([
                'nama_dosen' => $validated['nama_dosen'],
            ]);
        });

        return redirect()->route('admin.edit.dosen', $dosen)->with('success', 'Dosen berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Dosen $dosen)
    {
        if ($dosen->id) {
            $dosen = Dosen::with('user')->findOrFail($dosen->id);
            DB::transaction(function () use ($dosen) {
                $dosen->user->delete();
                $dosen->delete();
            });
        } elseif (! $dosen->id) {
            DB::transaction(function () {
                $userIDs = Dosen::pluck('id_pengguna')->filter();
                Dosen::query()->delete();
                User::whereIn('id', $userIDs)->delete();
            });
        }

        return redirect()->route('admin.dashboard')->with('success', 'Dosen berhasil dihapus.');

    }
}
