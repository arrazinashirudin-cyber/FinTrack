# Kamus Data MVP FinTrack

Rancangan fisik ditujukan untuk MySQL dengan InnoDB, charset utf8mb4, dan collation utf8mb4_unicode_ci. Tidak ada yang diterapkan ke server saat ini; Laravel masih memakai SQLite pada pemeriksaan terakhir dan MySQL belum dikonfirmasi terhubung.

Semua ID/FK menggunakan BIGINT UNSIGNED. Semua tabel memakai InnoDB. Timestamp Eloquent menggunakan TIMESTAMP NULL DEFAULT NULL; aplikasi mengisinya saat menyimpan.

## users

Tabel users tersedia dari migrasi kerangka Laravel. Kolom email tertunda adalah rancangan untuk alur ubah email MVP.

| Kolom | Tipe MySQL | PK / FK | Null? | Default | Index / unique | Fungsi |
| --- | --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED AUTO_INCREMENT | PK | Tidak | Otomatis | PRIMARY KEY | Identitas akun. |
| name | VARCHAR(255) | — | Tidak | — | — | Nama profil. |
| email | VARCHAR(255) | — | Tidak | — | UNIQUE users_email_unique | Email aktif untuk masuk. Aplikasi menyimpan bentuk trim dan huruf kecil. |
| email_verified_at | TIMESTAMP | — | Ya | NULL | — | Kolom kerangka; verifikasi saat registrasi di luar MVP. |
| password | VARCHAR(255) | — | Tidak | — | — | Hash kata sandi, bukan kata sandi mentah. |
| remember_token | VARCHAR(100) | — | Ya | NULL | — | Token fitur ingat saya Laravel. |
| pending_email | VARCHAR(255) | — | Ya | NULL | UNIQUE users_pending_email_unique | Email baru sampai konfirmasi berhasil; tidak mengganti email aktif sebelumnya. |
| pending_email_token_hash | CHAR(64) | — | Ya | NULL | UNIQUE users_pending_email_token_hash_unique | Hash SHA-256 token konfirmasi; token mentah hanya dikirim pada tautan. |
| pending_email_expires_at | TIMESTAMP | — | Ya | NULL | — | Batas waktu tautan konfirmasi. |
| created_at | TIMESTAMP | — | Ya | NULL | — | Waktu akun dibuat, diisi Eloquent. |
| updated_at | TIMESTAMP | — | Ya | NULL | — | Waktu akun diubah, diisi Eloquent. |

Unique email dan pending_email tidak menggantikan pemeriksaan aplikasi saat konfirmasi: alamat baru perlu dicek kembali terhadap semua email aktif di dalam transaksi. Pending fields dibersihkan setelah konfirmasi, pembatalan, atau kedaluwarsa. Tidak ada FK pada users.

## categories

Satu baris adalah kategori milik satu pengguna. Pendaftaran sukses membuat delapan baris bawaan.

| Kolom | Tipe MySQL | PK / FK | Null? | Default | Index / unique | Fungsi |
| --- | --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED AUTO_INCREMENT | PK | Tidak | Otomatis | PRIMARY KEY | Identitas kategori. |
| user_id | BIGINT UNSIGNED | FK → users.id | Tidak | — | Awalan categories_user_type_name_unique | Pemilik kategori. |
| name | VARCHAR(100) | — | Tidak | — | Bagian categories_user_type_name_unique | Nama tampilan; 100 karakter adalah usulan karena batas produk belum ditentukan. |
| type | VARCHAR(7) | — | Tidak | — | Bagian unique; CHECK categories_type_check | income atau expense. |
| is_active | BOOLEAN (TINYINT(1)) | — | Tidak | TRUE (1) | Index categories_user_type_active_index; CHECK categories_active_check | Aktif untuk transaksi baru; nonaktif tetap dipakai riwayat lama. |
| created_at | TIMESTAMP | — | Ya | NULL | — | Waktu dibuat. |
| updated_at | TIMESTAMP | — | Ya | NULL | — | Waktu terakhir diubah. |

| Constraint / index | Jenis | Kolom / aturan | Tujuan |
| --- | --- | --- | --- |
| categories_user_type_name_unique | UNIQUE | (user_id, type, name) | Usulan menolak nama sama untuk satu pengguna dan jenis. Dengan collation yang dirancang, perbedaan kapitalisasi tidak membuat duplikat baru. |
| categories_id_user_unique | UNIQUE | (id, user_id) | Referenced key yang diperlukan FK komposit transaksi. |
| categories_user_type_active_index | INDEX | (user_id, type, is_active) | Memuat kategori aktif menurut pengguna dan jenis. |
| categories_user_name_index | INDEX | (user_id, name) | Mendukung pencarian/prefix nama kategori dalam ruang pengguna. LIKE dengan awalan wildcard tetap perlu pemeriksaan baris. |
| categories_user_id_foreign | FOREIGN KEY | user_id → users.id; ON DELETE RESTRICT | Mencegah kategori tanpa akun. |
| categories_type_check | CHECK | type IN ('income', 'expense') | Membatasi jenis yang sah; ditegakkan pada MySQL 8.0.16+. |
| categories_active_check | CHECK | is_active IN (0, 1) | Membatasi representasi boolean MySQL. |

