# Petunjuk UAS

**Inventaris dan Penjualan · Sore · PBP 2026**

## 1. Instalasi proyek

Jalankan Apache dan MySQL di XAMPP (PHP 8.0+). Letakkan [repo kelas](https://github.com/ITBRP/2624-pbp-sore) versi terbaru `master` di `htdocs`. Di phpMyAdmin, buat database kosong `uas_pbp26_sr` dengan `utf8mb4` atau gunakan database proyek yang sudah ada.

## 2. Konfigurasi proyek

1. Di `UAS/fe/assets/`, salin `env-contoh.js` menjadi `env.js`. Untuk XAMPP standar, cukup salin.
2. Di `UAS/be/assets/`, salin `env-contoh.php` menjadi `env.php`. Sesuaikan bila koneksi MySQL atau nama database berbeda. Pertahankan konfigurasi yang sudah berfungsi.
3. Buka `UAS/install.php` lewat Apache. Installer menambahkan tabel yang belum ada tanpa menghapus data atau mengganti sandi lama.

## 3. Login

### Frontend

Masuk lewat halaman `UAS/` dengan akun awal `admin` / `admin` atau sandi terbaru. Template mengirim token otomatis saat memanggil API dengan jQuery dan `base_url`.

### Login manual di Postman

Buka `UAS/petunjuk.html#postman` lewat Apache untuk melihat URL lengkap di komputer kamu. Login di browser terpisah dari Postman.

**Saat membuat endpoint**, letakkan kode berikut di awal setiap file PHP sesuai struktur folder pada card, misalnya `UAS/be/akun/profil/baca.php`.

```php
<?php
require_once __DIR__ . '/../../assets/cek-token.php';
```

Folder `be` tidak otomatis melindungi file baru. `cek-token.php` memeriksa token dan menyediakan `$pengguna_id` jika valid. Tanpa token, `GET be/auth/status.php` mengembalikan **401 Unauthorized** dengan pesan “Silakan masuk kembali.”

1. **Login tanpa token**. Kirim `POST be/auth/login.php` dengan **No Auth**. Di **Body → form-data**, isi `username` dan `password` sebagai Text. Klik **Send**, lalu salin nilai `data.token` tanpa tanda petik. [Isian login](acuan/postman-login.jpg) · [Token yang disalin](acuan/postman-respons.jpg)
2. **Pasang token pada setiap request**. Buat `GET be/auth/status.php`. Pilih **Authorization → Bearer Token** dan tempel nilainya di **Token** tanpa awalan Bearer. Klik **Send**. Hasilnya **200 OK** dan `masuk` bernilai `true`. [Kolom Token](acuan/postman-token.jpg) · [Hasil login](acuan/postman-status.jpg)

Pakai token hasil login sendiri pada setiap endpoint sesuai card. Setelah logout atau lewat 8 jam, login kembali dan ganti token lama.
