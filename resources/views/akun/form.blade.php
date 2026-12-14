@extends('layouts.app')
@php $baru = ! $akun->exists; @endphp
@section('title', $baru ? 'Tambah Akun' : 'Edit Akun')
@section('content')
<form method="POST" action="{{ $baru ? route('akun.store') : route('akun.update', $akun) }}" class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm max-w-4xl">
  @csrf @unless($baru) @method('PUT') @endunless
  <div class="grid md:grid-cols-2 gap-5">
    <div><label class="block text-sm font-semibold mb-1">Nama</label><input name="nama" value="{{ old('nama', $akun->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
    <div><label class="block text-sm font-semibold mb-1">Username</label><input name="username" value="{{ old('username', $akun->username) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
    <div><label class="block text-sm font-semibold mb-1">Peran</label>
      <select name="role_id" id="role" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Pilih peran</option>
        @foreach ($roles as $r)<option value="{{ $r->role_id }}" data-kode="{{ $r->kode }}" @selected(old('role_id', $akun->role_id) == $r->role_id)>{{ $r->nama_role }}</option>@endforeach
      </select></div>
    <div><label class="block text-sm font-semibold mb-1">Bidang <span class="text-xs font-normal text-slate-400">(wajib untuk peran User)</span></label>
      <select name="bidang_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        <option value="">-</option>
        @foreach ($bidang as $b)<option value="{{ $b->bidang_id }}" @selected(old('bidang_id', $akun->bidang_id) == $b->bidang_id)>{{ $b->nama_bidang }}</option>@endforeach
      </select></div>
    <div><label class="block text-sm font-semibold mb-1">Kata Sandi @unless($baru)<span class="text-xs font-normal text-slate-400">(kosongkan bila tidak diubah)</span>@endunless</label>
      <input type="password" name="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
    <div><label class="block text-sm font-semibold mb-2">Status Akun</label>
      <input type="hidden" name="status_aktif" value="0">
      <label class="inline-flex items-center gap-2"><input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $akun->status_aktif)) class="h-5 w-5 accent-[#006b85]"> Aktif</label></div>
  </div>
  <div class="flex justify-end gap-3 mt-6">
    <a href="{{ route('akun.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</a>
    <button class="rounded-lg bg-pln-700 hover:bg-pln-800 text-white px-6 py-2 text-sm font-semibold">Simpan</button>
  </div>
</form>
@endsection
