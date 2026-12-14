<div class="rounded-xl bg-white border border-slate-200 p-5 flex items-center gap-4 shadow-sm">
  <div class="h-12 w-12 rounded-lg grid place-items-center {{ $warna ?? 'bg-pln-50 text-pln-700' }}">
    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon ?? 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4' }}"/></svg>
  </div>
  <div>
    <div class="text-xs font-medium text-slate-500">{{ $label }}</div>
    <div class="text-2xl font-bold text-slate-800">{{ $nilai }}</div>
    @isset($ket)<div class="text-xs text-slate-400">{{ $ket }}</div>@endisset
  </div>
</div>
