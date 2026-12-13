<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Judul skripsi yang ditawarkan dosen untuk dipilih mahasiswa.
     */
    public function up(): void
    {
        Schema::create('judul_tawarans', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignId('id_dosen')->constrained('dosens')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);

            $table->index(['id_dosen', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judul_tawarans');
    }
};
