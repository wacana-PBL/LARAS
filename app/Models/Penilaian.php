<?php

namespace App\Models;

use Database\Factories\PenilaianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kriteria_penilaian', 'bobot_penilaian', 'id_penguji_1', 'id_penguji_2', 'id_penguji_3'])]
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
}
