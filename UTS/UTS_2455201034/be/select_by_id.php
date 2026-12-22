
<?php
// Ambil satu resep kopi untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca satu data.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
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

// WHERE membatasi pencarian pada baris dengan ID yang diminta.
$q = "SELECT id, minuman, resep, takaran, metode, langkah, hasil
      FROM resep_kopi
      WHERE id = $id";

// Jalankan SELECT. Jika MySQL gagal, kirim status 500.
$result = $koneksi->query($q);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Jika data tidak ditemukan, kembalikan status 404.
if ($result->num_rows == 0) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// ID bersifat unik, jadi cukup ambil satu baris.
$row = $result->fetch_assoc();

// Database menyimpan nama file gambar.
// Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$row['hasil_url'] = '';

if (!empty($row['hasil'])) {
    // rawurlencode membuat nama file aman digunakan dalam URL.
    $row['hasil_url'] = $base_url . 'assets/img/' . rawurlencode($row['hasil']);
}

// Kirim satu objek agar form edit bisa membaca res.data.minuman.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);


