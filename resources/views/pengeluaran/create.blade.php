@extends('layouts.app')
@section('title', 'Formulir Pengambilan')
@section('subtitle', 'Catat pengambilan material emergency. Status awal setiap rincian adalah IR belum terbit.')
@section('content')
<form method="POST" action="{{ route('formulir.store') }}" id="form">
  @csrf
  <div class="rounded-xl bg-white border border-slate-200 p-6 shadow-sm grid md:grid-cols-3 gap-5">
    <div>
      <label class="block text-sm font-semibold mb-1">Tanggal Pengambilan</label>
      <input type="date" name="tanggal_pengambilan" value="{{ old('tanggal_pengambilan', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </div>
    <div>
      <label class="block text-sm font-semibold mb-1">Bidang</label>
      @if ($pilihBidang)
        <select name="bidang_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
          <option value="">Pilih bidang pengambil</option>
          @foreach ($bidangList as $b)<option value="{{ $b->bidang_id }}" @selected(old('bidang_id') == $b->bidang_id)>{{ $b->nama_bidang }}</option>@endforeach
        </select>
      @else
        <input value="{{ $bidang?->nama_bidang ?? '-' }}" disabled class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-600">
      @endif
    </div>
    <div>
      <label class="block text-sm font-semibold mb-1">Nama Pengambil</label>
      <input name="nama_pengambil" value="{{ old('nama_pengambil') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Nama sesuai kartu gantung">
    </div>
  </div>

  <div class="flex items-center justify-between mt-6 mb-3">
    <h2 class="text-lg font-bold text-pln-900">Rincian Material</h2>
    <div class="flex items-center gap-2">
      <span id="statusPtl" class="text-xs text-slate-500"></span>
      <button type="button" onclick="padamkan()" class="rounded-lg border border-red-300 text-red-700 px-4 py-2 text-sm font-semibold hover:bg-red-50">Padamkan Lampu</button>
      <button type="button" onclick="tambahBaris()" class="rounded-lg border border-pln-600 text-pln-700 px-4 py-2 text-sm font-semibold hover:bg-pln-50">+ Tambah</button>
    </div>
  </div>
  <div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-visible">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-600"><tr>
        <th class="px-3 py-3 text-left w-10">No</th><th class="px-3 py-3 text-left w-48">Stock Code</th>
        <th class="px-3 py-3 text-left">Deskripsi Material</th><th class="px-3 py-3 text-left">Lokasi</th>
        <th class="px-3 py-3 text-right w-28">Stok Tercatat</th><th class="px-3 py-3 text-left w-28">Jumlah</th>
        <th class="px-3 py-3 text-left w-36">Pick-to-Light</th><th class="px-3 py-3 w-10"></th>
      </tr></thead>
      <tbody id="baris"></tbody>
    </table>
  </div>
  <p class="mt-2 text-xs text-slate-500">Stok tercatat berasal dari laporan persediaan per {{ config('sikat.stok_per') }} dan hanya sebagai informasi; saldo resmi tetap pada ERP Ellipse. Saat stock code dipilih, lampu dan alarm rak maket yang mewakili lokasinya menyala otomatis.</p>
  <div class="flex justify-end gap-3 mt-6">
    <a href="{{ route('riwayat.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</a>
    <button class="rounded-lg bg-pln-700 hover:bg-pln-800 text-white px-6 py-2 text-sm font-semibold">Simpan</button>
  </div>
