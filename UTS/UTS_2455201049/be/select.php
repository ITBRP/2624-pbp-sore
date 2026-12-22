<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON beserta kode HTTP, lalu berhenti.
function kirim($kode, $isi) {
    http_response_code($kode);
    echo json_encode($isi);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

include('assets/env.php');

// ID terbesar (data terbaru) di atas.
$result = mysqli_query($koneksi, "SELECT * FROM laporan_fasilitas ORDER BY id DESC");
if (!$result) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$list = [];
while ($data = mysqli_fetch_assoc($result)) {
    $data['id'] = (int) $data['id'];
    $data['prioritas'] = (int) $data['prioritas'];
    $data['lampiran'] = (string) $data['lampiran'];
    $data['lampiran_url'] = $data['lampiran'] === '' ? '' : $base_url . 'assets/img/' . rawurlencode($data['lampiran']);
    $list[] = $data;
}
// Jika tabel kosong, data berupa [].
kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $list]);