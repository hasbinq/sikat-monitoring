<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Monitoring Pengeluaran Material Emergency') · UP Paiton</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@stack('head')
</head>
<body class="bg-slate-100 text-slate-800">
@php
  $u = auth()->user();
  $kode = $u->role->kode;
  $menu = [
    'user' => ['MENU UTAMA' => [['formulir.create','Formulir Pengambilan','M12 4v16m8-8H4'], ['riwayat.index','Riwayat Pengambilan','M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0']]],
    'rendal' => ['MENU UTAMA' => [['tanpa-ir.index','Pengeluaran Tanpa IR','M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'], ['riwayat.index','Riwayat Pengeluaran','M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0']]],
    'ikg' => [
      'MENU UTAMA' => [['formulir.create','Formulir Pengambilan','M12 4v16m8-8H4'], ['dashboard','Dashboard','M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z'], ['tanpa-ir.index','Pengeluaran Tanpa IR','M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z']],
      'ADMINISTRASI' => [['ir.index','Administrasi IR','M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v14l-3-2-2 2-2-2-2 2-2-2-3 2V6a2 2 0 012-2z'], ['riwayat.index','Riwayat Pengeluaran','M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0']],
      'PENGATURAN' => [['rak.index','Rak Maket','M4 6h16M4 12h16M4 18h16M6 4v16M18 4v16'], ['akun.index','Manajemen Akun','M17 20h5v-2a4 4 0 00-5-4M9 20H2v-2a4 4 0 015-4m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z']],
    ],
  ][$kode];
@endphp
<div class="flex min-h-screen">
  <aside class="w-64 shrink-0 bg-white border-r border-slate-200 flex flex-col">
    <div class="h-16 flex items-center gap-3 px-5 border-b border-slate-200">
      <div class="h-9 w-9 rounded-lg bg-pln-700 text-white grid place-items-center font-bold">⚡</div>
      <div class="leading-tight">
        <div class="text-sm font-bold text-pln-900">PLN Nusantara Power</div>
        <div class="text-xs text-slate-500">UP Paiton</div>
      </div>
    </div>
    <nav class="flex-1 px-3 py-4 space-y-5 text-sm">
      @foreach ($menu as $grup => $items)
        <div>
          <div class="px-3 mb-2 text-[11px] font-semibold tracking-wider text-slate-400">{{ $grup }}</div>
          @foreach ($items as [$route, $label, $icon])
            @php $aktif = request()->routeIs(explode('.', $route)[0].'*'); @endphp
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 mb-1 {{ $aktif ? 'bg-pln-50 text-pln-800 font-semibold border-l-4 border-pln-600' : 'text-slate-600 hover:bg-slate-50' }}">
              <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
              {{ $label }}
            </a>
          @endforeach
        </div>
      @endforeach
    </nav>
    <div class="m-3 rounded-lg bg-slate-50 border border-slate-200 p-3 flex items-center gap-3">
      <div class="h-9 w-9 rounded-full bg-pln-600 text-white grid place-items-center text-sm font-bold">{{ strtoupper(mb_substr($u->nama, 0, 1)) }}</div>
      <div class="min-w-0 flex-1 leading-tight">
        <div class="text-sm font-semibold truncate">{{ $u->nama }}</div>
        <div class="text-xs text-slate-500 truncate">{{ $u->role->nama_role }}{{ $u->bidang ? ' · '.$u->bidang->nama_bidang : '' }}</div>
      </div>
      <form method="POST" action="{{ route('logout') }}">@csrf
        <button title="Log Out" class="text-slate-400 hover:text-red-600">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        </button>
      </form>
    </div>
  </aside>

  <div class="flex-1 min-w-0 flex flex-col">
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6">
      <div class="text-sm text-slate-500">Sistem Monitoring Pengeluaran Material Emergency <span class="mx-1">/</span> <span class="text-slate-800 font-medium">@yield('title')</span></div>
      <form action="{{ route('riwayat.index') }}" class="relative">
        <svg class="absolute left-3 top-2.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M21 21l-4.3-4.3M11 18a7 7 0 100-14 7 7 0 000 14z"/></svg>
        <input name="stock_code" placeholder="Cari stock code..." class="w-72 rounded-lg border border-slate-300 bg-slate-50 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-pln-500">
      </form>
    </header>
    <div class="h-1 bg-gradient-to-r from-pln-700 via-pln-500 to-kuning-400"></div>

    <main class="p-6 flex-1">
      <div class="flex items-start justify-between mb-5">
        <div>
          <h1 class="text-2xl font-bold text-pln-900">@yield('title')</h1>
          @hasSection('subtitle')<p class="text-sm text-slate-500 mt-1">@yield('subtitle')</p>@endif
        </div>
        <div>@yield('actions')</div>
      </div>

      @if (session('sukses'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
      @endif
      @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          <ul class="list-disc pl-5">@foreach (collect($errors->all())->unique() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>
@stack('scripts')
</body>
</html>
