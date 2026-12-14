@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan status administrasi pengeluaran material emergency.')
@php use App\Models\RincianPengeluaran as R; @endphp
@section('actions')
<form class="flex gap-2">
  <select name="bidang_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
    <option value="">Semua bidang</option>
    @foreach ($bidangList as $b)<option value="{{ $b->bidang_id }}" @selected($bidangId == $b->bidang_id)>{{ $b->nama_bidang }}</option>@endforeach
  </select>
  <a href="{{ route('riwayat.ekspor', ['bidang_id' => $bidangId]) }}" class="rounded-lg border border-pln-600 text-pln-700 px-4 py-2 text-sm font-semibold hover:bg-pln-50">Ekspor</a>
</form>
@endsection
@section('content')
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
  @include('partials.kartu', ['label' => 'Total rincian pengeluaran', 'nilai' => $total])
  @include('partials.kartu', ['label' => 'Outstanding', 'nilai' => $outstanding, 'ket' => 'Issue belum selesai', 'warna' => 'bg-amber-50 text-amber-600', 'ikon' => 'M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0'])
  @include('partials.kartu', ['label' => 'IR belum terbit', 'nilai' => $perStatus[R::IR_BELUM_TERBIT] ?? 0, 'ket' => $lewatBatas.' melewati 2 hari', 'warna' => 'bg-red-50 text-red-600', 'ikon' => 'M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'])
  @include('partials.kartu', ['label' => 'Closed', 'nilai' => $perStatus[R::CLOSED] ?? 0, 'warna' => 'bg-emerald-50 text-emerald-600', 'ikon' => 'M5 13l4 4L19 7'])
</div>

<div class="grid lg:grid-cols-3 gap-5 mb-5">
  <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <h2 class="font-bold text-pln-900 mb-3">Status per Bulan Pengambilan</h2>
    <div class="h-72"><canvas id="cBulan"></canvas></div>
  </div>
  <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <h2 class="font-bold text-pln-900 mb-3">Komposisi Status Administrasi</h2>
    <div class="h-72"><canvas id="cStatus"></canvas></div>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-5">
  <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
    <h2 class="font-bold text-pln-900 mb-3">Outstanding per Bidang</h2>
    @forelse ($perBidang as $nama => $n)
      <div class="mb-3">
        <div class="flex justify-between text-sm"><span>{{ $nama }}</span><b>{{ $n }}</b></div>
        <div class="h-2 rounded bg-slate-100 mt-1"><div class="h-2 rounded bg-pln-600" style="width: {{ $outstanding ? round($n / $outstanding * 100) : 0 }}%"></div></div>
      </div>
    @empty
      <p class="text-sm text-slate-400">Tidak ada outstanding.</p>
    @endforelse
  </div>
  <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 shadow-sm overflow-x-auto">
    <div class="px-5 pt-5 pb-3 flex justify-between"><h2 class="font-bold text-pln-900">Outstanding Terlama</h2><a href="{{ route('riwayat.index', ['status' => R::ISSUE_BELUM_SELESAI]) }}" class="text-sm text-pln-700 hover:underline">Lihat semua</a></div>
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-2 text-left">Tanggal</th><th class="px-4 py-2 text-left">Bidang</th><th class="px-4 py-2 text-left">Stock Code</th><th class="px-4 py-2 text-right">Jumlah</th><th class="px-4 py-2 text-left">Status</th><th class="px-4 py-2 text-right">Umur</th></tr></thead>
      <tbody>
      @forelse ($terbaru as $r)
        <tr class="border-t border-slate-100">
          <td class="px-4 py-2"><a class="text-pln-700 hover:underline" href="{{ route('riwayat.show', $r->pengeluaran_id) }}">{{ $r->pengeluaran->tanggal_pengambilan->format('d/m/Y') }}</a></td>
          <td class="px-4 py-2">{{ $r->pengeluaran->bidang->nama_bidang }}</td><td class="px-4 py-2 font-mono">{{ $r->stock_code }}</td>
          <td class="px-4 py-2 text-right">{{ $r->jumlah }}</td><td class="px-4 py-2">@include('partials.status', ['status' => $r->status])</td>
          <td class="px-4 py-2 text-right">{{ $r->umurHari() }} hari</td>
        </tr>
      @empty
        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada outstanding.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
const bln = @json($perBulan);
const namaBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
new Chart(document.getElementById('cBulan'), {
  type: 'bar',
  data: { labels: bln.map(b => { const [y, m] = b.bulan.split('-'); return namaBulan[+m - 1] + ' ' + y; }),
    datasets: [
      { label: 'Closed', data: bln.map(b => +b.closed), backgroundColor: '#006b85', borderRadius: 4 },
      { label: 'Outstanding', data: bln.map(b => +b.outstanding), backgroundColor: '#f9b800', borderRadius: 4 } ] },
  options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('cStatus'), {
  type: 'doughnut',
  data: { labels: @json(array_values(R::LABEL)),
    datasets: [{ data: [{{ $perStatus[R::IR_BELUM_TERBIT] ?? 0 }}, {{ $perStatus[R::ISSUE_BELUM_SELESAI] ?? 0 }}, {{ $perStatus[R::CLOSED] ?? 0 }}],
      backgroundColor: ['#dc2626', '#f9b800', '#006b85'] }] },
  options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
});
</script>
@endpush
