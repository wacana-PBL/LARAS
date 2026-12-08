<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jadwals', 'id_ruangan')) {
            Schema::table('jadwals', fn (Blueprint $table) => $table->foreignId('id_ruangan')->nullable()->constrained('ruangans'));
        }
        DB::table('jadwals')->whereNull('id_ruangan')->orderBy('id')->get()->each(function ($row) {
            $code = mb_strtolower(trim($row->lokasi_jadwal));
            DB::table('ruangans')->insertOrIgnore(['kode_ruangan' => $code]);
            DB::table('jadwals')->where('id', $row->id)->update([
                'id_ruangan' => DB::table('ruangans')->where('kode_ruangan', $code)->value('id'),
            ]);
        });
        if (! Schema::hasColumn('jadwals', 'pembimbing_hadir')) {
            Schema::table('jadwals', fn (Blueprint $table) => $table->boolean('pembimbing_hadir')->nullable());
        }
        Schema::table('jadwals', fn (Blueprint $table) => $table->unique(['tanggal_jadwal', 'waktu_mulai', 'id_ruangan'], 'jadwals_room_start_unique'));
    }

    public function down(): void
    {
        Schema::table('jadwals', fn (Blueprint $table) => $table->dropUnique('jadwals_room_start_unique'));
        if (Schema::hasColumn('jadwals', 'pembimbing_hadir')) {
            Schema::table('jadwals', fn (Blueprint $table) => $table->dropColumn('pembimbing_hadir'));
        }
        if (Schema::hasColumn('jadwals', 'id_ruangan')) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->dropForeign(['id_ruangan']);
                $table->dropColumn('id_ruangan');
            });
        }
    }
};
