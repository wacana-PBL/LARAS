<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('jadwals')->groupByRaw("LOWER(TRIM(lokasi_jadwal)), tanggal_jadwal, SUBSTR(waktu_mulai, 1, 5), COALESCE(NULLIF(SUBSTR(waktu_mulai, 7, 2), ''), '00')")
            ->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicates) {
            throw new RuntimeException('Ada jadwal lama dengan ruang, tanggal, dan jam mulai yang sama. Periksa jadwal sebelum migrasi.');
        }
        Schema::create('ruangans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_ruangan')->unique();
        });
        Schema::table('jadwals', function (Blueprint $table) {
            $table->foreignId('id_ruangan')->nullable();
            $table->boolean('pembimbing_hadir')->nullable();
        });
        DB::table('jadwals')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $code = mb_strtolower(trim($row->lokasi_jadwal));
                DB::table('ruangans')->insertOrIgnore(['kode_ruangan' => $code]);
                $room = DB::table('ruangans')->where('kode_ruangan', $code)->value('id');
                DB::table('jadwals')->where('id', $row->id)->update([
                    'id_ruangan' => $room,
                    'waktu_mulai' => strlen($row->waktu_mulai) === 5 ? $row->waktu_mulai.':00' : $row->waktu_mulai,
                    'waktu_selesai' => strlen($row->waktu_selesai) === 5 ? $row->waktu_selesai.':00' : $row->waktu_selesai,
                ]);
            }
        });
        Schema::table('jadwals', function (Blueprint $table) {
            $table->unsignedBigInteger('id_ruangan')->nullable(false)->change();
            $table->foreign('id_ruangan')->references('id')->on('ruangans');
            $table->unique(['id_ruangan', 'tanggal_jadwal', 'waktu_mulai'], 'jadwal_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::table('jadwals', function (Blueprint $table) {
            $table->dropUnique('jadwal_slot_unique');
            $table->dropForeign(['id_ruangan']);
            $table->dropColumn(['id_ruangan', 'pembimbing_hadir']);
        });
        Schema::dropIfExists('ruangans');
    }
};
