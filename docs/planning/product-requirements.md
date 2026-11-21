# Kebutuhan Produk FinTrack

Dokumen ini merinci kebutuhan produk yang direncanakan. Semua fitur di bawah berstatus **direncanakan dan belum diimplementasikan**. Persetujuan keputusan tidak berarti fitur itu sudah ada di aplikasi.

Pemeriksaan kode pada `project-overview.md` tetap berlaku: aplikasi yang berjalan hari ini hanya kerangka Laravel dan halaman awal bawaan. Dokumen ini tidak menambah kode, migrasi, atau model.

## Keputusan awal untuk perencanaan MVP

Butir K-01 sampai K-12 disepakati lebih dulu. Butir B-01 sampai B-11 kemudian disetujui, dengan perubahan pada B-04. Fiturnya belum ada di aplikasi.

| ID | Keputusan |
| --- | --- |
| K-01 | Satu akun dipakai satu orang. Tidak ada berbagi data keluarga atau akses bersama. |
| K-02 | Masuk memakai email dan kata sandi. Lupa kata sandi termasuk rencana autentikasi. Verifikasi email menyusul, di luar MVP. |
| K-03 | Mata uang MVP hanya Rupiah (IDR). |
| K-04 | Bahasa aplikasi bahasa Indonesia. Zona waktu Asia/Jakarta. |
| K-05 | Rilis pertama berupa aplikasi web. API terpisah tidak diperlukan. |
| K-06 | Tidak ada akun admin dan tidak ada dashboard admin. |
| K-07 | MVP berisi autentikasi, transaksi pemasukan dan pengeluaran, kategori, dashboard, serta profil. |
| K-08 | Laporan keuangan dan target tabungan dikembangkan setelah MVP. |
| K-09 | Kategori pemasukan dan pengeluaran dipisah. Kategori yang sudah dipakai transaksi tidak boleh dihapus sembarangan. Kategori terpakai dinonaktifkan, bukan dihapus. |
| K-10 | Target tabungan nantinya diisi manual. Perhitungan tabungan dari transaksi tidak dibuat sekarang. |
| K-11 | Laporan awal memakai periode bulanan. Ekspor laporan menyusul. |
| K-12 | Rekening, transfer antar-rekening, anggaran, lampiran transaksi, dan impor data ditunda. |
| B-01 | Setiap akun baru mendapat kategori bawaan miliknya sendiri. Pemasukan: Gaji, Bonus, Lainnya. Pengeluaran: Makanan, Transportasi, Tagihan, Belanja, Lainnya. |
| B-02 | Kategori yang belum pernah dipakai transaksi boleh dihapus permanen, termasuk kategori bawaan yang belum dipakai. |
| B-03 | Kategori nonaktif dapat diaktifkan kembali. Transaksi lama tidak berubah. |
| B-04 | Nominal transaksi mendukung desimal, paling banyak dua angka di belakang koma. Contoh tampilan: Rp25.000, Rp25.500,50, dan Rp125.750,75. Nominal harus lebih besar dari nol. Rancangan penyimpanan memakai DECIMAL(15,2), bukan FLOAT atau DOUBLE. |
| B-05 | Tanggal transaksi tidak boleh setelah hari ini menurut Asia/Jakarta. Tanggal lampau boleh. |
| B-06 | Daftar transaksi punya pencarian catatan dan nama kategori, filter tanggal mulai dan tanggal akhir, serta 15 transaksi per halaman. Dashboard menampilkan 5 transaksi terbaru. |
| B-07 | Dashboard MVP menampilkan ringkasan angka, bukan grafik. Grafik menyusul setelah MVP. |
| B-08 | Email dapat diubah dengan validasi. Penghapusan akun ditunda, di luar MVP. |
| B-09 | Tanggal sasaran tabungan opsional. Target selesai bila jumlah yang diisi manual sudah mencapai atau melewati jumlah tujuan. |
| B-10 | Antarmuka web MVP wajib nyaman di ponsel dan desktop. |
| B-11 | Sebelum rilis: dashboard dan daftar transaksi untuk satu akun dengan sampai 2.000 transaksi tampil dalam 2 detik pada koneksi rumah biasa. Basis data produksi dicadangkan setiap hari, disimpan 14 hari, dan dicoba dipulihkan sekali sebelum rilis. |

B-04 mengganti rekomendasi lama yang memakai bilangan bulat. Satuan yang sama dipakai untuk nominal target tabungan saat fitur itu nanti dibuat, agar tidak ada dua cara menyimpan Rupiah.

