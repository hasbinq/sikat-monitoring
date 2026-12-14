<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material', function (Blueprint $t) {
            $t->string('warehouse', 10)->nullable();
            $t->string('bin_code', 20)->nullable();
        });

        // Rak pada maket pick-to-light (5 rak, nomor mengikuti firmware ESP32: 5–9)
        Schema::create('rak_maket', function (Blueprint $t) {
            $t->id('rak_id');
            $t->unsignedTinyInteger('nomor_rak')->unique();
            $t->string('warehouse', 10);
            $t->string('kode_lokasi', 20);   // awalan bin code, mis. 1603 = lorong 16 rak 03
            $t->boolean('aktif')->default(true);
        });

        Schema::create('pick_to_light_log', function (Blueprint $t) {
            $t->id('log_id');
            $t->foreignId('rincian_id')->nullable()->constrained('rincian_pengeluaran', 'rincian_id')->nullOnDelete();
            $t->foreignId('rak_id')->nullable()->constrained('rak_maket', 'rak_id')->nullOnDelete();
            $t->foreignId('user_id')->constrained('pengguna', 'user_id');
            $t->string('perintah', 10);       // NYALA / PADAM / UJI
            $t->string('hasil', 10);          // BERHASIL / GAGAL
            $t->string('pesan', 255)->nullable();
            $t->dateTime('waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pick_to_light_log');
        Schema::dropIfExists('rak_maket');
        Schema::table('material', fn (Blueprint $t) => $t->dropColumn(['warehouse', 'bin_code']));
    }
};
