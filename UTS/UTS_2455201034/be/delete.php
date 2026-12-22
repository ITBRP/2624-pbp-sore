
<?php
// Hapus satu resep kopi sesuai ID yang dipilih pada tabel di select.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima DELETE untuk menghapus data.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend.
include('assets/env.php');

// Ambil data resep kopi berdasarkan ID.
$q = "SELECT id, minuman, resep, takaran, metode, langkah, hasil
      FROM resep_kopi
      WHERE id = $id";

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

// Hapus data berdasarkan ID.
$sql = "DELETE FROM resep_kopi WHERE id = $id";

$result = mysqli_query($koneksi, $sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// HAPUS FILE GAMBAR JIKA ADA
$fileLama = __DIR__ . '/assets/img/' . basename($row['hasil'] ?? '');

if (is_file($fileLama)) {
    unlink($fileLama);
}

// Kirim respons setelah data berhasil dihapus.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => ['id' => $id]
]);

?>
