<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita_acaras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengajuan')->unique()->constrained('pengajuans')->cascadeOnDelete();
            $table->string('nomor')->unique();
            $table->enum('status', ['menunggu', 'draft', 'terbit'])->default('menunggu');
            $table->string('keputusan')->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acaras');
    }
};
