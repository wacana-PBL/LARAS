<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsultasis', fn (Blueprint $table) => $table->foreignId('id_mahasiswa')->nullable()->constrained('mahasiswas')->nullOnDelete());
        DB::table('konsultasis')->update([
            'id_mahasiswa' => DB::table('pengajuans')->select('id_mahasiswa')->whereColumn('pengajuans.id', 'konsultasis.id_pengajuan'),
        ]);
    }

    public function down(): void
    {
        Schema::table('konsultasis', function (Blueprint $table) {
            $table->dropForeign(['id_mahasiswa']);
            $table->dropColumn('id_mahasiswa');
        });
    }
};