</form>
@endsection
@push('scripts')
<script>
const lama = @json(array_values(old('rincian', [['stock_code' => '', 'jumlah' => '']])));
let idx = 0;
function tambahBaris(data = {stock_code:'', jumlah:''}) {
  const i = idx++;
  const tr = document.createElement('tr');
  tr.className = 'border-t border-slate-100';
  tr.innerHTML = `
    <td class="px-3 py-3 no"></td>
    <td class="px-3 py-3 relative">
      <input name="rincian[${i}][stock_code]" value="${data.stock_code ?? ''}" autocomplete="off" class="sc w-full rounded-lg border border-slate-300 px-3 py-1.5" placeholder="Ketik stock code / nama">
      <div class="saran absolute z-10 left-3 w-[28rem] mt-1 hidden max-h-64 overflow-auto rounded-lg border border-slate-200 bg-white shadow-lg text-xs"></div>
    </td>
    <td class="px-3 py-3 desk text-slate-600 whitespace-normal">-</td>
    <td class="px-3 py-3 lok text-slate-600 whitespace-normal">-</td>
    <td class="px-3 py-3 stok text-right text-slate-600">-</td>
    <td class="px-3 py-3"><div class="flex items-center gap-1"><input type="number" min="1" name="rincian[${i}][jumlah]" value="${data.jumlah ?? ''}" class="w-16 rounded-lg border border-slate-300 px-2 py-1.5"><span class="sat text-xs text-slate-500"></span></div></td>
    <td class="px-3 py-3 ptl text-xs text-slate-400">-</td>
    <td class="px-3 py-3 text-center"><button type="button" class="text-red-500 hover:text-red-700" title="Hapus">✕</button></td>`;
  document.getElementById('baris').appendChild(tr);
  tr.querySelector('button').onclick = () => { tr.remove(); nomori(); };
  const inp = tr.querySelector('.sc'), box = tr.querySelector('.saran');
  let t;
  inp.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => cari(inp.value, box, tr), 250); });
  inp.addEventListener('blur', () => setTimeout(() => box.classList.add('hidden'), 200));
  if (data.stock_code) cari(data.stock_code, box, tr, true);
  nomori();
}
async function cari(q, box, tr, langsung = false) {
  if (q.trim().length < 2) { box.classList.add('hidden'); return; }
  const res = await fetch(`{{ route('material.cari') }}?q=${encodeURIComponent(q.trim())}`);
  const data = await res.json();
  if (langsung) { const m = data.find(d => d.stock_code === q.trim()); if (m) isi(tr, m, false); return; }
  const exact = data.find(d => d.stock_code === q.trim());
  if (exact && tr.dataset.sc !== exact.stock_code) { tr.dataset.sc = exact.stock_code; isi(tr, exact); box.classList.add('hidden'); return; }
  box.innerHTML = data.length ? data.map(d => `<div class="px-3 py-2 hover:bg-pln-50 cursor-pointer" data-m='${JSON.stringify(d).replace(/'/g,"&#39;")}'><b>${d.stock_code}</b> · ${d.deskripsi}<span class="block text-slate-400">${d.lokasi}${d.rak ? ' · Rak maket ' + d.rak : ''}</span></div>`).join('') : '<div class="px-3 py-2 text-slate-400">Tidak ditemukan</div>';
  box.classList.remove('hidden');
  box.querySelectorAll('[data-m]').forEach(el => el.onmousedown = () => { const m = JSON.parse(el.dataset.m); tr.dataset.sc = m.stock_code; isi(tr, m); box.classList.add('hidden'); });
}
const fmt = n => (n === null || n === undefined) ? '-' : Number(n).toLocaleString('id-ID');
function isi(tr, m, nyalakan = true) {
  tr.querySelector('.sc').value = m.stock_code;
  tr.querySelector('.desk').textContent = m.deskripsi;
  tr.querySelector('.sat').textContent = m.satuan;
  tr.querySelector('.lok').innerHTML = `<span class="font-mono text-[11px] text-slate-400">${m.warehouse ?? '-'} · ${m.bin_code ?? '-'}</span><br>${m.lokasi}`;
  tr.querySelector('.stok').textContent = m.stok === null ? '-' : `${fmt(m.stok)} ${m.satuan}`;
  const ptl = tr.querySelector('.ptl');
  if (m.rak === null) { ptl.innerHTML = '<span class="text-slate-400">Di luar maket</span>'; return; }
  ptl.innerHTML = `<span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600">Rak ${m.rak}</span>`;
  if (nyalakan) nyala(m.stock_code, ptl);
}
async function nyala(stockCode, el) {
  el.innerHTML = '<span class="text-slate-500">Menyalakan…</span>';
  try {
    const res = await fetch(`{{ route('lokasi.nyala-stock') }}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ stock_code: stockCode }) });
    const j = await res.json();
    if (j.ok) document.querySelectorAll('.ptl .aktif').forEach(x => { x.classList.remove('aktif','bg-kuning-400','animate-pulse'); x.classList.add('bg-slate-100'); x.textContent = x.textContent.replace(' menyala', ''); });
    el.innerHTML = j.ok
      ? `<span class="aktif rounded-full bg-kuning-400 animate-pulse px-2 py-0.5 font-semibold text-slate-900">Rak ${j.rak} menyala</span>`
      : `<span class="rounded-full bg-red-100 px-2 py-0.5 font-semibold text-red-700" title="${j.pesan}">Rak ${j.rak ?? '-'}: gagal</span>`;
    document.getElementById('statusPtl').textContent = j.pesan;
  } catch (e) { el.innerHTML = '<span class="text-red-600">Gagal</span>'; }
}
async function padamkan() {
  const res = await fetch(`{{ route('lokasi.padam') }}`, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
  const j = await res.json(); document.getElementById('statusPtl').textContent = j.pesan;
  document.querySelectorAll('.ptl .aktif').forEach(x => { x.classList.remove('aktif','bg-kuning-400','animate-pulse'); x.classList.add('bg-slate-100'); x.textContent = x.textContent.replace(' menyala', ''); });
}
function nomori() { document.querySelectorAll('#baris .no').forEach((td, k) => td.textContent = k + 1); }
lama.forEach(r => tambahBaris(r));
</script>
@endpush
