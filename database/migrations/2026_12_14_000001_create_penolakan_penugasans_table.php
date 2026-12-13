<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan penolakan penugasan oleh dosen, agar pengajuan yang sudah dialihkan ke dosen lain
     * tetap tampil sebagai "Ditolak" di daftar penugasan dosen yang menolak.
     */
    public function up(): void
    {
        if (Schema::hasTable('penolakan_penugasans')) {
            return;
        }

        Schema::create('penolakan_penugasans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengajuan')->constrained('pengajuans')->cascadeOnDelete();
            $table->foreignId('id_dosen')->constrained('dosens')->cascadeOnDelete();
            $table->string('peran', 20);
            $table->timestamps();
            $table->unique(['id_pengajuan', 'id_dosen', 'peran']);
            $table->index('id_dosen');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penolakan_penugasans');
    }
};
