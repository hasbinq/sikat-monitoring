<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Material;
use App\Models\Pengeluaran;
use App\Models\RincianPengeluaran;
use App\Models\RiwayatStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengeluaranController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user();
        return view('pengeluaran.create', [
            'bidang' => $user->bidang,
            'pilihBidang' => $user->hasRole('ikg'),
            'bidangList' => Bidang::orderBy('nama_bidang')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'tanggal_pengambilan' => ['required', 'date', 'before_or_equal:today'],
            'nama_pengambil' => ['required', 'string', 'max:100'],
            'rincian' => ['required', 'array', 'min:1'],
            'rincian.*.stock_code' => ['required', 'string', Rule::exists('material', 'stock_code')],
            'rincian.*.jumlah' => ['required', 'integer', 'min:1'],
            'bidang_id' => [$user->hasRole('ikg') ? 'required' : 'nullable', 'exists:bidang,bidang_id'],
        ], [
            'rincian.required' => 'Tambahkan minimal satu rincian material.',
            'rincian.*.stock_code.required' => 'Stock code wajib diisi.',
            'rincian.*.stock_code.exists' => 'Stock code tidak terdaftar.',
            'rincian.*.jumlah.min' => 'Jumlah harus lebih dari 0.',
            'rincian.*.jumlah.required' => 'Jumlah wajib diisi.',
        ], [
            'tanggal_pengambilan' => 'tanggal pengambilan',
            'nama_pengambil' => 'nama pengambil',
            'bidang_id' => 'bidang',
        ]);

        // User mencatat untuk bidangnya sendiri; Inventori Kontrol & Gudang memilih bidang pengambil.
        $bidangId = $user->hasRole('ikg') ? (int) $data['bidang_id'] : $user->bidang_id;
        if (! $bidangId) {
            return back()->withInput()->withErrors(['nama_pengambil' => 'Akun Anda belum memiliki bidang. Hubungi Inventori Kontrol & Gudang.']);
        }

        $p = DB::transaction(function () use ($data, $user, $bidangId) {
            $p = Pengeluaran::create([
                'bidang_id' => $bidangId,
                'user_id' => $user->user_id,
                'tanggal_pengambilan' => $data['tanggal_pengambilan'],
                'nama_pengambil' => $data['nama_pengambil'],
            ]);
            foreach ($data['rincian'] as $r) {
                $rc = $p->rincian()->create([
                    'stock_code' => $r['stock_code'],
                    'jumlah' => $r['jumlah'],
                    'status' => RincianPengeluaran::IR_BELUM_TERBIT,
                ]);
                RiwayatStatus::create([
                    'rincian_id' => $rc->rincian_id, 'user_id' => $user->user_id,
                    'status_sebelum' => null, 'status_sesudah' => RincianPengeluaran::IR_BELUM_TERBIT, 'waktu' => now(),
                ]);
            }
            return $p;
        });

        return redirect()->route('lokasi.show', $p)->with('sukses', 'Pengambilan tersimpan dengan '.$p->rincian()->count().' rincian material. Status: IR belum terbit.');
    }

    /** Query rincian sesuai filter; User hanya melihat bidangnya sendiri. */
    private function query(Request $request)
    {
        $user = $request->user();
        $q = RincianPengeluaran::query()
            ->with(['pengeluaran.bidang', 'material', 'dokumenIr'])
            ->join('pengeluaran', 'pengeluaran.pengeluaran_id', '=', 'rincian_pengeluaran.pengeluaran_id')
            ->select('rincian_pengeluaran.*');

        if ($user->hasRole('user')) {
            $q->where('pengeluaran.bidang_id', $user->bidang_id);
        } elseif ($request->filled('bidang_id')) {
            $q->where('pengeluaran.bidang_id', $request->integer('bidang_id'));
        }
        if ($request->filled('stock_code')) {
            $q->where('rincian_pengeluaran.stock_code', 'like', trim($request->stock_code).'%');
        }
        if ($request->filled('nama_pengambil')) {
            $q->where('pengeluaran.nama_pengambil', 'like', '%'.trim($request->nama_pengambil).'%');
        }
        if ($request->filled('dari')) {
            $q->whereDate('pengeluaran.tanggal_pengambilan', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $q->whereDate('pengeluaran.tanggal_pengambilan', '<=', $request->sampai);
        }
        if ($request->filled('status')) {
            $q->where('rincian_pengeluaran.status', $request->status);
        }
        return $q->orderByDesc('pengeluaran.tanggal_pengambilan')->orderByDesc('rincian_pengeluaran.rincian_id');
    }

    public function index(Request $request)
    {
        $rincian = $this->query($request)->paginate(15)->withQueryString();
        return view('pengeluaran.index', [
            'rincian' => $rincian,
            'bidangList' => Bidang::orderBy('nama_bidang')->get(),
            'statusList' => RincianPengeluaran::LABEL,
        ]);
    }

    public function ekspor(Request $request)
    {
        $rows = $this->query($request)->get();
        $nama = 'riwayat-pengeluaran-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Bidang', 'Nama Pengambil', 'Stock Code', 'Deskripsi', 'Jumlah', 'Satuan', 'Nomor IR', 'Tanggal IR', 'Nomor Bon', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->pengeluaran->tanggal_pengambilan->format('Y-m-d'), $r->pengeluaran->bidang->nama_bidang,
                    $r->pengeluaran->nama_pengambil, $r->stock_code, $r->material->deskripsi, $r->jumlah, $r->material->satuan,
                    $r->dokumenIr?->nomor_ir, $r->dokumenIr?->tanggal_ir?->format('Y-m-d'), $r->nomor_bon,
                    RincianPengeluaran::label($r->status),
                ]);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv']);
    }

    public function show(Request $request, Pengeluaran $pengeluaran)
    {
        $user = $request->user();
        if ($user->hasRole('user') && (int) $pengeluaran->bidang_id !== (int) $user->bidang_id) {
            abort(403, 'Anda hanya dapat melihat pengeluaran bidang Anda.');
        }
        $pengeluaran->load(['bidang', 'pencatat', 'rincian.material', 'rincian.dokumenIr']);
        return view('pengeluaran.show', [
            'p' => $pengeluaran,
            'bisaLihatRiwayatStatus' => $user->hasRole('ikg'),
            'bisaLihatLokasi' => $user->hasRole('user', 'ikg'),
        ]);
    }
}