Tidak ada butir B-01 sampai B-11 yang masih menunggu persetujuan. Tempat fisik menyimpan berkas cadangan produksi belum dipilih. Itu catatan pelaksanaan sebelum rilis, bukan keputusan produk yang masih terbuka.

## Target pengguna

Pengguna utama: satu orang yang mengelola uang pribadinya sendiri dan ingin mencatat pemasukan serta pengeluaran tanpa alat akuntansi (K-01).

Pengguna ini:

- punya pemasukan dan pengeluaran yang ingin dicatat;
- ingin melihat sisa uang pada bulan berjalan;
- memakai satu akun, dan akun itu tidak dibagikan.

Bukan target tahap ini:

- bendahara usaha atau akuntansi perusahaan;
- rumah tangga yang mencatat uang bersama;
- pengguna yang butuh banyak mata uang atau banyak rekening di dalam aplikasi.

## Masalah yang ingin diselesaikan

Masalah yang menjadi alasan produk, belum divalidasi lewat wawancara pengguna:

- Catatan uang tercecer, sehingga sulit dijumlahkan.
- Pemasukan dan pengeluaran tidak dipisah, sehingga sisa bulan berjalan tidak kelihatan.
- Tanpa kelompok, pengguna sulit melihat ke mana uang paling banyak pergi.
- Tujuan menabung mudah terlupa karena tidak dibandingkan dengan jumlah yang ingin dicapai.
- Pola bulan-bulan sebelumnya sulit ditinjau.

Pencatatan, kategori, dan dashboard masuk MVP. Target tabungan dan laporan bulanan menyusul (K-08). Belum ada fitur tersebut di aplikasi.

## Tujuan utama aplikasi

1. Pengguna dapat mencatat pemasukan dan pengeluaran pribadinya.
2. Pengguna dapat melihat ringkasan uang pada bulan berjalan.
3. Pengguna dapat mengelompokkan transaksi pemasukan dan pengeluaran secara terpisah.
4. Data satu orang tidak tercampur dengan data orang lain, dan tidak dibagikan.
5. Setelah MVP, pengguna dapat menyimpan target tabungan dengan jumlah yang diisi manual.
6. Setelah MVP, pengguna dapat meninjau catatan per bulan lewat laporan di layar.

Tujuan 1 sampai 4 menjadi sasaran MVP (K-07). Tujuan 5 dan 6 menunggu fitur setelah MVP (K-08, K-10, K-11).

## Daftar fitur dan prioritas MVP

Prioritas mengikuti K-07, K-08, B-07, B-08, dan B-11.

| Fitur | Prioritas | Alasan urutan | Status implementasi |
| --- | --- | --- | --- |
| Autentikasi pengguna, termasuk lupa kata sandi | MVP | Data pribadi perlu akun. Lupa kata sandi bagian dari cara masuk (K-02). | Belum ada |
| Kategori bawaan, tambah, ubah, hapus yang belum dipakai, nonaktifkan, dan aktifkan kembali | MVP | Transaksi butuh kelompok. Akun baru langsung punya kategori (B-01 sampai B-03, K-09). | Belum ada |
| Pemasukan dan pengeluaran | MVP | Catatan inti aplikasi, dengan nominal desimal dan tanggal sampai hari ini (B-04, B-05). | Belum ada |
| Pencarian, filter tanggal, dan halaman daftar transaksi | MVP | Bagian dari daftar transaksi (B-06). | Belum ada |
| Dashboard keuangan berupa angka | MVP | Total bulan berjalan dan 5 transaksi terbaru. Tanpa grafik (B-06, B-07). | Belum ada |
| Pengaturan profil, termasuk ubah email | MVP | Nama, kata sandi, dan email yang divalidasi (B-08). | Belum ada |
| Antarmuka ponsel dan desktop | MVP | Wajib untuk halaman MVP (B-10). | Belum ada |
| Verifikasi email saat mendaftar | Menyusul | Bukan syarat akun dapat dipakai pada MVP (K-02). | Belum ada |
| Grafik dashboard | Setelah MVP | Bukan bagian dashboard MVP (B-07). | Belum ada |
| Laporan keuangan bulanan | Setelah MVP | Dashboard sudah menutup kebutuhan bulan berjalan (K-08, K-11). | Belum ada |
| Ekspor laporan | Menyusul, setelah laporan ada | Bukan bagian laporan awal (K-11). | Belum ada |
| Target tabungan | Setelah MVP | Jumlah diisi manual. Tidak menghitung dari transaksi (K-08, K-10, B-09). | Belum ada |
| Penghapusan akun | Ditunda | Di luar MVP (B-08). | Belum ada |
| Target performa dan cadangan harian | Sebelum rilis | Tidak menambah layar. Wajib dipenuhi sebelum rilis (B-11). | Belum ada |

