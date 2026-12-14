<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaterialSeeder extends Seeder
{
    /** Master material dari ekspor persediaan SPTN; warehouse dan bin code dari laporan Inventory Statistic Code & Category (PLJ17S). */
    public function run(): void
    {
        $file = database_path('data/material.csv');
        $fh = fopen($file, 'r');
        fgetcsv($fh); // header
        $batch = [];
        while (($row = fgetcsv($fh)) !== false) {
            [$sc, $desc, $sat, $wh, $bin] = array_pad($row, 5, null);
            $batch[] = ['stock_code' => $sc, 'deskripsi' => $desc, 'satuan' => $sat ?: 'EA', 'warehouse' => $wh ?: null, 'bin_code' => $bin ?: null];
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
