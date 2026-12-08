<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Penilaian;

#[Fillable(['kuota_bimbingan', 'nama_dosen', 'id_pengguna', 'role 1', 'role 2'])]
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

    public function penilaianPenguji1(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'nama_penguji_1', 'nama_dosen');
    }

    public function penilaianPenguji2(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'nama_penguji_2', 'nama_dosen');
    }

    public function penilaianPenguji3(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'nama_penguji_3', 'nama_dosen');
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
