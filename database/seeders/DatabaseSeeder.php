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
            ContohMesin1Seeder::class, // 128 rincian contoh Mesin 1 (Juli–September 2026)
        ]);
    }
}
