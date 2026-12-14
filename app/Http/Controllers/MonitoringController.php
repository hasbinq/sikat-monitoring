<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\RincianPengeluaran;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    /** Daftar pengeluaran tanpa IR beserta umurnya. */
    public function index(Request $request)
    {
        $q = RincianPengeluaran::query()
            ->with(['pengeluaran.bidang', 'material'])
            ->join('pengeluaran', 'pengeluaran.pengeluaran_id', '=', 'rincian_pengeluaran.pengeluaran_id')
            ->select('rincian_pengeluaran.*')
            ->where('rincian_pengeluaran.status', RincianPengeluaran::IR_BELUM_TERBIT);

        if ($request->filled('bidang_id')) {
            $q->where('pengeluaran.bidang_id', $request->integer('bidang_id'));
        }
        if ($request->filled('stock_code')) {
            $q->where('rincian_pengeluaran.stock_code', 'like', trim($request->stock_code).'%');
        }

        $semua = (clone $q)->get();
        $lewat = $semua->filter->melewatiBatas();
        $perBidang = $semua->groupBy(fn ($r) => $r->pengeluaran->bidang->nama_bidang)->map->count()->sortDesc();

        if ($request->boolean('lewat')) {
            $q->whereDate('pengeluaran.tanggal_pengambilan', '<', now()->subDays(RincianPengeluaran::BATAS_HARI_IR)->toDateString());
        }

        return view('monitoring.index', [
            'rincian' => $q->orderBy('pengeluaran.tanggal_pengambilan')->paginate(15)->withQueryString(),
            'total' => $semua->count(),
            'jumlahLewat' => $lewat->count(),
            'bidangTerbanyak' => $perBidang->keys()->first(),
            'bidangTerbanyakJumlah' => $perBidang->first(),
            'bidangList' => Bidang::orderBy('nama_bidang')->get(),
        ]);
    }
}
