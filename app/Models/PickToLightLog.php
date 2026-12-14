<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickToLightLog extends Model
{
    protected $table = 'pick_to_light_log';
    protected $primaryKey = 'log_id';
    public $timestamps = false;
    protected $fillable = ['rincian_id', 'rak_id', 'user_id', 'perintah', 'hasil', 'pesan', 'waktu'];
    protected $casts = ['waktu' => 'datetime'];

    public function rak() { return $this->belongsTo(RakMaket::class, 'rak_id'); }
    public function petugas() { return $this->belongsTo(User::class, 'user_id'); }
    public function rincian() { return $this->belongsTo(RincianPengeluaran::class, 'rincian_id'); }
}
