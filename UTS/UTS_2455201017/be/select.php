<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON lalu hentikan proses.
function kirim($code, $body) {
    http_response_code($code);
    echo json_encode($body);
    exit();
}

// Tolak metode selain GET (405).
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

include('assets/env.php');

// Lengkapi tipe angka dan URL gambar.
function format_row($row, $base_url) {
    $row['id'] = (int) $row['id'];
    $row['durasi'] = (int) $row['durasi'];
    $row['sampul'] = $row['sampul'] ?? '';
    $row['sampul_url'] = $row['sampul'] !== '' ? $base_url . 'assets/img/' . rawurlencode($row['sampul']) : '';
    return $row;
}

$result = $koneksi->query("SELECT * FROM program_radio ORDER BY id DESC");
if (!$result) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = format_row($row, $base_url);
}
kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $data]);
