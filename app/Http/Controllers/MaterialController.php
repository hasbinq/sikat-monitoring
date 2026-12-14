<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\RakMaket;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    /** Data tampilan satu material: deskripsi, satuan, lokasi, stok tercatat, dan rak maket. */
    public static function info(Material $m): array
    {
        $rak = RakMaket::untuk($m);
        return [
            'stock_code' => $m->stock_code,
            'deskripsi' => $m->deskripsi,
            'satuan' => $m->satuan,
            'warehouse' => $m->warehouse,
            'bin_code' => $m->bin_code,
            'lokasi' => $m->lokasi()['teks'],
            'stok' => $m->stok_tercatat,
            'rak' => $rak?->nomor_rak,
        ];
    }

    /** Pencarian stock code untuk isian formulir (maks. 15 hasil). */
    public function cari(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $hasil = Material::query()
            ->where('stock_code', 'like', $q.'%')
            ->orWhere('deskripsi', 'like', '%'.$q.'%')
            ->orderBy('stock_code')
            ->limit(15)
            ->get();
        return response()->json($hasil->map(fn ($m) => self::info($m))->values());
    }
}
