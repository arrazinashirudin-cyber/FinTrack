# Keputusan B-01 sampai B-11

Dokumen ini membahas 11 butir yang semula terbuka di `product-requirements.md`, yaitu B-01 sampai B-11.

Kode U-001 sampai U-011 pada draf lebih awal sudah ditutup menjadi keputusan awal K-01 sampai K-12. Butir itu tidak dibahas ulang di sini.

**Status:** B-01 sampai B-03 dan B-05 sampai B-11 disetujui sesuai rekomendasi. B-04 disetujui dengan perubahan: nominal memakai desimal, bukan bilangan bulat. Tidak ada butir di dokumen ini yang masih menunggu persetujuan.

Persetujuan ini hanya berlaku pada dokumen perencanaan. Fitur terkait belum tersedia di aplikasi. Tidak ada kode, model, migrasi, atau basis data yang dibuat. Dampak basis data di bawah tetap gambaran perencanaan. Nama tabel belum ditetapkan.

## Ringkasan keputusan

| ID | Keputusan yang disetujui | Status |
| --- | --- | --- |
| B-01 | Setiap akun baru mendapat kategori bawaan pemasukan dan pengeluaran miliknya sendiri. | Selesai |
| B-02 | Kategori yang belum pernah dipakai transaksi boleh dihapus permanen. | Selesai |
| B-03 | Kategori nonaktif dapat diaktifkan kembali. | Selesai |
| B-04 | Nominal mendukung paling banyak dua desimal, harus lebih besar dari nol, ditampilkan sebagai Rupiah Indonesia, dan dirancang tersimpan sebagai DECIMAL(15,2). | Selesai, dengan perubahan dari rekomendasi awal |
| B-05 | Tanggal transaksi tidak boleh setelah hari ini. | Selesai |
| B-06 | Daftar punya pencarian, filter tanggal, dan 15 baris per halaman. Dashboard menampilkan 5 transaksi terbaru. | Selesai |
| B-07 | Dashboard MVP menampilkan ringkasan angka. Grafik menyusul. | Selesai |
| B-08 | Email dapat diubah dengan validasi. Hapus akun ditunda. | Selesai |
| B-09 | Tanggal sasaran tabungan opsional. Selesai bila jumlah manual sudah mencapai tujuan. | Selesai |
| B-10 | Antarmuka wajib nyaman di ponsel dan desktop. | Selesai |
| B-11 | Target performa dan cadangan harian ditetapkan sebelum rilis. | Selesai |

## B-01 Kategori bawaan

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Saat seseorang membuat akun, FinTrack menyiapkan kelompok awal agar pencatatan tidak harus menunggu kategori buatan sendiri.

**Keputusan.** Setiap akun baru mendapat salinan kategori bawaan miliknya sendiri.

Pemasukan: Gaji, Bonus, Lainnya.

Pengeluaran: Makanan, Transportasi, Tagihan, Belanja, Lainnya.

Pengguna tetap dapat menambah dan mengubah nama kategori itu. Kategori bawaan bukan daftar global yang dipakai bersama semua akun (K-01).

**Dampak fitur.** Pengguna dapat langsung mencatat transaksi. Ia tetap dapat menambah kelompok baru.

**Dampak desain data.** Setiap kategori tercatat milik satu pengguna, punya nama, jenis pemasukan atau pengeluaran, dan status aktif. Delapan kategori awal dibuat saat akun berhasil didaftarkan.

## B-02 Hapus kategori yang belum dipakai

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Kategori yang belum pernah dipilih pada transaksi boleh dihilangkan. Kategori yang sudah dipakai tidak dihapus.

**Keputusan.** Kategori yang belum dipakai boleh dihapus permanen, termasuk kategori bawaan. Kategori yang sudah dipakai dinonaktifkan (K-09).

**Dampak fitur.** Ada dua tindakan: hapus untuk kategori kosong, dan nonaktifkan untuk kategori yang sudah punya transaksi. Pesan gagal perlu jelas jika penghapusan ditolak.

**Dampak desain data.** Sebelum menghapus, sistem memeriksa apakah masih ada transaksi yang menunjuk ke kategori itu. Tidak perlu kolom khusus "bawaan" hanya untuk melarang penghapusan.

