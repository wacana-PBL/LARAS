<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class JadwalRuanganRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function jadwals_belong_to_a_room_and_a_room_can_be_used_by_multiple_jadwals(): void
    {
        $firstJadwal = Jadwal::factory()->create();
        $ruangan = $firstJadwal->ruangan;
        $secondJadwal = Jadwal::factory()->for($ruangan, 'ruangan')->create();

        $this->assertSame($ruangan->id, $firstJadwal->ruangan->id);
        $this->assertSame($ruangan->id, $secondJadwal->ruangan->id);
        $this->assertSame(
            [$firstJadwal->id, $secondJadwal->id],
            $ruangan->jadwals()->orderBy('id')->pluck('id')->all(),
        );
    }
}
