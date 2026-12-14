@extends('layouts.app')
@section('title', 'Manajemen Akun')
@section('subtitle', 'Kelola akun dan peran pengguna aplikasi.')
@section('actions')<a href="{{ route('akun.create') }}" class="rounded-lg bg-pln-700 hover:bg-pln-800 text-white px-4 py-2 text-sm font-semibold">+ Tambah Akun</a>@endsection
@section('content')
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
  @foreach ($roles as $r)
    @include('partials.kartu', ['label' => $r->nama_role, 'nilai' => $perRole[$r->role_id] ?? 0, 'ket' => 'akun aktif', 'ikon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'])
  @endforeach
  @include('partials.kartu', ['label' => 'Nonaktif', 'nilai' => $nonaktif, 'warna' => 'bg-slate-100 text-slate-500', 'ikon' => 'M18.4 18.4A9 9 0 005.6 5.6m12.8 12.8A9 9 0 015.6 5.6m12.8 12.8L5.6 5.6'])
</div>
<form class="rounded-xl bg-white border border-slate-200 p-4 shadow-sm mb-5 flex flex-wrap gap-3 items-end">
  <div><label class="block text-xs font-semibold text-slate-500 mb-1">Nama / username</label><input name="q" value="{{ request('q') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
  <div><label class="block text-xs font-semibold text-slate-500 mb-1">Peran</label>
    <select name="role_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Semua peran</option>
      @foreach ($roles as $r)<option value="{{ $r->role_id }}" @selected(request('role_id') == $r->role_id)>{{ $r->nama_role }}</option>@endforeach</select></div>
  <div class="ml-auto flex gap-2"><a href="{{ route('akun.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Reset</a><button class="rounded-lg bg-pln-700 text-white px-4 py-2 text-sm font-semibold">Cari</button></div>
</form>
<div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3 text-left">Nama</th><th class="px-4 py-3 text-left">Username</th><th class="px-4 py-3 text-left">Peran</th><th class="px-4 py-3 text-left">Bidang</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
    <tbody>
    @foreach ($akun as $a)
      <tr class="border-t border-slate-100">
        <td class="px-4 py-3 font-medium">{{ $a->nama }}</td><td class="px-4 py-3 font-mono">{{ $a->username }}</td>
        <td class="px-4 py-3">{{ $a->role->nama_role }}</td><td class="px-4 py-3">{{ $a->bidang?->nama_bidang ?? '-' }}</td>
        <td class="px-4 py-3">@if ($a->status_aktif)<span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Aktif</span>@else<span class="rounded-full bg-slate-200 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Nonaktif</span>@endif</td>
        <td class="px-4 py-3 text-right whitespace-nowrap">
          <a href="{{ route('akun.edit', $a) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-50">Edit</a>
          @if ($a->user_id !== auth()->id())
          <form method="POST" action="{{ route('akun.toggle', $a) }}" class="inline">@csrf
            <button class="rounded-lg px-3 py-1 text-xs font-semibold {{ $a->status_aktif ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">{{ $a->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
          </form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $akun->links() }}</div>
@endsection