## B-03 Mengaktifkan kembali kategori

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Kategori yang dimatikan dapat dinyalakan lagi untuk pencatatan baru.

**Keputusan.** Kategori nonaktif dapat diaktifkan kembali. Transaksi lama tidak berubah.

**Dampak fitur.** Daftar kategori membedakan yang aktif dan yang nonaktif. Form transaksi baru hanya menampilkan kategori aktif. Saat transaksi lama diubah, kategori yang sedang nonaktif tetap terlihat pada transaksi itu.

**Dampak desain data.** Cukup satu penanda aktif atau nonaktif. Mengaktifkan kembali hanya mengubah penanda itu. Transaksi tetap menyimpan rujukan ke kategori yang sama.

## B-04 Nominal Rupiah dengan dua desimal

**Status.** Selesai. Disetujui dengan perubahan. Rekomendasi awal memakai bilangan bulat tanpa desimal. Rekomendasi itu tidak dipakai.

**Maksud.** Jumlah uang dapat memuat sen sampai dua angka, misalnya Rp25.500,50, tanpa menyimpan pecahan yang lebih panjang.

**Keputusan.**

- Nominal transaksi mendukung angka desimal.
- Paling banyak dua angka di belakang koma.
- Contoh yang sah: Rp25.000, Rp25.500,50, dan Rp125.750,75.
- Nominal harus lebih besar dari nol.
- Tampilan memakai format Rupiah Indonesia.
- Rancangan penyimpanan memakai DECIMAL(15,2), bukan FLOAT atau DOUBLE.
- Nominal target tabungan, saat fitur itu dibuat, memakai aturan yang sama.

**Dampak fitur.** Formulir menerima Rupiah bulat maupun dua desimal, dan menolak lebih dari dua angka di belakang koma atau nilai nol. Dashboard, daftar, laporan, dan target menampilkan format yang sama.

**Dampak desain data.** Kolom nominal transaksi direncanakan sebagai DECIMAL(15,2). Kolom jumlah tujuan dan jumlah terkumpul pada target tabungan mengikuti tipe yang sama saat fitur itu dirancang. Tidak ada migrasi yang dibuat bersama keputusan ini.

## B-05 Tanggal transaksi tidak melebihi hari ini

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Pengguna mencatat uang yang sudah terjadi, bukan rencana tanggal besok.

**Keputusan.** Tanggal paling akhir adalah hari ini menurut Asia/Jakarta (K-04). Tanggal lampau boleh.

**Dampak fitur.** Formulir tambah dan ubah menolak tanggal setelah hari ini, dengan pesan dalam bahasa Indonesia.

**Dampak desain data.** Tanggal transaksi disimpan sebagai tanggal, tanpa keharusan menyimpan jam. Batas "hari ini" diperiksa saat menyimpan. Tidak perlu kolom tambahan.

## B-06 Pencarian, filter tanggal, dan halaman

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Pengguna dapat menemukan transaksi lama tanpa memuat seluruh riwayat sekaligus.

**Keputusan.**

- Daftar transaksi dapat dicari dari teks catatan dan nama kategori.
- Daftar dapat dibatasi dengan tanggal mulai dan tanggal akhir.
- Daftar ditampilkan 15 transaksi per halaman, yang terbaru di depan.
- Dashboard menampilkan 5 transaksi terbaru, tanpa pencarian.

Pencarian dan filter tidak mengubah aturan nominal B-04 atau batas tanggal B-05.

**Dampak fitur.** Halaman daftar butuh kotak cari, dua tanggal, dan navigasi halaman. Dashboard tetap ringkas.

**Dampak desain data.** Catatan teks dan tanggal transaksi perlu dapat dicari untuk milik satu pengguna saja. Tidak ada tabel baru yang ditetapkan sekarang.

## B-07 Dashboard MVP berupa angka

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Halaman utama MVP cukup menunjukkan total, tanpa menunggu grafik.

**Keputusan.** MVP menampilkan total pemasukan, total pengeluaran, selisih bulan berjalan, dan 5 transaksi terbaru (B-06). Grafik menyusul setelah MVP.

**Dampak fitur.** Dashboard MVP tidak membutuhkan pilihan jenis grafik.

**Dampak desain data.** Angka dihitung dari transaksi milik pengguna pada bulan berjalan. Tabel khusus grafik tidak direncanakan untuk MVP.

