<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<int, string> */
    private array $values = [
        'bimbingan',
        'sidang skripsi',
        'seminar proposal',
        'pembimbing',
        'preferensi',
        'skripsi',
        'dokumen',
    ];

    /**
     * Constraint lama di database hanya menerima bimbingan, sidang skripsi,
     * seminar proposal, dan preferensi. Kode memakai nilai lain (pembimbing,
     * skripsi, dokumen), jadi daftar nilainya disamakan.
     */
    public function up(): void
    {
        $this->replaceConstraint($this->values);
    }

    public function down(): void
    {
        $this->replaceConstraint(['bimbingan', 'sidang skripsi', 'seminar proposal', 'preferensi']);
    }

    /**
     * @param  array<int, string>  $values
     */
    private function replaceConstraint(array $values): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE pengajuans DROP CONSTRAINT IF EXISTS pengajuans_jenis_pengajuan_check');

        $list = implode(', ', array_map(fn (string $value) => "'".$value."'", $values));

        DB::statement("ALTER TABLE pengajuans ADD CONSTRAINT pengajuans_jenis_pengajuan_check CHECK (jenis_pengajuan IN ({$list}))");
    }
};
