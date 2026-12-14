@extends('layouts.app')
@section('title', 'Detail Pengeluaran')
@section('actions')<a href="{{ url()->previous() }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Kembali</a>@endsection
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

@if ($lihatRiwayatStatus)
<h2 class="text-lg font-bold text-pln-900 mt-6 mb-3">Riwayat Perubahan Status</h2>
<div class="space-y-6">
@foreach ($p->rincian as $r)
  <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <div class="text-sm font-semibold mb-4"><span class="font-mono">{{ $r->stock_code }}</span> · {{ \Illuminate\Support\Str::limit($r->material->deskripsi, 70) }}</div>
    <ol class="relative border-l-2 border-pln-100 ml-2 space-y-4">
      @foreach ($r->riwayat as $h)
        <li class="ml-5">
          <span class="absolute -left-[7px] mt-1 h-3 w-3 rounded-full {{ $loop->last ? 'bg-pln-600' : 'bg-slate-300' }}"></span>
          <div class="flex flex-wrap items-center gap-2 text-sm">
            @if ($h->status_sebelum) @include('partials.status', ['status' => $h->status_sebelum]) <span class="text-slate-400">→</span> @else <span class="text-xs text-slate-500">Dibuat</span> <span class="text-slate-400">→</span> @endif
            @include('partials.status', ['status' => $h->status_sesudah])
          </div>
          <div class="text-xs text-slate-500 mt-1">{{ $h->waktu->format('d/m/Y H:i') }} · {{ $h->petugas->nama }}</div>
        </li>
      @endforeach
    </ol>
  </div>
@endforeach
</div>
@endif
@endsection
