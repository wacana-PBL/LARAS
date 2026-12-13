<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteJadwalRequest;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Http\Requests\ViewJadwalRequest;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PenilaianSidang;
use App\Services\Penjadwalan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JadwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(?string $tanggal = null)
    {
        $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])->orderBy('tanggal_jadwal', 'asc')->get();

        $siapDijadwalkan = Pengajuan::siapDijadwalkan()
            ->with(['mahasiswa'])
            ->latest('id')
            ->get();
        Pengajuan::muatDosenPeran([...$jadwals->pluck('pengajuan'), ...$siapDijadwalkan]);

        return view('admin.jadwal', compact('jadwals', 'siapDijadwalkan'));
    }

    public function mahasiswaIndex()
    {
        $mahasiswa = Mahasiswa::where('id_pengguna', Auth::id())->first();
        $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])
            ->whereHas('pengajuan', function ($query) use ($mahasiswa) {
                $query->where('id_mahasiswa', $mahasiswa?->id);
            })
            ->orderBy('tanggal_jadwal')
            ->orderBy('waktu_mulai')
            ->get();

        // Sama dengan dashboard: jadwal mulai hari ini lebih dulu, yang sudah lewat tetap tampil di bawah (terbaru dulu).
        $hariIni = Jadwal::hariIni();
        [$mendatang, $lewat] = $jadwals->partition(fn (Jadwal $jadwal) => $jadwal->tanggal_jadwal?->toDateString() >= $hariIni);
        $jadwals = $mendatang->concat($lewat->reverse())->values();

        return view('mahasiswa.jadwal', compact('jadwals'));
    }

    public function dosenIndex()
    {
        $dosen = Dosen::where('id_pengguna', Auth::id())->first();
        $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'pengajuan.Detail_penilaian', 'ruangan'])
            ->where(function ($query) use ($dosen) {
                $query->where('id_dosen', $dosen?->id);
                if ($dosen) {
                    $query->orWhereHas('pengajuan', fn ($q) => $q->forDosen($dosen->id, excludeRejected: true));
                }
            })
            ->orderBy('tanggal_jadwal', 'asc')
            ->get();
        Pengajuan::muatDosenPeran($jadwals->pluck('pengajuan'));
        $jadwals->each(fn (Jadwal $jadwal) => $jadwal->pengajuan?->setRelation('jadwal', $jadwal));

        $penilaian = app(PenilaianSidang::class);
        $urlPenilaian = $jadwals->mapWithKeys(fn (Jadwal $jadwal) => [
            $jadwal->id => $jadwal->pengajuan ? $penilaian->urlPenilaian($jadwal->pengajuan, $dosen?->id) : null,
        ]);

        return view('dosen.jadwal', compact('jadwals', 'dosen', 'urlPenilaian'));
    }

    public function create()
    {
        $pengajuans = Pengajuan::siapDijadwalkan()
            ->with(['mahasiswa', ...Pengajuan::ROLE_RELATIONS])
            ->latest('id')
            ->get();
        $dosens = Dosen::orderBy('nama_dosen')->get();
        $ruangans = Ruangan::orderBy('kode_ruangan')->get();

        return view('admin.create-jadwal', compact('pengajuans', 'dosens', 'ruangans'));
    }

    public function store(StoreJadwalRequest $request)
    {
        try {
            app(Penjadwalan::class)->simpan($request->validated());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        $route = match (Auth::user()->role) {
            'admin' => 'admin.dashboard',
            'mahasiswa' => 'mahasiswa.dashboard',
            'dosen' => 'dosen.dashboard',
        };

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user, string $tanggal)
    {
        [$year, $month] = explode('-', $tanggal);
        if ($user->role === 'admin') {
            $jadwals = Jadwal::with(['pengajuan', 'dosen'])
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        } elseif ($user->role === 'dosen') {
            $dosen = Dosen::where('id_pengguna', $user->id)->first();
            $jadwals = Jadwal::with(['pengajuan', 'dosen'])
                ->where('id_dosen', $dosen->id)
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        } elseif ($user->role === 'mahasiswa') {
            $mahasiswa = Mahasiswa::where('id_pengguna', $user->id)->first();
            $jadwals = Jadwal::with(['pengajuan', 'mahasiswa'])
                ->whereHas('pengajuan', function ($query) use ($mahasiswa) {
                    $query->where('id_mahasiswa', $mahasiswa?->id);
                })
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        }

        $route = match (Auth::user()->role) {
            'admin' => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen' => 'dosen.jadwal',
        };

        return redirect()->route($route, compact('jadwals'))->with('success', 'Jadwal berhasil ditampilkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ViewJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])->findOrFail($jadwal->id);

        if (Auth::user()?->role === 'admin') {
            $pengajuans = Pengajuan::with(['mahasiswa', ...Pengajuan::ROLE_RELATIONS])
                ->whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
                ->where(function ($query) use ($jadwal) {
                    $query->where(fn ($ready) => $ready->siapDijadwalkan())
                        ->orWhere('id', $jadwal->id_pengajuan);
                })
                ->latest('id')
                ->get();
            $dosens = Dosen::orderBy('nama_dosen')->get();
            $ruangans = Ruangan::orderBy('kode_ruangan')->get();

            return view('admin.edit-jadwal', compact('jadwal', 'pengajuans', 'dosens', 'ruangans'));
        }

        $route = match (Auth::user()->role) {
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen' => 'dosen.jadwal',
        };

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function update(UpdateJadwalRequest $request, Jadwal $jadwal)
    {
        try {
            app(Penjadwalan::class)->simpan($request->validated(), $jadwal);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }
        $route = match (Auth::user()->role) {
            'admin' => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen' => 'dosen.jadwal',
        };

        return redirect()->route($route)->with('success', 'Jadwal berhasil diupdate.');
    }

    public function destroy(DeleteJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        DB::transaction(function () use ($jadwal) {
            /** @var Pengajuan|null $pengajuan */
            $pengajuan = $jadwal->pengajuan()->lockForUpdate()->first();
            abort_if($pengajuan?->beritaAcara?->status === 'terbit', 409, 'Jadwal tidak dapat dihapus karena berita acara sudah terbit.');
            $jadwal->delete();
            $pengajuan?->delete();
        });

        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil dihapus.');
    }
}
