# Alur Pengguna FinTrack

Dokumen ini memisahkan alur yang dapat diikuti pada aplikasi sekarang dan alur produk yang belum dirancang. Diagram alur keuangan tidak dibuat, karena langkah, layar, dan keputusannya belum ditetapkan.

## Alur yang sudah ada

### Membuka halaman awal

1. Pengguna meminta `GET /`.
2. `routes/web.php` mengembalikan view `welcome`.
3. Pengguna melihat halaman selamat datang bawaan Laravel.
4. Jika berkas build Vite atau `hot` tidak ada, halaman memakai gaya yang disematkan di view. Jika ada, halaman memuat `resources/css/app.css` dan `resources/js/app.js`.

Tidak ada formulir, penyimpanan data keuangan, atau perpindahan ke halaman lain milik FinTrack pada alur ini.

### Tautan autentikasi pada halaman awal

View `welcome` menampilkan navigasi masuk, daftar, atau dasbor hanya bila rute bernama `login` terdaftar (`Route::has('login')`). Rute itu tidak didefinisikan di `routes/web.php`. Akibatnya, alur masuk, daftar, dan dasbor tidak tersedia. Tautan tersebut bukan fitur FinTrack yang sudah berjalan.

### Pemeriksaan kesehatan

Bootstrap aplikasi mendaftarkan `GET /up` sebagai endpoint kesehatan framework. Ini bukan alur pengguna produk.

### Perintah konsol bawaan

`routes/console.php` mendaftarkan perintah `inspire`, yang menampilkan kutipan. Perintah ini tidak terkait pengelolaan keuangan.

## Alur yang direncanakan

Belum ada alur produk yang disetujui. Pernyataan awal hanya menetapkan bahwa FinTrack akan menjadi aplikasi pengelolaan keuangan pribadi. Sebelum alur digambar, keputusan berikut perlu dijawab di `docs/planning/requirements.md`:

- apakah pengunjung langsung masuk ke pencatatan, atau harus membuat akun lebih dulu;
- apa tindakan pertama setelah masuk;
- bagaimana pemasukan dan pengeluaran dicatat, diubah, dan dihapus, jika tindakan itu memang termasuk cakupan;
- apa yang dilihat pengguna bila belum ada data.

Selama butir itu kosong, dokumen ini tidak menetapkan layar, nama rute, atau langkah alternatif.

## Yang sengaja tidak digambarkan

Alur berikut tidak didokumentasikan sebagai rancangan karena belum diputuskan dan tidak ada di kode:

- pendaftaran dan masuk;
- menambah atau mengubah transaksi;
- mengelola kategori, anggaran, atau rekening;
- melihat ringkasan atau laporan;
- keluar dari aplikasi.

Jika salah satu alur itu nanti disetujui, tambahkan sebagai bagian "Alur yang direncanakan" dengan status belum diimplementasikan. Pindahkan ke bagian "Alur yang sudah ada" hanya setelah rute, view, atau pengujian yang sesuai ada di repositori.
