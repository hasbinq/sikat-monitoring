<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id('role_id');
            $t->string('kode', 30)->unique();          // user, rendal, ikg
            $t->string('nama_role', 60);
        });

        Schema::create('bidang', function (Blueprint $t) {
            $t->id('bidang_id');
            $t->string('nama_bidang', 60)->unique();
        });

        Schema::create('pengguna', function (Blueprint $t) {
            $t->id('user_id');
            $t->foreignId('role_id')->constrained('roles', 'role_id');
            $t->foreignId('bidang_id')->nullable()->constrained('bidang', 'bidang_id');
            $t->string('nama', 100);
            $t->string('username', 50)->unique();
            $t->string('password');
            $t->boolean('status_aktif')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('material', function (Blueprint $t) {
            $t->string('stock_code', 20)->primary();
            $t->string('deskripsi', 255);
            $t->string('satuan', 20);
        });

        Schema::create('pengeluaran', function (Blueprint $t) {
            $t->id('pengeluaran_id');
            $t->foreignId('bidang_id')->constrained('bidang', 'bidang_id');
            $t->foreignId('user_id')->constrained('pengguna', 'user_id');
            $t->date('tanggal_pengambilan');
            $t->string('nama_pengambil', 100);
            $t->timestamps();
            $t->index('tanggal_pengambilan');
        });

        Schema::create('dokumen_ir', function (Blueprint $t) {
            $t->id('ir_id');
            $t->foreignId('user_id')->constrained('pengguna', 'user_id');
            $t->string('nomor_ir', 50)->unique();
            $t->date('tanggal_ir');
            $t->timestamps();
        });

        Schema::create('rincian_pengeluaran', function (Blueprint $t) {
            $t->id('rincian_id');
            $t->foreignId('pengeluaran_id')->constrained('pengeluaran', 'pengeluaran_id')->cascadeOnDelete();
            $t->string('stock_code', 20);
            $t->foreign('stock_code')->references('stock_code')->on('material');
            $t->foreignId('ir_id')->nullable()->constrained('dokumen_ir', 'ir_id');
            $t->unsignedInteger('jumlah');
            $t->string('nomor_bon', 50)->nullable();
            $t->string('status', 30)->default('ir_belum_terbit');
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('riwayat_status', function (Blueprint $t) {
            $t->id('riwayat_id');
            $t->foreignId('rincian_id')->constrained('rincian_pengeluaran', 'rincian_id')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('pengguna', 'user_id');
            $t->string('status_sebelum', 30)->nullable();
            $t->string('status_sesudah', 30);
            $t->dateTime('waktu');
        });
    }

    public function down(): void
    {
        foreach (['riwayat_status', 'rincian_pengeluaran', 'dokumen_ir', 'pengeluaran', 'material', 'pengguna', 'bidang', 'roles'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
