<?php

namespace Database\Seeders;

use App\Models\RakMaket;
use Illuminate\Database\Seeder;

/**
 * Pemetaan awal maket 5 rak (nomor 5–9 sesuai firmware ESP32).
 * Kode lokasi = awalan bin code (lorong + rak). Lima kombinasi gudang–lorong–rak dengan
 * jumlah stock code terbanyak pada laporan PLJ17S dipilih sebagai contoh; dapat diubah
 * Inventori Kontrol & Gudang melalui menu Rak Maket.
 */
class RakMaketSeeder extends Seeder
{
    public function run(): void
    {
        $awal = [5 => ['GP03', '0503'], 6 => ['GP02', '2302'], 7 => ['GP03', '0203'], 8 => ['GP02', '1703'], 9 => ['GP02', '1603']];
        foreach ($awal as $no => [$wh, $kode]) {
            RakMaket::updateOrCreate(['nomor_rak' => $no], ['warehouse' => $wh, 'kode_lokasi' => $kode, 'aktif' => true]);
        }
    }
}
