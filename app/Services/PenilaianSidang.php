<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\RubrikKriteria;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class PenilaianSidang
{
    public const KEPUTUSAN = ['lulus', 'lulus bersyarat', 'tidak lulus'];

    public const RELASI = ['mahasiswa', 'jadwal.ruangan', 'jadwal.penilaian.details', 'pembimbing', 'penguji1', 'penguji2', 'penguji3', 'penilaians.details', 'beritaAcara'];

    public const DEFAULT_RUBRIK = [
        [
            'kriteria_penilaian' => 'Kualitas Konsep & Metodologi',
            'ringkasan' => 'Kekuatan ide, relevansi teori, dan konsistensi metodologi penelitian.',
            'deskripsi' => 'Dinilai dari kejelasan tujuan, keterkaitan teori, dan konsistensi metode.',
            'bobot_penilaian' => 30,
        ],
        [
            'kriteria_penilaian' => 'Kemampuan Analisis & Interpretasi',
            'ringkasan' => 'Kemampuan menganalisis data, menarik kesimpulan, dan menghubungkan hasil dengan tujuan penelitian.',
            'deskripsi' => 'Dinilai dari kedalaman analisis, ketepatan interpretasi, dan konsistensi kesimpulan.',
            'bobot_penilaian' => 25,
        ],
        [
            'kriteria_penilaian' => 'Sistematika & Penulisan',
            'ringkasan' => 'Keteraturan struktur, kejelasan kalimat, dan penerapan pedoman penulisan yang konsisten.',
            'deskripsi' => 'Dinilai dari keteraturan bab, kejelasan kalimat, dan konsistensi format penulisan.',
            'bobot_penilaian' => 20,
        ],
        [
            'kriteria_penilaian' => 'Presentasi & Jawaban Pertanyaan',
            'ringkasan' => 'Kemampuan menyampaikan hasil, menjawab pertanyaan, dan menunjukkan penguasaan materi.',
            'deskripsi' => 'Dinilai dari kejelasan presentasi, ketepatan jawaban, dan kesiapan menghadapi pertanyaan.',
            'bobot_penilaian' => 25,
        ],
    ];

    /**
     * Dewan penilai.
     * Sidang skripsi: penguji 1-3, ditambah pembimbing bila jadwal menandai pembimbing hadir.
     * Seminar proposal: hanya penguji; boleh dua penguji, jadi penguji 3 hanya masuk bila diplot.
     * Pembimbing tidak menilai sempro, hadir atau tidak.
     */
    public function panel(Pengajuan $pengajuan): Collection
    {
        $sempro = $pengajuan->jenis_pengajuan === 'seminar proposal';
        $roles = ['penguji 1', 'penguji 2'];
        if (! $sempro || $pengajuan->id_penguji_3 !== null) {
            $roles[] = 'penguji 3';
        }
        if (! $sempro && $pengajuan->jadwal?->pembimbing_hadir) {
            $roles[] = 'pembimbing';
        }

        $assigned = $pengajuan->assignedRoles();
        $fallbackPenguji1 = $pengajuan->pengujiUtamaFallback();

        return collect($roles)->mapWithKeys(fn ($role) => [
            $role => $assigned->firstWhere('role', $role)
                ?? ($role === 'penguji 1' ? $fallbackPenguji1 : null),
        ]);
    }

    /**
     * Satu aturan untuk siapa yang boleh menilai, dipakai oleh otorisasi controller dan tombol "Input Nilai".
     * Penilai adalah anggota panel(): penguji aktif, dan pembimbing hanya pada sidang skripsi bila jadwal menandai pembimbing hadir.
     */
    public function bolehMenilai(Pengajuan $pengajuan, ?int $dosenId): bool
    {
        if (! $dosenId) {
            return false;
        }

        return in_array($pengajuan->jenis_pengajuan, ['sidang skripsi', 'seminar proposal'], true)
            && $this->panel($pengajuan)->contains(fn ($plot) => $plot?->id_dosen === $dosenId);
    }

    public function urlPenilaian(Pengajuan $pengajuan, ?int $dosenId): ?string
    {
        if (! $this->bolehMenilai($pengajuan, $dosenId)) {
            return null;
        }

        return $pengajuan->jenis_pengajuan === 'sidang skripsi'
            ? route('dosen.penilaian.show', $pengajuan)
            : route('dosen.detail-penilaian.form', $pengajuan);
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

    /** Rubrik bawaan dibaca sekali per instance agar halaman daftar tidak meng-query ulang per pengajuan. */
    private ?Collection $rubrikBawaan = null;

    public function rubrikBawaan(): Collection
    {
        return $this->rubrikBawaan ??= $this->bacaRubrikBawaan();
    }

    private function bacaRubrikBawaan(): Collection
    {
        try {
            $persisted = RubrikKriteria::orderBy('urutan')->orderBy('id')->get();
        } catch (QueryException) {
            $persisted = collect();
        }

        if ($persisted->isNotEmpty() && (int) $persisted->sum('bobot_penilaian') === 100) {
            return $persisted->values()->mapWithKeys(fn (RubrikKriteria $kriteria, int $index) => [
                'default-'.($index + 1) => (object) [
                    'kriteria_penilaian' => $kriteria->kriteria_penilaian,
                    'ringkasan' => $kriteria->ringkasan,
                    'deskripsi' => $kriteria->deskripsi,
                    'bobot_penilaian' => (int) $kriteria->bobot_penilaian,
                    'details' => collect(),
                ],
            ]);
        }

        return collect(self::DEFAULT_RUBRIK)->values()->mapWithKeys(fn (array $row, int $index) => [
            'default-'.($index + 1) => (object) [
                'kriteria_penilaian' => $row['kriteria_penilaian'],
                'ringkasan' => $row['ringkasan'],
                'deskripsi' => $row['deskripsi'],
                'bobot_penilaian' => $row['bobot_penilaian'],
                'details' => collect(),
            ],
        ]);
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
        $rekap = $this->rekap($pengajuan->load(['jadwal.dosen', ...self::RELASI]));
        $pengajuan->penilaians()->update([
            'nilai_akhir' => $rekap['nilai_akhir'],
            'status_kelulusan' => $rekap['keputusan'],
            'catatan_revisi' => $rekap['lengkap'] ? $rekap['panel']->pluck('catatan')->filter()->unique()->implode("\n") : null,
        ]);

        return $rekap;
    }
}
