<?php

namespace App\Models;

use App\Services\PenilaianSidang;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RubrikKriteria extends Model
{
    protected $table = 'rubrik_kriterias';

    protected $fillable = [
        'kriteria_penilaian',
        'ringkasan',
        'deskripsi',
        'bobot_penilaian',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'bobot_penilaian' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public static function ensureDefaults(): EloquentCollection
    {
        $items = static::orderBy('urutan')->orderBy('id')->get();
        if ($items->isNotEmpty()) {
            return $items;
        }

        DB::transaction(function () {
            if (static::query()->lockForUpdate()->exists()) {
                return;
            }

            foreach (PenilaianSidang::DEFAULT_RUBRIK as $index => $row) {
                static::firstOrCreate(
                    ['kriteria_penilaian' => $row['kriteria_penilaian']],
                    [
                        'ringkasan' => $row['ringkasan'],
                        'deskripsi' => $row['deskripsi'],
                        'bobot_penilaian' => $row['bobot_penilaian'],
                        'urutan' => $index + 1,
                    ],
                );
            }
        });

        return static::orderBy('urutan')->orderBy('id')->get();
    }
}
