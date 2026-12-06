<?php

namespace App\Models;

use Database\Factories\RuanganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_ruangan', 'nama_gedung'])]
class Ruangan extends Model
{
    /** @use HasFactory<RuanganFactory> */
    use HasFactory;

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'id_ruangan');
    }
}
