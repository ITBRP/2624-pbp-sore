
<?php
// Ambil satu peserta renang untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca satu data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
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
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel kelas_renang ke baris dengan ID yang diminta.
// AS membuat kolom renang_* muncul dengan kunci JSON sesuai API.
$q = "SELECT
        id,
        renang_peserta AS peserta,
        renang_level AS level,
        renang_lintasan AS lintasan,
        renang_gaya AS gaya,
        renang_target AS target,
        renang_kartu AS kartu
      FROM kelas_renang
      WHERE id = $id";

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

// Database menyimpan nama file kartu. Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$row['kartu_url'] = '';
if (!empty($row['kartu'])) {
    // rawurlencode membuat nama file aman dipakai di URL.
    $row['kartu_url'] = $base_url . 'assets/img/' . rawurlencode($row['kartu']);
}

// Kirim satu objek agar form edit bisa langsung membaca res.data.peserta.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);