## Hak akses

Tidak ada peran admin (K-06). Tidak ada akses bersama (K-01).

| Peran | Dapat melakukan | Tidak dapat melakukan |
| --- | --- | --- |
| Pengunjung | Membuka halaman awal, mendaftar, masuk, dan memakai lupa kata sandi setelah fitur itu dibuat. | Melihat atau mengubah data keuangan siapa pun. |
| Pengguna yang sudah masuk | Mengelola transaksi, kategori, dashboard, dan profil miliknya, termasuk meminta ubah email. Setelah fiturnya dibuat, juga target tabungan dan laporan miliknya. | Melihat atau mengubah data milik akun lain. Menghapus akun pada MVP. Membuka fitur admin, karena fitur itu tidak direncanakan. |

## Kebutuhan fungsional

Setiap butir berstatus direncanakan. Kode aplikasi belum memenuhinya. Jumlah uang pada MVP dalam Rupiah (K-03, B-04). Tanggal mengikuti zona waktu Asia/Jakarta (K-04). Teks antarmuka yang direncanakan memakai bahasa Indonesia (K-04).

### Autentikasi pengguna

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-A01 | Pengunjung dapat membuat akun dengan nama, email, dan kata sandi. | Disetujui. Bagian MVP. |
| FR-A02 | Email satu akun tidak boleh sama dengan email akun lain. | Disetujui. Bagian MVP. |
| FR-A03 | Pengguna masuk dengan email dan kata sandi. Tidak ada cara masuk lain pada MVP. | Disetujui (K-02). |
| FR-A04 | Pengguna yang lupa kata sandi dapat meminta pengaturan ulang kata sandi lewat email akunnya. | Disetujui (K-02). Bagian MVP. |
| FR-A05 | Pengguna dapat keluar. Setelah keluar, data keuangan tidak tampil. | Disetujui. Bagian MVP. |
| FR-A06 | Pengunjung yang belum masuk tidak dapat membuka dashboard, transaksi, kategori, atau profil. | Disetujui. Bagian MVP. |
| FR-A07 | Saat akun berhasil dibuat, sistem menyiapkan kategori bawaan milik akun itu. | Disetujui (B-01). Bagian MVP. |
| FR-A08 | Verifikasi email sebelum akun dipakai. | Menyusul. Bukan bagian MVP (K-02). |

Tabel `users` bawaan Laravel bukan bukti bahwa autentikasi produk sudah selesai. Tidak ada rute masuk, daftar, atau lupa kata sandi di aplikasi saat ini. Kategori bawaan juga belum dibuat.

### Pemasukan dan pengeluaran

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-T01 | Pengguna dapat menambah pemasukan atau pengeluaran. | Disetujui. Bagian MVP. |
| FR-T02 | Satu catatan memuat jenis (pemasukan atau pengeluaran), nominal Rupiah, tanggal, kategori, dan catatan teks. Catatan teks boleh kosong. | Disetujui. Bagian MVP. |
| FR-T03 | Nominal lebih besar dari nol, paling banyak dua angka di belakang koma. Contoh yang sah: 25000, 25500,50, dan 125750,75. Lebih dari dua angka di belakang koma ditolak. | Disetujui (B-04). Bagian MVP. |
| FR-T04 | Nominal ditampilkan dengan format Rupiah Indonesia: Rp25.000, Rp25.500,50, dan Rp125.750,75. | Disetujui (B-04). Bagian MVP. |
| FR-T05 | Pengguna dapat melihat daftar transaksi miliknya, mencari dari catatan dan nama kategori, memfilter tanggal mulai serta tanggal akhir, dan berpindah halaman berisi 15 transaksi. Yang terbaru ditampilkan di depan. | Disetujui (B-06). Bagian MVP. |
| FR-T06 | Pengguna dapat mengubah dan menghapus transaksi miliknya. | Disetujui. Bagian MVP. |
| FR-T07 | Transaksi milik akun lain tidak tampil dan tidak dapat diubah. | Disetujui (K-01). |
| FR-T08 | Tanggal transaksi tidak boleh setelah hari ini menurut Asia/Jakarta. Tanggal lampau boleh. | Disetujui (B-05). Bagian MVP. |

