<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenIr extends Model
{
    protected $table = 'dokumen_ir';
    protected $primaryKey = 'ir_id';
    protected $fillable = ['user_id', 'nomor_ir', 'tanggal_ir'];
    protected $casts = ['tanggal_ir' => 'date'];

    public function rincian() { return $this->hasMany(RincianPengeluaran::class, 'ir_id'); }
    public function petugas() { return $this->belongsTo(User::class, 'user_id'); }
}
