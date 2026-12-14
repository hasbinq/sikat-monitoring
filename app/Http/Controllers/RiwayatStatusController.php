<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;

class RiwayatStatusController extends Controller
{
    /** Riwayat perubahan status setiap rincian pada satu pengeluaran. */
    public function show(Pengeluaran $pengeluaran)
    {
        $pengeluaran->load(['bidang', 'rincian.material', 'rincian.dokumenIr', 'rincian.riwayat.petugas']);
        return view('pengeluaran.status', ['p' => $pengeluaran]);
    }
}
