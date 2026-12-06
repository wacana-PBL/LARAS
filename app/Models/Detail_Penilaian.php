<?php

namespace App\Models;

use Database\Factories\DetailPenilaianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_penilaian', 'id_pengajuan', 'nilai_skor', 'status_kelulusan', 'catatan_revisi', 'jenis_penilaian', 'id_dosen', 'id_mahasiswa'])]

class Detail_Penilaian extends Model
{
    /** @use HasFactory<DetailPenilaianFactory> */
    use HasFactory;

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'id_pengajuan', 'id');
    }

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class, 'id_penilaian', 'id');
    }
}
