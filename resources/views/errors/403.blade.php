<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Akses ditolak</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body class="min-h-screen grid place-items-center bg-slate-100">
<div class="text-center rounded-2xl bg-white p-10 shadow">
  <div class="text-5xl font-bold text-[#006b85]">403</div>
  <p class="mt-3 text-slate-700">{{ $exception->getMessage() ?: 'Anda tidak memiliki akses ke halaman ini.' }}</p>
  <a href="{{ url('/') }}" class="inline-block mt-6 rounded-lg bg-[#006b85] text-white px-5 py-2 text-sm font-semibold">Kembali ke menu utama</a>
</div></body></html>
