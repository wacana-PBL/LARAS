<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Penilaian;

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

    public function plotting_dosen_pengajuan(): HasMany
    {
        return $this->hasMany(Plotting_Dosen_Pengajuan::class, 'id_dosen', 'id');
    }

    public function plottingPembimbingAktif(): HasMany
    {
        return $this->plotting_dosen_pengajuan()->where('role', 'pembimbing')
            ->where('status_plotting', '!=', 'ditolak')
            ->whereHas('pengajuan', fn ($query) => $query->where('is_active', true));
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
