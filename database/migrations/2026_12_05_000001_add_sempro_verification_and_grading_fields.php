<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('dokumens', 'alasan_verifikasi')) {
            Schema::table('dokumens', function (Blueprint $table) {
                $table->text('alasan_verifikasi')->nullable()->after('status_verifikasi');
            });
        }
        Schema::table('penilaians', function (Blueprint $table) {
            if (! Schema::hasColumn('penilaians', 'id_pengajuan')) {
                $table->foreignId('id_pengajuan')->nullable()->after('id')->constrained('pengajuans')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('penilaians', 'nilai_akhir')) {
                $table->decimal('nilai_akhir', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('penilaians', 'status_kelulusan')) {
                $table->string('status_kelulusan')->nullable();
            }
            if (! Schema::hasColumn('penilaians', 'catatan_revisi')) {
                $table->text('catatan_revisi')->nullable();
            }
        });
        if (! Schema::hasColumn('detail__penilaians', 'id_pengajuan')) {
            Schema::table('detail__penilaians', function (Blueprint $table) {
                $table->foreignId('id_pengajuan')->nullable()->after('id')->constrained('pengajuans')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('detail__penilaians', fn (Blueprint $table) => $table->dropForeign(['id_pengajuan'])->dropColumn('id_pengajuan'));
        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropForeign(['id_pengajuan']);
            $table->dropColumn(['id_pengajuan', 'nilai_akhir', 'status_kelulusan', 'catatan_revisi']);
        });
        Schema::table('dokumens', fn (Blueprint $table) => $table->dropColumn('alasan_verifikasi'));
    }
};
