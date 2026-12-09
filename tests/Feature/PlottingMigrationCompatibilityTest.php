<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlottingMigrationCompatibilityTest extends TestCase
{
    #[Test]
    public function it_maps_legacy_examiner_assignments_to_three_slots_and_rolls_back(): void
    {
        Schema::create('dosens', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('penilaians', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('plotting__dosen__pengajuans', function (Blueprint $table) {
            $table->id();
            $table->string('peran_dosen');
            $table->unsignedBigInteger('id_dosen');
            $table->unsignedBigInteger('id_pengajuan');
        });

        DB::table('plotting__dosen__pengajuans')->insert([
            ['peran_dosen' => 'pembimbing', 'id_dosen' => 1, 'id_pengajuan' => 7],
            ['peran_dosen' => 'penguji', 'id_dosen' => 2, 'id_pengajuan' => 7],
            ['peran_dosen' => 'penguji', 'id_dosen' => 3, 'id_pengajuan' => 7],
        ]);

        $migration = require base_path(
            'database/migrations/2026_11_25_000001_update_plotting_roles_and_add_penilaians_examiners.php',
        );
        $migration->up();

        $this->assertSame(
            ['pembimbing', 'penguji 1', 'penguji 2'],
            DB::table('plotting__dosen__pengajuans')->orderBy('id')->pluck('role')->all(),
        );
        $this->assertSame(
            ['pending', 'pending', 'pending'],
            DB::table('plotting__dosen__pengajuans')->orderBy('id')->pluck('status_plotting')->all(),
        );
        $this->assertTrue(Schema::hasColumn('penilaians', 'id_penguji_3'));

        $migration->down();

        $this->assertSame(
            ['pembimbing', 'penguji', 'penguji'],
            DB::table('plotting__dosen__pengajuans')->orderBy('id')->pluck('peran_dosen')->all(),
        );
        $this->assertFalse(Schema::hasColumn('penilaians', 'id_penguji_1'));
        $this->assertFalse(Schema::hasColumn('plotting__dosen__pengajuans', 'role'));
        $this->assertFalse(Schema::hasColumn('plotting__dosen__pengajuans', 'status_plotting'));
    }
}
