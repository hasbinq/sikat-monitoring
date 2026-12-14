<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaterialSeeder extends Seeder
{
    /** Master material dari ekspor persediaan SPTN (stock code, deskripsi, satuan). */
    public function run(): void
    {
        $file = database_path('data/material.csv');
        $fh = fopen($file, 'r');
        fgetcsv($fh); // header
        $batch = [];
        while (($row = fgetcsv($fh)) !== false) {
            [$sc, $desc, $sat] = $row;
            $batch[] = ['stock_code' => $sc, 'deskripsi' => $desc, 'satuan' => $sat ?: 'EA'];
            if (count($batch) === 1000) {
                DB::table('material')->insertOrIgnore($batch);
                $batch = [];
            }
        }
        if ($batch) {
            DB::table('material')->insertOrIgnore($batch);
        }
        fclose($fh);
    }
}
