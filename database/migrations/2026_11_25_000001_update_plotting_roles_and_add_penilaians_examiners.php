<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('plotting__dosen__pengajuans', 'role')) {
            Schema::table('plotting__dosen__pengajuans', function (Blueprint $table) {
                $table->string('role')->nullable();
                $table->string('status_plotting')->default('pending');
            });
        }
        DB::table('plotting__dosen__pengajuans')->orderBy('id')->get()->groupBy('id_pengajuan')->each(function ($rows) {
            foreach ($rows->values() as $index => $row) {
                DB::table('plotting__dosen__pengajuans')->where('id', $row->id)->update([
                    'role' => $index === 0 ? 'pembimbing' : 'penguji '.min($index, 3),
                    'status_plotting' => 'pending',
                ]);
            }
        });
        Schema::table('penilaians', function (Blueprint $table) {
            foreach (['id_penguji_1', 'id_penguji_2', 'id_penguji_3'] as $column) {
                if (! Schema::hasColumn('penilaians', $column)) $table->foreignId($column)->nullable()->constrained('dosens');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penilaians', function (Blueprint $table) {
            foreach (['id_penguji_1', 'id_penguji_2', 'id_penguji_3'] as $column) {
                if (Schema::hasColumn('penilaians', $column)) {
                    $table->dropForeign([$column]);
                    $table->dropColumn($column);
                }
            }
        });
        DB::table('plotting__dosen__pengajuans')->where('role', '!=', 'pembimbing')->update(['role' => 'penguji']);
        Schema::table('plotting__dosen__pengajuans', function (Blueprint $table) {
            $table->dropColumn(['role', 'status_plotting']);
        });
    }
};
