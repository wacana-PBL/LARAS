<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penilaians', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('kriteria_penilaian');
            $table->integer('bobot_penilaian');
            $table->foreignID('id_jadwal')->constrained('jadwals');
            $table->string('nama_penguji_1');
            $table->string('nama_penguji_2');
            $table->string('nama_penguji_3');

            $table->foreign('nama_penguji_1')->references('nama_dosen')->on('dosens')->onUpdate('cascade');
            $table->foreign('nama_penguji_2')->references('nama_dosen')->on('dosens')->onUpdate('cascade');
            $table->foreign('nama_penguji_3')->references('nama_dosen')->on('dosens')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penilaians');
    }
};
