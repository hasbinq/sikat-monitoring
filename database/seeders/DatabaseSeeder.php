<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MasterSeeder::class,     // peran, bidang, akun awal
            MaterialSeeder::class,   // master material dari data persediaan SPTN
            RakMaketSeeder::class,   // pemetaan 5 rak maket pick-to-light
            ContohMesin1Seeder::class, // 128 rincian contoh Mesin 1 (Juli–September 2026)
        ]);
    }
}
