<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penilaians')) {
            return;
        }
        if (Schema::hasColumn('penilaians', 'id_jadwal')) {
            return;
        }
        Schema::table('penilaians', function (Blueprint $table) {
            $table->foreignId('id_jadwal')->nullable()->constrained('jadwals');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('penilaians') || ! Schema::hasColumn('penilaians', 'id_jadwal')) {
            return;
        }
        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropForeign(['id_jadwal']);
            $table->dropColumn('id_jadwal');
        });
    }
};
