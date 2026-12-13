<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Database lama dibuat sebelum kolom role_1/role_2 masuk ke migrasi dosens.
     * Tambahkan kolomnya di sini supaya migrate tetap jalan.
     */
    public function up(): void
    {
        Schema::table('dosens', function (Blueprint $table) {
            if (! Schema::hasColumn('dosens', 'role_1')) {
                $table->enum('role_1', ['pembimbing', 'penguji'])->nullable();
            }

            if (! Schema::hasColumn('dosens', 'role_2')) {
                $table->enum('role_2', ['pembimbing', 'penguji'])->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('dosens', function (Blueprint $table) {
            $table->dropColumn(['role_1', 'role_2']);
        });
    }
};
