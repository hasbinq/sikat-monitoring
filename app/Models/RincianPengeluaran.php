<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class RincianPengeluaran extends Model
{
    public const IR_BELUM_TERBIT = 'ir_belum_terbit';
    public const ISSUE_BELUM_SELESAI = 'issue_belum_selesai';
    public const CLOSED = 'closed';

    public const LABEL = [
        self::IR_BELUM_TERBIT => 'IR belum terbit',
        self::ISSUE_BELUM_SELESAI => 'IR terbit, Issue belum selesai',
        self::CLOSED => 'Closed',
    ];

    public const BATAS_HARI_IR = 2;

    protected $table = 'rincian_pengeluaran';
    protected $primaryKey = 'rincian_id';
    protected $fillable = ['pengeluaran_id', 'stock_code', 'ir_id', 'jumlah', 'nomor_bon', 'status'];

    public function pengeluaran() { return $this->belongsTo(Pengeluaran::class, 'pengeluaran_id'); }
    public function material() { return $this->belongsTo(Material::class, 'stock_code', 'stock_code'); }
    public function dokumenIr() { return $this->belongsTo(DokumenIr::class, 'ir_id'); }
    public function riwayat() { return $this->hasMany(RiwayatStatus::class, 'rincian_id')->orderBy('waktu'); }

    public static function label(?string $status): string
    {
        return $status ? (self::LABEL[$status] ?? $status) : '-';
    }

    /** Umur dalam hari sejak tanggal pengambilan (tanggal di logbook tanpa jam). */
    public function umurHari(?Carbon $hariIni = null): int
    {
        $hariIni ??= Carbon::today();
        return (int) $this->pengeluaran->tanggal_pengambilan->diffInDays($hariIni);
    }

    public function melewatiBatas(): bool
    {
        return $this->status === self::IR_BELUM_TERBIT && $this->umurHari() > self::BATAS_HARI_IR;
    }

    /** Ubah status dan catat riwayatnya dalam satu langkah. */
    public function ubahStatus(string $statusBaru, int $userId): void
    {
        $lama = $this->status;
        $this->status = $statusBaru;
        $this->save();
        RiwayatStatus::create([
            'rincian_id' => $this->rincian_id,
            'user_id' => $userId,
            'status_sebelum' => $lama,
            'status_sesudah' => $statusBaru,
            'waktu' => now(),
        ]);
    }
}
