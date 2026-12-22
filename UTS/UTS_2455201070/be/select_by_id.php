<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/assets/env.php';

function kirim($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data);
    exit;
}

$conn = $koneksi;
$BASE_URL = $base_url;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

$id = $_GET['id'] ?? '';
if (!preg_match('/^[1-9][0-9]*$/', $id)) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}
$id = (int)$id;

$stmt = $conn->prepare('SELECT id, penyetor, anggota, berat, bahan, kondisi, bukti FROM setoran_sampah WHERE id = ?');
if (!$stmt) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}

kirim(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => [
        'id'        => (int)$row['id'],
        'penyetor'  => $row['penyetor'],
        'anggota'   => $row['anggota'],
        'berat'     => (int)$row['berat'],
        'bahan'     => $row['bahan'],
        'kondisi'   => $row['kondisi'],
        'bukti'     => $row['bukti'],
        'bukti_url' => $row['bukti'] !== '' ? $BASE_URL . 'assets/img/' . $row['bukti'] : '',
    ],
]);