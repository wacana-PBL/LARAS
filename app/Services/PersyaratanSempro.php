<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\Pengajuan;
use Illuminate\Validation\ValidationException;

class PersyaratanSempro
{
    public const MINIMAL_KONSULTASI = 3;

    public function pastikanBolehDaftar(Mahasiswa $mahasiswa): Pengajuan
    {
        $bimbingan = $this->pengajuanBimbingan($mahasiswa);
        if (($bimbingan?->konsultasi_disetujui ?? 0) < self::MINIMAL_KONSULTASI) {
            throw ValidationException::withMessages(['konsultasi' => 'Minimal 3 konsultasi yang disetujui diperlukan untuk mendaftar sempro.']);
        }

        return $bimbingan;
    }

    public function statusPembimbingAwal(Mahasiswa $mahasiswa, Pengajuan $bimbingan): ?string
    {
        if ($bimbingan->id_pembimbing === null) {
            return null;
        }

        if ($bimbingan->status_pembimbing !== 'diterima') {
            return 'pending';
        }

        $semproSebelumnya = Pengajuan::where('id_mahasiswa', $mahasiswa->id)
            ->where('jenis_pengajuan', 'seminar proposal')
            ->where('id_pembimbing', $bimbingan->id_pembimbing)
            ->latest('id')
            ->first();

        if ($semproSebelumnya?->status_pembimbing === 'ditolak') {
            return 'pending';
        }

        return 'diterima';
    }

    /**
     * Siapkan pengajuan seminar proposal aktif tanpa merusak status persetujuan pembimbing yang sah.
     * Harus dipanggil di dalam transaksi DB agar lockForUpdate dan pencegahan duplikasi bersifat atomik.
     */
    public function siapkanPengajuan(Mahasiswa $mahasiswa, string $judulPenelitian, bool $izinkanAktif = false): Pengajuan
    {
        $mahasiswa->newQuery()->whereKey($mahasiswa->id)->lockForUpdate()->firstOrFail();
        $bimbingan = $this->pastikanBolehDaftar($mahasiswa);

        $pengajuan = Pengajuan::where('id_mahasiswa', $mahasiswa->id)
            ->where('jenis_pengajuan', 'seminar proposal')
            ->where('is_active', true)
            ->whereIn('status_pengajuan', ['pending', 'approved'])
            ->latest('id')
            ->first();

        if ($pengajuan) {
            if (! $izinkanAktif) {
                throw ValidationException::withMessages([
                    'pendaftaran' => 'Pendaftaran seminar proposal masih aktif. Cek statusnya di riwayat.',
                ]);
            }

            return $pengajuan;
        }

        $statusPembimbing = $this->statusPembimbingAwal($mahasiswa, $bimbingan);

        Pengajuan::where('id_mahasiswa', $mahasiswa->id)
            ->where('jenis_pengajuan', 'seminar proposal')
            ->where('is_active', true)
            ->where('status_pengajuan', 'rejected')
            ->update(['is_active' => false]);

        return Pengajuan::create([
            'id_mahasiswa' => $mahasiswa->id,
            'jenis_pengajuan' => 'seminar proposal',
            'is_active' => true,
            'judul_penelitian' => $judulPenelitian,
            'semester' => $bimbingan->semester,
            'tahun_ajaran' => $bimbingan->tahun_ajaran,
            'status_pengajuan' => 'pending',
            'usulan_dosen_pembimbing' => $bimbingan->usulan_dosen_pembimbing ?? [],
            'id_pembimbing' => $bimbingan->id_pembimbing,
            'status_pembimbing' => $statusPembimbing,
        ]);
    }

    public function pengajuanBimbingan(Mahasiswa $mahasiswa): ?Pengajuan
    {
        return Pengajuan::query()
            ->where('id_mahasiswa', $mahasiswa->id)
            ->where('is_active', true)
            ->whereIn('jenis_pengajuan', ['pembimbing', 'bimbingan', 'seminar proposal'])
            ->withCount(['konsultasi as konsultasi_disetujui' => fn ($query) => $query
                ->where('status_approval', 'approved')
                ->where(fn ($query) => $query->whereNull('status_presensi')->orWhere('status_presensi', '!=', 'tidak_hadir'))])
            ->orderByDesc('konsultasi_disetujui')
            ->latest('id')
            ->first();
    }
}
