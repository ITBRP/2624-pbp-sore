<?php
// File env-contoh.php di-copy ke folder yang sama. Beri nama env.php pada hasil copy.
// Edit hanya env.php. Jangan hapus atau ubah file contoh.
// Periksa kegagalan MySQL lewat kondisi if agar API bisa mengirim pesan kesalahan dalam bentuk JSON.
mysqli_report(MYSQLI_REPORT_OFF);
// Urutan pengaturan MySQL adalah alamat server, pengguna, kata sandi, nama database, lalu port.
// Ganti uts_barbershop jika nama database kamu berbeda. Jangan tulis kata sandi pribadi di file contoh ini.
$koneksi = new mysqli('127.0.0.1', 'root', '', 'uts_barbershop', 3306);

// Hentikan proses jika koneksi gagal agar file CRUD tidak menjalankan query tanpa koneksi.
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Periksa koneksi database di be/assets/env.php']);
    exit();
}
// Gunakan utf8mb4 agar teks seperti nama dengan huruf beraksen tersimpan dengan benar.
$koneksi->set_charset('utf8mb4');

// URL gambar otomatis mengikuti alamat server dan letak folder be.
// Contoh URL backend di XAMPP adalah http://localhost/belajargit-sore/UTS/UTS_2455201010/be/
// HTTP_HOST berisi alamat server. dirname mengambil lokasi folder dari alamat file PHP yang dijalankan.
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/';
