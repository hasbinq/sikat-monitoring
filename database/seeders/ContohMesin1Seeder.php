<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\DokumenIr;
use App\Models\Pengeluaran;
use App\Models\RincianPengeluaran as R;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DATA CONTOH untuk pengujian dashboard.
 * Jumlahnya disusun mengikuti rekap logbook Mesin 1 (status per 30 September 2026):
 *   Juli 28 closed; Agustus 54 closed + 5 outstanding; September 28 closed + 13 outstanding.
 *   Total 128 rincian, 110 closed, 18 outstanding.
 * Stock code diambil dari master material; nama pengambil, nomor IR, dan nomor bon adalah contoh.
 * Ganti dengan isi logbook asli bila tersedia.
 */
class ContohMesin1Seeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $bidang = Bidang::where('nama_bidang', 'Mesin 1')->value('bidang_id');
        $operator = User::where('username', 'mesin1')->value('user_id');
        $ikg = User::where('username', 'ikg')->value('user_id');
        $stock = DB::table('material')->inRandomOrder(2026)->limit(400)->pluck('stock_code')->all();
        if (count($stock) < 50) {
            $stock = DB::table('material')->limit(400)->pluck('stock_code')->all();
        }

        // [bulan, closed, issue_belum_selesai, ir_belum_terbit]
        $rencana = [[7, 28, 0, 0], [8, 54, 5, 0], [9, 28, 6, 7]];
        $noIr = 1; $noBon = 1; $pengambil = 1;

        foreach ($rencana as [$bln, $nClosed, $nIssue, $nTanpaIr]) {
            $status = array_merge(array_fill(0, $nClosed, R::CLOSED), array_fill(0, $nIssue, R::ISSUE_BELUM_SELESAI), array_fill(0, $nTanpaIr, R::IR_BELUM_TERBIT));
            $hari = Carbon::create(2026, $bln, 1)->daysInMonth;
            // kelompokkan 1–3 rincian per pengeluaran, status sama dalam satu kelompok
            $i = 0;
            while ($i < count($status)) {
                $st = $status[$i];
                $n = 1;
                while ($n < mt_rand(1, 3) && $i + $n < count($status) && $status[$i + $n] === $st) {
                    $n++;
                }
                $tglMaks = $st === R::CLOSED ? $hari - 3 : $hari;
                $tgl = Carbon::create(2026, $bln, mt_rand(1, max(1, $tglMaks)));
                $p = Pengeluaran::create([
                    'bidang_id' => $bidang, 'user_id' => $operator,
                    'tanggal_pengambilan' => $tgl->toDateString(),
                    'nama_pengambil' => sprintf('Teknisi Mesin 1 - %02d', ($pengambil++ % 12) + 1),
                    'created_at' => $tgl->copy()->setTime(8, 0), 'updated_at' => $tgl->copy()->setTime(8, 0),
                ]);
                $ir = null;
                if ($st !== R::IR_BELUM_TERBIT) {
                    $tglIr = $tgl->copy()->addDays(mt_rand(0, 4));
                    if ($tglIr->month !== $bln && $st === R::CLOSED) {
                        $tglIr = $tgl->copy();
                    }
                    $ir = DokumenIr::create(['user_id' => $ikg, 'nomor_ir' => sprintf('IR-CONTOH-%04d', $noIr++), 'tanggal_ir' => $tglIr->toDateString()]);
                }
                for ($k = 0; $k < $n; $k++) {
                    $rc = R::create([
                        'pengeluaran_id' => $p->pengeluaran_id,
                        'stock_code' => $stock[array_rand($stock)],
                        'jumlah' => mt_rand(1, 6),
                        'ir_id' => $ir?->ir_id,
                        'nomor_bon' => $ir ? sprintf('BON-CONTOH-%04d', $noBon++) : null,
                        'status' => $st,
                    ]);
                    $t = $tgl->copy()->setTime(8, 30);
                    $this->riwayat($rc->rincian_id, $operator, null, R::IR_BELUM_TERBIT, $t);
                    if ($ir) {
                        $this->riwayat($rc->rincian_id, $ikg, R::IR_BELUM_TERBIT, R::ISSUE_BELUM_SELESAI, $ir->tanggal_ir->copy()->setTime(10, 0));
                    }
                    if ($st === R::CLOSED) {
                        $this->riwayat($rc->rincian_id, $ikg, R::ISSUE_BELUM_SELESAI, R::CLOSED, $ir->tanggal_ir->copy()->addDays(mt_rand(0, 2))->setTime(14, 0));
                    }
                }
                $i += $n;
            }
        }
    }

    private function riwayat(int $rincian, int $user, ?string $dari, string $ke, Carbon $waktu): void
    {
        RiwayatStatus::create(['rincian_id' => $rincian, 'user_id' => $user, 'status_sebelum' => $dari, 'status_sesudah' => $ke, 'waktu' => $waktu]);
    }
}
