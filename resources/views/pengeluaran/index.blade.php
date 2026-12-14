@extends('layouts.app')
@php $isUser = auth()->user()->hasRole('user'); @endphp
@section('title', $isUser ? 'Riwayat Pengambilan' : 'Riwayat Pengeluaran')
@section('subtitle', $isUser ? 'Riwayat pengambilan bidang '.(auth()->user()->bidang?->nama_bidang ?? '-').'.' : 'Riwayat pengeluaran material emergency dari empat bidang.')
@section('actions')
  <a href="{{ route('riwayat.ekspor', request()->query()) }}" class="rounded-lg border border-pln-600 text-pln-700 px-4 py-2 text-sm font-semibold hover:bg-pln-50">Ekspor CSV</a>
@endsection
@section('content')
@include('partials.filter', ['route' => 'riwayat.index', 'tampilBidang' => ! $isUser, 'tampilStatus' => true])
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr>
      <th class="px-3 py-3 text-left">Tanggal</th>
      @unless($isUser)<th class="px-3 py-3 text-left">Bidang</th>@endunless
      <th class="px-3 py-3 text-left">Stock Code</th><th class="px-3 py-3 text-left">Deskripsi</th>
      <th class="px-3 py-3 text-right">Jumlah</th><th class="px-3 py-3 text-left">Nama Pengambil</th>
      <th class="px-3 py-3 text-left">Nomor IR</th><th class="px-3 py-3 text-left">Status</th><th class="px-3 py-3"></th>
    </tr></thead>
    <tbody>
    @forelse ($rincian as $r)
      <tr class="border-t border-slate-100 hover:bg-slate-50">
        <td class="px-3 py-3 whitespace-nowrap">{{ $r->pengeluaran->tanggal_pengambilan->format('d/m/Y') }}</td>
        @unless($isUser)<td class="px-3 py-3">{{ $r->pengeluaran->bidang->nama_bidang }}</td>@endunless
        <td class="px-3 py-3 font-mono">{{ $r->stock_code }}</td>
        <td class="px-3 py-3 max-w-[13rem] truncate" title="{{ $r->material->deskripsi }}">{{ $r->material->deskripsi }}</td>
        <td class="px-3 py-3 text-right">{{ $r->jumlah }} {{ $r->material->satuan }}</td>
        <td class="px-3 py-3">{{ $r->pengeluaran->nama_pengambil }}</td>
        <td class="px-3 py-3">{{ $r->dokumenIr?->nomor_ir ?? '-' }}</td>
        <td class="px-3 py-3">@include('partials.status', ['status' => $r->status])</td>
        <td class="px-3 py-3 text-right"><a href="{{ route('riwayat.show', $r->pengeluaran_id) }}" class="text-pln-700 font-semibold hover:underline">Detail</a></td>
      </tr>
    @empty
      <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400">Data tidak ditemukan.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $rincian->links() }}</div>
@endsection