Rancangan penyimpanan nominal adalah DECIMAL(15,2), bukan FLOAT atau DOUBLE (B-04). Ini rencana, bukan migrasi yang sudah dibuat.

Rekening, transfer, anggaran, lampiran, dan impor tidak termasuk fitur ini (K-12).

### Kategori transaksi

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-K01 | Pengguna dapat membuat dan mengubah nama kategori miliknya. | Disetujui. Bagian MVP. |
| FR-K02 | Setiap kategori punya jenis: pemasukan atau pengeluaran. Satu kategori tidak dipakai untuk kedua jenis. | Disetujui (K-09). |
| FR-K03 | Transaksi hanya memakai kategori milik pengguna yang sama, dengan jenis yang sama, dan berstatus aktif. | Disetujui (K-09, B-03). |
| FR-K04 | Kategori yang sudah dipakai transaksi tidak dihapus. Pengguna menonaktifkannya. | Disetujui (K-09). |
| FR-K05 | Kategori nonaktif tidak dapat dipilih untuk transaksi baru. Transaksi lama tetap menampilkan kategori itu. | Disetujui (K-09). |
| FR-K06 | Akun baru menerima delapan kategori bawaan: Gaji, Bonus, dan Lainnya untuk pemasukan; Makanan, Transportasi, Tagihan, Belanja, dan Lainnya untuk pengeluaran. | Disetujui (B-01). Bagian MVP. |
| FR-K07 | Kategori yang belum pernah dipakai transaksi boleh dihapus permanen. | Disetujui (B-02). Bagian MVP. |
| FR-K08 | Kategori nonaktif dapat diaktifkan kembali tanpa mengubah transaksi lama. | Disetujui (B-03). Bagian MVP. |

### Dashboard keuangan

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-D01 | Dashboard menampilkan total pemasukan, total pengeluaran, dan selisih bulan kalender yang sedang berjalan, dalam format Rupiah Indonesia. | Disetujui. Bagian MVP. Bulan dihitung dengan zona waktu Asia/Jakarta (K-04). |
| FR-D02 | Dashboard menampilkan 5 transaksi terbaru milik pengguna, tanpa pencarian. | Disetujui (B-06). Bagian MVP. |
| FR-D03 | Jika belum ada transaksi, dashboard menampilkan keadaan kosong yang mengajak pengguna mencatat transaksi pertama. | Disetujui. Bagian MVP. |
| FR-D04 | Grafik dan perbandingan dengan bulan lalu. | Disetujui untuk menyusul setelah MVP (B-07). Bukan bagian MVP. |

### Pengaturan profil

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-P01 | Pengguna dapat melihat nama dan email akunnya. | Disetujui. Bagian MVP. |
| FR-P02 | Pengguna dapat mengubah nama. | Disetujui. Bagian MVP. |
| FR-P03 | Pengguna dapat mengubah kata sandi setelah mengisi kata sandi saat ini. | Disetujui. Bagian MVP. |
| FR-P04 | Pengguna dapat meminta ubah email. Email baru harus berformat benar dan belum dipakai akun lain. Pengguna mengisi kata sandi saat ini. Email masuk baru berubah setelah tautan ke email baru dibuka. | Disetujui (B-08). Bagian MVP. |
| FR-P05 | Menghapus akun beserta datanya. | Ditunda. Bukan bagian MVP (B-08). |

Tautan pada FR-P04 hanya untuk mengganti email, bukan verifikasi saat mendaftar (K-02).

### Laporan keuangan

Fitur ini setelah MVP (K-08). Laporan awal belum ada di aplikasi. Nominal laporan mengikuti B-04.

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-L01 | Pengguna memilih satu bulan dan melihat total pemasukan, pengeluaran, serta selisih bulan itu. | Disetujui (K-11). Belum dibuat. |
| FR-L02 | Laporan memecah jumlah menurut kategori. | Disetujui bersama laporan awal. Belum dibuat. |
| FR-L03 | Laporan hanya memakai data milik pengguna yang sedang masuk. | Disetujui (K-01). |
| FR-L04 | Mengunduh atau mengekspor laporan. | Menyusul. Bukan bagian laporan awal (K-11). |

### Target tabungan

Fitur ini setelah MVP (K-08). Mekanisme perhitungannya tidak dibuat sekarang (K-10). Nominalnya mengikuti B-04 saat fitur dibuat.

