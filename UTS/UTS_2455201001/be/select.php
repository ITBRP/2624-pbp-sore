<?php
// Kirim daftar lokakarya batik ke tabel di select.html, mulai dari ID terbesar.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca daftar.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Gunakan koneksi MySQL dan alamat backend yang dibuat di env.php.
include('assets/env.php');

// Siapkan alamat folder gambar. real_escape_string menangani karakter khusus saat alamat dimasukkan ke SQL.
// Jika nama file sketsa kosong/NULL, IF mengembalikan teks kosong untuk sketsa dan sketsa_url.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');

// CONCAT menyambung alamat folder dengan nama file. AS memberi hasilnya nama sketsa_url.
// ORDER BY id DESC menempatkan ID terbesar di baris pertama.
$q = "
    SELECT id, teknik, kelompok, peserta, meja, motif,
           IFNULL(sketsa, '') AS sketsa,
           IF(IFNULL(sketsa, '') != '', CONCAT('$urlGambar', sketsa), '') AS sketsa_url
    FROM lokakarya_batik
    ORDER BY id DESC
";

// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Ambil semua baris sebagai array dengan nama kolom sebagai kunci.
$data = $result->fetch_all(MYSQLI_ASSOC);

// JIKA DATA KOSONG
// Daftar kosong tetap dikirim sebagai array agar frontend bisa memeriksa panjangnya.
if (count($data) == 0) {
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Process success',
        'data' => []
    ]);
    exit();
}

// Status 200 menandakan permintaan berhasil. jQuery membaca daftar ini melalui res.data.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);