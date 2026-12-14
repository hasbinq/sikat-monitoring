@extends('layouts.app')
@section('title', 'Administrasi IR')
@section('subtitle', 'Input data IR untuk rincian yang belum memiliki IR, lalu konfirmasi Issue setelah transaksi pada ERP Ellipse selesai.')
@php use App\Models\RincianPengeluaran as R; @endphp
@section('content')
<div class="flex gap-2 mb-5">
  @foreach (R::LABEL as $k => $v)
    <a href="{{ route('ir.index', ['tab' => $k]) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === $k ? 'bg-pln-700 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
      {{ $v }} <span class="ml-1 rounded-full px-2 py-0.5 text-xs {{ $tab === $k ? 'bg-white/20' : 'bg-slate-100' }}">{{ $jumlah[$k] ?? 0 }}</span>
    </a>
  @endforeach
</div>

<div class="grid gap-5 {{ $tab === R::IR_BELUM_TERBIT ? 'lg:grid-cols-3' : '' }}">
  <div class="{{ $tab === R::IR_BELUM_TERBIT ? 'lg:col-span-2' : '' }}">
    <form id="pilih" method="POST" action="{{ $tab === R::IR_BELUM_TERBIT ? route('ir.store') : route('ir.issue') }}">
      @csrf
      <div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-600"><tr>
            @if ($tab !== R::CLOSED)<th class="px-3 py-3 w-10"><input type="checkbox" onclick="document.querySelectorAll('.cb').forEach(c => { c.checked = this.checked }); hitung()"></th>@endif
            <th class="px-3 py-3 text-left">Tanggal</th><th class="px-3 py-3 text-left">Bidang</th><th class="px-3 py-3 text-left">Stock Code</th>
            <th class="px-3 py-3 text-right">Jumlah</th>
            @if ($tab !== R::IR_BELUM_TERBIT)<th class="px-3 py-3 text-left">Nomor IR</th><th class="px-3 py-3 text-left">Tanggal IR</th><th class="px-3 py-3 text-left">Nomor Bon</th>@endif
            <th class="px-3 py-3 text-left">Status</th>
          </tr></thead>
          <tbody>
          @forelse ($rincian as $r)
            <tr class="border-t border-slate-100 hover:bg-slate-50">
              @if ($tab !== R::CLOSED)<td class="px-3 py-3"><input type="checkbox" class="cb" name="rincian_id[]" value="{{ $r->rincian_id }}" onchange="hitung()" @checked(in_array($r->rincian_id, old('rincian_id', [])))></td>@endif
              <td class="px-3 py-3 whitespace-nowrap"><a class="text-pln-700 hover:underline" href="{{ route('riwayat.show', $r->pengeluaran_id) }}">{{ $r->pengeluaran->tanggal_pengambilan->format('d/m/Y') }}</a></td>
              <td class="px-3 py-3">{{ $r->pengeluaran->bidang->nama_bidang }}</td>
              <td class="px-3 py-3"><span class="font-mono">{{ $r->stock_code }}</span><div class="text-xs text-slate-500 max-w-[11rem] truncate">{{ $r->material->deskripsi }}</div></td>
              <td class="px-3 py-3 text-right">{{ $r->jumlah }} {{ $r->material->satuan }}</td>
              @if ($tab !== R::IR_BELUM_TERBIT)
                <td class="px-3 py-3">{{ $r->dokumenIr?->nomor_ir }}</td><td class="px-3 py-3">{{ $r->dokumenIr?->tanggal_ir?->format('d/m/Y') }}</td><td class="px-3 py-3">{{ $r->nomor_bon }}</td>
              @endif
              <td class="px-3 py-3">@include('partials.status', ['status' => $r->status])</td>
            </tr>
          @empty
            <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400">Tidak ada data.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
      <div class="mt-4">{{ $rincian->links() }}</div>

      @if ($tab === R::ISSUE_BELUM_SELESAI)
        <div class="mt-4 flex justify-end">
          <button type="button" onclick="konfirmasi()" class="rounded-lg bg-pln-700 hover:bg-pln-800 text-white px-5 py-2 text-sm font-semibold">Update Status Issue</button>
        </div>
        <div id="modal" class="fixed inset-0 bg-black/40 hidden items-center justify-center z-50">
          <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-xl">
            <div class="mx-auto h-12 w-12 rounded-full bg-amber-100 text-amber-600 grid place-items-center text-xl">!</div>
            <h3 class="mt-3 text-lg font-bold">Konfirmasi Issue selesai?</h3>
            <p class="mt-2 text-sm text-slate-600"><span id="nPilih">0</span> rincian akan diubah menjadi <b>closed</b>. Pastikan transaksi Issue pada ERP Ellipse sudah selesai.</p>
            <div class="mt-5 flex gap-3 justify-center">
              <button type="button" onclick="tutup()" class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</button>
              <button class="rounded-lg bg-pln-700 text-white px-5 py-2 text-sm font-semibold">Ya, Closed</button>
            </div>
          </div>
        </div>
      @endif
    </form>
  </div>

  @if ($tab === R::IR_BELUM_TERBIT)
  <div>
    <button type="button" id="btnInput" onclick="bukaPanel()" class="w-full rounded-lg bg-pln-700 hover:bg-pln-800 text-white py-2.5 text-sm font-semibold {{ $errors->any() ? 'hidden' : '' }}">Input IR untuk rincian terpilih</button>
    <div id="panelIr" class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm sticky top-4 {{ $errors->any() ? '' : 'hidden' }}">
      <h2 class="text-lg font-bold text-pln-900">Input Data IR</h2>
      <p class="text-xs text-slate-500 mb-4">Pilih rincian pada tabel, lalu isi data sesuai dokumen IR yang sudah dicetak.</p>
      <div class="space-y-3">
        <div><label class="block text-sm font-semibold mb-1">Nomor IR</label><input form="pilih" name="nomor_ir" value="{{ old('nomor_ir') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <div><label class="block text-sm font-semibold mb-1">Tanggal IR</label><input form="pilih" type="date" name="tanggal_ir" value="{{ old('tanggal_ir') }}" max="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <div><label class="block text-sm font-semibold mb-1">Nomor Bon</label><input form="pilih" name="nomor_bon" value="{{ old('nomor_bon') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
        <div class="text-sm text-slate-600">Rincian terpilih: <b id="nTerpilih">0</b></div>
        <button form="pilih" class="w-full rounded-lg bg-pln-700 hover:bg-pln-800 text-white py-2 text-sm font-semibold">Simpan IR</button>
      </div>
    </div>
  </div>
  @endif
</div>
@endsection
@push('scripts')
<script>
function bukaPanel() { document.getElementById('panelIr').classList.remove('hidden'); document.getElementById('btnInput').classList.add('hidden'); }
function hitung() { const n = document.querySelectorAll('.cb:checked').length; ['nTerpilih','nPilih'].forEach(id => { const el = document.getElementById(id); if (el) el.textContent = n; }); }
function konfirmasi() { hitung(); const m = document.getElementById('modal'); m.classList.remove('hidden'); m.classList.add('flex'); }
function tutup() { const m = document.getElementById('modal'); m.classList.add('hidden'); m.classList.remove('flex'); }
hitung();
</script>
@endpush