| ID | Kebutuhan | Status aturan |
| --- | --- | --- |
| FR-S01 | Pengguna dapat membuat target dengan nama dan jumlah tujuan dalam Rupiah, lebih besar dari nol, paling banyak dua desimal. | Disetujui untuk setelah MVP (B-04, B-09). Belum dibuat. |
| FR-S02 | Jumlah yang sudah disisihkan diisi manual oleh pengguna, dengan aturan nominal yang sama. | Disetujui (K-10, B-04). Tidak dihitung dari transaksi. |
| FR-S03 | Pengguna dapat melihat sisa menuju jumlah tujuan. | Disetujui, sebagai pengurangan dua nominal yang diisi pengguna. |
| FR-S04 | Pengguna dapat mengubah dan menghapus target miliknya. | Disetujui untuk setelah MVP. |
| FR-S05 | Tanggal sasaran boleh kosong. Jika diisi, tanggal itu tidak boleh sebelum hari target dibuat. | Disetujui (B-09). Belum dibuat. |
| FR-S06 | Target selesai ketika jumlah manual sudah mencapai atau melewati jumlah tujuan. Tidak ada status selesai yang diisi terpisah. | Disetujui (B-09). Belum dibuat. |

## Skenario penggunaan

Skenario ini menggambarkan perilaku yang diinginkan setelah fitur dibangun. Skenario ini belum bisa dijalankan di aplikasi sekarang.

### Autentikasi

1. Dina membuka FinTrack sebagai pengunjung.
2. Dina mendaftar dengan nama, email, dan kata sandi. Akun dapat langsung dipakai. Verifikasi email tidak menghalangi langkah ini pada MVP.
3. Akun Dina sudah memiliki kategori bawaan pemasukan dan pengeluaran.
4. Dina masuk memakai email dan kata sandi itu.
5. Dina keluar, lalu tidak lagi melihat data keuangannya.
6. Dina meminta atur ulang kata sandi lewat email, lalu masuk dengan kata sandi baru.

### Pemasukan dan pengeluaran

1. Raka sudah masuk. Ia memakai kategori bawaan "Gaji" dan "Makanan", atau kategori lain yang masih aktif.
2. Raka mencatat pemasukan Rp25.500,50 dengan tanggal hari ini atau tanggal lampau, plus kategori "Gaji".
3. Raka mencatat pengeluaran Rp25.000 untuk makan.
4. Raka membuka daftar, mencari kata pada catatan atau nama kategori, membatasi tanggal, dan berpindah halaman bila catatannya lebih dari 15.
5. Raka memperbaiki jumlah yang salah, lalu menghapus catatan yang tidak jadi dipakai.
6. Percobaan menyimpan Rp10,555 atau tanggal besok ditolak.

### Kategori transaksi

1. Sinta membuat kategori pengeluaran "Hiburan".
2. Karena "Hiburan" belum dipakai, Sinta dapat menghapusnya permanen.
3. Sinta membuat lagi "Transportasi" dan memakainya pada satu pengeluaran.
4. Sinta mengganti nama kategori. Transaksi yang sudah ada mengikuti nama baru.
5. Sinta mencoba menghapus "Transportasi". Penghapusan ditolak karena kategori sudah dipakai.
6. Sinta menonaktifkan "Transportasi". Kategori itu tidak muncul untuk transaksi baru. Pengeluaran lama tetap menunjukkan "Transportasi".
7. Sinta mengaktifkan "Transportasi" kembali. Transaksi lama tetap utuh, dan kategori dapat dipilih lagi.

### Dashboard keuangan

1. Andi sudah masuk dan punya pemasukan serta pengeluaran pada bulan berjalan menurut Asia/Jakarta.
2. Andi melihat total pemasukan, total pengeluaran, dan selisih dalam format Rupiah, plus 5 transaksi terbaru.
3. Andi tidak melihat grafik.
4. Jika belum ada transaksi, Andi melihat keadaan kosong, bukan angka palsu.

### Pengaturan profil

1. Lala membuka profil dan melihat nama serta email.
2. Lala mengubah nama.
3. Lala mengubah kata sandi setelah mengisi kata sandi saat ini.
4. Lala meminta ganti email, mengisi kata sandi saat ini, dan menerima tautan di email baru.
5. Sebelum tautan dibuka, masuk masih memakai email lama. Setelah tautan dibuka, masuk memakai email baru.
6. Lala tidak menemukan cara menghapus akun.

### Laporan keuangan

