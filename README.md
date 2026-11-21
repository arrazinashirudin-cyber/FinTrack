# FinTrack

FinTrack adalah aplikasi Personal Finance Management (pengelolaan keuangan pribadi) yang dibangun dengan Laravel. Repositori ini masih pada tahap awal: kerangka Laravel sudah terpasang, sedangkan fitur keuangan belum diimplementasikan.

## Tujuan

Membantu seseorang mencatat dan memahami keuangan pribadinya. Cakupan fitur — misalnya transaksi, kategori, anggaran, atau laporan — belum diputuskan. Keputusan itu dicatat di `docs/planning/` sebelum ditulis menjadi kode.

## Status

| Area | Kondisi |
| --- | --- |
| Kerangka aplikasi Laravel | Ada. Halaman awal `/` menampilkan view selamat datang bawaan. |
| Endpoint kesehatan `/up` | Ada, didaftarkan di `bootstrap/app.php`. |
| Fitur pengelolaan keuangan | Belum ada. |
| Autentikasi yang dapat dipakai pengguna | Belum ada. Model dan tabel `users` bawaan ada, tetapi tidak ada rute masuk atau daftar. |
| Dokumentasi perencanaan | Ada di `docs/planning/`. |

## Teknologi yang terpasang

Nilai versi mengikuti batasan di `composer.json` dan `package.json`.

- PHP `^8.3`
- Laravel Framework `^13.17`
- Laravel Tinker `^3.0`
- PHPUnit `^12.5.12` untuk pengujian
- Vite `^8` dan Tailwind CSS `^4` untuk aset frontend
- SQLite sebagai koneksi basis data bawaan di `.env.example`

Perkakas pengembangan yang ikut terpasang antara lain Laravel Pint, Pail, Pao, Collision, Mockery, dan FakerPHP.

## Struktur singkat

```text
app/                  Kode aplikasi. Saat ini hanya controller, model User, dan provider bawaan.
bootstrap/            Bootstrap Laravel, termasuk rute kesehatan.
config/               Konfigurasi bawaan Laravel.
database/             Migrasi, factory, dan seeder bawaan, plus database.sqlite.
docs/                 Dokumentasi proyek.
resources/            View selamat datang serta CSS dan JS bawaan.
routes/web.php        Rute web. Saat ini hanya GET /.
tests/                Contoh pengujian fitur dan unit bawaan.
```

Folder dokumentasi:

- `docs/planning/` — ikhtisar, kebutuhan, dan alur pengguna.
- `docs/design/`, `docs/architecture/`, `docs/database/`, `docs/features/`, `docs/testing/`, `docs/development/` — disiapkan untuk dokumen berikutnya dan masih kosong.

## Menjalankan secara lokal

Perintah berikut memakai skrip yang sudah ada di proyek. Konfigurasi tidak diubah oleh dokumen ini.

```bash
composer install
npm install
npm run dev
php artisan serve
```

Skrip `composer run dev` menjalankan lingkungan pengembangan lewat `php artisan dev`. Pengujian contoh dijalankan dengan:

```bash
php artisan test
```

## Dokumen terkait

- [Ikhtisar proyek](docs/planning/project-overview.md)
- [Kebutuhan](docs/planning/requirements.md)
- [Alur pengguna](docs/planning/user-flow.md)
