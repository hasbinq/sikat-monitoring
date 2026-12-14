<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\PickToLightLog;
use App\Models\RakMaket;
use App\Services\PickToLight;
use Illuminate\Http\Request;

class RakMaketController extends Controller
{
    public function index()
    {
        $rak = RakMaket::orderBy('nomor_rak')->get()->map(function ($r) {
            $r->jumlah_material = Material::where('warehouse', $r->warehouse)->where('bin_code', 'like', $r->kode_lokasi.'%')->count();
            return $r;
        });
        $log = PickToLightLog::with(['rak', 'petugas', 'rincian'])->orderByDesc('log_id')->limit(10)->get();
        return view('rak.index', compact('rak', 'log'));
    }

    public function update(Request $request, RakMaket $rak)
    {
        $data = $request->validate([
            'warehouse' => ['required', 'string', 'max:10'],
            'kode_lokasi' => ['required', 'regex:/^\d{2,6}$/'],
            'aktif' => ['boolean'],
        ], ['kode_lokasi.regex' => 'Kode lokasi berisi 2–6 digit awalan bin code, mis. 1603.'], ['kode_lokasi' => 'kode lokasi']);
        $data['warehouse'] = strtoupper(trim($data['warehouse']));
        $data['aktif'] = $request->boolean('aktif');
        $rak->update($data);
        return back()->with('sukses', "Pemetaan Rak Maket {$rak->nomor_rak} diperbarui.");
    }

    public function uji(Request $request, RakMaket $rak, PickToLight $ptl)
    {
        [$ok, $pesan] = $ptl->nyalakan($rak->nomor_rak);
        PickToLightLog::create([
            'rincian_id' => null, 'rak_id' => $rak->rak_id, 'user_id' => $request->user()->user_id,
            'perintah' => 'UJI', 'hasil' => $ok ? 'BERHASIL' : 'GAGAL', 'pesan' => $pesan, 'waktu' => now(),
        ]);
        return $ok ? back()->with('sukses', "Uji Rak Maket {$rak->nomor_rak}: lampu menyala.") : back()->withErrors(['rak' => $pesan]);
    }
}
