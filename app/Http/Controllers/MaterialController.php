<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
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
            ->get(['stock_code', 'deskripsi', 'satuan']);
        return response()->json($hasil);
    }
}
