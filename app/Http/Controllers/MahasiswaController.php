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
                ...Pengajuan::ROLE_RELATIONS,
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
            ? Pengajuan::with([...Pengajuan::ROLE_RELATIONS, 'jadwal', 'penilaians.details.dosen'])
                ->where('id_mahasiswa', $mahasiswa->id)
                ->where('jenis_pengajuan', 'seminar proposal')
                ->latest('id')
                ->first()
            : null;
        $semproSummary = $this->ringkasanPenilaian($sempro);
        $nilaiSempro = ($semproSummary && $semproSummary['lengkap'])
            ? $semproSummary['nilai_akhir']
            : $this->nilaiSemproBerbobot($sempro);

        $skripsiPengajuan = $mahasiswa
            ? Pengajuan::with([...Pengajuan::ROLE_RELATIONS, 'jadwal', 'penilaians.details.dosen'])
                ->where('id_mahasiswa', $mahasiswa->id)
                ->where('jenis_pengajuan', 'sidang skripsi')
                ->latest('id')
                ->first()
            : null;
        $rincianNilai = array_values(array_filter([
            $semproSummary,
            $this->ringkasanPenilaian($skripsiPengajuan),
        ]));

        $logbooks = $mahasiswa
            ? Konsultasi::where(function ($query) use ($mahasiswa) {
                $query->where('id_mahasiswa', $mahasiswa->id)
                    ->orWhereHas('pengajuan', fn ($pengajuan) => $pengajuan->where('id_mahasiswa', $mahasiswa->id));
            })
            : null;

        $totalLogbook = $logbooks ? (clone $logbooks)->where('status_logbook', '!=', 'draft')->count() : 0;
        $logbookApproved = $logbooks ? (clone $logbooks)->where('status_approval', 'approved')->count() : 0;
        $logbookTarget = ($pengajuan?->jenis_pengajuan === 'sidang skripsi' || $pengajuan?->skripsi !== null) ? 10 : 3;

        $pengajuanSidang = $mahasiswa
            ? Pengajuan::where('id_mahasiswa', $mahasiswa->id)
                ->where('is_active', true)
                ->whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
                ->latest('id')
                ->first()
            : null;

        $statusAcc = match ($pengajuanSidang?->status_pengajuan) {
            'approved' => 'ACC FULL',
            'rejected' => 'DITOLAK',
            'pending' => 'MENUNGGU VERIFIKASI',
            default => 'BELUM MENDAFTAR',
        };

        $sidang = $pengajuan?->seminar_proposal ?? $pengajuan?->skripsi;
        $tanggalSidang = $sidang?->tanggal_sidang ?? $pengajuan?->jadwal?->tanggal_jadwal;
        $jadwalSidang = $tanggalSidang
            ? $tanggalSidang->locale('id')->translatedFormat('d M Y')
            : 'Belum dijadwalkan';

        $plotting = $pengajuan?->assignedRoles() ?? collect();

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
            'semproSummary',
            'rincianNilai',
            'statusAcc',
            'totalLogbook',
            'logbookApproved',
            'logbookTarget',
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
     * Ringkasan nilai per kriteria dan progres penilaian per dosen penguji.
     */
    private function ringkasanPenilaian(?Pengajuan $pengajuan): ?array
    {
        if (! $pengajuan) {
            return null;
        }

        $kriteria = $pengajuan->penilaians->sortBy('id')->values();
        if ($kriteria->isEmpty() || ! $kriteria->contains(fn ($item) => $item->details->isNotEmpty())) {
            return null;
        }

        $panelRoles = [
            'penguji 1' => 'Penguji 1',
            'penguji 2' => 'Penguji 2',
            'penguji 3' => 'Penguji 3',
        ];
        if ($pengajuan->jadwal?->pembimbing_hadir) {
            $panelRoles['pembimbing'] = 'Pembimbing';
        }

        $assigned = $pengajuan->assignedRoles()->keyBy('role');
        $perDosen = [];

        foreach ($panelRoles as $role => $roleLabel) {
            $plot = $assigned->get($role);
            if ($plot && $plot->id_dosen) {
                $perDosen[$plot->id_dosen] = [
                    'nama' => $plot->dosen?->nama_dosen ?? 'Dosen',
                    'peran' => $roleLabel,
                ];
            }
        }

        foreach ($kriteria->flatMap->details as $detail) {
            if ($detail->id_dosen && ! isset($perDosen[$detail->id_dosen])) {
                $perDosen[$detail->id_dosen] = [
                    'nama' => $detail->dosen?->nama_dosen ?? 'Dosen Penilai',
                    'peran' => 'Penilai',
                ];
            }
        }

        $perDosenList = collect($perDosen)->map(function ($info, $dosenId) use ($kriteria) {
            $scoredByLecturer = $kriteria->mapWithKeys(function ($item) use ($dosenId) {
                $latest = $item->details->where('id_dosen', $dosenId)->sortByDesc('id')->first();

                return [$item->id => $latest];
            });
            $validScores = $scoredByLecturer->filter();
            $sudahMenilai = $validScores->count() === $kriteria->count() && $kriteria->isNotEmpty();
            $nilaiDosen = $validScores->isNotEmpty()
                ? round($kriteria->sum(fn ($item) => ($scoredByLecturer->get($item->id)?->nilai_skor ?? 0) * ((float) $item->bobot_penilaian / 100)), 2)
                : null;
            $catatan = $validScores->pluck('catatan_revisi')->first(fn ($text) => filled($text));

            return [
                'nama' => $info['nama'],
                'peran' => $info['peran'],
                'sudah_menilai' => $sudahMenilai,
                'nilai' => $nilaiDosen,
                'catatan' => $catatan,
            ];
        })->values()->all();

        $totalPenilai = count($perDosenList);
        $penilaiMasuk = collect($perDosenList)->where('sudah_menilai', true)->count();
        $lengkap = $totalPenilai > 0 && $penilaiMasuk >= $totalPenilai;

        $nilaiPengujiList = collect($perDosenList)
            ->filter(fn ($dosen) => str_starts_with($dosen['peran'], 'Penguji') && $dosen['sudah_menilai'] && $dosen['nilai'] !== null)
            ->pluck('nilai');
        $rataPenguji = $nilaiPengujiList->isNotEmpty() ? round((float) $nilaiPengujiList->avg(), 2) : null;

        $pembimbingEntry = collect($perDosenList)
            ->first(fn ($dosen) => $dosen['peran'] === 'Pembimbing' && $dosen['sudah_menilai'] && $dosen['nilai'] !== null);
        $nilaiPembimbing = $pembimbingEntry ? (float) $pembimbingEntry['nilai'] : null;

        if ($rataPenguji !== null && $nilaiPembimbing !== null) {
            $nilaiAkhirFormula = round((($rataPenguji * 2) + $nilaiPembimbing) / 3, 2);
        } elseif ($rataPenguji !== null) {
            $nilaiAkhirFormula = $rataPenguji;
        } elseif ($nilaiPembimbing !== null) {
            $nilaiAkhirFormula = $nilaiPembimbing;
        } else {
            $nilaiAkhirFormula = $this->nilaiSemproBerbobot($pengajuan);
        }

        return [
            'jenis' => ucwords($pengajuan->jenis_pengajuan ?? 'Sidang'),
            'judul' => $pengajuan->judul_penelitian ?? '-',
            'nilai_akhir' => $lengkap ? $nilaiAkhirFormula : null,
            'rata_penguji' => $lengkap ? $rataPenguji : null,
            'nilai_pembimbing' => $lengkap ? $nilaiPembimbing : null,
            'penilai_masuk' => $penilaiMasuk,
            'total_penilai' => $totalPenilai,
            'lengkap' => $lengkap,
            'kriteria' => $kriteria->map(function ($item) {
                $hasScores = $item->details->isNotEmpty();
                $avg = $hasScores ? (float) $item->details->avg('nilai_skor') : null;

                return [
                    'nama' => $item->kriteria_penilaian ?? 'Kriteria Penilaian',
                    'bobot' => (float) ($item->bobot_penilaian ?? 0),
                    'rata_rata' => $avg !== null ? round($avg, 2) : null,
                    'berbobot' => $avg !== null ? round($avg * ((float) $item->bobot_penilaian / 100), 2) : null,
                ];
            })->all(),
            'per_dosen' => $perDosenList,
        ];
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
