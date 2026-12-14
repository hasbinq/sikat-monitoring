<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Perbandingan rekap Mesin 1 dengan dashboard (Tabel IV.10). Memakai data contoh ContohMesin1Seeder. */
class DataMesin1Test extends TestCase
{
    use RefreshDatabase;

    #[Test] #[TestDox('M1 Dashboard: total 128, closed 110, outstanding 18 (Agustus 5, September 13)')]
    public function rekap(): void
    {
        $this->seed(DatabaseSeeder::class);
        $res = $this->actingAs(User::where('username', 'ikg')->first())->get('/dashboard')->assertOk();
        $this->assertSame(128, $res->viewData('total'));
        $this->assertSame(110, (int) $res->viewData('perStatus')['closed']);
        $this->assertSame(18, $res->viewData('outstanding'));
        $bulan = collect($res->viewData('perBulan'))->keyBy('bulan');
        $this->assertSame(0, (int) $bulan['2026-07']->outstanding);
        $this->assertSame(5, (int) $bulan['2026-08']->outstanding);
        $this->assertSame(13, (int) $bulan['2026-09']->outstanding);
    }
}
