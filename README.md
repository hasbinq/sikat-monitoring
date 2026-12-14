# Sistem Monitoring Pengeluaran Material Emergency (Prototipe Capstone Tim SIKAT)

Aplikasi web Laravel 12 + MySQL untuk mencatat pengeluaran material emergency, memantau pengeluaran tanpa IR,
mencatat data IR dan status Issue, serta menampilkan dashboard outstanding. Rancangan mengikuti UML dan mockup pada Bab IV.

## Peran dan akun awal (kata sandi: `sikat2026`)

| Username | Peran | Menu |
|---|---|---|
| `ikg` | Inventori Kontrol & Gudang (admin) | Formulir Pengambilan, Dashboard, Pengeluaran Tanpa IR, Administrasi IR, Riwayat Pengeluaran, Rak Maket, Manajemen Akun |
| `rendal` | Rendal | Pengeluaran Tanpa IR, Riwayat Pengeluaran |
| `mesin1`, `mesin2`, `kontrol`, `listrik` | User (operator bidang) | Formulir Pengambilan, Riwayat Pengambilan (bidang sendiri) |

Ganti kata sandi akun awal sebelum dipakai di luar pengujian.

## Data awal

- `database/data/material.csv`: 25.642 stock code dari ekspor persediaan SPTN (stock code, deskripsi, satuan).
- `ContohMesin1Seeder`: **data contoh** 128 rincian Mesin 1 (Juli–September 2026) yang jumlahnya disusun mengikuti rekap logbook:
  110 closed dan 18 outstanding (Agustus 5, September 13). Nama pengambil, nomor IR, dan nomor bon adalah contoh.
  Ganti dengan isi logbook asli bila tersedia.

## Menjalankan di laptop

Butuh PHP 8.2+ (ekstensi pdo_mysql/pdo_sqlite, mbstring, xml) dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
# pakai MySQL: isi DB_CONNECTION=mysql, DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
# atau pakai SQLite: DB_CONNECTION=sqlite lalu buat file database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Buka http://127.0.0.1:8000 lalu masuk dengan salah satu akun di atas.

## Memperbarui dari versi sebelumnya

Basis data yang sudah ada tidak perlu dibuat ulang. Setelah `git pull`, jalankan:

```bash
php artisan migrate
```

Migrasi ini membuat tabel `rak_maket` dan `pick_to_light_log`, mengisi pemetaan awal 5 rak maket,
serta melengkapi gudang, *bin code*, dan stok tercatat material yang sudah ada. Galat `no such table: rak_maket`
berarti langkah ini belum dijalankan.

## Menjalankan pengujian

```bash
php artisan test --testdox
```

38 pengujian: `BlackBoxTest` (BB-01 s.d. BB-16), `HakAksesTest` (HA-01 s.d. HA-11), `PickToLightTest` (PL-01 s.d. PL-07, PL-09 s.d. PL-11), dan `DataMesin1Test` (rekap 128/110/18).

## Deploy ke Vercel

Vercel tidak menyediakan MySQL. Siapkan basis data MySQL terpisah (misalnya Aiven, TiDB Cloud, atau Railway), lalu:

1. Unggah folder proyek ini ke repositori GitHub (tanpa `vendor`, `.env`).
2. Di Vercel: **Add New Project** → pilih repositori → Framework Preset: **Other** → Deploy.
   `vercel.json` sudah mengatur runtime `vercel-php@0.7.3` (PHP 8.3) dan rute ke `api/index.php`.
3. Di **Settings → Environment Variables**, isi:
   - `APP_KEY` (salin dari `.env` lokal hasil `php artisan key:generate`)
   - `APP_URL` (alamat Vercel proyek)
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - Bila penyedia MySQL mewajibkan SSL, tambahkan `MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt`
4. Isi basis data sekali dari laptop: arahkan `.env` lokal ke MySQL tersebut lalu jalankan `php artisan migrate --seed`.
5. Redeploy.

Tampilan memakai berkas CSS dan JavaScript lokal (`public/css/app.css`, `public/js/chart.umd.min.js`), jadi tidak bergantung pada CDN.
Bila mengubah tampilan, kompilasi ulang CSS:

```bash
npx tailwindcss@3.4.17 -c tailwind.config.js -i resources/css/app.css -o public/css/app.css --minify
```

## Fitur pendukung: Pick-to-Light (maket 5 rak ESP32)

- Setelah formulir disimpan, halaman **Lokasi Material** menampilkan gudang dan *bin code* setiap rincian
  (6 digit = lorong, rak, tingkat). Rincian yang lokasinya diwakili maket punya tombol **Nyalakan Rak**.
- Di **Formulir Pengambilan**, begitu *stock code* diketik lengkap atau dipilih dari saran, deskripsi, satuan, lokasi,
  dan stok tercatat langsung muncul, lalu lampu dan alarm (*buzzer*) rak maket yang mewakili lokasinya menyala otomatis.
  Hanya satu rak menyala pada satu waktu; tombol **Padamkan Lampu** mematikannya.
- Stok tercatat berasal dari laporan PLJ17S per 30/07/2026 (`SIKAT_STOK_PER` di `.env`) dan hanya sebagai informasi.
- Formulir dapat diisi oleh **User** (bidangnya sendiri) maupun **Inventori Kontrol & Gudang** (memilih bidang pengambil).
- Menu **Rak Maket** (Inventori Kontrol & Gudang) mengatur pemetaan rak maket 5–9 ke awalan *bin code* dan menguji lampu.
- Gudang dan *bin code* berasal dari laporan PLJ17S (`database/data/material.csv`, 5.303 stock code memiliki lokasi).

Menjalankan perangkat di komputer gudang yang tersambung USB ke ESP32:

```bash
# unggah iot_firmware/esp32_pick_to_light.ino ke ESP32 (Arduino IDE)
pip install pyserial
python bridge/jembatan_esp32.py            # port dicari otomatis; atau --port COM7
```

Atur `PTL_BRIDGE_URL=http://127.0.0.1:8090` di `.env`. Jalankan Laravel di port lain (mis. `php artisan serve --port=8000`).
Bila aplikasi dijalankan di Vercel, jembatan di komputer gudang tidak dapat dijangkau langsung, sehingga tombol
Nyalakan Rak akan menampilkan pesan gagal; pencatatan tetap berjalan. Untuk demonstrasi maket, jalankan aplikasi
di komputer yang sama dengan jembatan.
