# Stok Barang

Aplikasi web untuk mencatat stok barang: barang masuk, barang keluar, dan status ketersediaan. Dibuat sebagai tugas akhir dengan HTML5, CSS3 native, PHP native tanpa framework, dan MySQL (MySQLi).

## Fitur

- **Autentikasi**: register, login, dan logout memakai `$_SESSION`. Password disimpan dengan `password_hash()` dan dicek dengan `password_verify()`.
- **Data terpisah per akun**: tiap akun hanya melihat dan mengubah kategori, barang, dan transaksinya sendiri. Saat mendaftar, akun otomatis mendapat lima kategori awal.
- **CRUD barang**: tambah, lihat, ubah, dan hapus barang, lengkap dengan foto.
- **CRUD kategori**: tambah, ubah, dan hapus kategori. Kategori yang masih dipakai barang tidak bisa dihapus.
- **Relasi tabel**: `barang` terhubung ke `kategori` dan `users`, `transaksi` terhubung ke `barang`.
- **Pencatatan stok**: stok masuk dan keluar dengan tanggal dan keterangan. Stok keluar tidak boleh melebihi stok tersedia.
- **Status ketersediaan**: *Tersedia* (stok lebih dari 5), *Menipis* (stok 1 sampai 5), *Habis* (stok 0).
- **Statistik dashboard**: jumlah jenis barang, total stok, masuk dan keluar bulan ini, barang menipis dan habis, serta grafik batang 6 bulan terakhir.
- **Pencarian dan filter**: cari nama barang dengan `LIKE`, filter berdasarkan kategori. Riwayat transaksi bisa difilter berdasarkan barang, jenis, dan rentang tanggal.
- **Upload gambar**: foto barang dengan validasi ekstensi (jpg, jpeg, png, gif), ukuran maksimal 2 MB, dan pengecekan isi file sebagai gambar.
- **Tampilan**: tema gelap dan terang (pilihan tersimpan di browser), menu hamburger di layar kecil, tabel yang berubah menjadi blok di HP.

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Frontend | HTML5 semantik (`header`, `nav`, `main`, `section`, `footer`), CSS3 native dengan Flexbox dan Grid, media queries untuk desktop dan HP, JavaScript biasa untuk menu, tema, dan dialog |
| Backend | PHP native tanpa framework |
| Database | MySQL lewat MySQLi |
| Font | Fraunces dan DM Sans, disimpan lokal di `assets/fonts/` (lisensi SIL OFL) |

Tidak memakai framework CSS seperti Bootstrap atau Tailwind.

## Struktur Folder

```
project-stock/
├── assets/
│   ├── fonts/          font lokal
│   ├── upload/         foto barang
│   ├── menu.js         menu hamburger
│   ├── rupiah.js       format titik ribuan pada input harga
│   ├── style.css
│   └── tema.js         tema terang dan gelap
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── config/
│   ├── auth.php        penjaga sesi untuk halaman terkunci
│   ├── header.php      header dan menu bersama
│   ├── helpers.php     escape output, token CSRF, validasi upload, fungsi bantu
│   └── koneksi.php     koneksi database
├── pages/
│   ├── dashboard.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   ├── transaksi.php
│   ├── kategori.php
│   └── edit_kategori.php
├── database.sql
└── index.php
```

## Cara Menjalankan

Kebutuhan: XAMPP (Apache dan MySQL) atau lingkungan sejenis.

1. Letakkan folder proyek di `C:\xampp\htdocs\`, misalnya `C:\xampp\htdocs\project-stock\`.
2. Buka XAMPP Control Panel, lalu start **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu pilih file `database.sql`. Database `db_stok` terbuat otomatis beserta semua tabelnya.
4. Cek `config/koneksi.php`. Pengaturan bawaan XAMPP:
   ```php
   $conn = mysqli_connect("localhost", "root", "", "db_stok", 3306);
   ```
   Kalau MySQL berjalan di port lain atau root memakai password, sesuaikan di baris itu. Cara mengetahui dan mengubah port ada di bagian [Mengatur Port](#mengatur-port) di bawah.
5. Buka `http://localhost/project-stock/` di browser.
6. Belum ada akun bawaan. Buka halaman **Register**, buat akun, lalu login. Akun baru langsung mendapat lima kategori awal: Bahan Pokok, Elektronik, Furniture, Alat Tulis, dan Barang Pengemasan.

Kalau mengimpor ulang ke database yang sudah ada, hapus dulu database `db_stok` lama.

## Mengatur Port

Port adalah "pintu" yang dipakai Apache (web) dan MySQL (database). Bawaan XAMPP: Apache **80** dan MySQL **3306**. Kalau komputermu memakai port lain, aplikasi ini tetap jalan setelah dua hal disamakan: alamat di browser untuk Apache, dan satu angka di `config/koneksi.php` untuk MySQL.

### Cara mengetahui port yang dipakai

- Di **XAMPP Control Panel**, angka port tampil di sebelah nama modul (kolom *Port(s)*) saat modul berjalan.
- Untuk MySQL, bisa juga dicek di phpMyAdmin: tab **SQL**, jalankan `SHOW VARIABLES LIKE 'port';`

### Port MySQL berbeda (misalnya 3307)

