<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the fields that close the flow: final grade status on the pengajuan
     * and the final-skripsi markers on uploaded documents.
     */
    public function up(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            $table->string('status_kelulusan', 30)->default('belum lulus')->after('status_pengajuan');
            $table->date('tanggal_lulus')->nullable()->after('status_kelulusan');
        });

        Schema::table('dokumens', function (Blueprint $table) {
            $table->boolean('is_final')->default(false)->after('status_verifikasi');
            $table->text('catatan_verifikasi')->nullable()->after('is_final');
        });
    }

    public function down(): void
    {
        Schema::table('dokumens', function (Blueprint $table) {
            $table->dropColumn(['is_final', 'catatan_verifikasi']);
        });

        Schema::table('pengajuans', function (Blueprint $table) {
            $table->dropColumn(['status_kelulusan', 'tanggal_lulus']);
        });
    }
};
