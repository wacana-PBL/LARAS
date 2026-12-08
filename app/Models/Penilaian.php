<?php

namespace App\Models;

use Database\Factories\PenilaianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['kriteria_penilaian', 'bobot_penilaian','nama_penguji_1', 'nama_penguji_2', 'nama_penguji_3', 'id_jadwal'])]
class Penilaian extends Model
{
    /** @use HasFactory<PenilaianFactory> */
    use HasFactory;

    public function Detail_Penilaian(): HasMany
    {
        return $this->hasMany(Detail_Penilaian::class, 'id_penilaian', 'id');
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id', 'id_penguji_1');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, "id" , 'id_penguji_2');
    }

    public function penguji3(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id', 'id_penguji_3');
    }
    public function jadwal(): HasOne{
        return $this->hasOne(Jadwal::class, 'id', 'id_jadwal');
    }
}
