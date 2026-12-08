<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nomor', 'status', 'keputusan', 'nilai_akhir', 'file_path', 'published_at'])]
class BeritaAcara extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'nilai_akhir' => 'decimal:2'];
    }
}