Skenario ini baru berlaku setelah fitur laporan dibuat.

1. Bima punya transaksi pada lebih dari satu bulan.
2. Bima memilih satu bulan.
3. Bima melihat total pemasukan, pengeluaran, selisih, dan pecahan per kategori untuk bulan itu, dalam format Rupiah.
4. Bima tidak mengunduh berkas. Ekspor belum termasuk laporan awal.

### Target tabungan

Skenario ini baru berlaku setelah fitur target dibuat. Aplikasi tidak menghitung tabungan dari transaksi.

1. Mira membuat target "Dana darurat" dengan jumlah tujuan Rp125.750,75, tanpa tanggal sasaran.
2. Mira dapat menambah tanggal sasaran yang tidak lebih awal dari hari target dibuat.
3. Mira mengisi sendiri jumlah yang sudah disisihkan.
4. Mira melihat sisa menuju target. Target tampil selesai hanya bila jumlah yang diisi sudah mencapai tujuan.

## Kebutuhan nonfungsional

| ID | Kebutuhan | Status |
| --- | --- | --- |
| NFR-01 | Data satu akun tidak dapat dibaca atau diubah akun lain. Tidak ada berbagi data. | Disetujui (K-01). Belum ada di aplikasi. |
| NFR-02 | Kata sandi tidak disimpan sebagai teks biasa. | Disetujui bersama autentikasi MVP. Belum ada fitur masuk yang memakai aturan ini. |
| NFR-03 | Nominal Rupiah lebih besar dari nol, paling banyak dua desimal, ditampilkan dengan format Indonesia, dan dirancang tersimpan sebagai DECIMAL(15,2). | Disetujui (K-03, B-04). Belum ada di aplikasi. |
| NFR-04 | Teks antarmuka produk memakai bahasa Indonesia. | Disetujui (K-04). Locale bawaan kerangka saat ini masih `en` dan belum disesuaikan. |
| NFR-05 | Tanggal bulan berjalan, batas tanggal transaksi, dan periode laporan mengikuti Asia/Jakarta. | Disetujui (K-04, B-05). Belum ada di aplikasi. |
| NFR-06 | Rilis pertama dipakai lewat peramban web, tanpa API produk terpisah. | Disetujui (K-05). |
| NFR-07 | Tindakan yang gagal menampilkan pesan yang mudah dipahami, tanpa menampilkan data pengguna lain. | Disetujui. Belum ada di aplikasi. |
| NFR-08 | Halaman MVP wajib nyaman dipakai di ponsel dan desktop. | Disetujui (B-10). Aplikasi seluler terpisah tidak masuk cakupan. Belum dibuat. |
| NFR-09 | Sebelum rilis, dashboard dan daftar untuk sampai 2.000 transaksi tampil dalam 2 detik pada koneksi rumah biasa. Cadangan produksi harian disimpan 14 hari dan dicoba dipulihkan sekali. | Disetujui (B-11). Belum dilakukan. |

## Di luar cakupan MVP

Ditunda atau menyusul, sesuai keputusan yang sudah disetujui:

- verifikasi email saat mendaftar;
- grafik dashboard;
- laporan bulanan dan, setelah itu, ekspor laporan;
- target tabungan dengan isian manual dan tanggal sasaran opsional;
- penghapusan akun;
- rekening atau dompet;
- transfer antar-rekening;
- anggaran;
- lampiran transaksi;
- impor data;
- berbagi data keluarga;
- akun admin dan dashboard admin;
- API terpisah;
- mata uang selain Rupiah;
- nominal tanpa batas dua desimal, serta penyimpanan FLOAT atau DOUBLE.

Utang, piutang, dan aplikasi seluler terpisah juga tidak masuk rencana MVP.

## Hubungan dengan kode saat ini

| Yang terlihat di aplikasi hari ini | Hubungan ke kebutuhan ini |
| --- | --- |
| `GET /` menampilkan halaman selamat datang Laravel | Bukan dashboard keuangan. |
| Endpoint `/up` | Bukan fitur produk. |
| Model dan tabel pengguna bawaan | Bahan kerangka, bukan autentikasi FinTrack yang sudah jadi. |
| Tidak ada rute, model, atau migrasi transaksi, kategori, target, atau laporan | Keputusan B-01 sampai B-11 belum diwujudkan di kode. |
| Tidak ada kolom DECIMAL(15,2) untuk nominal | B-04 masih rencana penyimpanan, bukan skema yang sudah dibuat. |
