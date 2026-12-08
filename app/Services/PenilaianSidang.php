<?php

namespace App\Services;

use App\Models\Pengajuan;
use Illuminate\Support\Collection;

class PenilaianSidang
{
    public const KEPUTUSAN = ['lulus', 'lulus bersyarat', 'tidak lulus'];

    public const RELASI = ['mahasiswa', 'jadwal.penilaian.details', 'plotting_dosen_pengajuan.dosen', 'penilaians.details', 'beritaAcara'];

    private const RUBRIK = [
        'Kualitas Konsep & Metodologi' => 30,
        'Kemampuan Analisis & Interpretasi' => 25,
        'Sistematika & Penulisan' => 20,
        'Presentasi & Jawaban Pertanyaan' => 25,
    ];

    public function panel(Pengajuan $pengajuan): Collection
    {
        $roles = ['penguji 1', 'penguji 2', 'penguji 3'];
        if ($pengajuan->jadwal?->pembimbing_hadir) {
            $roles[] = 'pembimbing';
        }

        return collect($roles)->mapWithKeys(fn ($role) => [
            $role => $pengajuan->plotting_dosen_pengajuan->first(
                fn ($plot) => $plot->role === $role && $plot->status_plotting !== 'ditolak'
            ),
        ]);
    }

    public function rubrik(Pengajuan $pengajuan): Collection
    {
        if ($pengajuan->penilaians->isNotEmpty()) {
            return $pengajuan->penilaians->sortBy('id')->keyBy('id');
        }

        $rubrikJadwal = $pengajuan->jadwal?->penilaian->whereNull('id_pengajuan');
        if ($rubrikJadwal?->isNotEmpty()) {
            return $rubrikJadwal->sortBy('id')->keyBy('id');
        }

        return $this->rubrikBawaan();
    }

    public function rubrikBawaan(): Collection
    {
        return collect(self::RUBRIK)->map(fn ($bobot, $nama) => (object) [
            'kriteria_penilaian' => $nama,
            'bobot_penilaian' => $bobot,
            'details' => collect(),
        ])->values()->mapWithKeys(fn ($kriteria, $index) => ['default-'.($index + 1) => $kriteria]);
    }

    public function rekap(Pengajuan $pengajuan): array
    {
        $rubrik = $this->rubrik($pengajuan);
        $panel = $this->panel($pengajuan)->map(function ($plot) use ($rubrik) {
            $detail = $rubrik->map(fn ($kriteria) => $kriteria->details
                ->where('id_dosen', $plot?->id_dosen)
                ->whereIn('status_kelulusan', self::KEPUTUSAN)->sortByDesc('id')->first());
            $lengkap = $plot && $detail->every(fn ($nilai) => $nilai !== null);

            return [
                'dosen' => $plot?->dosen?->nama_dosen,
                'lengkap' => (bool) $lengkap,
                'nilai' => $lengkap ? round($rubrik->sum(fn ($kriteria, $id) => $detail[$id]->nilai_skor * $kriteria->bobot_penilaian / 100), 2) : null,
                'keputusan' => $lengkap ? $detail->first()->status_kelulusan : null,
                'catatan' => $lengkap ? $detail->first()->catatan_revisi : null,
            ];
        });
        $lengkap = (int) $rubrik->sum('bobot_penilaian') === 100
            && $panel->every(fn ($anggota) => $anggota['lengkap']);
        $keputusan = collect(array_reverse(self::KEPUTUSAN))->first(fn ($status) => $panel->contains('keputusan', $status));

        return [
            'lengkap' => $lengkap,
            'nilai_akhir' => $lengkap ? round($panel->avg('nilai'), 2) : null,
            'keputusan' => $lengkap ? $keputusan : null,
            'panel' => $panel,
        ];
    }

    public function simpanRekap(Pengajuan $pengajuan): array
    {
        $rekap = $this->rekap($pengajuan->load(self::RELASI));
        $pengajuan->penilaians()->update([
            'nilai_akhir' => $rekap['nilai_akhir'],
            'status_kelulusan' => $rekap['keputusan'],
            'catatan_revisi' => $rekap['lengkap'] ? $rekap['panel']->pluck('catatan')->filter()->unique()->implode("\n") : null,
        ]);

        return $rekap;
    }
}
