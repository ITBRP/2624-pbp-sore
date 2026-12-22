<?php
header("Content-Type: application/json; charset=UTF-8");

// Hanya GET untuk membaca daftar.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

include('assets/env.php');

// CONCAT menyambung URL folder gambar dengan nama file. ORDER BY id DESC: data terbaru di atas.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');
$q = "
    SELECT id, resi, jenis, penerima, berat, alamat, paket,
           IF(paket != '', CONCAT('$urlGambar', paket), '') AS paket_url
    FROM pengiriman_paket
    ORDER BY id DESC
";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

$data = $result->fetch_all(MYSQLI_ASSOC);

// Daftar kosong tetap dikirim sebagai array kosong dengan status 200.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => count($data) == 0 ? 'Tidak ada data' : 'Process success',
    'data' => $data
]);
