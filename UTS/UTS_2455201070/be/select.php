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

$hasil = $conn->query('SELECT id, penyetor, anggota, berat, bahan, kondisi, bukti FROM setoran_sampah ORDER BY id DESC');
if (!$hasil) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

$data = [];
while ($row = $hasil->fetch_assoc()) {
    $data[] = [
        'id'        => (int)$row['id'],
        'penyetor'  => $row['penyetor'],
        'anggota'   => $row['anggota'],
        'berat'     => (int)$row['berat'],
        'bahan'     => $row['bahan'],
        'kondisi'   => $row['kondisi'],
        'bukti'     => $row['bukti'],
        'bukti_url' => $row['bukti'] !== '' ? $BASE_URL . 'assets/img/' . $row['bukti'] : '',
    ];
}

kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $data]);