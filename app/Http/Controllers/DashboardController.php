<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\RincianPengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $bidangId = $request->integer('bidang_id') ?: null;
        $base = fn () => RincianPengeluaran::query()
            ->join('pengeluaran', 'pengeluaran.pengeluaran_id', '=', 'rincian_pengeluaran.pengeluaran_id')
            ->when($bidangId, fn ($q) => $q->where('pengeluaran.bidang_id', $bidangId));

        $perStatus = $base()->selectRaw('rincian_pengeluaran.status, count(*) as n')
            ->groupBy('rincian_pengeluaran.status')->pluck('n', 'status');
        $total = $perStatus->sum();
        $outstanding = $total - (int) ($perStatus[RincianPengeluaran::CLOSED] ?? 0);

        // Rekap per bulan pengambilan (closed vs outstanding)
        $driver = DB::connection()->getDriverName();
        $bulanExpr = $driver === 'sqlite' ? "strftime('%Y-%m', pengeluaran.tanggal_pengambilan)" : "DATE_FORMAT(pengeluaran.tanggal_pengambilan, '%Y-%m')";
        $perBulan = $base()->selectRaw("$bulanExpr as bulan,
                SUM(CASE WHEN rincian_pengeluaran.status = 'closed' THEN 1 ELSE 0 END) as closed,
                SUM(CASE WHEN rincian_pengeluaran.status <> 'closed' THEN 1 ELSE 0 END) as outstanding")
            ->groupBy('bulan')->orderBy('bulan')->get();

        $perBidang = $base()->join('bidang', 'bidang.bidang_id', '=', 'pengeluaran.bidang_id')
            ->where('rincian_pengeluaran.status', '<>', RincianPengeluaran::CLOSED)
            ->selectRaw('bidang.nama_bidang, count(*) as n')->groupBy('bidang.nama_bidang')->pluck('n', 'nama_bidang');

        $tanpaIr = $base()->where('rincian_pengeluaran.status', RincianPengeluaran::IR_BELUM_TERBIT)
            ->select('rincian_pengeluaran.*')->with('pengeluaran')->get();
        $lewatBatas = $tanpaIr->filter->melewatiBatas()->count();

        $terbaru = RincianPengeluaran::with(['pengeluaran.bidang', 'material'])
            ->join('pengeluaran', 'pengeluaran.pengeluaran_id', '=', 'rincian_pengeluaran.pengeluaran_id')
            ->when($bidangId, fn ($q) => $q->where('pengeluaran.bidang_id', $bidangId))
            ->where('rincian_pengeluaran.status', '<>', RincianPengeluaran::CLOSED)
            ->select('rincian_pengeluaran.*')
            ->orderBy('pengeluaran.tanggal_pengambilan')->limit(8)->get();

        return view('dashboard.index', [
            'total' => $total,
            'outstanding' => $outstanding,
            'perStatus' => $perStatus,
            'perBulan' => $perBulan,
            'perBidang' => $perBidang,
            'lewatBatas' => $lewatBatas,
            'terbaru' => $terbaru,
            'bidangList' => Bidang::orderBy('nama_bidang')->get(),
            'bidangId' => $bidangId,
        ]);
    }
}
