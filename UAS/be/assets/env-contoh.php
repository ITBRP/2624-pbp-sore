<?php
// File env-contoh.php di-copy ke folder yang sama. Beri nama env.php pada hasil copy.
// Edit hanya env.php. Jangan hapus atau ubah file contoh.
// Periksa kegagalan MySQL lewat kondisi if agar API bisa mengirim pesan kesalahan dalam bentuk JSON.
mysqli_report(MYSQLI_REPORT_OFF);
// Urutan pengaturan MySQL adalah alamat server, pengguna, kata sandi, nama database, lalu port.
$koneksi = new mysqli('127.0.0.1', 'root', '', 'uas_sr', 3306);

// Hentikan proses jika koneksi gagal agar file CRUD tidak menjalankan query tanpa koneksi.
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Periksa koneksi database di be/assets/env.php']);
    exit();
}
// Gunakan utf8mb4 agar teks seperti nama dengan huruf beraksen tersimpan dengan benar.
$koneksi->set_charset('utf8mb4');

// Endpoint berada dua tingkat di bawah UAS, misalnya be/buku/create.php.
// Bentuk alamat folder be untuk membuat URL lengkap gambar.
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME'], 2) . '/';
