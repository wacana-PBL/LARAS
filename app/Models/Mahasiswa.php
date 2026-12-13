<?php

namespace App\Models;

use Database\Factories\MahasiswaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_mahasiswa', 'id_pengguna', 'nim', 'program_studi', 'no_hp', 'kontak_darurat', 'alamat'])]
class Mahasiswa extends Model
{
    /** @use HasFactory<MahasiswaFactory> */
    use HasFactory;

    /**
     * Daftar program studi yang bisa dipilih admin saat membuat atau mengubah akun mahasiswa.
     * Dipakai bersama oleh form Manajemen Akun dan validasi di AccountController.
     *
     * @var list<string>
     */
    public const PROGRAM_STUDI = ['Teknik Informatika', 'Sistem Informasi', 'Ilmu Komputer'];

    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'id_mahasiswa', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id');
    }
}
