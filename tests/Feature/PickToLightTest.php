<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Pengeluaran;
use App\Models\PickToLightLog;
use App\Models\RakMaket;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Database\Seeders\RakMaketSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Pengujian fitur panduan lokasi dan pick-to-light (PL-01 s.d. PL-07, PL-09 s.d. PL-11). */
class PickToLightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MasterSeeder::class, RakMaketSeeder::class]);
        Material::insert([
            ['stock_code' => '000037622', 'deskripsi' => 'TRANSFORMER', 'satuan' => 'EA', 'warehouse' => 'GP02', 'bin_code' => '160307', 'stok_tercatat' => 4],
            ['stock_code' => '000408906', 'deskripsi' => 'TYRE, PNEUMATIC', 'satuan' => 'EA', 'warehouse' => 'GP01', 'bin_code' => 'LANTAI', 'stok_tercatat' => 2],
        ]);
        config(['services.pick_to_light.url' => 'http://jembatan.test']);
    }

    private function u(string $n): User { return User::where('username', $n)->first(); }

    private function buat(): Pengeluaran
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', [
            'tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi A',
            'rincian' => [['stock_code' => '000037622', 'jumlah' => 1], ['stock_code' => '000408906', 'jumlah' => 1]],
        ]);
        return Pengeluaran::latest('pengeluaran_id')->first();
    }

    #[Test] #[TestDox('PL-01 Bin code 160307 diuraikan menjadi lorong 16, rak 03, tingkat 07')]
    public function pl01(): void
    {
        $m = Material::find('000037622');
        $this->assertSame(['16', '03', '07'], [$m->lokasi()['lorong'], $m->lokasi()['rak'], $m->lokasi()['tingkat']]);
    }

    #[Test] #[TestDox('PL-02 Material GP02 lorong 16 rak 03 dipetakan ke Rak Maket 9; lokasi LANTAI di luar maket')]
    public function pl02(): void
    {
        $this->assertSame(9, RakMaket::untuk(Material::find('000037622'))?->nomor_rak);
        $this->assertNull(RakMaket::untuk(Material::find('000408906')));
    }

    #[Test] #[TestDox('PL-03 Setelah formulir disimpan, User diarahkan ke halaman Lokasi Material')]
    public function pl03(): void
    {
        $this->actingAs($this->u('mesin1'))->post('/formulir', [
            'tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi A',
            'rincian' => [['stock_code' => '000037622', 'jumlah' => 1]],
        ])->assertRedirect('/lokasi/'.Pengeluaran::first()->pengeluaran_id);
        $this->actingAs($this->u('mesin1'))->get('/lokasi/'.Pengeluaran::first()->pengeluaran_id)
            ->assertOk()->assertSee('Lorong 16 · Rak 03 · Tingkat 07')->assertSee('Nyalakan Rak 9');
    }

    #[Test] #[TestDox('PL-04 Nyalakan rak mengirim perintah rak 9 ke jembatan dan mencatat log BERHASIL')]
    public function pl04(): void
    {
        Http::fake(['jembatan.test/nyala' => Http::response(['ok' => true, 'pesan' => '[ESP32_ACK] ON:9'])]);
        $p = $this->buat();
        $r = $p->rincian->firstWhere('stock_code', '000037622');
        $this->actingAs($this->u('mesin1'))->post('/lokasi/nyala/'.$r->rincian_id)->assertSessionHasNoErrors();
        Http::assertSent(fn ($req) => $req->url() === 'http://jembatan.test/nyala' && $req['rak'] === 9);
        $this->assertSame('BERHASIL', PickToLightLog::first()->hasil);
    }

    #[Test] #[TestDox('PL-05 Jembatan tidak terjangkau: pesan galat tampil, log GAGAL, data pengeluaran tetap')]
    public function pl05(): void
    {
        Http::fake(['jembatan.test/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout')]);
        $p = $this->buat();
        $r = $p->rincian->firstWhere('stock_code', '000037622');
        $this->actingAs($this->u('mesin1'))->post('/lokasi/nyala/'.$r->rincian_id)->assertSessionHasErrors('rak');
        $this->assertSame('GAGAL', PickToLightLog::first()->hasil);
        $this->assertSame(2, $p->rincian()->count());
    }

    #[Test] #[TestDox('PL-06 Padamkan lampu mengirim perintah padam')]
    public function pl06(): void
    {
        Http::fake(['jembatan.test/padam' => Http::response(['ok' => true, 'pesan' => '[ESP32_ACK] ALL_OFF'])]);
        $this->actingAs($this->u('ikg'))->post('/lokasi/padam')->assertSessionHasNoErrors();
        Http::assertSent(fn ($req) => $req->url() === 'http://jembatan.test/padam');
    }

    #[Test] #[TestDox('PL-07 Hak akses: Rendal ditolak di Lokasi Material; Rak Maket hanya untuk Inventori Kontrol & Gudang')]
    public function pl07(): void
    {
        $p = $this->buat();
        $this->actingAs($this->u('rendal'))->get('/lokasi/'.$p->pengeluaran_id)->assertForbidden();
        $this->actingAs($this->u('mesin2'))->get('/lokasi/'.$p->pengeluaran_id)->assertForbidden();
        $this->actingAs($this->u('mesin1'))->get('/rak-maket')->assertForbidden();
        $this->actingAs($this->u('ikg'))->get('/rak-maket')->assertOk();
    }

    #[Test] #[TestDox('PL-09 Pencarian stock code mengembalikan deskripsi, lokasi, stok tercatat, dan rak maket')]
    public function pl09(): void
    {
        $this->actingAs($this->u('mesin1'))->getJson('/material/cari?q=000037622')->assertOk()
            ->assertJsonFragment(['stock_code' => '000037622', 'deskripsi' => 'TRANSFORMER', 'lokasi' => 'Lorong 16 · Rak 03 · Tingkat 07', 'stok' => 4, 'rak' => 9]);
    }

    #[Test] #[TestDox('PL-10 Memilih stock code pada formulir langsung menyalakan lampu dan alarm rak maket')]
    public function pl10(): void
    {
        Http::fake(['jembatan.test/nyala' => Http::response(['ok' => true, 'pesan' => 'ON:9'])]);
        $this->actingAs($this->u('mesin1'))->postJson('/lokasi/nyala-stock', ['stock_code' => '000037622'])
            ->assertOk()->assertJson(['ok' => true, 'rak' => 9]);
        Http::assertSent(fn ($req) => $req['rak'] === 9);
        $this->actingAs($this->u('mesin1'))->postJson('/lokasi/nyala-stock', ['stock_code' => '000408906'])
            ->assertOk()->assertJson(['ok' => false, 'di_maket' => false]);
        $this->assertSame(1, PickToLightLog::count());
    }

    #[Test] #[TestDox('PL-11 Inventori Kontrol & Gudang dapat mencatat pengambilan untuk bidang yang dipilih')]
    public function pl11(): void
    {
        $listrik = \App\Models\Bidang::where('nama_bidang', 'Listrik')->value('bidang_id');
        $this->actingAs($this->u('ikg'))->get('/formulir')->assertOk()->assertSee('Pilih bidang pengambil');
        $this->actingAs($this->u('ikg'))->post('/formulir', ['tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi B',
            'rincian' => [['stock_code' => '000037622', 'jumlah' => 1]]])->assertSessionHasErrors('bidang_id');
        $this->actingAs($this->u('ikg'))->post('/formulir', ['tanggal_pengambilan' => '2026-12-10', 'nama_pengambil' => 'Teknisi B', 'bidang_id' => $listrik,
            'rincian' => [['stock_code' => '000037622', 'jumlah' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame($listrik, (int) Pengeluaran::first()->bidang_id);
    }
}
