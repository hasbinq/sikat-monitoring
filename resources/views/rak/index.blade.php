@extends('layouts.app')
@section('title', 'Rak Maket')
@section('subtitle', 'Pemetaan 5 rak maket pick-to-light ke lokasi gudang. Kode lokasi adalah awalan bin code (lorong + rak).')
@section('content')
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto mb-6">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr>
      <th class="px-4 py-3 text-left">Rak Maket</th><th class="px-4 py-3 text-left">Gudang</th><th class="px-4 py-3 text-left">Kode Lokasi</th>
      <th class="px-4 py-3 text-left">Aktif</th><th class="px-4 py-3 text-right">Material Terpetakan</th><th class="px-4 py-3 text-right">Aksi</th>
    </tr></thead>
    <tbody>
    @foreach ($rak as $r)
      <tr class="border-t border-slate-100">
        <td class="px-4 py-3 font-bold">Rak {{ $r->nomor_rak }}</td>
        <td class="px-4 py-3"><input form="f{{ $r->rak_id }}" name="warehouse" value="{{ $r->warehouse }}" class="w-24 rounded-lg border border-slate-300 px-2 py-1"></td>
        <td class="px-4 py-3"><input form="f{{ $r->rak_id }}" name="kode_lokasi" value="{{ $r->kode_lokasi }}" class="w-28 rounded-lg border border-slate-300 px-2 py-1 font-mono"></td>
        <td class="px-4 py-3"><input form="f{{ $r->rak_id }}" type="hidden" name="aktif" value="0"><input form="f{{ $r->rak_id }}" type="checkbox" name="aktif" value="1" @checked($r->aktif) class="h-4 w-4 accent-[#006b85]"></td>
        <td class="px-4 py-3 text-right">{{ number_format($r->jumlah_material, 0, ',', '.') }}</td>
        <td class="px-4 py-3 text-right whitespace-nowrap">
          <form id="f{{ $r->rak_id }}" method="POST" action="{{ route('rak.update', $r) }}" class="inline">@csrf @method('PUT')
            <button class="rounded-lg bg-pln-700 text-white px-3 py-1 text-xs font-semibold">Simpan</button>
          </form>
          <form method="POST" action="{{ route('rak.uji', $r) }}" class="inline">@csrf
            <button class="rounded-lg bg-kuning-400 px-3 py-1 text-xs font-semibold">Uji Lampu</button>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
<h2 class="text-lg font-bold text-pln-900 mb-3">Log Perintah Terakhir</h2>
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3 text-left">Waktu</th><th class="px-4 py-3 text-left">Perintah</th><th class="px-4 py-3 text-left">Rak</th><th class="px-4 py-3 text-left">Stock Code</th><th class="px-4 py-3 text-left">Petugas</th><th class="px-4 py-3 text-left">Hasil</th></tr></thead>
    <tbody>
    @forelse ($log as $l)
      <tr class="border-t border-slate-100">
        <td class="px-4 py-3">{{ $l->waktu->format('d/m/Y H:i') }}</td><td class="px-4 py-3">{{ $l->perintah }}</td>
        <td class="px-4 py-3">{{ $l->rak ? 'Rak '.$l->rak->nomor_rak : '-' }}</td><td class="px-4 py-3 font-mono">{{ $l->rincian?->stock_code ?? '-' }}</td>
        <td class="px-4 py-3">{{ $l->petugas->nama }}</td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $l->hasil === 'BERHASIL' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}" title="{{ $l->pesan }}">{{ $l->hasil }}</span></td>
      </tr>
    @empty
      <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada perintah.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
