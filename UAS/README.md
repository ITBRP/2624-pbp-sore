# Petunjuk UAS

**Inventaris dan Penjualan · Sore · PBP 2026**

## 1. Instalasi proyek

1. Jalankan Apache dan MySQL di XAMPP (PHP 8.0+).
2. Simpan folder [repo kelas](https://github.com/ITBRP/2624-pbp-sore) di `htdocs`. Gunakan branch `master` yang terbaru.
3. Di phpMyAdmin, buat database kosong `uas_pbp26_sr` dengan `utf8mb4`. Kalau database proyek sudah ada, pakai yang lama.

## 2. Konfigurasi proyek

Kalau kedua file env sudah ada dan aplikasi bisa berjalan, langsung ke langkah 3 di bawah ini.

1. **Frontend** · Buka `UAS/fe/assets/`. Copy `env-contoh.js`, lalu paste di folder yang sama dengan nama `env.js`. Isinya tidak perlu diubah.
2. **Backend** · Buka `UAS/be/assets/`. Copy `env-contoh.php`, lalu paste di folder yang sama dengan nama `env.php`. Edit `env.php` hanya kalau nama database atau koneksi MySQL berbeda.
3. Buka `UAS/install.php` lewat Apache untuk membuat tabel dan akun awal. Kalau sudah pernah install, data dan password lama tetap tersimpan.

## 3. Login

### Frontend

Buka `UAS/`. Isi username dan password dengan `admin`, lalu klik **Masuk**. Kalau password sudah diganti, pakai password terbaru. Aplikasi otomatis mengirim token saat kamu memanggil API dengan jQuery dan `base_url`.

### Login manual di Postman

Untuk mengetes API, kamu perlu login di Postman meskipun sudah login di browser. Buka `UAS/petunjuk.html#postman` lewat Apache untuk melihat URL lengkap di komputer kamu.

> [!IMPORTANT]
> **<ins>Setiap endpoint yang kamu buat wajib memeriksa token.</ins>**
> Di awal setiap file PHP untuk endpoint di card, panggil `cek-token.php` seperti ini.

```php
<?php
require_once __DIR__ . '/../../assets/cek-token.php';
```

Tanpa kode ini, endpoint baru tidak memeriksa token. Kalau token valid, `$pengguna_id` berisi ID akun yang login.

Kalau kamu mengirim `GET be/auth/status.php` dengan **No Auth**, API menganggap kamu belum login. Hasilnya **401 Unauthorized**.

1. **Login** · Pilih `POST be/auth/login.php` dan **No Auth**. Buka **Body → form-data**. Isi `username` dan `password` seperti saat login di aplikasi, lalu klik **Send**. [Lihat isian login](acuan/postman-login.jpg)
2. **Copy token di baris 7 tanpa tanda kutip.** [Lihat hasil login](acuan/postman-respons.jpg)
3. **Paste token** · Buka tab baru dan pilih `GET be/auth/status.php`. Buka **Authorization → Bearer Token**. Paste token di kolom **Token**, lalu klik **Send**. Kalau muncul **200 OK** dan `"masuk": true`, berarti kamu sudah login. [Lihat kolom Token](acuan/postman-token.jpg) · [Lihat hasilnya](acuan/postman-status.jpg)

> [!IMPORTANT]
> **<ins>Setiap request ke endpoint di card wajib memakai Bearer Token.</ins>**
> Gunakan metode dan URL sesuai card. Seperti pada contoh `status.php`, buka **Authorization → Bearer Token**, lalu paste token di kolom **Token**.

Setelah logout atau lewat 8 jam, login lagi untuk mendapatkan token baru.
