<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RakMaket extends Model
{
    protected $table = 'rak_maket';
    protected $primaryKey = 'rak_id';
    public $timestamps = false;
    protected $fillable = ['nomor_rak', 'warehouse', 'kode_lokasi', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];

    public function cocok(?string $warehouse, ?string $binCode): bool
    {
        return $this->aktif && $warehouse && $binCode
            && strcasecmp(trim($warehouse), $this->warehouse) === 0
            && str_starts_with(trim($binCode), trim($this->kode_lokasi));
    }

    /** Rak maket yang mewakili lokasi material, atau null bila di luar maket. */
    public static function untuk(?Material $m): ?self
    {
        if (! $m || ! $m->bin_code) {
            return null;
        }
        return static::where('aktif', true)->orderByRaw('LENGTH(kode_lokasi) DESC')->get()
            ->first(fn ($r) => $r->cocok($m->warehouse, $m->bin_code));
    }
}
