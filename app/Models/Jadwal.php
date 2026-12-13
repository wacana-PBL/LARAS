<?php

namespace App\Models;

use Database\Factories\JadwalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_pengajuan', 'tanggal_jadwal', 'waktu_mulai', 'waktu_selesai', 'lokasi_jadwal', 'id_ruangan', 'id_dosen', 'pembimbing_hadir'])]
class Jadwal extends Model
{
    /** @use HasFactory<JadwalFactory> */
    use HasFactory;

    /** Jadwal diisi dalam WIB, sedangkan aplikasi berjalan di UTC. */
    public const ZONA_WAKTU = 'Asia/Jakarta';

    public static function hariIni(): string
    {
        return now(self::ZONA_WAKTU)->toDateString();
    }

    protected function casts(): array
    {
        return [
            'tanggal_jadwal' => 'date',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'id_pengajuan', 'id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_jadwal', 'id');
    }
}
