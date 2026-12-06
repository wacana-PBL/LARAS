<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jadwals', 'pembimbing_hadir')) {
            Schema::table('jadwals', fn (Blueprint $table) => $table->boolean('pembimbing_hadir')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('jadwals', 'pembimbing_hadir')) {
            Schema::table('jadwals', fn (Blueprint $table) => $table->dropColumn('pembimbing_hadir'));
        }
    }
};
