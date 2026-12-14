<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;
use App\Models\PickToLightLog;
use App\Models\RakMaket;
use App\Models\RincianPengeluaran;
use App\Services\PickToLight;
use Illuminate\Http\Request;

class LokasiController extends Controller
{
    private function bolehAkses(Request $request, Pengeluaran $p): void
    {
        $u = $request->user();
        if ($u->hasRole('user') && (int) $p->bidang_id !== (int) $u->bidang_id) {
            abort(403, 'Anda hanya dapat melihat pengeluaran bidang Anda.');
        }
    }

    /** Panduan lokasi material setiap rincian beserta rak maket yang mewakilinya. */
    public function show(Request $request, Pengeluaran $pengeluaran)
    {
        $this->bolehAkses($request, $pengeluaran);
        $pengeluaran->load(['bidang', 'rincian.material']);
        $baris = $pengeluaran->rincian->map(fn ($r) => [
            'r' => $r,
            'lokasi' => $r->material->lokasi(),
            'rak' => RakMaket::untuk($r->material),
        ]);
        $terakhir = PickToLightLog::with('rak')->whereIn('rincian_id', $pengeluaran->rincian->pluck('rincian_id'))
            ->orderByDesc('log_id')->first();
        return view('lokasi.show', ['p' => $pengeluaran, 'baris' => $baris, 'terakhir' => $terakhir]);
    }

    public function nyala(Request $request, RincianPengeluaran $rincian, PickToLight $ptl)
    {
        $rincian->load(['pengeluaran', 'material']);
        $this->bolehAkses($request, $rincian->pengeluaran);
        $rak = RakMaket::untuk($rincian->material);
        if (! $rak) {
            return back()->withErrors(['rak' => 'Lokasi material ini tidak diwakili rak maket.']);
        }
        [$ok, $pesan] = $ptl->nyalakan($rak->nomor_rak);
        PickToLightLog::create([
            'rincian_id' => $rincian->rincian_id, 'rak_id' => $rak->rak_id, 'user_id' => $request->user()->user_id,
            'perintah' => 'NYALA', 'hasil' => $ok ? 'BERHASIL' : 'GAGAL', 'pesan' => $pesan, 'waktu' => now(),
        ]);
        return $ok
            ? back()->with('sukses', "Lampu dan buzzer Rak Maket {$rak->nomor_rak} menyala.")
            : back()->withErrors(['rak' => $pesan.' Lokasi tetap dapat dilihat pada tabel.']);
    }

    public function padam(Request $request, PickToLight $ptl)
    {
        [$ok, $pesan] = $ptl->padamkan();
        PickToLightLog::create([
            'rincian_id' => $request->integer('rincian_id') ?: null, 'rak_id' => null, 'user_id' => $request->user()->user_id,
            'perintah' => 'PADAM', 'hasil' => $ok ? 'BERHASIL' : 'GAGAL', 'pesan' => $pesan, 'waktu' => now(),
        ]);
        return $ok ? back()->with('sukses', 'Semua lampu rak maket dipadamkan.') : back()->withErrors(['rak' => $pesan]);
    }
}
