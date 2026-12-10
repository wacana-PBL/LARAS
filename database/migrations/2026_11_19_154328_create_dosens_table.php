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
        // Migrasi ini pernah memakai nama file lain, jadi database lama bisa
        // sudah punya tabelnya. Lewati supaya migrate tidak gagal.
        if (Schema::hasTable('dosens')) {
            return;
        }

        Schema::create('dosens', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignId('id_pengguna')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_dosen');
            $table->unique(['nama_dosen']);
            $table->integer('kuota_bimbingan');
            $table->enum('role_1', ['pembimbing', 'penguji'])->nullable();
            $table->enum('role_2', ['pembimbing', 'penguji'])->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dosens');
    }
};
