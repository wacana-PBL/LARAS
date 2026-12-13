<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ROLE_COLUMNS = [
        'pembimbing' => ['id_pembimbing', 'status_pembimbing'],
        'penguji 1' => ['id_penguji_1', 'status_penguji_1'],
        'penguji 2' => ['id_penguji_2', 'status_penguji_2'],
        'penguji 3' => ['id_penguji_3', 'status_penguji_3'],
    ];

    public function up(): void
    {
        Schema::table('pengajuans', function (Blueprint $table) {
            foreach (self::ROLE_COLUMNS as [$idColumn, $statusColumn]) {
                if (! Schema::hasColumn('pengajuans', $idColumn)) {
                    $table->foreignId($idColumn)->nullable()->constrained('dosens')->nullOnDelete();
                }
                if (! Schema::hasColumn('pengajuans', $statusColumn)) {
                    $table->string($statusColumn)->nullable();
                }
            }
        });

        if (Schema::hasTable('plotting__dosen__pengajuans')) {
            DB::table('plotting__dosen__pengajuans')
                ->orderBy('id')
                ->get()
                ->groupBy('id_pengajuan')
                ->each(function ($rows, $pengajuanId) {
                    $updates = [];
                    foreach ($rows as $row) {
                        if (! isset(self::ROLE_COLUMNS[$row->role])) {
                            continue;
                        }
                        [$idColumn, $statusColumn] = self::ROLE_COLUMNS[$row->role];
                        $updates[$idColumn] = $row->id_dosen;
                        $updates[$statusColumn] = $row->status_plotting ?? 'pending';
                    }

                    if ($updates !== []) {
                        DB::table('pengajuans')->where('id', $pengajuanId)->update($updates);
                    }
                });

            Schema::dropIfExists('plotting__dosen__pengajuans');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('plotting__dosen__pengajuans')) {
            Schema::create('plotting__dosen__pengajuans', function (Blueprint $table) {
                $table->id();
                $table->timestamps();
                $table->enum('role', ['pembimbing', 'penguji 1', 'penguji 2', 'penguji 3']);
                $table->enum('status_plotting', ['pending', 'diterima', 'ditolak'])->default('pending');
                $table->foreignId('id_dosen')->constrained('dosens');
                $table->foreignId('id_pengajuan')->constrained('pengajuans')->cascadeOnDelete();
                $table->unique(['id_pengajuan', 'role'], 'plotting_assignment_unique');
                $table->unique(['id_dosen', 'id_pengajuan'], 'plotting_dosen_pengajuan_unique');
            });
        }

        if (Schema::hasTable('pengajuans')) {
            $now = now();
            DB::table('pengajuans')->orderBy('id')->get()->each(function ($pengajuan) use ($now) {
                foreach (self::ROLE_COLUMNS as $role => [$idColumn, $statusColumn]) {
                    if (! empty($pengajuan->{$idColumn})) {
                        DB::table('plotting__dosen__pengajuans')->insertOrIgnore([
                            'id_pengajuan' => $pengajuan->id,
                            'id_dosen' => $pengajuan->{$idColumn},
                            'role' => $role,
                            'status_plotting' => $pengajuan->{$statusColumn} ?? 'pending',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            });

            Schema::table('pengajuans', function (Blueprint $table) {
                foreach (self::ROLE_COLUMNS as [$idColumn, $statusColumn]) {
                    if (Schema::hasColumn('pengajuans', $idColumn)) {
                        $table->dropConstrainedForeignId($idColumn);
                    }
                    if (Schema::hasColumn('pengajuans', $statusColumn)) {
                        $table->dropColumn($statusColumn);
                    }
                }
            });
        }
    }
};
