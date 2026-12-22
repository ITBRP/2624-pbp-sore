<?php
// Ambil satu data lokakarya batik untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca satu data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel lokakarya_batik ke baris dengan ID yang diminta.
// IFNULL memastikan kolom sketsa selalu berupa string kosong jika bernilai NULL di database.
$q = "SELECT id, teknik, kelompok, peserta, meja, motif, IFNULL(sketsa, '') AS sketsa FROM lokakarya_batik WHERE id = $id";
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

// ID bersifat unik, jadi cukup ambil satu baris dengan nama kolom sebagai kunci.
$row = $result->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Database menyimpan nama file. Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$row['sketsa_url'] = '';
if (!empty($row['sketsa'])) {
    // rawurlencode membuat nama file aman dipakai di URL, misalnya spasi menjadi %20.
    $row['sketsa_url'] = $base_url . 'assets/img/' . rawurlencode($row['sketsa']);
}

// Kirim satu objek agar form edit bisa langsung membaca res.data.teknik, res.data.kelompok, dst.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);