<?php

namespace App\Http\Controllers;

use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use App\Http\Requests\StoreMahasiswaRequest;
use App\Http\Requests\UpdateMahasiswaRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MahasiswaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;

        $pengajuan = $mahasiswa
            ? Pengajuan::with([
                'plotting_dosen_pengajuan.dosen',
                'seminar_proposal',
                'skripsi',
                'jadwal',
                'dokumen',
            ])
                ->where('id_mahasiswa', $mahasiswa->id)
                ->where('is_active', true)
                ->latest('id')
                ->first()
            : null;

        $sempro = $mahasiswa
            ? Pengajuan::with('penilaians.details')
                ->where('id_mahasiswa', $mahasiswa->id)
                ->where('jenis_pengajuan', 'seminar proposal')
                ->latest('id')
                ->first()
            : null;
        $nilaiSempro = $this->nilaiSemproBerbobot($sempro);

        $logbooks = $mahasiswa
            ? Konsultasi::where(function ($query) use ($mahasiswa) {
                $query->where('id_mahasiswa', $mahasiswa->id)
                    ->orWhereHas('pengajuan', fn ($pengajuan) => $pengajuan->where('id_mahasiswa', $mahasiswa->id));
            })
            : null;

        $totalLogbook = $logbooks ? (clone $logbooks)->where('status_logbook', '!=', 'draft')->count() : 0;
        $logbookApproved = $logbooks ? (clone $logbooks)->where('status_approval', 'approved')->count() : 0;

        $statusAcc = match ($pengajuan?->status_pengajuan) {
            'approved' => 'ACC FULL',
            'rejected' => 'DITOLAK',
            'pending' => 'MENUNGGU VERIFIKASI',
            default => 'BELUM ADA',
        };

        $sidang = $pengajuan?->seminar_proposal ?? $pengajuan?->skripsi;
        $tanggalSidang = $sidang?->tanggal_sidang ?? $pengajuan?->jadwal?->tanggal_jadwal;
        $jadwalSidang = $tanggalSidang
            ? $tanggalSidang->locale('id')->translatedFormat('d M Y')
            : 'Belum dijadwalkan';

        $plotting = collect($pengajuan?->plotting_dosen_pengajuan ?? [])
            ->where('status_plotting', '!=', 'ditolak');

        $pembimbing = $plotting
            ->where('role', 'pembimbing')
            ->pluck('dosen')
            ->filter()
            ->values();

        $penguji = $plotting
            ->filter(fn ($plot) => str_starts_with($plot->role, 'penguji'))
            ->sortBy('role')
            ->values()
            ->map(fn ($plot) => [
                'nama' => $plot->dosen?->nama_dosen ?? '-',
                'label' => $plot->role === 'penguji 1' ? 'Ketua Penguji' : 'Anggota Penguji',
            ]);

        return view('mahasiswa.dashboard', compact(
            'mahasiswa',
            'pengajuan',
            'nilaiSempro',
            'statusAcc',
            'totalLogbook',
            'logbookApproved',
            'jadwalSidang',
            'pembimbing',
            'penguji',
        ));
    }

    /**
     * Hitung nilai sempro dengan bobot rubrik, sama seperti rekap dosen.
     */
    private function nilaiSemproBerbobot(?Pengajuan $sempro): ?float
    {
        $kriteria = $sempro?->penilaians ?? collect();

        if ($kriteria->isEmpty() || ! $kriteria->contains(fn ($item) => $item->details->isNotEmpty())) {
            return null;
        }

        $nilai = $kriteria->sum(fn ($item) => ($item->details->avg('nilai_skor') ?? 0) * ((float) $item->bobot_penilaian / 100));

        return round($nilai, 2);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('mahasiswa.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMahasiswaRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'mahasiswa',
                'nim' => $validated['nim'],
                'program_studi' => $validated['program_studi']
            ]);

            Mahasiswa::create([
                'nama_mahasiswa' => $validated['nama_mahasiswa'],
                'id_pengguna' => $user->id,
            ]);
        });

        return redirect()->route('mahasiswa.index')->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Mahasiswa $mahasiswa)
    {
        return view('mahasiswa.show', compact('mahasiswa'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Mahasiswa $mahasiswa)
    {
        return view('mahasiswa.edit', compact('mahasiswa'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMahasiswaRequest $request, Mahasiswa $mahasiswa)
    {
        $mahasiswa->update(['nama_mahasiswa' => $request->validated()['nama_mahasiswa']]);

        return redirect()->route('mahasiswa.index')->with('success', 'Mahasiswa berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Mahasiswa $mahasiswa)
    {
        DB::transaction(function () use ($mahasiswa) {
            $user = User::find($mahasiswa->id_pengguna);
            $mahasiswa->delete();
            $user?->delete();
        });
    }
}
