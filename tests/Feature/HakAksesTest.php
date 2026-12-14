<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Pengeluaran;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Pengujian hak akses (Tabel IV.11). */
class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterSeeder::class);
        Material::insert([['stock_code' => '000010348', 'deskripsi' => 'NUT', 'satuan' => 'EA']]);
    }

    private function u(string $n): User { return User::where('username', $n)->first(); }

    #[Test] #[TestDox('HA-01 User membuka Formulir Pengambilan: dapat dibuka')]
    public function ha01(): void { $this->actingAs($this->u('mesin1'))->get('/formulir')->assertOk(); }

    #[Test] #[TestDox('HA-02 User melihat riwayat bidang lain: tidak ditampilkan')]
    public function ha02(): void
    {
        $this->actingAs($this->u('mesin2'))->post('/formulir', ['tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi Mesin 2', 'rincian' => [['stock_code' => '000010348', 'jumlah' => 1]]]);
        $p = Pengeluaran::first();
        $this->actingAs($this->u('mesin1'))->get('/riwayat')->assertOk()->assertDontSee('Teknisi Mesin 2');
        $this->actingAs($this->u('mesin1'))->get('/riwayat/'.$p->pengeluaran_id)->assertForbidden();
    }

    #[Test] #[TestDox('HA-03 User membuka Administrasi IR: akses ditolak')]
    public function ha03(): void { $this->actingAs($this->u('mesin1'))->get('/administrasi-ir')->assertForbidden(); }

    #[Test] #[TestDox('HA-04 Rendal membuka Pengeluaran Tanpa IR: dapat dibuka')]
    public function ha04(): void { $this->actingAs($this->u('rendal'))->get('/tanpa-ir')->assertOk(); }

    #[Test] #[TestDox('HA-05 Rendal menyimpan data IR dan status Issue: akses ditolak')]
    public function ha05(): void
    {
        $this->actingAs($this->u('rendal'))->post('/administrasi-ir', [])->assertForbidden();
        $this->actingAs($this->u('rendal'))->post('/administrasi-ir/issue', [])->assertForbidden();
    }

    #[Test] #[TestDox('HA-06 Rendal membuka Manajemen Akun: akses ditolak')]
    public function ha06(): void { $this->actingAs($this->u('rendal'))->get('/akun')->assertForbidden(); }

    #[Test] #[TestDox('HA-07 Inventori Kontrol & Gudang membuka Administrasi IR: dapat dibuka')]
    public function ha07(): void { $this->actingAs($this->u('ikg'))->get('/administrasi-ir')->assertOk(); }

    #[Test] #[TestDox('HA-08 Inventori Kontrol & Gudang membuka Manajemen Akun: dapat dibuka')]
    public function ha08(): void { $this->actingAs($this->u('ikg'))->get('/akun')->assertOk(); }

    #[Test] #[TestDox('HA-09 Tanpa login membuka dashboard: diarahkan ke login')]
    public function ha09(): void { $this->get('/dashboard')->assertRedirect('/login'); }

    #[Test] #[TestDox('HA-10 Rendal membuka Formulir Pengambilan: akses ditolak')]
    public function ha10(): void { $this->actingAs($this->u('rendal'))->get('/formulir')->assertForbidden(); }

    #[Test] #[TestDox('HA-11 Riwayat perubahan status: dapat dibuka Inventori Kontrol & Gudang, ditolak untuk Rendal')]
    public function ha11(): void
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', ['tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi A', 'rincian' => [['stock_code' => '000010348', 'jumlah' => 1]]]);
        $id = Pengeluaran::first()->pengeluaran_id;
        $this->actingAs($this->u('ikg'))->get("/riwayat/$id/status")->assertOk()->assertSee('IR belum terbit');
        $this->actingAs($this->u('rendal'))->get("/riwayat/$id/status")->assertForbidden();
    }
}
