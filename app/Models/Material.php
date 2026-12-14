<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'material';
    protected $primaryKey = 'stock_code';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['stock_code', 'deskripsi', 'satuan', 'warehouse', 'bin_code', 'stok_tercatat'];

    public function rincian() { return $this->hasMany(RincianPengeluaran::class, 'stock_code'); }

    /**
     * Uraian bin code 6 digit: 2 digit lorong, 2 digit rak, 2 digit tingkat (mis. 160407).
     * Format lain ditampilkan apa adanya.
     */
    public function lokasi(): array
    {
        $b = trim((string) $this->bin_code);
        if (preg_match('/^(\d{2})(\d{2})(\d{2})$/', $b, $m)) {
            return ['lorong' => $m[1], 'rak' => $m[2], 'tingkat' => $m[3], 'teks' => "Lorong {$m[1]} · Rak {$m[2]} · Tingkat {$m[3]}"];
        }
        return ['lorong' => null, 'rak' => null, 'tingkat' => null, 'teks' => $b !== '' ? $b : 'Lokasi belum tercatat'];
    }
}
