<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['kuota_bimbingan', 'nama_dosen', 'id_pengguna', 'role_1', 'role_2', 'nidn', 'no_hp', 'alamat', 'keahlian'])]
class Dosen extends Model
{
    /** @use HasFactory<DosenFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id');
    }

    public function detailPenilaians(): HasMany
    {
        return $this->hasMany(Detail_Penilaian::class, 'id_dosen', 'id');
    }

    public function judulTawarans(): HasMany
    {
        return $this->hasMany(JudulTawaran::class, 'id_dosen', 'id');
    }

    public function pengajuanPembimbing(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_pembimbing', 'id');
    }

    public function pengajuanPembimbingAktif(): HasMany
    {
        return $this->pengajuanPembimbing()
            ->where('pengajuans.is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('pengajuans.status_pengajuan')->orWhere('pengajuans.status_pengajuan', '!=', 'rejected'))
            ->where(fn (Builder $query) => $query->whereNull('pengajuans.status_pembimbing')->orWhere('pengajuans.status_pembimbing', '!=', 'ditolak'))
            ->where(fn (Builder $query) => $query->whereNull('pengajuans.status_kelulusan')->orWhere('pengajuans.status_kelulusan', '!=', 'selesai'))
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('pengajuans as pengajuan_selesai')
                    ->whereColumn('pengajuan_selesai.id_mahasiswa', 'pengajuans.id_mahasiswa')
                    ->whereColumn('pengajuan_selesai.id_pembimbing', 'pengajuans.id_pembimbing')
                    ->where('pengajuan_selesai.status_kelulusan', 'selesai');
            });
    }

    public function scopeWithKuotaTerpakai(Builder $query): Builder
    {
        return $query->withCount([
            'pengajuanPembimbingAktif as pengajuan_pembimbing_aktif_count' => fn (Builder $q) => $q->select(DB::raw('count(distinct pengajuans.id_mahasiswa)')),
        ]);
    }

    public function hitungKuotaTerpakai(?int $kecualiMahasiswaId = null): int
    {
        return (int) $this->pengajuanPembimbingAktif()
            ->when($kecualiMahasiswaId !== null, fn (Builder $query) => $query->where('pengajuans.id_mahasiswa', '!=', $kecualiMahasiswaId))
            ->distinct()
            ->count('pengajuans.id_mahasiswa');
    }

    public function pengajuanPenguji1(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_penguji_1', 'id');
    }

    public function pengajuanPenguji2(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_penguji_2', 'id');
    }

    public function pengajuanPenguji3(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_penguji_3', 'id');
    }

    /**
     * @return Collection<int, object{role: string, pengajuan: Pengajuan}>
     */
    public function activeRoleAssignments(): Collection
    {
        $map = [
            'pembimbing' => ['pengajuanPembimbing', 'status_pembimbing'],
            'penguji 1' => ['pengajuanPenguji1', 'status_penguji_1'],
            'penguji 2' => ['pengajuanPenguji2', 'status_penguji_2'],
            'penguji 3' => ['pengajuanPenguji3', 'status_penguji_3'],
        ];

        $items = collect();

        foreach ($map as $role => [$relation, $statusColumn]) {
            foreach ($this->{$relation} as $pengajuan) {
                if (($pengajuan->{$statusColumn} ?? 'pending') === 'ditolak') {
                    continue;
                }

                $items->push((object) [
                    'role' => $role,
                    'pengajuan' => $pengajuan,
                ]);
            }
        }

        return $items;
    }

    public function penilaianPenguji1(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_penguji_1', 'id');
    }

    public function penilaianPenguji2(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_penguji_2', 'id');
    }

    public function penilaianPenguji3(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_penguji_3', 'id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'id_dosen', 'id');
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_dosen', 'id');
    }
}
