<?php

namespace App\Models;

use Database\Factories\NotifikasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi lonceng navbar. Baris dibuat oleh trigger PostgreSQL (lihat migrasi
 * create_notifikasis_table) atau lewat fungsi buat_notifikasi().
 */
#[Fillable(['id_pengguna', 'judul', 'isi', 'tautan', 'dibaca_pada'])]
class Notifikasi extends Model
{
    /** @use HasFactory<NotifikasiFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /**
     * @param  Builder<Notifikasi>  $query
     */
    public function scopeBelumDibaca(Builder $query): void
    {
        $query->whereNull('dibaca_pada');
    }

    /**
     * Tautan tujuan yang aman: hanya path internal ("/..."), selain itu ke dashboard.
     */
    public function tautanAman(): string
    {
        $tautan = (string) $this->tautan;

        return str_starts_with($tautan, '/') && ! str_starts_with($tautan, '//')
            ? $tautan
            : route('dashboard');
    }
}
