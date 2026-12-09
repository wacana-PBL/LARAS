<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumens', function (Blueprint $table) {
            $table->text('alasan_verifikasi')->nullable()->after('status_verifikasi');
        });
        Schema::table('penilaians', function (Blueprint $table) {
            $table->foreignId('id_pengajuan')->nullable()->after('id')->constrained('pengajuans')->cascadeOnDelete();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('status_kelulusan')->nullable();
            $table->text('catatan_revisi')->nullable();
        });
        Schema::table('detail__penilaians', function (Blueprint $table) {
            $table->foreignId('id_pengajuan')->nullable()->after('id')->constrained('pengajuans')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('detail__penilaians', fn (Blueprint $table) => $table->dropForeign(['id_pengajuan'])->dropColumn('id_pengajuan'));
        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropForeign(['id_pengajuan']);
            $table->dropColumn(['id_pengajuan', 'nilai_akhir', 'status_kelulusan', 'catatan_revisi']);
        });
        Schema::table('dokumens', fn (Blueprint $table) => $table->dropColumn('alasan_verifikasi'));
    }
};
