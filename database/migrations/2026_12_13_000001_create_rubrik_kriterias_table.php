<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rubrik_kriterias')) {
            return;
        }

        Schema::create('rubrik_kriterias', function (Blueprint $table) {
            $table->id();
            $table->string('kriteria_penilaian', 120);
            $table->string('ringkasan', 240)->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('bobot_penilaian');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubrik_kriterias');
    }
};
