<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteJadwalRequest;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Http\Requests\ViewJadwalRequest;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Pengajuan;
use App\Services\Penjadwalan;
use Illuminate\Support\Facades\DB;

class JadwalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(?string $tanggal = null)
    {
        $jadwals = Jadwal::with('pengajuan.mahasiswa', 'dosen')
            ->when($tanggal, fn ($query) => $query->where('tanggal_jadwal', 'like', $tanggal.'-%'))
            ->orderBy('tanggal_jadwal')->orderBy('waktu_mulai')->get();

        return view('admin.jadwal', compact('jadwals'));
    }

    public function create()
    {
        return $this->form(new Jadwal);
    }

    private function form(Jadwal $jadwal)
    {
        $pengajuans = Pengajuan::query()
            ->when(auth()->user()->role === 'mahasiswa', fn ($query) => $query->whereHas('mahasiswa',
                fn ($student) => $student->where('id_pengguna', auth()->id())))
            ->when($jadwal->exists, fn ($query) => $query->whereKey($jadwal->id_pengajuan),
                fn ($query) => $query->doesntHave('jadwal'))
            ->orderBy('judul_penelitian')->get();
        $dosens = Dosen::orderBy('nama_dosen')->get();
        $ruangans = DB::table('ruangans')->orderBy('kode_ruangan')->get();

        return view('jadwal.form', compact('jadwal', 'pengajuans', 'dosens', 'ruangans'));
    }

    public function store(StoreJadwalRequest $request)
    {
        $data = $request->validated();
        if ($request->user()->role === 'mahasiswa') {
            abort_unless(Pengajuan::whereKey($data['id_pengajuan'])
                ->whereHas('mahasiswa', fn ($query) => $query->where('id_pengguna', $request->user()->id))->exists(), 403);
        }
        app(Penjadwalan::class)->simpan($data);

        return redirect()->route($request->user()->role === 'admin' ? 'admin.jadwal' : 'mahasiswa.dashboard')
            ->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(ViewJadwalRequest $request, Jadwal $jadwal)
    {
        return $this->form($jadwal);
    }

    public function update(UpdateJadwalRequest $request, Jadwal $jadwal)
    {
        app(Penjadwalan::class)->simpan($request->validated(), $jadwal);

        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(DeleteJadwalRequest $request, Jadwal $jadwal)
    {
        $request->validated();
        $jadwal->delete();
        $jadwal->pengajuan?->delete();

        return redirect()->route('admin.jadwal')->with('success', 'Jadwal berhasil dihapus.');
    }
}
