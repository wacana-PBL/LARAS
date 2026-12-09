<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteJadwalRequest;
use App\Models\Jadwal;
use App\Models\Dosen;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Http\Requests\ViewJadwalRequest;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class JadwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $jadwals = Jadwal::with(['pengajuan.mahasiswa', 'dosen'])
            ->orderBy('tanggal_jadwal')
            ->orderBy('waktu_mulai')
            ->get();

        $pengajuans = Pengajuan::with('mahasiswa')
            ->where('status_pengajuan', 'approved')
            ->whereDoesntHave('jadwal')
            ->orderBy('id')
            ->get();

        return view('admin.jadwal', compact('jadwals', 'pengajuans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $pengajuans = Pengajuan::with('mahasiswa')
            ->where('status_pengajuan', 'approved')
            ->whereDoesntHave('jadwal')
            ->orderBy('id')
            ->get();

        $dosens = Dosen::orderBy('nama_dosen')->get();

        return view('admin.jadwal-form', [
            'jadwal' => null,
            'pengajuans' => $pengajuans,
            'dosens' => $dosens,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreJadwalRequest $request)
    {
        $validated = $request->validated();

        $lokasiJadwalExists = Jadwal::where('tanggal_jadwal', $validated['tanggal_jadwal'])
        ->where('lokasi_jadwal', $validated['lokasi_jadwal'])
        ->whereHas('pengajuan', function($query){
            $query->where('status_pengajuan', 'approved');
        })
        ->exists();

        $jadwalExists = Jadwal::where('id_pengajuan', $validated['id_pengajuan'])
        ->exists();
        if($jadwalExists) {
            return redirect()->back()->withErrors(['id_pengajuan' => 'Jadwal untuk pengajuan ini sudah ada.'])->withInput();
        }
        elseif($lokasiJadwalExists){
            return redirect()->back()->withErrors(['lokasi_jadwal' => 'Lokasi jadwal sudah digunakan pada tanggal yang sama.'])->withInput();
        }
        elseif($validated['waktu_mulai'] >= $validated['waktu_selesai']){
            return redirect()->back()->withErrors(['waktu_selesai' => 'Waktu selesai harus lebih besar dari waktu mulai.'])->withInput();
        }elseif($validated['tanggal_jadwal'] < now()->toDateString()){
            return redirect()->back()->withErrors(['tanggal_jadwal' => 'Tanggal jadwal tidak boleh kurang dari tanggal sekarang.'])->withInput();
        }
        Jadwal::create($validated);

        $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.dashboard',
            default     => 'login',
};

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $tanggal)
    {
        $user = Auth::user();
        [$year, $month] = explode('-', $tanggal);

        $jadwals = match ($user->role) {
            'dosen' => Jadwal::with(['pengajuan.mahasiswa', 'dosen'])
                ->where('id_dosen', Dosen::where('id_pengguna', $user->id)->value('id'))
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get(),
            'mahasiswa' => Jadwal::with(['pengajuan.mahasiswa', 'dosen'])
                ->whereHas('pengajuan', function ($query) use ($user) {
                    $query->where('id_mahasiswa', Mahasiswa::where('id_pengguna', $user->id)->value('id'));
                })
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get(),
            default => Jadwal::with(['pengajuan.mahasiswa', 'dosen'])
                ->whereYear('tanggal_jadwal', $year)
                ->whereMonth('tanggal_jadwal', $month)
                ->orderBy('tanggal_jadwal', 'asc')
                ->get(),
        };

        $pengajuans = Pengajuan::with('mahasiswa')
            ->where('status_pengajuan', 'approved')
            ->whereDoesntHave('jadwal')
            ->orderBy('id')
            ->get();

        return view('admin.jadwal', compact('jadwals', 'pengajuans'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ViewJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal = Jadwal::with('pengajuan.mahasiswa')->findOrFail($jadwal->id);

        $pengajuans = Pengajuan::with('mahasiswa')
            ->where('status_pengajuan', 'approved')
            ->whereDoesntHave('jadwal')
            ->orderBy('id')
            ->get();

        $dosens = Dosen::orderBy('nama_dosen')->get();

        return view('admin.jadwal-form', compact('jadwal', 'pengajuans', 'dosens'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateJadwalRequest $request, Jadwal $jadwal)
    {
        $validated = $request->validated();
        $jadwal->update($validated);
        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeleteJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal->delete();
        $jadwal->pengajuan?->delete();

        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil dihapus.');
    }
}
