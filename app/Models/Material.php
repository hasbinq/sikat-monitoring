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
    protected $fillable = ['stock_code', 'deskripsi', 'satuan'];

    public function rincian() { return $this->hasMany(RincianPengeluaran::class, 'stock_code'); }
}
