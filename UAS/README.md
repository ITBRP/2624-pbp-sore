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
- Selama M1, uji API dengan sesi login. Buat sendiri folder fitur dan file PHP sesuai Issue. Pemeriksa menandai file yang belum ada sebagai **Belum dikerjakan**. Akses langsung fitur dari peta tugas tetap tersedia.
- Buat folder fitur di `fe` dan file `baca.html` pada M2. Setelah aplikasi dimuat ulang, menu muncul otomatis. Pada M3 dan M4 tambahkan file aksi di folder fitur masing-masing.
- Setiap minggu buat satu branch dari master terbaru sesuai nama di Issue. Buat satu PR ke **master** dengan kode, nomor Issue dan bukti uji. Hindari data pribadi, sandi, cookie dan env lokal. Setelah review dan merge, dosen menutup Issue.
- Setiap kartu bernilai 25% dari paket individu. Sertakan bukti hasil normal, kasus batas atau gagal, dan perbandingan dengan sumber data. M5 untuk integrasi serta revisi.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch master. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

| Minggu | Hasil yang bisa diperiksa |
|---|---|
| 1 | GET berfungsi di atas data contoh. Periksa status, kunci JSON, dan jumlah baris. Frontend mahasiswa belum diperlukan. |
| 2 | Data yang sama tampil di browser. Uji filter, data kosong dan pesan kesalahan. |
| 3 | Uji aksi melalui Postman. Periksa perubahan data, penolakan input dan angka rekap sebelum membuat UI aksi. |
| 4 | Jalankan tindakan dari browser. Muat ulang dan cocokkan hasil dengan database dan laporan. |
| 5 | Uji alur kelas dari masuk sampai keluar. Perbaiki regresi serta integrasikan sisa PR. |

Mahasiswa dapat bekerja paralel memakai data awal. Urutkan demo di tiap minggu dari atas ke bawah pada tabel ini. Lakukan uji hapus pada data latihan tanpa relasi setelah demo transaksi. Jangan hapus data yang diperlukan kelompok lain.

| Prioritas | M1 | M2 | M3 | M4 |
|---|---|---|---|---|
| 1. Akun | SR-001 – SR-002 | SR-024 – SR-025 | SR-047 – SR-048 | SR-070 – SR-071 |
| 2. Barang dan pemasok | SR-003 – SR-009 | SR-026 – SR-032 | SR-049 – SR-055 | SR-072 – SR-078 |
| 3. Stok dan penjualan | SR-010 – SR-016 | SR-033 – SR-039 | SR-056 – SR-062 | SR-079 – SR-085 |
| 4. Laporan dan ringkasan | SR-017 – SR-023 | SR-040 – SR-046 | SR-063 – SR-069 | SR-086 – SR-092 |

**Uji penerimaan akhir** · Pilih barang dan pemasok. Terima 10 buku tulis, lalu jual 2 buku seharga Rp8.000 per unit. Dari pembayaran Rp20.000, cek kembalian Rp4.000. Stok naik bersih 8 dan omzet bertambah Rp16.000.


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa sesi.
