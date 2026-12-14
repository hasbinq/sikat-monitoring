<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Stok tercatat dari laporan PLJ17S (informasi saja; aplikasi tidak mengubah saldo ERP). */
    public function up(): void
    {
        Schema::table('material', fn (Blueprint $t) => $t->unsignedInteger('stok_tercatat')->nullable());

        $file = database_path('data/material.csv');
        if (! is_file($file) || ! DB::table('material')->exists()) {
            return;
        }
        $fh = fopen($file, 'r');
        $h = fgetcsv($fh) ?: [];
        $i = array_search('stok', $h, true);
        if ($i !== false) {
            DB::transaction(function () use ($fh, $i) {
                while (($r = fgetcsv($fh)) !== false) {
                    if (($r[$i] ?? '') !== '') {
                        DB::table('material')->where('stock_code', $r[0])->update(['stok_tercatat' => (int) $r[$i]]);
                    }
                }
            });
        }
        fclose($fh);
    }

    public function down(): void
    {
        Schema::table('material', fn (Blueprint $t) => $t->dropColumn('stok_tercatat'));
    }
};
