<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'user' => 'User',
            'rendal' => 'Rendal',
            'ikg' => 'Inventori Kontrol & Gudang',
        ];
        foreach ($roles as $kode => $nama) {
            Role::updateOrCreate(['kode' => $kode], ['nama_role' => $nama]);
        }
        foreach (['Mesin 1', 'Mesin 2', 'Kontrol', 'Listrik'] as $b) {
            Bidang::firstOrCreate(['nama_bidang' => $b]);
        }

        $r = Role::pluck('role_id', 'kode');
        $b = Bidang::pluck('bidang_id', 'nama_bidang');
        $pass = env('SEED_PASSWORD', 'sikat2026');

        $akun = [
            ['nama' => 'Admin Inventori Kontrol & Gudang', 'username' => 'ikg', 'role_id' => $r['ikg'], 'bidang_id' => null],
            ['nama' => 'Petugas Rendal', 'username' => 'rendal', 'role_id' => $r['rendal'], 'bidang_id' => null],
            ['nama' => 'Operator Mesin 1', 'username' => 'mesin1', 'role_id' => $r['user'], 'bidang_id' => $b['Mesin 1']],
            ['nama' => 'Operator Mesin 2', 'username' => 'mesin2', 'role_id' => $r['user'], 'bidang_id' => $b['Mesin 2']],
            ['nama' => 'Operator Kontrol', 'username' => 'kontrol', 'role_id' => $r['user'], 'bidang_id' => $b['Kontrol']],
            ['nama' => 'Operator Listrik', 'username' => 'listrik', 'role_id' => $r['user'], 'bidang_id' => $b['Listrik']],
        ];
        foreach ($akun as $a) {
            User::updateOrCreate(['username' => $a['username']], $a + ['password' => $pass, 'status_aktif' => true]);
        }
    }
}
