# SIPEDOK

SIPEDOK (Sistem Pelacakan Permohonan Dokumen Administrasi) adalah aplikasi web berlapis untuk pengajuan dan pelacakan dokumen publik serta pengelolaan permohonan oleh Petugas dan Administrator.

## Struktur

- `index.html`, `ajukan.html`, `lacak.html`, `login.html`, `admin.html` — antarmuka per halaman.
- `css/style.css` — desain responsif Dark Chocolate-Brown & Warm Cream.
- `js/api.js` — Data Access Layer, wrapper komunikasi HTTP.
- `js/domain.js` — Domain Layer, status, sanitasi tampilan, dan validasi berkas.
- `js/{beranda,ajukan,lacak,login,admin}.js` — Presentation Layer tiap halaman (logika beranda berada langsung pada HTML statis).
- `api/config.php` — koneksi PDO, sesi, respons JSON, dan validasi penyimpanan unggahan.
- `api/auth.php`, `api/permohonan.php`, `api/users.php`, `api/file.php` — endpoint aplikasi.
- `database/schema.sql` — skema dan data uji awal.
- `uploads/` — penyimpanan berkas yang diunggah.

## Instalasi di Laragon

1. Letakkan folder yang berisi `index.html` dan `api/` di bawah `C:\laragon\www\`.
2. Jalankan Apache dan MySQL melalui Laragon.
3. Buka HeidiSQL atau phpMyAdmin, lalu impor `database/schema.sql`. Skema membuat database `sipedok_db`, tabel, akun uji, dan tiga permohonan contoh.
4. Nilai koneksi bawaan adalah host `127.0.0.1`, database `sipedok_db`, user `root`, tanpa kata sandi. Jika konfigurasi MySQL berbeda, atur environment `SIPEDOK_DB_HOST`, `SIPEDOK_DB_NAME`, `SIPEDOK_DB_USER`, dan `SIPEDOK_DB_PASSWORD` pada proses Apache.
5. Pastikan PHP mengaktifkan ekstensi `pdo_mysql`, `fileinfo`, dan `mbstring`. Untuk unggahan 2 MB, gunakan `upload_max_filesize = 2M` atau lebih dan `post_max_size = 3M` atau lebih pada `php.ini`; restart Apache setelah mengubahnya.
6. Pastikan Apache dapat menulis ke folder `uploads/`.
7. Jika folder tersebut bernama `sipedok-layered-app-v2`, buka `http://localhost/sipedok-layered-app-v2/`. Pada workspace ini, folder aplikasi berada di subfolder bernama sama, sehingga URL-nya `http://localhost/sipedok-layered-app-v2/sipedok-layered-app-v2/`.

## Akun uji

- Petugas: `petugas` / `123456`
- Administrator: `admin` / `123456`

Ganti kata sandi contoh segera setelah instalasi pada penggunaan nyata. Akun tambahan dibuat dari dashboard Administrator dengan kata sandi minimal 8 karakter.

## Alur fitur

- Pemohon mengajukan tanpa login lalu menyimpan nomor tiket.
- Halaman lacak menampilkan status, catatan petugas, dan linimasa. Unggah revisi tersedia hanya saat status `Perlu Revisi`.
- Petugas/Admin masuk melalui `login.html`, memfilter tiket, melihat berkas melalui endpoint sesi-terproteksi, dan mengubah status.
- Kelola pengguna hanya tersedia untuk Administrator. API tetap memeriksa sesi dan peran di server.
- Berkas divalidasi pada browser dan server berdasarkan ekstensi, MIME, serta batas 2 MB. Nomor tiket mengikuti format `TIK-2026-XXXX`.

## Catatan keamanan

`admin.html` adalah dokumen statis sehingga konten kerangkanya dikirim browser; data dan tindakan operasionalnya dilindungi endpoint PHP berbasis sesi. Jangan menaruh data rahasia di HTML statis. Untuk deployment publik, gunakan HTTPS, konfigurasi database dengan kredensial terbatas, ganti akun contoh, dan tinjau kebijakan retensi unggahan.
