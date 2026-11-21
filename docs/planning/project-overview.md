# Ikhtisar Proyek FinTrack

Dokumen ini memisahkan kondisi kode yang telah diperiksa dari keputusan produk yang telah disetujui. Persetujuan rancangan tidak berarti fitur sudah diimplementasikan.

## Identitas dan tahap

| Item | Keterangan |
| --- | --- |
| Nama | FinTrack |
| Jenis | Aplikasi pengelolaan keuangan pribadi berbasis Laravel |
| Tahap | Perencanaan produk dan desain database; implementasi MVP belum dimulai |
| Basis kode | Kerangka Laravel |

Detail kebutuhan yang disepakati tercatat di docs/planning/product-requirements.md. Dokumen itu menjadi sumber utama cakupan produk.

## Kondisi kode saat diperiksa

Repositori masih berupa struktur Laravel standar. Belum ada modul keuangan berupa model, controller, view, rute, atau migration transaksi dan kategori.

- routes/web.php hanya menampilkan halaman welcome pada GET /.
- app/Models/User.php adalah model pengguna kerangka; bukan bukti bahwa autentikasi produk sudah siap.
- Migration bawaan membuat users, password_reset_tokens, sessions, cache, serta tabel antrean.
- Belum ada kategori, transaksi, dashboard keuangan, autentikasi yang dapat dipakai, atau profil FinTrack.
- Laravel 13.17 dan PHP 8.3 tercatat pada berkas dependensi proyek.

## Keputusan produk yang disetujui

Keputusan K-01 sampai K-12 dan B-01 sampai B-11 telah disetujui dan dirangkum dalam product-requirements.md. Ringkasannya:

- Satu akun untuk satu orang; data keuangan privat per akun.
- MVP mencakup autentikasi, pemasukan/pengeluaran, kategori, dashboard bulan berjalan, dan profil.
- Kategori pemasukan dan pengeluaran dipisah; setiap akun mendapat delapan kategori bawaan. Kategori terpakai dinonaktifkan; yang belum dipakai boleh dihapus.
- Nominal IDR positif, maksimal dua angka desimal, dirancang sebagai DECIMAL(15,2).
- Batas tanggal dan bulan dashboard mengikuti Asia/Jakarta.
- Dashboard berupa ringkasan angka dan lima transaksi terbaru; laporan dan target tabungan menyusul setelah MVP.
- Email dapat diubah setelah konfirmasi; verifikasi saat registrasi dan penghapusan akun bukan bagian MVP.

## Keputusan database dan konfigurasi saat diperiksa

MySQL disetujui sebagai database utama FinTrack. Ini adalah target rancangan, bukan bukti koneksi MySQL telah aktif.

Pada pemeriksaan runtime terakhir, Laravel masih menggunakan SQLite. Nilai rahasia dari .env tidak diperiksa atau ditampilkan; file tidak diubah. Config/database.php menyediakan konfigurasi MySQL dengan charset utf8mb4, collation bawaan utf8mb4_unicode_ci, dan strict mode; koneksi/server MySQL belum diverifikasi. Rancangan database utama memakai InnoDB dan DECIMAL(15,2).

Konfigurasi waktu aplikasi saat diperiksa masih UTC. Target produk adalah Asia/Jakarta untuk validasi tanggal transaksi serta perhitungan bulan dashboard. Kode konfigurasi belum diubah.

## Batas dan status pekerjaan

Semua keputusan produk di atas masih menunggu implementasi. Tahap ini hanya memperbarui dokumentasi. Tidak ada model, migration, rute, kode aplikasi, konfigurasi, atau perubahan database yang dibuat. Lokasi penyimpanan cadangan produksi masih menjadi catatan pelaksanaan sebelum rilis.
