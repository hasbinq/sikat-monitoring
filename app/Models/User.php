<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';
    protected $primaryKey = 'user_id';
    protected $fillable = ['role_id', 'bidang_id', 'nama', 'username', 'password', 'status_aktif'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'status_aktif' => 'boolean'];
    }

    public function role() { return $this->belongsTo(Role::class, 'role_id'); }
    public function bidang() { return $this->belongsTo(Bidang::class, 'bidang_id'); }

    public function hasRole(string ...$kode): bool
    {
        return in_array($this->role?->kode, $kode, true);
    }
}
