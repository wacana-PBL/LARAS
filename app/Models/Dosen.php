<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('status_pembimbing')->orWhere('status_pembimbing', '!=', 'ditolak'));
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
