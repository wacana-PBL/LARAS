<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->string('no_hp', 30)->nullable()->after('program_studi');
            $table->string('kontak_darurat', 150)->nullable()->after('no_hp');
            $table->text('alamat')->nullable()->after('kontak_darurat');
        });

        Schema::table('dosens', function (Blueprint $table) {
            $table->string('no_hp', 30)->nullable()->after('nidn');
            $table->text('alamat')->nullable()->after('no_hp');
            $table->text('keahlian')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'kontak_darurat', 'alamat']);
        });

        Schema::table('dosens', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'alamat', 'keahlian']);
        });
    }
};
