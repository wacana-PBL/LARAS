<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pengunggah', 'kategori_dokumen', 'status_verifikasi', 'alasan_verifikasi', 'is_final', 'catatan_verifikasi', 'file_path', 'versi_dokumen', 'nama_file', 'id_pengajuan'])]
class Dokumen extends Model
{
    /** @use HasFactory<\Database\Factories\DokumenFactory> */
    use HasFactory;

    protected $fillable = [
        'pengunggah', 'kategori_dokumen', 'status_verifikasi', 'is_final',
        'catatan_verifikasi', 'file_path', 'versi_dokumen', 'nama_file', 'id_pengajuan',
    ];

    protected function casts(): array
    {
        return [
            'is_final' => 'boolean',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'id_pengajuan', 'id');
    }
}
