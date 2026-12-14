<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · Monitoring Pengeluaran Material Emergency</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body class="min-h-screen bg-gradient-to-br from-[#0a3550] via-[#006b85] to-[#00a2b9] grid place-items-center p-6">
  <div class="w-full max-w-md rounded-2xl bg-white shadow-xl p-8">
    <div class="flex flex-col items-center text-center">
      <div class="h-14 w-14 rounded-xl bg-[#006b85] text-white grid place-items-center text-2xl">⚡</div>
      <div class="mt-3 text-xs font-semibold tracking-wider text-slate-500">PLN NUSANTARA POWER · UP PAITON</div>
      <h1 class="mt-1 text-xl font-bold text-[#0a3550]">Sistem Monitoring Pengeluaran<br>Material Emergency</h1>
      <div class="mt-3 h-1 w-16 rounded bg-[#f9b800]"></div>
    </div>
    @if ($errors->any())
      <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.proses') }}" class="mt-6 space-y-4">
      @csrf
      <div>
        <label class="block text-sm font-semibold text-slate-700 mb-1" for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#00a2b9]">
      </div>
      <div>
        <label class="block text-sm font-semibold text-slate-700 mb-1" for="password">Kata Sandi</label>
        <input id="password" type="password" name="password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#00a2b9]">
      </div>
      <button class="w-full rounded-lg bg-[#006b85] hover:bg-[#0b4f6c] text-white font-semibold py-2.5">Masuk</button>
    </form>
    <p class="mt-6 text-center text-xs text-slate-400">Prototipe Capstone Design · Tim SIKAT</p>
  </div>
</body>
</html>
