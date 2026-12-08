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
use App\Services\Penjadwalan;
use Illuminate\Support\Facades\Auth;

class JadwalController extends Controller
{
    public function index(?string $tanggal = null)
    {
        $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'pengajuan.plotting_dosen_pengajuan.dosen', 'dosen', 'ruangan'])
            ->orderBy('tanggal_jadwal', 'asc')
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        return view('admin.jadwal', compact('jadwals'));
    }

    public function dosenIndex()
    {
        $user = Auth::user();
        $dosen = Dosen::where('id_pengguna', $user->id)->first();

        $jadwals = collect();
        if ($dosen) {
            $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'pengajuan.plotting_dosen_pengajuan.dosen', 'dosen', 'ruangan'])
                ->where(function ($query) use ($dosen) {
                    $query->where('id_dosen', $dosen->id)
                        ->orWhereHas('pengajuan.plotting_dosen_pengajuan', function ($q) use ($dosen) {
                            $q->where('id_dosen', $dosen->id)
                                ->where('status_plotting', '!=', 'ditolak');
                        });
                })
                ->orderBy('tanggal_jadwal', 'asc')
                ->orderBy('waktu_mulai', 'asc')
                ->get();
        }

        return view('dosen.jadwal', compact('jadwals', 'dosen'));
    }

    public function mahasiswaIndex()
    {
        $user = Auth::user();
        $mahasiswa = Mahasiswa::where('id_pengguna', $user->id)->first();

        $jadwals = collect();
        if ($mahasiswa) {
            $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'pengajuan.plotting_dosen_pengajuan.dosen', 'dosen', 'ruangan'])
                ->whereHas('pengajuan', function ($query) use ($mahasiswa) {
                    $query->where('id_mahasiswa', $mahasiswa->id);
                })
                ->orderBy('tanggal_jadwal', 'asc')
                ->orderBy('waktu_mulai', 'asc')
                ->get();
        }

        return view('mahasiswa.jadwal', compact('jadwals', 'mahasiswa'));
    }

    public function create()
    {
        $jadwal = new Jadwal();
        $pengajuans = Pengajuan::with(['mahasiswa', 'plotting_dosen_pengajuan.dosen'])
            ->whereDoesntHave('jadwal')
            ->orderByDesc('id')
            ->get();
        $ruangans = Ruangan::orderBy('kode_ruangan')->get();
        $dosens = Dosen::orderBy('nama_dosen')->get();

        return view('jadwal.form', compact('jadwal', 'pengajuans', 'ruangans', 'dosens'));
    }

    public function store(StoreJadwalRequest $request, Penjadwalan $penjadwalan)
    {
        $validated = $request->validated();
        $penjadwalan->simpan($validated);

        $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
        };

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function show(User $user, string $tanggal)
    {
        [$year, $month] = explode('-', $tanggal);
        if ($user->role === 'admin') {
            $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        } elseif ($user->role === 'dosen') {
            $dosen = Dosen::where('id_pengguna', $user->id)->first();
            $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])
                ->where('id_dosen', $dosen?->id)
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        } else {
            $mahasiswa = Mahasiswa::where('id_pengguna', $user->id)->first();
            $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen', 'ruangan'])
                ->whereHas('pengajuan', function ($query) use ($mahasiswa) {
                    $query->where('id_mahasiswa', $mahasiswa?->id);
                })
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get();
        }

        $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
        };

        return redirect()->route($route, compact('jadwals'))->with('success', 'Jadwal berhasil ditampilkan.');
    }

    public function edit(ViewJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal->load(['pengajuan.mahasiswa', 'pengajuan.plotting_dosen_pengajuan.dosen', 'ruangan']);

        $pengajuans = Pengajuan::with(['mahasiswa', 'plotting_dosen_pengajuan.dosen'])
            ->where(function ($query) use ($jadwal) {
                $query->whereDoesntHave('jadwal')
                    ->orWhere('id', $jadwal->id_pengajuan);
            })
            ->orderByDesc('id')
            ->get();
        $ruangans = Ruangan::orderBy('kode_ruangan')->get();
        $dosens = Dosen::orderBy('nama_dosen')->get();

        return view('jadwal.form', compact('jadwal', 'pengajuans', 'ruangans', 'dosens'));
    }

    public function update(UpdateJadwalRequest $request, Jadwal $jadwal, Penjadwalan $penjadwalan)
    {
        $validated = $request->validated();
        $penjadwalan->simpan($validated, $jadwal);

        $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
        };

        return redirect()->route($route)->with('success', 'Jadwal berhasil diupdate.');
    }

    public function destroy(DeleteJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal->delete();

        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil dihapus.');
    }
}