## B-08 Ubah email, hapus akun ditunda

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Pengguna dapat mengganti email masuk dengan pemeriksaan, tetapi belum dapat menghapus akun.

**Keputusan.** Pada MVP, email dapat diubah. Penghapusan akun ditunda.

Validasi yang disetujui:

- pengguna mengisi kata sandi saat ini;
- email baru berformat benar dan belum dipakai akun lain;
- email lama tetap dipakai untuk masuk sampai pengguna membuka tautan yang dikirim ke email baru.

Tautan ini hanya untuk mengganti email, bukan verifikasi saat mendaftar (K-02).

**Dampak fitur.** Profil punya formulir ganti email. Tidak ada tombol hapus akun pada MVP. Lupa kata sandi mengirim ke email yang sedang aktif.

**Dampak desain data.** Akun tetap punya satu email masuk. Perlu tempat sementara untuk email yang diminta dan tanda tautannya, sampai tautan terpakai atau kedaluwarsa. Data transaksi tidak dihapus pada MVP.

## B-09 Tanggal sasaran tabungan

**Status.** Selesai. Disetujui sesuai rekomendasi. Fitur target tetap setelah MVP (K-08). Jumlah yang disisihkan tetap diisi manual (K-10).

**Maksud.** Batas tanggal tidak wajib. Status selesai mengikuti jumlah yang diisi pengguna.

**Keputusan.** Tanggal sasaran bersifat opsional. Target selesai ketika jumlah manual sudah mencapai atau melewati jumlah tujuan. Tidak ada status selesai terpisah. Tanggal sasaran yang diisi tidak boleh sebelum hari target dibuat. Nominal mengikuti B-04.

**Dampak fitur.** Formulir target, saat fitur itu dibuat, boleh menyimpan target tanpa tanggal. Layar menampilkan sisa jumlah dan, jika ada, tanggal sasaran.

**Dampak desain data.** Target menyimpan nama, jumlah tujuan DECIMAL(15,2), jumlah terkumpul DECIMAL(15,2), dan tanggal sasaran yang boleh kosong. Status selesai diketahui dengan membandingkan dua nominal itu.

## B-10 Antarmuka responsif

**Status.** Selesai. Disetujui sesuai rekomendasi.

**Maksud.** Halaman web harus nyaman di ponsel dan desktop.

**Keputusan.** MVP wajib dapat dipakai di lebar ponsel dan desktop. Aplikasi seluler terpisah dan API terpisah tidak dibuat (K-05).

**Dampak fitur.** Formulir, daftar, dashboard, dan profil harus bisa dibaca dan diisi di layar sempit. Laporan dan target mengikuti aturan yang sama saat fitur itu dibuat.

**Dampak desain data.** Tidak ada perubahan data.

## B-11 Performa dan cadangan sebelum rilis

**Status.** Selesai. Disetujui sesuai rekomendasi. Pemenuhan target ini belum dilakukan.

**Maksud.** Rilis punya batas kecepatan dan cara memulihkan data.

**Keputusan.**

- Untuk satu akun dengan sampai 2.000 transaksi, dashboard dan daftar transaksi selesai ditampilkan dalam 2 detik pada koneksi rumah biasa.
- Basis data produksi dicadangkan setiap hari.
- Cadangan disimpan 14 hari.
- Sebelum rilis, cadangan dicoba dipulihkan sekali di tempat yang bukan basis data yang sedang dipakai.

SQLite pada lingkungan pengembangan bukan kebijakan cadangan produksi. Tempat menyimpan berkas cadangan produksi masih catatan pelaksanaan, bukan butir produk yang terbuka.

**Dampak fitur.** Tidak menambah layar pada MVP. Ada pekerjaan operasional sebelum rilis.

**Dampak desain data.** Tidak menambah tabel aplikasi. Cadangan menyalin basis data yang nanti dipakai. Rancangan data tetap milik satu pengguna.

## Hubungan dengan kebutuhan produk

Keputusan pada dokumen ini sudah dipindahkan ke `docs/planning/product-requirements.md`. K-01 sampai K-12 tetap berlaku. Belum ada fitur FinTrack yang diimplementasikan hanya karena butir ini berstatus selesai.