Kategori bawaan: income = Gaji, Bonus, Lainnya; expense = Makanan, Transportasi, Tagihan, Belanja, Lainnya. Tidak ada tabel global atau kolom penanda bawaan.

## transactions

Satu baris adalah pemasukan atau pengeluaran satu pengguna. Jenis transaksi mengikuti categories.type; tidak ada kolom type duplikat di tabel ini.

| Kolom | Tipe MySQL | PK / FK | Null? | Default | Index / unique | Fungsi |
| --- | --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED AUTO_INCREMENT | PK | Tidak | Otomatis | PRIMARY KEY | Identitas transaksi dan pemecah urutan tanggal sama. |
| user_id | BIGINT UNSIGNED | FK → users.id | Tidak | — | Awalan transactions_user_date_id_index; FK | Pemilik transaksi; semua kueri dibatasi dengannya. |
| category_id | BIGINT UNSIGNED | Bagian FK komposit → categories(id, user_id) | Tidak | — | transactions_category_user_index | Kategori transaksi. |
| amount | DECIMAL(15,2) | — | Tidak | — | CHECK transactions_amount_positive_check | Nominal tepat dua tempat desimal, lebih besar dari nol. Maksimum 9,999,999,999,999.99. |
| transaction_date | DATE | — | Tidak | — | transactions_user_date_id_index | Tanggal kejadian; bukan tanggal setelah hari ini Asia/Jakarta. |
| note | TEXT | — | Ya | NULL | — | Catatan opsional. Batas teks produk belum ditetapkan. |
| created_at | TIMESTAMP | — | Ya | NULL | — | Waktu baris dibuat. |
| updated_at | TIMESTAMP | — | Ya | NULL | — | Waktu baris diubah. |

| Constraint / index | Jenis | Kolom / aturan | Tujuan |
| --- | --- | --- | --- |
| transactions_user_id_foreign | FOREIGN KEY | user_id → users.id; ON DELETE RESTRICT | Mencegah transaksi tanpa pemilik. |
| transactions_category_user_foreign | FOREIGN KEY komposit | (category_id, user_id) → categories(id, user_id); ON DELETE RESTRICT | Memastikan kategori dan transaksi milik pengguna sama; melindungi kategori yang dipakai. |
| transactions_category_user_index | INDEX | (category_id, user_id) | Memenuhi kebutuhan indeks FK komposit dan pemeriksaan pemakaian kategori. |
| transactions_user_date_id_index | INDEX | (user_id, transaction_date, id) | Daftar pengguna, filter tanggal, dashboard bulanan, urutan transaksi. |
| transactions_amount_positive_check | CHECK | amount > 0 | Menolak nol/negatif; ditegakkan pada MySQL 8.0.16+. |

## Catatan MySQL dan indeks pencarian

MySQL DECIMAL(15,2) adalah fixed-point exact. Aplikasi tetap memvalidasi nilai teks sebelum simpan agar nominal lebih besar dari nol dan maksimal dua angka desimal; strict SQL mode pada konfigurasi MySQL membantu menolak nilai di luar rentang. Versi server belum diperiksa. CHECK constraint di bawah MySQL 8.0.16 tidak ditegakkan, sehingga validasi aplikasi tetap wajib.

InnoDB mensyaratkan indeks kolom FK dan referenced key. Karena itu categories memiliki UNIQUE (id, user_id), sedangkan transactions memiliki indeks berurutan (category_id, user_id). Tipe dan signedness kolom pasangan harus sama persis.

Untuk daftar/dashboard, transactions_user_date_id_index dimulai dengan user_id dan transaction_date. Untuk pencarian catatan, user_id mempersempit pemindaian ke transaksi milik satu pengguna, lalu teks diperiksa. B-tree tidak mempercepat LIKE '%kata%'; batas performa 2.000 transaksi per pengguna belum memerlukan FULLTEXT. Nama kategori dapat dicari setelah join melalui id, dengan categories_user_name_index membantu query nama per pengguna.

## Tabel infrastruktur yang sudah ada

Migrasi kerangka juga membuat password_reset_tokens, sessions, serta tabel cache dan antrean. Itu infrastruktur Laravel yang sudah ada, bukan tabel domain tambahan. Tabel saldo, laporan, dan target tabungan tidak termasuk MVP.
