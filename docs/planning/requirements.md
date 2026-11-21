# Kebutuhan FinTrack

Dokumen ini membedakan kemampuan kerangka Laravel yang sudah ada dari kebutuhan produk yang telah disetujui tetapi belum diimplementasikan. Detail spesifikasi yang berlaku ada di docs/planning/product-requirements.md.

## Sumber keputusan

product-requirements.md adalah sumber utama kebutuhan produk. Keputusan K-01 sampai K-12 dan B-01 sampai B-11 sudah disetujui di dokumen tersebut. Pertanyaan lama B-001 sampai B-010 bukan lagi daftar keputusan terbuka. Persetujuan kebutuhan tidak berarti fitur sudah tersedia di kode.

## Kemampuan yang sudah ada di kode

| ID | Kemampuan | Bukti | Status |
| --- | --- | --- | --- |
| K-001 | Halaman awal dapat dibuka. | routes/web.php memetakan GET / ke welcome. | Kerangka Laravel |
| K-002 | Endpoint kesehatan tersedia. | bootstrap/app.php mendaftarkan /up. | Kerangka Laravel |
| K-003 | Skema pengguna dan pendukung autentikasi tersedia. | Migration bawaan membuat users, password_reset_tokens, dan sessions; model User ada. | Kerangka Laravel, belum menjadi alur autentikasi produk |
| K-004 | Pengujian awal halaman tersedia. | tests/Feature/ExampleTest.php memeriksa status GET /. | Kerangka Laravel |
| K-005 | Konfigurasi lokal awal menggunakan SQLite. | .env.example menunjukkan SQLite dan file database/database.sqlite ada; runtime Laravel terakhir diperiksa juga mengembalikan SQLite. | Aktif di kerangka, bukan target utama yang disetujui |

Keputusan database utama FinTrack adalah MySQL. Konfigurasi runtime belum dipindah dan MySQL belum dikonfirmasi aktif atau terhubung. Nilai rahasia dari .env tidak diperiksa atau ditampilkan; file tidak diubah.

## Keputusan produk yang disetujui tetapi belum dibangun

| Area | Keputusan yang disetujui | Status implementasi |
| --- | --- | --- |
| Pengguna dan akses | Satu akun untuk satu orang; data hanya dapat diakses pemiliknya; tidak ada peran admin atau berbagi data. | Belum ada |
| Autentikasi | Email dan kata sandi, termasuk lupa kata sandi; verifikasi email saat mendaftar menyusul. | Belum ada |
| Mata uang dan waktu | MVP memakai IDR; aturan tanggal dan periode dashboard mengikuti Asia/Jakarta. | Belum ada |
| Transaksi | Pemasukan/pengeluaran; nominal lebih besar dari nol, maksimal dua desimal, penyimpanan DECIMAL(15,2); tanggal tidak melewati hari ini Asia/Jakarta. | Belum ada |
| Kategori | Income dan expense terpisah; delapan kategori bawaan per akun; kategori aktif dapat dipilih; kategori terpakai dinonaktifkan, kategori tak terpakai boleh dihapus. | Belum ada |
| Dashboard | Total pemasukan, pengeluaran, selisih bulan berjalan, dan lima transaksi terbaru milik pengguna. | Belum ada |
| Profil | Ubah nama/kata sandi dan permintaan ubah email yang berlaku setelah konfirmasi. | Belum ada |
| Setelah MVP | Laporan dan target tabungan; target diisi manual. | Di luar MVP |

Ringkasan ini tidak mengubah detail atau kriteria yang sudah disepakati di product-requirements.md. Fitur laporan dan target tabungan tidak termasuk rancangan database MVP saat ini.

## Rancangan database

MySQL adalah database utama yang disetujui. Rancangan menggunakan InnoDB, BIGINT UNSIGNED yang konsisten untuk primary/foreign key, foreign key komposit transaksi-kategori-pengguna, indeks untuk pemilik/tanggal, dan DECIMAL(15,2). Ini keputusan desain; migration dan koneksi MySQL belum dibuat atau diaktifkan.

Zona waktu konfigurasi aplikasi saat diperiksa masih UTC. Kebutuhan produk tetap Asia/Jakarta; konfigurasi perlu diselaraskan sebelum fitur tanggal dan dashboard diimplementasikan.

## Kemampuan produk yang belum boleh dianggap ada

Hal-hal berikut belum ditemukan di kode:

- pencatatan transaksi dan pengelolaan kategori;
- dashboard dan saldo bulan berjalan;
- alur daftar/masuk/keluar dan pemulihan kata sandi yang dapat dipakai;
- pengaturan profil dan ubah email;
- penyaringan data per pengguna pada fitur keuangan;
- API atau fitur laporan/target tabungan.

## Hal pelaksanaan yang masih terbuka

- Konfigurasi dan koneksi MySQL perlu dilakukan pada tahap implementasi; belum ada server MySQL yang diverifikasi.
- Versi MySQL target perlu memenuhi dukungan CHECK constraint (8.0.16 atau lebih baru), atau aturan tetap ditegakkan melalui validasi aplikasi.
- Lokasi cadangan produksi masih belum dipilih sesuai catatan product-requirements.md.

Kebutuhan yang telah disetujui tetap dipertahankan sebagai spesifikasi. Statusnya hanya berubah menjadi tercatat dan belum dibangun, bukan dianggap selesai oleh kode.
