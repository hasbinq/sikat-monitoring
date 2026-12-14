{{-- $route, $tampilBidang, $tampilStatus --}}
<form class="rounded-xl bg-white border border-slate-200 p-4 shadow-sm mb-5 grid gap-3 md:grid-cols-6 items-end" action="{{ route($route) }}">
  <div class="md:col-span-1">
    <label class="block text-xs font-semibold text-slate-500 mb-1">Stock Code</label>
    <input name="stock_code" value="{{ request('stock_code') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
  </div>
  @if ($tampilNama ?? true)
  <div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Pengambil</label>
    <input name="nama_pengambil" value="{{ request('nama_pengambil') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
  </div>
  <div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Dari Tanggal</label>
    <input type="date" name="dari" value="{{ request('dari') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
  </div>
  <div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
    <input type="date" name="sampai" value="{{ request('sampai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
  </div>
  @endif
  @if ($tampilBidang ?? false)
  <div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Bidang</label>
    <select name="bidang_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      <option value="">Semua bidang</option>
      @foreach ($bidangList as $b)<option value="{{ $b->bidang_id }}" @selected(request('bidang_id') == $b->bidang_id)>{{ $b->nama_bidang }}</option>@endforeach
    </select>
  </div>
  @endif
  @if ($tampilStatus ?? false)
  <div>
    <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
    <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      <option value="">Semua status</option>
      @foreach ($statusList as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
  </div>
  @endif
  <div class="flex gap-2 md:col-start-6 md:justify-end">
    <a href="{{ route($route) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Reset</a>
    <button class="rounded-lg bg-pln-700 text-white px-4 py-2 text-sm font-semibold">Cari</button>
  </div>
</form>
