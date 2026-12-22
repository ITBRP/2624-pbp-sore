<?php
header("Content-Type: application/json; charset=UTF-8");

// Hanya DELETE untuk menghapus data.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

// CEK ID: harus bilangan bulat positif (kosong, huruf, 0, atau negatif ditolak)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit();
}

include('assets/env.php');

$q = "SELECT id, paket FROM pengiriman_paket WHERE id = $id";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Simpan nama gambar sebelum barisnya dihapus.
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Data not found']);
    exit();
}

$result = mysqli_query($koneksi, "DELETE FROM pengiriman_paket WHERE id = $id");
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Hapus file gambar setelah data berhasil dihapus. basename mencegah path berbahaya.
$fileLama = __DIR__ . '/assets/img/' . basename($row['paket'] ?? '');
if (is_file($fileLama)) {
    unlink($fileLama);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => ['id' => $id]
]);
