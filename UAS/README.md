# Petunjuk UAS

**Inventaris dan Penjualan · Sore · PBP 2026**  
23 fitur untuk 23 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-sore/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Pastikan pekerjaan lokal aman. Dari repo kelas jalankan `git fetch origin`, `git switch master` lalu `git pull --ff-only origin master`. Untuk salinan baru di htdocs gunakan `git clone -b master https://github.com/ITBRP/2624-pbp-sore.git`.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di phpMyAdmin buat **database kosong** `uas_pbp26_sr` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Baca `petunjuk.html` di folder aplikasi melalui server PHP lokal. XAMPP standar memakai MySQL di `127.0.0.1:3306` dengan pengguna `root` dan sandi kosong. Bila berbeda, salin `be/assets/env-contoh.php` menjadi `be/assets/env.php` lalu sesuaikan. Untuk PHP di host dan MySQL Docker gunakan port yang dipublikasikan, misalnya 952. Untuk PHP dalam container lihat bagian Docker di petunjuk.
   URL lengkap frontend mengikuti protokol, host, port dan folder halaman. Tidak perlu mengatur alamat API manual.
4. Buka `install.php` dari tautan di petunjuk sekali untuk memasang tabel, data contoh dan akun latihan. Masuk ke aplikasi memakai `admin` / `admin`. Sandi admin yang sudah ada tetap berlaku. Hanya untuk latihan di komputer yang menjalankan server.
5. Buka **Data master → Kategori Barang**. Cari Alat tulis, tambah Elektronik, ubah, cetak PDF dan hapus data latihanmu. Gunakan alamat server yang sama selama latihan.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Buat folder dan file sesuai Issue. Setelah membuat `fe/…/baca.html`, muat ulang aplikasi agar menu muncul. Tambahkan file aksi pada folder fitur yang sama.
- Gunakan satu branch dan satu PR ke `master` untuk tiap Issue. Cantumkan kode, nomor Issue dan hasil uji. Samarkan data pribadi, cookie dan sandi. Tiap Issue berbobot 25% dari paket individu.

### Alur pengerjaan

Keempat tugas boleh diselesaikan dalam satu hari. Gunakan API baca untuk menampilkan data, kemudian hubungkan API aksi dengan formulir atau cetakan. Uji hasilnya bersama sebelum menyerahkan PR. Gunakan data latihan untuk penghapusan.

Pilih **Pengujian API mahasiswa → Cek API baca** di beranda untuk memeriksa bentuk respons. Bandingkan isinya dengan data sumber dan contoh JSON di Issue.

| Prioritas | API baca | Tampilan baca | API aksi | Tampilan aksi |
|---|---|---|---|---|
| 1. Akun | SR-001 – SR-002 | SR-024 – SR-025 | SR-047 – SR-048 | SR-070 – SR-071 |
| 2. Barang dan pemasok | SR-003 – SR-009 | SR-026 – SR-032 | SR-049 – SR-055 | SR-072 – SR-078 |
| 3. Stok dan penjualan | SR-010 – SR-016 | SR-033 – SR-039 | SR-056 – SR-062 | SR-079 – SR-085 |
| 4. Laporan dan ringkasan | SR-017 – SR-023 | SR-040 – SR-046 | SR-063 – SR-069 | SR-086 – SR-092 |

**Uji penerimaan akhir** · Pilih barang dan pemasok. Terima 10 buku tulis, lalu jual 2 buku seharga Rp8.000 per unit. Dari pembayaran Rp20.000, cek kembalian Rp4.000. Stok naik bersih 8 dan omzet bertambah Rp16.000.


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa sesi.
