<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteJadwalRequest;
use App\Models\Jadwal;
use App\Models\Dosen;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Http\Requests\ViewJadwalRequest;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class JadwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $jadwals = jadwal::with (['Pengajuan', 'Dosen'])->get();
        return view ('admin.jadwal', compact ('jadwals'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('mahasiswa.pengajuan');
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
            return redirect()->back()->withErrors(['409','Jadwal untuk pengajuan ini sudah ada.'])->withInput();
        }
        elseif($lokasiJadwalExists){
            return redirect()->back()->withErrors(['422','Lokasi jadwal sudah digunakan pada tanggal yang sama.'])->withInput();
        }
        elseif($validated['waktu_mulai'] >= $validated['waktu_selesai']){
            return redirect()->back()->withErrors(['waktu_selesai' => 'Waktu selesai harus lebih besar dari waktu mulai.'])->withInput();
        }elseif($validated['tanggal_jadwal'] < now()->toDateString()){
            return redirect()->back()->withErrors(['tanggal_jadwal' => 'Tanggal jadwal tidak boleh kurang dari tanggal sekarang.'])->withInput();
        }
        Jadwal::create($validated);

        $route = match (Auth::user()->role) {
            'admin'     => 'admin.dashboard',
            'mahasiswa' => 'mahasiswa.dashboard',
            'dosen'     => 'dosen.dashboard',
};

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user,string $tanggal)
    {
        [$year, $month] = explode('-', $tanggal);
        if($user->role === 'admin'){
        $jadwals = Jadwal::with(['pengajuan', 'dosen'])
        ->whereYear('tanggal_jadwal', $year)
        ->whereMonth('tanggal_jadwal', $month)
        ->orderBy('tanggal_jadwal', 'asc')
        ->get();
        }elseif($user->role === 'dosen'){
            $dosen = Dosen::where('id_pengguna', $user->id)->first();
            $jadwals = Jadwal::with(['pengajuan', 'dosen'])
            ->where('id_dosen', $dosen->id)
            ->whereYear('tanggal_jadwal', $year)
            ->whereMonth('tanggal_jadwal', $month)
            ->orderBy('tanggal_jadwal', 'asc')
            ->get();
        }elseif($user->role === 'mahasiswa'){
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
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
};

        return redirect()->route($route, compact('jadwals'))->with('success', 'Jadwal berhasil ditampilkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ViewJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal = Jadwal::with('pengajuan')->findOrFail($jadwal->id);
                $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
};

        return redirect()->route($route)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateJadwalRequest $request, Jadwal $jadwal)
    {
        $validated = $request->validated();
        $jadwal->update($validated);
                $route = match (Auth::user()->role) {
            'admin'     => 'admin.jadwal',
            'mahasiswa' => 'mahasiswa.jadwal',
            'dosen'     => 'dosen.jadwal',
};

        return redirect()->route($route)->with('success', 'Jadwal berhasil diupdate.');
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
