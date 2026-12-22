<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON lalu hentikan proses.
function kirim($code, $body) {
    http_response_code($code);
    echo json_encode($body);
    exit();
}

// Tolak metode selain DELETE (405).
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}

include('assets/env.php');

$result = $koneksi->query("SELECT * FROM program_radio WHERE id = $id");
if (!$result) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$row = $result->fetch_assoc();
if (!$row) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}

if (!$koneksi->query("DELETE FROM program_radio WHERE id = $id")) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$fileLama = __DIR__ . '/assets/img/' . basename($row['sampul'] ?? '');
if (is_file($fileLama)) {
    unlink($fileLama);
}
kirim(200, ['status' => 'success', 'msg' => 'Delete data success', 'data' => ['id' => $id]]);
