<?php

namespace App\Models;

use Database\Factories\JudulTawaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_dosen', 'judul', 'deskripsi', 'is_active'])]
class JudulTawaran extends Model
{
    /** @use HasFactory<JudulTawaranFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id');
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_judul_tawaran', 'id');
    }

    /**
     * Pengajuan aktif yang sudah disetujui untuk judul ini.
     */
    public function pengajuanDisetujui(): HasMany
    {
        return $this->pengajuans()
            ->where('is_active', true)
            ->where('status_pengajuan', 'approved');
    }

    public function sudahDiambil(?int $kecualiPengajuanId = null): bool
    {
        return $this->pengajuanDisetujui()
            ->when($kecualiPengajuanId, fn (Builder $query) => $query->whereKeyNot($kecualiPengajuanId))
            ->exists();
    }

    /**
     * Judul yang masih bisa dipilih mahasiswa: aktif dan belum disetujui untuk mahasiswa lain.
     */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereDoesntHave('pengajuanDisetujui');
    }
}
