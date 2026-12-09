<?php

namespace App\Models;

use Database\Factories\PengajuanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'semester',
    'status_pengajuan',
    'judul_penelitian',
    'jenis_pengajuan',
    'id_mahasiswa',
    'tahun_ajaran',
    'usulan_dosen_pembimbing',
    'is_active',
])]
class Pengajuan extends Model
{
    /** @use HasFactory<PengajuanFactory> */
    use HasFactory;

    protected $fillable = [
        'semester', 'status_pengajuan', 'status_kelulusan', 'tanggal_lulus',
        'judul_penelitian', 'jenis_pengajuan',
        'id_mahasiswa', 'tahun_ajaran', 'usulan_dosen_pembimbing',
        'alasan_penolakan', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lulus' => 'date',
            'usulan_dosen_pembimbing' => 'array',
        ];
    }

    public function Detail_penilaian(): HasMany
    {
        return $this->hasMany(Detail_Penilaian::class, 'id_pengajuan', 'id');
    }

    public function konsultasi(): HasMany
    {
        return $this->hasMany(Konsultasi::class, 'id_pengajuan', 'id');
    }

    public function jadwal(): HasOne
    {
        return $this->hasOne(Jadwal::class, 'id_pengajuan', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function seminar_proposal(): HasOne
    {
        return $this->hasOne(Seminar_Proposal::class, 'id_pengajuan', 'id');
    }

    public function skripsi(): HasOne
    {
        return $this->hasOne(Skripsi::class, 'id_pengajuan', 'id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'id_pengajuan', 'id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_pengajuan');
    }

    public function beritaAcara(): HasOne
    {
        return $this->hasOne(BeritaAcara::class, 'id_pengajuan');
    }

    public function plotting_dosen_pengajuan(): HasMany
    {
        return $this->hasMany(Plotting_Dosen_Pengajuan::class, 'id_pengajuan');
    }
}
