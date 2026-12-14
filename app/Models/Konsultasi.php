<?php

namespace App\Models;

use Database\Factories\KonsultasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['status_approval', 'status_logbook', 'status_presensi', 'catatan_review', 'file_draft', 'tanggal_konsultasi', 'metode_konsultasi', 'catatan_progress', 'id_pengajuan', 'id_dosen', 'id_mahasiswa'])]
class Konsultasi extends Model
{
    /** @use HasFactory<KonsultasiFactory> */
    use HasFactory;
 
    protected function casts(): array
    {
        return ['tanggal_konsultasi' => 'date'];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'id_pengajuan', 'id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa');
    }
}
