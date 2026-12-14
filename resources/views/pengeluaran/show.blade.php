@extends('layouts.app')
@section('title', 'Detail Pengeluaran')
@section('actions')
<div class="flex gap-2">
  @if ($bisaLihatLokasi)<a href="{{ route('lokasi.show', $p) }}" class="rounded-lg bg-kuning-400 hover:bg-kuning-500 text-slate-900 px-4 py-2 text-sm font-semibold">Lokasi Material</a>@endif
  @if ($bisaLihatRiwayatStatus)<a href="{{ route('riwayat.status', $p) }}" class="rounded-lg bg-pln-700 hover:bg-pln-800 text-white px-4 py-2 text-sm font-semibold">Riwayat Status</a>@endif
  <a href="{{ route('riwayat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Kembali</a>
</div>
@endsection
@section('content')
<div class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm grid md:grid-cols-4 gap-5 text-sm">
  @foreach (['Tanggal Pengambilan' => $p->tanggal_pengambilan->format('d/m/Y'), 'Bidang' => $p->bidang->nama_bidang, 'Nama Pengambil' => $p->nama_pengambil, 'Dicatat oleh' => $p->pencatat->nama] as $k => $v)
    <div><div class="text-xs text-slate-500">{{ $k }}</div><div class="font-semibold mt-1">{{ $v }}</div></div>
  @endforeach
</div>

<h2 class="text-lg font-bold text-pln-900 mt-6 mb-3">Rincian Material</h2>
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr>
      <th class="px-4 py-3 text-left">Stock Code</th><th class="px-4 py-3 text-left">Deskripsi</th><th class="px-4 py-3 text-right">Jumlah</th>
      <th class="px-4 py-3 text-left">Nomor IR</th><th class="px-4 py-3 text-left">Tanggal IR</th><th class="px-4 py-3 text-left">Nomor Bon</th><th class="px-4 py-3 text-left">Status</th>
    </tr></thead>
    <tbody>
    @foreach ($p->rincian as $r)
      <tr class="border-t border-slate-100">
        <td class="px-4 py-3 font-mono">{{ $r->stock_code }}</td><td class="px-4 py-3">{{ $r->material->deskripsi }}</td>
        <td class="px-4 py-3 text-right">{{ $r->jumlah }} {{ $r->material->satuan }}</td>
        <td class="px-4 py-3">{{ $r->dokumenIr?->nomor_ir ?? '-' }}</td><td class="px-4 py-3">{{ $r->dokumenIr?->tanggal_ir?->format('d/m/Y') ?? '-' }}</td>
        <td class="px-4 py-3">{{ $r->nomor_bon ?? '-' }}</td><td class="px-4 py-3">@include('partials.status', ['status' => $r->status])</td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
