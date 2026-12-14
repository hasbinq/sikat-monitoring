<?php

namespace App\Http\Controllers;

use App\Models\DokumenIr;
use App\Models\RincianPengeluaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IRController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', RincianPengeluaran::IR_BELUM_TERBIT);
        if (! array_key_exists($tab, RincianPengeluaran::LABEL)) {
            $tab = RincianPengeluaran::IR_BELUM_TERBIT;
        }
        $rincian = RincianPengeluaran::query()
            ->with(['pengeluaran.bidang', 'material', 'dokumenIr'])
            ->join('pengeluaran', 'pengeluaran.pengeluaran_id', '=', 'rincian_pengeluaran.pengeluaran_id')
            ->select('rincian_pengeluaran.*')
            ->where('rincian_pengeluaran.status', $tab)
            ->when($request->filled('stock_code'), fn ($q) => $q->where('rincian_pengeluaran.stock_code', 'like', trim($request->stock_code).'%'))
            ->orderBy('pengeluaran.tanggal_pengambilan')
            ->paginate(20)->withQueryString();

        $jumlah = RincianPengeluaran::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('ir.index', compact('rincian', 'tab', 'jumlah'));
    }

    /** Input nomor IR, tanggal IR, dan nomor bon untuk satu atau beberapa rincian. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'rincian_id' => ['required', 'array', 'min:1'],
            'rincian_id.*' => ['integer', 'exists:rincian_pengeluaran,rincian_id'],
            'nomor_ir' => ['required', 'string', 'max:50'],
            'tanggal_ir' => ['required', 'date', 'before_or_equal:today'],
            'nomor_bon' => ['required', 'string', 'max:50'],
        ], [
            'rincian_id.required' => 'Pilih minimal satu rincian pengeluaran.',
        ], ['nomor_ir' => 'nomor IR', 'tanggal_ir' => 'tanggal IR', 'nomor_bon' => 'nomor bon']);

        $rincian = RincianPengeluaran::with('pengeluaran')->whereIn('rincian_id', $data['rincian_id'])->get();
        if ($rincian->contains(fn ($r) => $r->status !== RincianPengeluaran::IR_BELUM_TERBIT)) {
            return back()->withInput()->withErrors(['rincian_id' => 'Hanya rincian berstatus IR belum terbit yang dapat diberi data IR.']);
        }
        $terawal = $rincian->min(fn ($r) => $r->pengeluaran->tanggal_pengambilan);
        if ($terawal && $terawal->gt(\Illuminate\Support\Carbon::parse($data['tanggal_ir']))) {
            return back()->withInput()->withErrors(['tanggal_ir' => 'Tanggal IR tidak boleh sebelum tanggal pengambilan.']);
        }

        $userId = $request->user()->user_id;
        DB::transaction(function () use ($data, $rincian, $userId) {
            $ir = DokumenIr::firstOrCreate(
                ['nomor_ir' => trim($data['nomor_ir'])],
                ['tanggal_ir' => $data['tanggal_ir'], 'user_id' => $userId]
            );
            foreach ($rincian as $r) {
                $r->ir_id = $ir->ir_id;
                $r->nomor_bon = trim($data['nomor_bon']);
                $r->ubahStatus(RincianPengeluaran::ISSUE_BELUM_SELESAI, $userId);
            }
        });

        return redirect()->route('ir.index', ['tab' => RincianPengeluaran::ISSUE_BELUM_SELESAI])
            ->with('sukses', 'Data IR tersimpan untuk '.$rincian->count().' rincian. Status: IR terbit, Issue belum selesai.');
    }

    /** Konfirmasi Issue selesai pada ERP Ellipse. */
    public function updateIssue(Request $request)
    {
        $data = $request->validate([
            'rincian_id' => ['required', 'array', 'min:1'],
            'rincian_id.*' => ['integer', 'exists:rincian_pengeluaran,rincian_id'],
        ], ['rincian_id.required' => 'Pilih minimal satu rincian pengeluaran.']);

        $rincian = RincianPengeluaran::whereIn('rincian_id', $data['rincian_id'])->get();
        if ($rincian->contains(fn ($r) => $r->status !== RincianPengeluaran::ISSUE_BELUM_SELESAI)) {
            return back()->withErrors(['rincian_id' => 'Hanya rincian berstatus IR terbit, Issue belum selesai yang dapat ditutup.']);
        }
        $userId = $request->user()->user_id;
        DB::transaction(fn () => $rincian->each->ubahStatus(RincianPengeluaran::CLOSED, $userId));

        return redirect()->route('ir.index', ['tab' => RincianPengeluaran::CLOSED])
            ->with('sukses', $rincian->count().' rincian dinyatakan closed.');
    }
}
