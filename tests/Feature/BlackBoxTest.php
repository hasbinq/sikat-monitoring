<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Material;
use App\Models\Pengeluaran;
use App\Models\RincianPengeluaran as R;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Skenario black box testing BB-01 sampai BB-16 (Tabel IV.9). */
class BlackBoxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 09:00:00');
        $this->seed(MasterSeeder::class);
        Material::insert([
            ['stock_code' => '000010348', 'deskripsi' => 'NUT, SLIP JOINT TRACK SHOE', 'satuan' => 'EA'],
            ['stock_code' => '000009977', 'deskripsi' => 'MOLYBDO VANADATE (1 L / BOTOL)', 'satuan' => 'BOTL'],
        ]);
    }

    private function u(string $username): User { return User::where('username', $username)->first(); }

    private function buatPengeluaran(string $tanggal = '2026-12-10', int $n = 2): Pengeluaran
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', [
            'tanggal_pengambilan' => $tanggal, 'nama_pengambil' => 'Teknisi A',
            'rincian' => array_slice([['stock_code' => '000010348', 'jumlah' => 2], ['stock_code' => '000009977', 'jumlah' => 1]], 0, $n),
        ]);
        return Pengeluaran::latest('pengeluaran_id')->first();
    }

    #[Test] #[TestDox('BB-01 KF-01 Login dengan username dan kata sandi benar')]
    public function bb01(): void
    {
        $this->post('/login', ['username' => 'ikg', 'password' => 'sikat2026'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->u('ikg'));
    }

    #[Test] #[TestDox('BB-02 KF-01 Login dengan kata sandi salah')]
    public function bb02(): void
    {
        $this->from('/login')->post('/login', ['username' => 'ikg', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    #[Test] #[TestDox('BB-03 KF-02 Menyimpan formulir dengan dua rincian material')]
    public function bb03(): void
    {
        $p = $this->buatPengeluaran();
        $this->assertSame(2, $p->rincian()->count());
        $this->assertSame('Mesin 1', $p->bidang->nama_bidang);
    }

    #[Test] #[TestDox('BB-04 KF-02 Menyimpan formulir dengan stock code kosong')]
    public function bb04(): void
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', [
            'tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi A',
            'rincian' => [['stock_code' => '', 'jumlah' => 2]],
        ])->assertSessionHasErrors('rincian.0.stock_code');
        $this->assertSame(0, Pengeluaran::count());
    }

    #[Test] #[TestDox('BB-05 KF-02 Mengisi jumlah 0')]
    public function bb05(): void
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', [
            'tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi A',
            'rincian' => [['stock_code' => '000010348', 'jumlah' => 0]],
        ])->assertSessionHasErrors('rincian.0.jumlah');
        $this->assertSame(0, Pengeluaran::count());
    }

    #[Test] #[TestDox('BB-06 KF-03 Status pengeluaran baru adalah IR belum terbit')]
    public function bb06(): void
    {
        $p = $this->buatPengeluaran();
        $this->assertTrue($p->rincian->every(fn ($r) => $r->status === R::IR_BELUM_TERBIT));
    }

    #[Test] #[TestDox('BB-07 KF-04 Mencari riwayat berdasarkan stock code')]
    public function bb07(): void
    {
        $this->buatPengeluaran();
        $this->actingAs($this->u('ikg'))->get('/riwayat?stock_code=000009977')
            ->assertOk()->assertSee('000009977')->assertDontSee('000010348');
    }

    #[Test] #[TestDox('BB-08 KF-04 Mencari dengan kata kunci yang tidak ada')]
    public function bb08(): void
    {
        $this->buatPengeluaran();
        $this->actingAs($this->u('ikg'))->get('/riwayat?stock_code=999999')->assertOk()->assertSee('Data tidak ditemukan.');
    }

    #[Test] #[TestDox('BB-09 KF-05 Pengeluaran tanpa IR berumur 3 hari diberi penanda')]
    public function bb09(): void
    {
        $this->buatPengeluaran('2026-12-11', 1);
        $this->actingAs($this->u('rendal'))->get('/tanpa-ir')->assertOk()
            ->assertSeeInOrder(['000010348', '3', 'Melewati 2 hari']);
    }

    #[Test] #[TestDox('BB-10 KF-06 Input nomor IR, tanggal IR, dan nomor bon untuk dua rincian')]
    public function bb10(): void
    {
        $p = $this->buatPengeluaran();
        $ids = $p->rincian->pluck('rincian_id')->all();
        $this->actingAs($this->u('ikg'))->post('/administrasi-ir', [
            'rincian_id' => $ids, 'nomor_ir' => 'IR-001', 'tanggal_ir' => '2026-12-11', 'nomor_bon' => 'BON-01',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, R::whereIn('rincian_id', $ids)->where('status', R::ISSUE_BELUM_SELESAI)->whereNotNull('ir_id')->where('nomor_bon', 'BON-01')->count());
    }

    #[Test] #[TestDox('BB-11 KF-06 Menyimpan data IR dengan nomor IR kosong')]
    public function bb11(): void
    {
        $p = $this->buatPengeluaran();
        $this->actingAs($this->u('ikg'))->post('/administrasi-ir', [
            'rincian_id' => $p->rincian->pluck('rincian_id')->all(), 'nomor_ir' => '', 'tanggal_ir' => '2026-12-11', 'nomor_bon' => 'BON-01',
        ])->assertSessionHasErrors('nomor_ir');
        $this->assertSame(2, R::where('status', R::IR_BELUM_TERBIT)->count());
    }

    #[Test] #[TestDox('BB-12 KF-07 Konfirmasi Issue selesai')]
    public function bb12(): void
    {
        $p = $this->buatPengeluaran();
        $ids = $p->rincian->pluck('rincian_id')->all();
        $ikg = $this->u('ikg');
        $this->actingAs($ikg)->post('/administrasi-ir', ['rincian_id' => $ids, 'nomor_ir' => 'IR-001', 'tanggal_ir' => '2026-12-11', 'nomor_bon' => 'BON-01']);
        $this->actingAs($ikg)->post('/administrasi-ir/issue', ['rincian_id' => $ids])->assertSessionHasNoErrors();
        $this->assertSame(2, R::where('status', R::CLOSED)->count());
    }

    #[Test] #[TestDox('BB-13 KF-08 Dashboard menampilkan jumlah outstanding yang benar')]
    public function bb13(): void
    {
        $p = $this->buatPengeluaran();          // 2 rincian
        $this->buatPengeluaran('2026-12-12', 1); // 1 rincian
        $id = $p->rincian->first()->rincian_id;
        $ikg = $this->u('ikg');
        $this->actingAs($ikg)->post('/administrasi-ir', ['rincian_id' => [$id], 'nomor_ir' => 'IR-001', 'tanggal_ir' => '2026-12-11', 'nomor_bon' => 'B1']);
        $this->actingAs($ikg)->post('/administrasi-ir/issue', ['rincian_id' => [$id]]);
        $res = $this->actingAs($ikg)->get('/dashboard')->assertOk();
        $this->assertSame(3, $res->viewData('total'));
        $this->assertSame(2, $res->viewData('outstanding'));
    }

    #[Test] #[TestDox('BB-14 KF-09 Riwayat status mencatat petugas, waktu, status sebelum, dan sesudah')]
    public function bb14(): void
    {
        $p = $this->buatPengeluaran('2026-12-10', 1);
        $r = $p->rincian->first();
        $ikg = $this->u('ikg');
        $this->actingAs($ikg)->post('/administrasi-ir', ['rincian_id' => [$r->rincian_id], 'nomor_ir' => 'IR-001', 'tanggal_ir' => '2026-12-11', 'nomor_bon' => 'B1']);
        $this->actingAs($ikg)->post('/administrasi-ir/issue', ['rincian_id' => [$r->rincian_id]]);
        $h = $r->riwayat()->get();
        $this->assertSame([null, R::IR_BELUM_TERBIT, R::ISSUE_BELUM_SELESAI], $h->pluck('status_sebelum')->all());
        $this->assertSame([R::IR_BELUM_TERBIT, R::ISSUE_BELUM_SELESAI, R::CLOSED], $h->pluck('status_sesudah')->all());
        $this->assertSame($ikg->user_id, $h->last()->user_id);
        $this->assertNotNull($h->last()->waktu);
    }

    #[Test] #[TestDox('BB-15 KF-10 Membuat akun Rendal baru lalu login')]
    public function bb15(): void
    {
        $rendal = \App\Models\Role::where('kode', 'rendal')->value('role_id');
        $this->actingAs($this->u('ikg'))->post('/akun', [
            'nama' => 'Rendal Baru', 'username' => 'rendal2', 'role_id' => $rendal, 'password' => 'rahasia123', 'status_aktif' => 1,
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', ['username' => 'rendal2', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/tanpa-ir');
    }

    #[Test] #[TestDox('BB-16 KF-10 Akun nonaktif tidak dapat login')]
    public function bb16(): void
    {
        $akun = $this->u('rendal');
        $this->actingAs($this->u('ikg'))->post("/akun/{$akun->user_id}/status")->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', ['username' => 'rendal', 'password' => 'sikat2026'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
