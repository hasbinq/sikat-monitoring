@php
  $kelas = [
    'ir_belum_terbit' => 'bg-red-100 text-red-700',
    'issue_belum_selesai' => 'bg-amber-100 text-amber-800',
    'closed' => 'bg-emerald-100 text-emerald-700',
  ][$status] ?? 'bg-slate-100 text-slate-600';
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $kelas }}">{{ \App\Models\RincianPengeluaran::label($status) }}</span>
