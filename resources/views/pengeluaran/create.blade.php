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
      <input value="{{ $bidang?->nama_bidang ?? '-' }}" disabled class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-600">
    </div>
    <div>
      <label class="block text-sm font-semibold mb-1">Nama Pengambil</label>
      <input name="nama_pengambil" value="{{ old('nama_pengambil') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Nama sesuai kartu gantung">
    </div>
  </div>

  <div class="flex items-center justify-between mt-6 mb-3">
    <h2 class="text-lg font-bold text-pln-900">Rincian Material</h2>
    <button type="button" onclick="tambahBaris()" class="rounded-lg border border-pln-600 text-pln-700 px-4 py-2 text-sm font-semibold hover:bg-pln-50">+ Tambah</button>
  </div>
  <div class="rounded-xl bg-white border border-slate-200 shadow-sm overflow-visible">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-600"><tr>
        <th class="px-4 py-3 text-left w-12">No</th><th class="px-4 py-3 text-left w-56">Stock Code</th>
        <th class="px-4 py-3 text-left">Deskripsi Material</th><th class="px-4 py-3 text-left w-24">Satuan</th>
        <th class="px-4 py-3 text-left w-32">Jumlah</th><th class="px-4 py-3 w-16"></th>
      </tr></thead>
      <tbody id="baris"></tbody>
    </table>
  </div>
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
    <td class="px-4 py-3 no"></td>
    <td class="px-4 py-3 relative">
      <input name="rincian[${i}][stock_code]" value="${data.stock_code ?? ''}" autocomplete="off" class="sc w-full rounded-lg border border-slate-300 px-3 py-1.5" placeholder="Ketik stock code / nama">
      <div class="saran absolute z-10 left-4 right-4 mt-1 hidden max-h-64 overflow-auto rounded-lg border border-slate-200 bg-white shadow-lg text-xs"></div>
    </td>
    <td class="px-4 py-3 desk text-slate-600">-</td>
    <td class="px-4 py-3 sat text-slate-600">-</td>
    <td class="px-4 py-3"><input type="number" min="1" name="rincian[${i}][jumlah]" value="${data.jumlah ?? ''}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></td>
    <td class="px-4 py-3 text-center"><button type="button" class="text-red-500 hover:text-red-700" title="Hapus">✕</button></td>`;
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
  if (langsung) { const m = data.find(d => d.stock_code === q.trim()); if (m) isi(tr, m); return; }
  box.innerHTML = data.length ? data.map(d => `<div class="px-3 py-2 hover:bg-pln-50 cursor-pointer" data-m='${JSON.stringify(d).replace(/'/g,"&#39;")}'><b>${d.stock_code}</b> · ${d.deskripsi}</div>`).join('') : '<div class="px-3 py-2 text-slate-400">Tidak ditemukan</div>';
  box.classList.remove('hidden');
  box.querySelectorAll('[data-m]').forEach(el => el.onmousedown = () => { isi(tr, JSON.parse(el.dataset.m)); box.classList.add('hidden'); });
}
function isi(tr, m) { tr.querySelector('.sc').value = m.stock_code; tr.querySelector('.desk').textContent = m.deskripsi; tr.querySelector('.sat').textContent = m.satuan; }
function nomori() { document.querySelectorAll('#baris .no').forEach((td, k) => td.textContent = k + 1); }
lama.forEach(r => tambahBaris(r));
</script>
@endpush
