# FinTrack — konteks untuk AI

Dokumen ini menggambarkan kode yang ada saat 15 Desember 2026. Jangan menganggap daftar “belum dikerjakan” sebagai spesifikasi yang sudah disetujui untuk langsung dibangun.

## 1. Ringkasan dan teknologi

FinTrack adalah aplikasi pencatatan keuangan pribadi, bukan pemroses pembayaran bank. Saldo negatif diperbolehkan.

- PHP 8.3, Laravel 13.17, Laravel Breeze, Pest 4, Pint.
- MySQL untuk aplikasi (koneksi dari `.env`). Tes memakai SQLite `:memory:` lewat `phpunit.xml`.
- Blade, Alpine.js, Vite. Tailwind CSS 3 lewat `@tailwind` di `resources/css/app.css` dan `tailwind.config.js`. Paket `@tailwindcss/vite` terpasang, tetapi bukan pipeline CSS yang dipakai.
- Font Inter. Ikon SVG di `resources/views/components/icon.blade.php`.

## 2. Arsitektur yang penting

- Route web: `routes/web.php` dan `routes/auth.php`. Tidak ada API resource.
- Controller: `AccountController`, `TransactionController`, `CategoryController`, `DashboardController`, `ProfileController`, plus auth Breeze.
- Model: `User`, `Account`, `Category`, `Transaction`, `Transfer`.
- Policy: `AccountPolicy`, `TransactionPolicy`, `CategoryPolicy`. Tidak ada policy transfer.
- `UserObserver` membuat kategori bawaan bahasa Indonesia dan satu akun Kas saat pengguna dibuat. Penghapusan pengguna menghapus transfer lalu transaksi lebih dulu, supaya foreign key `restrict` tidak menahan penghapusan.
- `Transaction` dan `Account` (juga `Category` dan `Transfer`) membatasi route binding ke pengguna yang sedang login.
- Nominal lewat `App\Support\Rupiah` (sen integer, format `Rp 1.025,50`).
- Tidak ada service layer terpisah untuk saldo. Saldo akun dihitung di `Account::runningBalance()`.

## 3. Design system dan UI

- Token di `tailwind.config.js`: canvas `#F5F6F8`, ink `#20252D`, aksen biru (`accent`), silver, night/panel untuk gelap. Hijau hanya untuk pemasukan atau nilai positif (`income`). Merah untuk pengeluaran (`expense`). Kuning untuk peringatan (`warning`).
- Angka di kartu charcoal memakai varian `bright`, karena latarnya gelap di kedua tema.
- `darkMode: 'class'`. Tema `fintrack-theme` di `localStorage`: terang, gelap, atau sistem. Skrip boot ada di `layouts/partials/theme-boot.blade.php` agar tidak berkedip.
- Desktop (`md+`): sidebar di `layouts/navigation.blade.php`. Mobile: header ringkas dan bottom nav 4 item (Dashboard, Akun, Transaksi, Kategori).
- Komponen yang dipakai: button, card, badge, input, select, toast, empty-state, error-state, loading-state. Target sentuh sekitar 44px (`min-h-11`). Tabel di `lg`, kartu di bawahnya.
- Jangan menambah tombol yang tidak mengarah ke aksi sungguhan.

## 4. Fitur yang sudah ada

- Auth Breeze: daftar, masuk, lupa kata sandi, profil, ganti kata sandi, hapus akun. `User` tidak mengimplementasikan `MustVerifyEmail`, jadi verifikasi email tidak aktif meskipun route-nya ada.
- Kategori: CRUD kecuali show, aktif/nonaktif, hapus hanya jika tidak dipakai transaksi. Nama unik per pengguna dan jenis.
- Akun: daftar, tambah, edit, detail, arsip, pulihkan. Tidak ada route hapus akun. Jenis: `cash`, `bank`, `ewallet`, `other`. Minimal satu akun aktif. Akun berarsip tidak dipakai untuk transaksi atau transfer baru. Riwayat akun arsip tetap bisa dibuka. Edit saldo awal tidak menulis ulang transaksi.
- Transaksi: daftar, tambah, detail, edit, hapus. Jenis berasal dari kategori (`income` atau `expense`), bukan kolom transaksi. Form mewajibkan `account_id`. Judul opsional (maks. 120), keterangan opsional (maks. 1000). Daftar punya pencarian judul/keterangan, filter akun, kategori, jenis, periode, urutan tanggal atau nominal, dan pagination 15 yang mempertahankan query.
- Dashboard: pemasukan, pengeluaran, dan selisih bulan berjalan di `Asia/Jakarta`, plus 5 transaksi terbaru tanpa batas bulan. Variabel view `balance` adalah arus kas bulan itu, bukan jumlah saldo akun.
- Halaman akun dan transaksi memakai `lang/id` dan `lang/en`. Kategori, dashboard, dan sebagian nav masih teks Indonesia tetap. `lang/id/auth.php`, `passwords.php`, dan `validation.php` ada. Tidak ada `lang/en` untuk auth.
- Setiap pengguna baru mendapat akun Kas (`opening_balance` 0) dan kategori bawaan. Pengguna lama sudah di-backfill ke satu akun Kas tanpa mengubah nominal, tanggal, atau kategori transaksi.

## 5. Yang belum ada

