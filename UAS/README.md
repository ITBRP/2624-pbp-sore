# Petunjuk UAS

**Inventaris dan Penjualan · Sore · PBP 2026**  
23 fitur untuk 23 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-sore/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Gunakan branch awal `master`. Nama branch tugas tercantum di setiap Issue.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di phpMyAdmin buat **database kosong** `uas_pbp26_sr` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Salin `fe/assets/env-contoh.js` menjadi `fe/assets/env.js` tanpa mengubah isinya. Salin `be/assets/env-contoh.php` menjadi `be/assets/env.php`. Sesuaikan hanya bila MySQL berbeda dari XAMPP standar. Pertahankan konfigurasi lokal yang sudah cocok.
4. Buka `UAS/install.php` sekali, termasuk untuk proyek lama. Installer menambahkan tabel token tanpa menghapus data. Gunakan akun latihan awal `admin` / `admin` atau sandi yang sudah diubah.
5. Buka **Data master → Kategori Barang**. Cari Alat tulis, tambah Elektronik, ubah, cetak PDF dan hapus data latihanmu. Gunakan alamat server yang sama selama latihan.

## Login manual di Postman

Buka `UAS/petunjuk.html#postman` lewat Apache untuk melihat URL lengkap sesuai komputer kamu. Buat request sendiri di setiap tab Postman.

1. **POST `be/auth/login.php` · tanpa token**. Pilih **No Auth**. Di **Body → form-data**, buat dua baris Text untuk `username` dan `password`. Nilai awal keduanya `admin`. Klik **Send** dan salin nilai `data.token` tanpa tanda petik. [Isian login](acuan/postman-login.jpg) · [Nilai token yang disalin](acuan/postman-respons.jpg).
2. **GET `be/auth/status.php` · wajib login**. Di tab baru, pilih **Authorization → Bearer Token**. Tempel nilai tadi ke **Token** tanpa mengetik kata Bearer. Klik **Send**. Pastikan HTTP 200 dan `masuk` bernilai `true`. [Kolom Bearer Token](acuan/postman-token.jpg) · [Hasil pemeriksaan](acuan/postman-status.jpg).
3. **API tugas · wajib login**. Buat request baru sesuai metode dan endpoint di Issue. Pasang Bearer Token pada setiap request. Isi Params dan Body sesuai kartu, lalu cocokkan hasilnya. Coba **No Auth** untuk menguji penolakan HTTP 401.
4. **POST `be/auth/logout.php` · wajib login**. Kirim dengan token tanpa Body. Token yang sudah dipakai logout atau berumur 8 jam harus diganti dengan hasil login baru.

Token pada gambar sudah dicabut. Gunakan token sendiri dan rahasiakan selama pengujian.

Di API pribadi gunakan `../../assets/cek-token.php` untuk memperoleh `$pengguna_id`. Frontend mengirim token otomatis pada permintaan jQuery ke `base_url`. Konfigurasi standar tidak perlu diedit. Khusus dua server lokal berbeda, isi `uasBackend` di salinan `env.js` dengan URL lengkap folder API berakhiran `/be/`. Frontend dan backend sama-sama menggunakan Apache dan PHP.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Buat folder dan file sesuai Issue. Setelah membuat `fe/…/baca.html`, muat ulang aplikasi agar menu muncul. Tambahkan file aksi pada folder fitur yang sama.
- Gunakan checklist pengerjaan dan pengujian di setiap Issue. Samarkan data pribadi, token dan sandi. Tiap Issue berbobot 25% dari paket individu.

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


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa token.
