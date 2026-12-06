<?php

namespace Tests\Unit;

use App\Models\Detail_Penilaian;
use App\Models\Dosen;
use App\Models\Penilaian;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PenilaianRelationshipsTest extends TestCase
{
    #[Test]
    public function a_dosen_can_have_multiple_plotting_roles_and_detail_assessments(): void
    {
        $dosen = new Dosen;

        $this->assertInstanceOf(HasMany::class, $dosen->plotting_dosen_pengajuan());
        $this->assertSame('id_dosen', $dosen->plotting_dosen_pengajuan()->getForeignKeyName());

        $this->assertInstanceOf(HasMany::class, $dosen->detailPenilaians());
        $this->assertSame('id_dosen', $dosen->detailPenilaians()->getForeignKeyName());
    }

    #[Test]
    public function a_penilaian_belongs_to_each_of_its_three_examiners(): void
    {
        $penilaian = new Penilaian;
        $dosen = new Dosen;

        foreach ([
            ['penguji1', 'penilaianPenguji1', 'id_penguji_1'],
            ['penguji2', 'penilaianPenguji2', 'id_penguji_2'],
            ['penguji3', 'penilaianPenguji3', 'id_penguji_3'],
        ] as [$penilaianRelationship, $dosenRelationship, $foreignKey]) {
            $relation = $penilaian->{$penilaianRelationship}();

            $this->assertInstanceOf(BelongsTo::class, $relation);
            $this->assertSame($foreignKey, $relation->getForeignKeyName());

            $reverseRelation = $dosen->{$dosenRelationship}();
            $this->assertInstanceOf(HasMany::class, $reverseRelation);
            $this->assertSame($foreignKey, $reverseRelation->getForeignKeyName());
        }

        $this->assertInstanceOf(BelongsTo::class, (new Detail_Penilaian)->dosen());
        $this->assertSame('id_dosen', (new Detail_Penilaian)->dosen()->getForeignKeyName());
    }
}