- Halaman, route, dan controller transfer. Tabel `transfers` dan model `Transfer` sudah ada. Model menolak akun arsip saat transfer dibuat.
- Peringatan atau konfirmasi sebelum transfer yang membuat saldo negatif. Aturan produk: transfer tetap boleh disimpan setelah konfirmasi.
- Dashboard multi-akun: total saldo akun, arus kas sebagai angka terpisah, dan pemilih periode.
- Analitik, anggaran, tujuan, transaksi berulang, kalender, laporan, wawasan, dan pengalih bahasa di UI.
- Pemilih akun tidak mengubah dashboard.

## 6. Database dan relasi

Jangan mengubah skema tanpa persetujuan.

- `users`: auth Breeze.
- `categories`: `user_id`, `name`, `type` (`income`|`expense`), `is_active`. Unique `(id, user_id)`.
- `accounts`: `user_id` cascade, `name`, `type`, `opening_balance` decimal(15,2), `opening_balance_date`, `archived_at` nullable. Unique `(id, user_id)`.
- `transactions`: `user_id` cascade, `account_id` wajib, `category_id` wajib, `amount` decimal(15,2), `title` nullable, `description` nullable, `transaction_date`. `user_id` tidak fillable; dibuat lewat relasi.
- `transfers`: satu baris per pindah buku, bukan dua transaksi. `user_id`, `from_account_id`, `to_account_id`, `amount`, `title`, `description` nullable, `transfer_date`.
- Foreign key gabungan, `restrictOnDelete`: transaksi ke `(account_id, user_id)` dan `(category_id, user_id)`; transfer ke akun asal dan akun tujuan dengan `user_id`. Tidak ada kolom saldo berjalan.
- Migration akun/transfer: `database/migrations/2026_12_15_164101_add_accounts_and_transfers.php`. `up()` idempoten. Jangan menjalankan `down()` pada database utama.

## 7. Keamanan dan kepemilikan

- Data akun, kategori, transaksi, dan transfer hanya untuk pengguna yang login. Route binding dan policy menolak milik orang lain (binding menghasilkan 404).
- Jangan percaya `user_id` atau `account_id` dari input. Validasi akun: milik pengguna, dan aktif, kecuali edit yang mempertahankan akun arsip yang memang sudah terpasang.
- Kategori pada transaksi harus milik pengguna, jenisnya cocok, dan aktif. Saat edit, kategori yang sudah terpasang boleh tetap meski sudah nonaktif.
- Nominal transaksi: wajib, lebih dari 0, maksimal 2 desimal, batas decimal(15,2).
- Penghapusan akun finansial yang punya riwayat tidak disediakan. Kategori yang masih dipakai tidak dihapus.

## 8. Perhitungan

`Account::runningBalance()`:

saldo awal + pemasukan pada/setelah `opening_balance_date` − pengeluaran pada/setelah tanggal itu + transfer masuk − transfer keluar pada/setelah tanggal itu.

- Aktivitas sebelum tanggal saldo awal tidak dihitung. Aktivitas pada tanggal itu dihitung. Saldo awal bukan transaksi pemasukan.
- Transfer bukan pemasukan atau pengeluaran. Memindahkan dana tidak mengubah jumlah saldo seluruh akun.
- Jangan menyimpan saldo terkini di kolom yang di-update manual.
- Form HTTP mewajibkan akun. Jika `account_id` kosong di luar form (factory atau pemanggilan model), hook `creating` mengisi akun aktif paling awal. Jangan mengandalkan hook itu untuk permintaan pengguna.
- Dashboard tidak memakai `runningBalance()`.

## 9. Bahasa, mata uang, waktu, dan tema

- Locale dan fallback: `id`. Timezone aplikasi: `Asia/Jakarta`.
- Mata uang tampilan: Rupiah, tanpa mata uang lain.
- Tema: terang, gelap, sistem. Kunci `localStorage`: `fintrack-theme`.

## 10. Perintah

Dari root proyek:

- Aplikasi: `php artisan serve`
- Aset: `npm run dev` atau `npm run build`
- Tes: `php artisan test --compact` (atau satu file). Suite terakhir pada tahap integrasi transaksi: 145 tes, 529 assertion, SQLite.
- Gaya PHP setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`
- Migrasi biasa, hanya jika memang ada file baru yang disetujui: `php artisan migrate`

## 11. Aturan untuk AI

- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe`.
- Jangan menghapus data pengguna, transaksi, atau kategori.
- Jangan mengubah skema tanpa persetujuan. Jangan menjalankan `down()` migration akun di MySQL.
- Jangan mengulang audit seluruh proyek tanpa alasan. Baca dokumen ini, lalu hanya file yang tugas itu sentuh.
- Pertahankan perilaku yang sudah lulus tes. Kerjakan satu fitur per tahap.
- Ikuti pola controller, Form Request, policy, dan Blade yang sudah ada. Jangan menambah dependensi tanpa persetujuan.
- Setelah mengubah PHP, jalankan Pint dan tes yang relevan. Setelah mengubah tampilan, jalankan `npm run build` bila aset produksi harus mengikuti. Laporkan file, perilaku, dan hasil verifikasi secara ringkas.
- Tes fitur memakai `RefreshDatabase` pada SQLite memori. Itu tidak menyentuh MySQL `fintrack`.
