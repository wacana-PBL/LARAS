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
        if (Schema::hasTable('penilaians')) {
            return;
        }

        Schema::create('penilaians', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('kriteria_penilaian');
            $table->integer('bobot_penilaian');
            $table->foreignId('id_jadwal')->nullable()->constrained('jadwals');
            $table->foreignId('id_penguji_1')->nullable()->constrained('dosens');
            $table->foreignId('id_penguji_2')->nullable()->constrained('dosens');
            $table->foreignId('id_penguji_3')->nullable()->constrained('dosens');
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