Ini yang paling sering membuat koneksi gagal. Tidak perlu mengubah XAMPP, cukup sesuaikan aplikasi:

1. Buka `config/koneksi.php`.
2. Ubah angka terakhir (argumen kelima) sesuai port MySQL-mu:
   ```php
   $conn = mysqli_connect("localhost", "root", "", "db_stok", 3307);
   ```
3. Simpan, lalu muat ulang halaman.

Kalau kamu ingin **mengubah** port MySQL di XAMPP itu sendiri, misalnya karena bentrok dengan MySQL lain:

1. Di XAMPP Control Panel, klik **Config** pada baris MySQL, lalu pilih **my.ini**.
2. Cari `port=3306`. Ada dua tempat, di bagian `[client]` dan `[mysqld]`. Ubah **keduanya** menjadi angka yang sama, misalnya `port=3307`.
3. Simpan, lalu **Stop** dan **Start** MySQL.
4. Samakan angka di `config/koneksi.php` seperti langkah di atas.
5. Kalau phpMyAdmin tidak bisa masuk setelah itu, buka `C:\xampp\phpMyAdmin\config.inc.php` dan tambahkan satu baris di bawah baris `host`:
   ```php
   $cfg['Servers'][$i]['port'] = '3307';
   ```

### Port Apache berbeda (misalnya 8080)

Dipakai kalau port 80 sudah dipakai program lain (misalnya Skype atau IIS) dan Apache gagal start:

1. Klik **Config** pada baris Apache, lalu pilih **httpd.conf**.
2. Ubah `Listen 80` menjadi `Listen 8080`.
3. Ubah `ServerName localhost:80` menjadi `ServerName localhost:8080`.
4. Simpan, lalu **Stop** dan **Start** Apache.
5. Buka aplikasi dengan menyertakan port: `http://localhost:8080/project-stock/`

Port Apache tidak perlu ditulis di kode PHP. Hanya alamat di browser yang berubah.

## Masalah Umum

| Pesan atau gejala | Penyebab | Penyelesaian |
|---|---|---|
| `Connection refused` | MySQL belum menyala, atau port di `koneksi.php` tidak sama dengan port MySQL | Start MySQL di XAMPP, lalu cocokkan port |
| `Access denied for user 'root'` | Root memakai password, atau yang tersambung adalah MySQL lain | Isi password di argumen ketiga `mysqli_connect`, atau cek port seperti di atas |
| `Unknown database 'db_stok'` | `database.sql` belum diimpor | Impor lewat phpMyAdmin |
| `Table ... doesn't exist` atau `Unknown column 'id_user'` | Database lama dari versi sebelumnya | Hapus database `db_stok`, lalu impor ulang `database.sql` |
| `404 Not Found` | Nama folder di alamat tidak sama dengan nama folder di `htdocs` | Cocokkan, perhatikan spasi (`%20`) dan huruf |
| Apache gagal start, "Port 80 in use" | Port 80 dipakai program lain | Ubah port Apache seperti di atas |
| Upload foto gagal | Folder `assets/upload/` tidak ada | Buat folder itu (atau pastikan `.gitkeep` ikut ter-clone) |
| Tampilan polos tanpa gaya | `assets/style.css` tidak terbaca | Tekan `Ctrl+F5`, cek tab Network di browser |

## Struktur Database

| Tabel | Kolom utama |
|---|---|
| `users` | `id`, `username`, `password` (hash) |
| `kategori` | `id`, `id_user`, `nama_kategori` (unik per akun) |
| `barang` | `id`, `id_user`, `nama_barang`, `id_kategori`, `stok`, `harga`, `gambar` |
| `transaksi` | `id`, `id_barang`, `jenis` (masuk atau keluar), `jumlah`, `tanggal`, `keterangan` |

Stok hanya berubah lewat transaksi, jadi angka stok selalu sesuai dengan riwayat. Saat barang ditambah dengan stok awal, stok itu otomatis tercatat sebagai transaksi masuk pertama. Penghapusan akun ikut menghapus kategori, barang, dan transaksinya (`ON DELETE CASCADE`).

## Keamanan

- **SQL Injection**: semua query yang membawa input memakai prepared statement.
- **XSS**: semua output dibungkus `htmlspecialchars()` lewat fungsi `e()`.
- **Password**: disimpan sebagai hash, tidak pernah sebagai teks asli.
- **Sesi**: halaman di folder `pages/` dijaga `config/auth.php`. ID sesi diperbarui saat login.
- **Kepemilikan data**: setiap query ke `kategori`, `barang`, dan `transaksi` dibatasi `id_user` akun yang login, jadi akun lain tidak bisa melihat, mengubah, atau menghapus datanya.
- **CSRF**: form tambah, ubah, dan hapus di dalam aplikasi memakai token.
- **Upload**: ekstensi, ukuran, dan isi file dicek. File disimpan dengan nama acak. Folder upload menolak eksekusi file PHP lewat `.htaccess`.
- **Pesan login**: pesan error tidak membedakan username salah atau password salah.

## Catatan

- Foto contoh tidak ikut repositori. Folder `assets/upload/` tetap ada lewat file `.gitkeep` dan `.htaccess`.
- Untuk penggunaan di server sungguhan, buat user database khusus dengan password, jangan memakai `root` tanpa password.

