# Kontrak database · Inventaris dan penjualan

Tugas SR-001 merancang tipe data, batas panjang, nilai default, kunci dan relasi. Nama tabel serta kolom di bawah dipakai bersama oleh tim API dan frontend.

- pengguna · id, username, password_hash
- barang · id, kode_barang, nama_barang, harga_jual, stok_tersedia, foto
- pemasok · id, kode_pemasok, nama_pemasok, telepon, kota
- penerimaan · id, pemasok_id, barang_id, tanggal_masuk, jumlah_masuk
- penjualan · id, barang_id, tanggal_jual, jumlah_jual, uang_tunai, harga, total, kembalian

## Relasi wajib

penerimaan.barang_id → barang.id, penerimaan.pemasok_id → pemasok.id, penjualan.barang_id → barang.id.

Gunakan id sebagai primary key auto increment, username unik, password_hash sepanjang 255 karakter, serta nilai unik untuk kode_barang dan kode_pemasok. Simpan nomor telepon sebagai teks, uang dalam rupiah bulat, tanggal sebagai DATE dan angka stok tanpa pecahan. Sesuaikan ukuran kolom dengan validasi tugas terkait. Simpan nama file gambar, lalu bentuk URL di API.

## Urutan pengerjaan

1. Buat lima file SQL bernomor 001 sampai 005 pada folder ini. Satu file membuat satu tabel. Jalankan melalui tab Impor di phpMyAdmin pada database uji baru sesuai urutan nama file.
2. Pastikan tabel induk dibuat sebelum tabel anak. Jangan menonaktifkan pemeriksaan foreign key. Gunakan InnoDB dan utf8mb4. Jangan menghapus database atau data milik teman.
3. Uji input valid, kode ganda, dan referensi ID yang tidak ada. Ulangi dari awal di database uji kedua yang kosong. Catat hasil pada PR dan sertakan diagram relasi dari phpMyAdmin.
4. Setelah PR migrasi masuk ke UAS, setiap anggota memperbarui branch dan menjalankan migrasi di database lokal masing-masing. Untuk pengujian login, siapkan akun fiktif lokal. Jangan commit kredensial.

## File yang harus dibuat

- `001_create_pengguna.sql`
- `002_create_barang.sql`
- `003_create_pemasok.sql`
- `004_create_penerimaan.sql`
- `005_create_penjualan.sql`
