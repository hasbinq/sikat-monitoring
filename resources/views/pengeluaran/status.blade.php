@extends('layouts.app')
@section('title', 'Riwayat Perubahan Status')
@section('subtitle', 'Perubahan status setiap rincian beserta waktu dan petugasnya.')
@section('actions')<a href="{{ route('riwayat.show', $p) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Kembali ke Detail</a>@endsection
@section('content')
<div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm grid md:grid-cols-4 gap-5 text-sm mb-5">
  @foreach (['Tanggal Pengambilan' => $p->tanggal_pengambilan->format('d/m/Y'), 'Bidang' => $p->bidang->nama_bidang, 'Nama Pengambil' => $p->nama_pengambil, 'Jumlah Rincian' => $p->rincian->count().' material'] as $k => $v)
    <div><div class="text-xs text-slate-500">{{ $k }}</div><div class="font-semibold mt-1">{{ $v }}</div></div>
  @endforeach
</div>
<div class="space-y-6">
@foreach ($p->rincian as $r)
  <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
      <div class="text-sm font-semibold"><span class="font-mono">{{ $r->stock_code }}</span> · {{ \Illuminate\Support\Str::limit($r->material->deskripsi, 70) }}</div>
      @include('partials.status', ['status' => $r->status])
    </div>
    <ol class="relative border-l-2 border-pln-100 ml-2 space-y-4">
      @foreach ($r->riwayat as $h)
        <li class="ml-5">
          <span class="absolute -left-[7px] mt-1 h-3 w-3 rounded-full {{ $loop->last ? 'bg-pln-600' : 'bg-slate-300' }}"></span>
          <div class="flex flex-wrap items-center gap-2 text-sm">
            @if ($h->status_sebelum)
              @include('partials.status', ['status' => $h->status_sebelum])
            @else
              <span class="text-xs text-slate-500">Dibuat</span>
            @endif
            <span class="text-slate-400">→</span>
            @include('partials.status', ['status' => $h->status_sesudah])
          </div>
          <div class="text-xs text-slate-500 mt-1">{{ $h->waktu->format('d/m/Y H:i') }} · {{ $h->petugas->nama }}</div>
        </li>
      @endforeach
    </ol>
  </div>
@endforeach
</div>
@endsection
