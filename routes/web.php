<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IRController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\RakMaketController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\RiwayatStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [AuthController::class, 'beranda'])->name('beranda');

    // Semua aktor
    Route::get('/riwayat', [PengeluaranController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/ekspor', [PengeluaranController::class, 'ekspor'])->name('riwayat.ekspor');
    Route::get('/riwayat/{pengeluaran}', [PengeluaranController::class, 'show'])->name('riwayat.show');
    Route::get('/material/cari', [MaterialController::class, 'cari'])->name('material.cari');

    // User dan Inventori Kontrol & Gudang: formulir pengambilan
    Route::middleware('peran:user,ikg')->group(function () {
        Route::get('/formulir', [PengeluaranController::class, 'create'])->name('formulir.create');
        Route::post('/formulir', [PengeluaranController::class, 'store'])->name('formulir.store');
    });

    // User dan Inventori Kontrol & Gudang: panduan lokasi dan pick-to-light
    Route::middleware('peran:user,ikg')->group(function () {
        Route::get('/lokasi/{pengeluaran}', [LokasiController::class, 'show'])->name('lokasi.show');
        Route::post('/lokasi/nyala/{rincian}', [LokasiController::class, 'nyala'])->name('lokasi.nyala');
        Route::post('/lokasi/padam', [LokasiController::class, 'padam'])->name('lokasi.padam');
        Route::post('/lokasi/nyala-stock', [LokasiController::class, 'nyalaStock'])->name('lokasi.nyala-stock');
    });

    // Rendal dan Inventori Kontrol & Gudang
    Route::middleware('peran:rendal,ikg')->group(function () {
        Route::get('/tanpa-ir', [MonitoringController::class, 'index'])->name('tanpa-ir.index');
    });

    // Inventori Kontrol & Gudang
    Route::middleware('peran:ikg')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/administrasi-ir', [IRController::class, 'index'])->name('ir.index');
        Route::post('/administrasi-ir', [IRController::class, 'store'])->name('ir.store');
        Route::post('/administrasi-ir/issue', [IRController::class, 'updateIssue'])->name('ir.issue');

        Route::get('/riwayat/{pengeluaran}/status', [RiwayatStatusController::class, 'show'])->name('riwayat.status');

        Route::get('/rak-maket', [RakMaketController::class, 'index'])->name('rak.index');
        Route::put('/rak-maket/{rak}', [RakMaketController::class, 'update'])->name('rak.update');
        Route::post('/rak-maket/{rak}/uji', [RakMaketController::class, 'uji'])->name('rak.uji');

        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::get('/akun/tambah', [AkunController::class, 'create'])->name('akun.create');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::get('/akun/{akun}/edit', [AkunController::class, 'edit'])->name('akun.edit');
        Route::put('/akun/{akun}', [AkunController::class, 'update'])->name('akun.update');
        Route::post('/akun/{akun}/status', [AkunController::class, 'toggle'])->name('akun.toggle');
    });
});
