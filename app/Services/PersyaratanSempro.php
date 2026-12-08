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
