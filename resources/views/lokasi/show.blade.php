@extends('layouts.app')
@section('title', 'Lokasi Material')
@section('subtitle', 'Lokasi penyimpanan setiap rincian. Rak yang diwakili maket dapat ditandai dengan lampu dan buzzer.')
@section('actions')
<div class="flex gap-2">
  <form method="POST" action="{{ route('lokasi.padam') }}">@csrf
    <button class="rounded-lg border border-red-300 text-red-700 px-4 py-2 text-sm font-semibold hover:bg-red-50">Padamkan Lampu</button>
  </form>
  <a href="{{ route('riwayat.show', $p) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Detail Pengeluaran</a>
</div>
@endsection
@section('content')
@php $aktif = $terakhir && $terakhir->perintah === 'NYALA' && $terakhir->hasil === 'BERHASIL' ? $terakhir->rak?->nomor_rak : null; @endphp
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
    <div class="px-5 pt-5 pb-3 text-sm text-slate-500">{{ $p->tanggal_pengambilan->format('d/m/Y') }} · {{ $p->bidang->nama_bidang }} · {{ $p->nama_pengambil }}</div>
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-600"><tr>
        <th class="px-4 py-3 text-left">Stock Code</th><th class="px-4 py-3 text-left">Deskripsi</th><th class="px-4 py-3 text-right">Jumlah</th>
        <th class="px-4 py-3 text-left">Lokasi</th><th class="px-4 py-3 text-left">Rak Maket</th>
      </tr></thead>
      <tbody>
      @foreach ($baris as $b)
        <tr class="border-t border-slate-100">
          <td class="px-4 py-3 font-mono">{{ $b['r']->stock_code }}</td>
          <td class="px-4 py-3 max-w-[11rem] truncate" title="{{ $b['r']->material->deskripsi }}">{{ $b['r']->material->deskripsi }}</td>
          <td class="px-4 py-3 text-right">{{ $b['r']->jumlah }} {{ $b['r']->material->satuan }}</td>
          <td class="px-4 py-3"><span class="font-mono text-xs text-slate-500">{{ $b['r']->material->warehouse ?? '-' }} · {{ $b['r']->material->bin_code ?? '-' }}</span><div>{{ $b['lokasi']['teks'] }}</div></td>
          <td class="px-4 py-3">
            @if ($b['rak'])
              <form method="POST" action="{{ route('lokasi.nyala', $b['r']->rincian_id) }}">@csrf
                <button class="rounded-lg bg-kuning-400 hover:bg-kuning-500 text-slate-900 px-3 py-1.5 text-xs font-semibold">Nyalakan Rak {{ $b['rak']->nomor_rak }}</button>
              </form>
            @else
              <span class="text-xs text-slate-400">Di luar maket</span>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <h2 class="font-bold text-pln-900 mb-1">Maket Pick-to-Light</h2>
    <p class="text-xs text-slate-500 mb-4">Rak yang menyala ditandai kuning. Lampu padam otomatis setelah 30 menit.</p>
    <div class="grid grid-cols-5 gap-2">
      @foreach (\App\Models\RakMaket::orderBy('nomor_rak')->get() as $rk)
        <div class="rounded-lg border-2 h-28 flex flex-col items-center justify-end pb-2 {{ $aktif === $rk->nomor_rak ? 'border-kuning-500 bg-kuning-400/30' : 'border-slate-200 bg-slate-50' }}">
          <div class="h-3 w-3 rounded-full mb-auto mt-2 {{ $aktif === $rk->nomor_rak ? 'bg-kuning-500 animate-pulse' : 'bg-slate-300' }}"></div>
          <div class="text-sm font-bold">{{ $rk->nomor_rak }}</div>
          <div class="text-[10px] text-slate-500">{{ $rk->warehouse }} {{ $rk->kode_lokasi }}</div>
        </div>
      @endforeach
    </div>
    @if ($terakhir)
      <div class="mt-4 text-xs text-slate-500">Perintah terakhir: <b>{{ $terakhir->perintah }}</b>{{ $terakhir->rak ? ' Rak '.$terakhir->rak->nomor_rak : '' }} · {{ $terakhir->hasil }} · {{ $terakhir->waktu->format('d/m/Y H:i') }}</div>
    @endif
  </div>
</div>
@endsection
