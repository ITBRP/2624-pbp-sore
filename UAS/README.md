# UAS · Inventaris dan Penjualan · Sore

1. Gunakan branch `UAS`, letakkan repo di htdocs, lalu nyalakan Apache dan MySQL di XAMPP.
2. Buka [http://localhost/2624-pbp-sore/UAS/](http://localhost/2624-pbp-sore/UAS/) dan sesuaikan nama folder. Buat akun lokal untuk menjalankan instalasi otomatis.
3. Baca **baca-petunjuk.html** di browser untuk rincian instalasi, UI, API dan daftar pekerjaan. Gunakan [Issues kelas](https://github.com/ITBRP/2624-pbp-sore/issues) untuk melihat tugas.
4. Satu fitur terdiri dari empat tugas mingguan. Edit hanya file yang ditunjuk oleh Issue dan buat PR ke `UAS`.

Aplikasi ini disiapkan untuk latihan di komputer lokal. Respons 501 pada file tugas berarti implementasi mahasiswa masih ditunggu.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch UAS. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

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
