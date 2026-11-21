# ERD Basis Data MVP FinTrack

Dokumen ini menggambarkan rancangan logis yang disetujui untuk basis data utama MySQL. Rancangan belum diterapkan sebagai migration atau perubahan database.

## Status database dan konfigurasi

- **Database utama yang disetujui:** MySQL.
- **Status runtime saat pemeriksaan terakhir:** Laravel masih mengembalikan SQLite sebagai koneksi aktif. MySQL belum dikonfirmasi aktif atau terhubung. Konfigurasi tidak diubah.
- **Storage engine rancangan:** InnoDB, agar transaksi dan foreign key ditegakkan.
- **Charset/collation rancangan:** utf8mb4 dan utf8mb4_unicode_ci. Konfigurasi MySQL Laravel telah menyediakan charset/collation tersebut dan strict mode, tetapi server MySQL belum diverifikasi.
- **Waktu:** konfigurasi aplikasi aktif UTC; target bisnis adalah Asia/Jakarta. Rancangan mengikuti target tanpa mengubah kode.

Kolom MySQL untuk ID dan foreign key menggunakan BIGINT UNSIGNED yang cocok satu sama lain. Tipe string memakai utf8mb4. Check constraint mensyaratkan MySQL 8.0.16 atau lebih baru; versi server belum diketahui, sehingga validasi aplikasi tetap wajib.

## Diagram ER

~~~mermaid
erDiagram
    USERS ||--o{ CATEGORIES : "memiliki"
    USERS ||--o{ TRANSACTIONS : "mencatat"
    CATEGORIES ||--o{ TRANSACTIONS : "mengelompokkan"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "nullable"
        varchar password
        varchar remember_token "nullable"
        varchar pending_email UK "nullable"
        char pending_email_token_hash UK "nullable"
        timestamp pending_email_expires_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    CATEGORIES {
        bigint id PK
        bigint user_id FK
        varchar name
        varchar type
        boolean is_active
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        decimal amount
        date transaction_date
        text note "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
~~~

FK transaksi kategori bersifat komposit: **transactions (category_id, user_id) → categories (id, user_id)**. Tabel categories memiliki UNIQUE (id, user_id) sebagai referenced key.

| Relasi | Kardinalitas | Makna |
| --- | --- | --- |
| users ke categories | Satu ke nol atau banyak | Satu akun memiliki kategori pribadi; pendaftaran sukses menyiapkan delapan kategori bawaan. |
| users ke transactions | Satu ke nol atau banyak | Satu akun dapat belum memiliki transaksi atau memiliki banyak transaksi. |
| categories ke transactions | Satu ke nol atau banyak | Satu kategori dapat belum dipakai atau dipakai banyak transaksi; setiap transaksi wajib memakai satu kategori. |

## Keputusan rancangan

- Jenis transaksi disimpan hanya di categories.type sebagai income atau expense. Transaksi mengikuti jenis kategorinya; type kategori tidak dapat diubah setelah dibuat.
- categories dan transactions menyimpan user_id. FK komposit memastikan transaksi hanya memakai kategori milik pengguna yang sama. Kueri aplikasi tetap menyaring user_id pengguna yang sedang login.
- Kategori bawaan adalah delapan baris biasa milik akun, dibuat dalam transaksi yang sama dengan akun. Kategori nonaktif tetap terlihat pada transaksi lama.
- Semua FK menggunakan ON DELETE RESTRICT. Kategori yang masih dipakai dan akun yang masih mempunyai data tidak dapat dihapus secara tidak sengaja.
- Tidak ada tabel saldo. Dashboard menjumlahkan transaksi pengguna pada bulan kalender Asia/Jakarta; saldo adalah pemasukan dikurangi pengeluaran. Lima transaksi terbaru diurutkan transaction_date menurun lalu id menurun.
- amount menggunakan MySQL DECIMAL(15,2), bukan FLOAT atau DOUBLE. MySQL menyimpan DECIMAL sebagai fixed-point exact. Validasi aplikasi tetap menolak nominal nol/negatif dan lebih dari dua desimal.
- Tabel domain menggunakan InnoDB. MySQL memerlukan indeks pada kolom FK dan referenced key; indeks komposit yang dirancang untuk kebutuhan itu dijabarkan dalam kamus data.
- Pencarian catatan dengan pola substring tidak dapat memakai B-tree secara efektif. Indeks user/date mempersempit transaksi pengguna; pencarian kategori memakai relasi kategori. Target 2.000 transaksi per akun belum memerlukan FULLTEXT.

## Zona waktu

transaction_date bertipe DATE dan tidak menyimpan jam. Aplikasi membandingkan tanggal dengan hari ini menurut Asia/Jakarta; bulan dashboard juga memakai batas bulan Asia/Jakarta. Konfigurasi aplikasi saat ini UTC dan perlu diselaraskan pada tahap implementasi, bukan dalam pekerjaan dokumentasi ini.

## Referensi MySQL

[DECIMAL fixed-point](https://dev.mysql.com/doc/refman/8.4/en/fixed-point-types.html), [foreign key dan indeks](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html), [CHECK constraint](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html), [InnoDB](https://dev.mysql.com/doc/refman/8.4/en/innodb-introduction.html).
