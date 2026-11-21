# Relasi Basis Data MVP FinTrack

Relasi berikut dirancang untuk MySQL/InnoDB. Rancangan belum diterapkan; pada pemeriksaan terakhir runtime Laravel masih memakai SQLite dan MySQL belum dikonfirmasi terhubung.

## Diagram relasi

~~~mermaid
erDiagram
    USERS ||--o{ CATEGORIES : "memiliki"
    USERS ||--o{ TRANSACTIONS : "mencatat"
    CATEGORIES ||--o{ TRANSACTIONS : "mengelompokkan"
~~~

## Relasi dan constraint

| Tabel anak | Kolom anak | Tabel induk | Kolom induk | Kardinalitas | ON DELETE |
| --- | --- | --- | --- | --- | --- |
| categories | user_id | users | id | Banyak kategori per satu pengguna; tiap kategori tepat satu pemilik | RESTRICT |
| transactions | user_id | users | id | Banyak transaksi per satu pengguna; tiap transaksi tepat satu pemilik | RESTRICT |
| transactions | category_id, user_id | categories | id, user_id | Banyak transaksi per kategori; kategori harus milik pengguna yang sama | RESTRICT |

Seluruh FK dan referenced key menggunakan BIGINT UNSIGNED dengan engine InnoDB. categories menyediakan UNIQUE (id, user_id); transactions memiliki indeks (category_id, user_id) dalam urutan FK yang sama. MySQL mensyaratkan indeks pada kolom FK/referenced key dan kesamaan tipe serta signedness. Primary key ID tidak berubah; ON UPDATE RESTRICT ditetapkan.

## Isolasi pengguna

1. categories.user_id dan transactions.user_id wajib merujuk ke users.id.
2. FK komposit (category_id, user_id) → categories(id, user_id) menolak transaksi yang memasangkan akun dengan kategori milik akun lain.
3. Aplikasi membatasi baca, daftar, dashboard, ubah, dan hapus menggunakan user_id sesi login; jangan menerima owner id dari input browser sebagai otoritas.
4. Kategori untuk transaksi baru harus aktif. Pemeriksaan aktif dilakukan aplikasi; FK tetap mengizinkan transaksi lama menunjuk kategori yang kemudian dinonaktifkan.
5. Pembuatan akun dan delapan kategori bawaan dijalankan dalam satu transaksi agar seluruhnya sukses atau dibatalkan.

FK menjaga integritas referensi, bukan hak baca aplikasi.

## Penghapusan dan status kategori

Kategori yang belum dirujuk transaksi dapat dihapus. FK transactions_category_user_foreign dengan ON DELETE RESTRICT menolak penghapusan selama transaksi masih menunjuk kategori. Aplikasi memeriksa pemakaian terlebih dahulu; constraint database menjadi perlindungan terakhir jika terjadi penyisipan bersamaan.

Kategori yang sudah dipakai dinonaktifkan, bukan dihapus. Transaksi lama tetap menampilkan kategori tersebut. Mengaktifkan kembali hanya mengubah is_active; jenis kategori tidak berubah. Jika seluruh transaksi terkait kemudian dihapus, kategori tidak lagi punya referensi dan dapat dihapus sesuai aturan produk.

ON DELETE RESTRICT juga berlaku pada kategori.user_id dan transaksi.user_id. Penghapusan akun berada di luar MVP dan tidak boleh memicu cascade yang menghapus data keuangan tanpa keputusan lanjutan.

## Jenis dan dashboard

Jenis disimpan hanya di categories.type (income atau expense). Transaksi mengikuti jenis kategori melalui category_id. Jenis kategori immutable setelah dibuat sehingga klasifikasi historis tidak berubah. Dashboard menjumlahkan transaksi pengguna dengan join kategori; total income dikurangi total expense menghasilkan saldo bulan berjalan. Tidak ada kolom saldo atau tabel agregasi.

Rentang bulan dan batas tanggal transaksi memakai Asia/Jakarta. Tanggal transaksi adalah DATE; aplikasi menolak nilai setelah hari ini menurut zona tersebut. Konfigurasi waktu aplikasi yang diperiksa masih UTC, dan tidak diubah dalam pekerjaan ini.

## Index dan query

- transactions_user_date_id_index (user_id, transaction_date, id) mendukung daftar per pengguna, filter tanggal, dashboard bulanan, dan urutan terbaru.
- transactions_category_user_index (category_id, user_id) mendukung FK komposit dan pemeriksaan penghapusan kategori.
- categories_user_type_active_index (user_id, type, is_active) mendukung pemilih kategori aktif.
- categories_user_name_index (user_id, name) membantu pencarian nama kategori. Pencarian catatan dengan LIKE '%kata%' memeriksa baris milik pengguna; B-tree tidak mengoptimalkan awalan wildcard. Target 2.000 transaksi per pengguna belum memerlukan FULLTEXT.

## Lingkungan dan tabel pendukung

MySQL dipilih sebagai database utama, tetapi konfigurasi runtime belum dipindah dan server belum diverifikasi terhubung. MySQL dirancang menggunakan InnoDB, utf8mb4, dan DECIMAL(15,2). DECIMAL MySQL fixed-point exact; CHECK mensyaratkan MySQL 8.0.16+.

password_reset_tokens, sessions, cache, dan tabel antrean berasal dari migrasi Laravel yang sudah ada; bukan tambahan pada skema domain. Tidak ada relasi untuk target tabungan, laporan tersimpan, rekening, transfer, anggaran, lampiran, atau impor MVP.
