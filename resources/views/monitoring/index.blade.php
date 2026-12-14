@extends('layouts.app')
@section('title', 'Pengeluaran Tanpa IR')
@section('subtitle', 'Pengeluaran yang belum memiliki IR. Batas penerbitan IR adalah 2 × 24 jam sejak pengambilan.')
@section('content')
<div class="grid md:grid-cols-3 gap-4 mb-5">
  @include('partials.kartu', ['label' => 'Belum memiliki IR', 'nilai' => $total, 'ket' => 'rincian material', 'warna' => 'bg-red-50 text-red-600'])
  @include('partials.kartu', ['label' => 'Melewati 2 hari', 'nilai' => $jumlahLewat, 'ket' => 'perlu segera diterbitkan IR', 'warna' => 'bg-amber-50 text-amber-600', 'ikon' => 'M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0'])
  @include('partials.kartu', ['label' => 'Bidang terbanyak', 'nilai' => $bidangTerbanyak ?? '-', 'ket' => $bidangTerbanyak ? $bidangTerbanyakJumlah.' rincian' : null, 'ikon' => 'M3 21h18M5 21V7l7-4 7 4v14'])
</div>
<form class="rounded-xl bg-white border border-slate-200 p-4 shadow-sm mb-5 flex flex-wrap gap-3 items-end">
  <div><label class="block text-xs font-semibold text-slate-500 mb-1">Stock Code</label><input name="stock_code" value="{{ request('stock_code') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
  <div><label class="block text-xs font-semibold text-slate-500 mb-1">Bidang</label>
    <select name="bidang_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua bidang</option>
      @foreach ($bidangList as $b)<option value="{{ $b->bidang_id }}" @selected(request('bidang_id') == $b->bidang_id)>{{ $b->nama_bidang }}</option>@endforeach
    </select></div>
  <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="lewat" value="1" @checked(request('lewat'))> Hanya yang melewati 2 hari</label>
  <div class="ml-auto flex gap-2"><a href="{{ route('tanpa-ir.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Reset</a><button class="rounded-lg bg-pln-700 text-white px-4 py-2 text-sm font-semibold">Terapkan</button></div>
</form>
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr>
      <th class="px-4 py-3 text-left">Tanggal</th><th class="px-4 py-3 text-left">Bidang</th><th class="px-4 py-3 text-left">Stock Code</th>
      <th class="px-4 py-3 text-left">Deskripsi</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3 text-right">Umur (hari)</th><th class="px-4 py-3 text-left">Penanda</th>
    </tr></thead>
    <tbody>
    @forelse ($rincian as $r)
      <tr class="border-t border-slate-100 {{ $r->melewatiBatas() ? 'bg-red-50/40' : '' }}">
        <td class="px-4 py-3 whitespace-nowrap"><a class="text-pln-700 hover:underline" href="{{ route('riwayat.show', $r->pengeluaran_id) }}">{{ $r->pengeluaran->tanggal_pengambilan->format('d/m/Y') }}</a></td>
        <td class="px-4 py-3">{{ $r->pengeluaran->bidang->nama_bidang }}</td>
        <td class="px-4 py-3 font-mono">{{ $r->stock_code }}</td>
        <td class="px-4 py-3 max-w-[13rem] truncate" title="{{ $r->material->deskripsi }}">{{ $r->material->deskripsi }}</td>
        <td class="px-4 py-3 text-right">{{ $r->jumlah }} {{ $r->material->satuan }}</td>
        <td class="px-4 py-3 text-right font-semibold">{{ $r->umurHari() }}</td>
        <td class="px-4 py-3">
          @if ($r->melewatiBatas())<span class="rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Melewati 2 hari</span>
          @else<span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Dalam batas</span>@endif
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada pengeluaran tanpa IR.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $rincian->links() }}</div>
@endsection
