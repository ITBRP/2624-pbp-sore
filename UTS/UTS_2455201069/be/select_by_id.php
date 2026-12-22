<?php
header("Content-Type: application/json; charset=UTF-8");

// Hanya GET untuk membaca satu data.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

$q = "SELECT id, resi, jenis, penerima, berat, alamat, paket FROM pengiriman_paket WHERE id = $id";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Data not found']);
    exit();
}

// Database hanya menyimpan nama file; susun URL lengkap untuk pratinjau gambar.
$row['paket_url'] = '';
if (!empty($row['paket'])) {
    $row['paket_url'] = $base_url . 'assets/img/' . rawurlencode($row['paket']);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);
