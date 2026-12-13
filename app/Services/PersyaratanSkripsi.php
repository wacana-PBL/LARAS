<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersyaratanSkripsi
{
    public const MINIMAL_KONSULTASI = 13;

    /**
     * Total bimbingan mencakup sempro; satu entri dihitung sekali.
     *
     * @return array{sempro: ?Pengajuan, jumlah_konsultasi: int, syarat: array, pengajuan_aktif: ?Pengajuan, alasan_blokir: array, boleh_daftar: bool}
     */
    public function periksa(Mahasiswa $mahasiswa, ?Collection $pengajuans = null, ?int $jumlahKonsultasi = null): array
    {
        $pengajuans ??= $mahasiswa->pengajuan()->whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->with(['beritaAcara', 'pembimbing'])->latest('id')->get();
        $pengajuans = $pengajuans->where('id_mahasiswa', $mahasiswa->id)->sortByDesc('id');
        $sempro = $pengajuans->firstWhere('jenis_pengajuan', 'seminar proposal');
        $jumlah = $jumlahKonsultasi ?? Konsultasi::where(function ($query) use ($mahasiswa) {
            $query->where('id_mahasiswa', $mahasiswa->id)
                ->orWhere(fn ($legacy) => $legacy->whereNull('id_mahasiswa')
                    ->whereHas('pengajuan', fn ($pengajuan) => $pengajuan->where('id_mahasiswa', $mahasiswa->id)));
        })
            ->where('status_approval', 'approved')
            ->where('status_logbook', 'approved')
            ->where(fn ($query) => $query->whereNull('status_presensi')->orWhere('status_presensi', '!=', 'tidak_hadir'))
            ->count();
        $berita = $sempro?->beritaAcara;
        $lulus = $berita?->status === 'terbit' && in_array($berita->keputusan, ['lulus', 'lulus bersyarat'], true);
        $acc = $sempro?->pembimbing !== null && $sempro?->status_pembimbing === 'diterima';
        $syarat = [
            'sempro' => [
                'terpenuhi' => $lulus,
                'catatan' => $lulus
                    ? ($berita->keputusan === 'lulus bersyarat'
                        ? 'Seminar proposal lulus bersyarat berdasarkan berita acara terbit. Revisi ditangani di luar aplikasi.'
                        : 'Seminar proposal lulus berdasarkan berita acara terbit.')
                    : 'Berita acara seminar proposal harus terbit dengan keputusan lulus atau lulus bersyarat.',
            ],
            'konsultasi' => [
                'terpenuhi' => $jumlah >= self::MINIMAL_KONSULTASI,
                'catatan' => $jumlah.' / '.self::MINIMAL_KONSULTASI.' bimbingan valid total, termasuk seminar proposal. Konsultasi dan logbook harus disetujui, dengan presensi selain tidak hadir.',
            ],
            'acc_pembimbing' => [
                'terpenuhi' => $acc,
                'catatan' => $acc ? 'Penugasan pembimbing seminar proposal sudah diterima.'
                    : 'Penugasan pembimbing seminar proposal belum diterima.',
            ],
        ];
        $aktif = $pengajuans->first(fn ($item) => $item->jenis_pengajuan === 'sidang skripsi'
            && $item->is_active && in_array($item->status_pengajuan, ['pending', 'approved'], true));
        $alasan = collect($syarat)->reject(fn ($item) => $item['terpenuhi'])->pluck('catatan')->all();
        if ($aktif) {
            $alasan[] = 'Pendaftaran sidang skripsi masih aktif. Cek statusnya di riwayat.';
        }

        return [
            'sempro' => $sempro, 'jumlah_konsultasi' => $jumlah, 'syarat' => $syarat,
            'pengajuan_aktif' => $aktif, 'alasan_blokir' => $alasan, 'boleh_daftar' => $alasan === [],
        ];
    }

    /**
     * Periksa persyaratan skripsi untuk banyak mahasiswa tanpa query N+1.
     *
     * @param  iterable<int, Mahasiswa|null>  $mahasiswas
     * @return array<int, array{sempro: ?Pengajuan, jumlah_konsultasi: int, syarat: array, pengajuan_aktif: ?Pengajuan, alasan_blokir: array, boleh_daftar: bool}>
     */
    public function periksaBanyak(iterable $mahasiswas): array
    {
        $daftar = collect($mahasiswas)->filter()->unique('id')->values();
        if ($daftar->isEmpty()) {
            return [];
        }

        $ids = $daftar->pluck('id')->all();

        $pengajuanPerMahasiswa = Pengajuan::whereIn('id_mahasiswa', $ids)
            ->whereIn('jenis_pengajuan', ['seminar proposal', 'sidang skripsi'])
            ->with(['beritaAcara', 'pembimbing'])
            ->latest('id')
            ->get()
            ->groupBy('id_mahasiswa');

        $jumlahPerMahasiswa = Konsultasi::query()
            ->leftJoin('pengajuans', 'pengajuans.id', '=', 'konsultasis.id_pengajuan')
            ->where('konsultasis.status_approval', 'approved')
            ->where('konsultasis.status_logbook', 'approved')
            ->where(fn ($query) => $query
                ->whereNull('konsultasis.status_presensi')
                ->orWhere('konsultasis.status_presensi', '!=', 'tidak_hadir'))
            ->where(fn ($query) => $query
                ->whereIn('konsultasis.id_mahasiswa', $ids)
                ->orWhere(fn ($legacy) => $legacy
                    ->whereNull('konsultasis.id_mahasiswa')
                    ->whereIn('pengajuans.id_mahasiswa', $ids)))
            ->selectRaw('COALESCE(konsultasis.id_mahasiswa, pengajuans.id_mahasiswa) as mahasiswa_id, COUNT(*) as total')
            ->groupBy(DB::raw('COALESCE(konsultasis.id_mahasiswa, pengajuans.id_mahasiswa)'))
            ->pluck('total', 'mahasiswa_id')
            ->map(fn ($total) => (int) $total);

        $hasil = [];
        foreach ($daftar as $mahasiswa) {
            $hasil[$mahasiswa->id] = $this->periksa(
                $mahasiswa,
                new Collection($pengajuanPerMahasiswa->get($mahasiswa->id, [])),
                $jumlahPerMahasiswa->get($mahasiswa->id, 0),
            );
        }

        return $hasil;
    }

    public function daftarkan(Mahasiswa $mahasiswa): Pengajuan
    {
        return DB::transaction(function () use ($mahasiswa) {
            // Kedua endpoint mengambil lock yang sama sebelum membaca ulang syarat dan duplikasi.
            $mahasiswa = Mahasiswa::whereKey($mahasiswa->id)->lockForUpdate()->firstOrFail();
            $kesiapan = $this->periksa($mahasiswa);
            if (! $kesiapan['boleh_daftar']) {
                throw ValidationException::withMessages(['pendaftaran' => $kesiapan['alasan_blokir']]);
            }
            $sempro = $kesiapan['sempro'];

            return Pengajuan::create([
                'id_mahasiswa' => $mahasiswa->id,
                'jenis_pengajuan' => 'sidang skripsi',
                'status_pengajuan' => 'pending',
                'is_active' => true,
                'semester' => $sempro->semester,
                'tahun_ajaran' => $sempro->tahun_ajaran,
                'judul_penelitian' => $sempro->judul_penelitian,
                'id_pembimbing' => $sempro->id_pembimbing,
                'status_pembimbing' => $sempro->status_pembimbing,
                'usulan_dosen_pembimbing' => $sempro->usulan_dosen_pembimbing,
            ]);
        }, 3);
    }
}
