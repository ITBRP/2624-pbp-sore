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

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

$id = $_GET['id'] ?? '';
if (!preg_match('/^[1-9][0-9]*$/', $id)) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}
$id = (int)$id;

$cek = $conn->prepare('SELECT bukti FROM setoran_sampah WHERE id = ?');
if (!$cek) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$cek->bind_param('i', $id);
$cek->execute();
$row = $cek->get_result()->fetch_assoc();
if (!$row) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}

$stmt = $conn->prepare('DELETE FROM setoran_sampah WHERE id = ?');
if (!$stmt) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

if ($row['bukti'] !== '') {
    @unlink(__DIR__ . '/assets/img/' . $row['bukti']);
}

kirim(200, ['status' => 'success', 'msg' => 'Delete data success', 'data' => ['id' => $id]]);