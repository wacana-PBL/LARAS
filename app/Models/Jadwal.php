<?php

namespace App\Models;

use Database\Factories\JadwalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_pengajuan', 'tanggal_jadwal', 'waktu_mulai', 'waktu_selesai', 'id_ruangan', 'id_dosen'])]
class Jadwal extends Model
{
    /** @use HasFactory<JadwalFactory> */
    use HasFactory;

    public function Pengajuan()
    {
        return $this->hasMany(Pengajuan::class, 'id', 'id_pengajuan');
    }

    public function Dosen()
    {
        return $this->hasMany(Dosen::class, 'id', 'id_dosen');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan');
    }
}
