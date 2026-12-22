
<?php
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Validasi ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Koneksi database
include(__DIR__ . '/assets/env.php');

// Ambil data dari tabel sewa_tenda
$sql = "
    SELECT
        id,
        penyewa,
        unit,
        hari,
        kapasitas,
        tujuan,
        kondisi
    FROM sewa_tenda
    WHERE id = ?
";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $koneksi->error
    ]);
    exit();
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data tidak ditemukan'
    ]);
    exit();
}

// URL foto
$row['kondisi_url'] = '';

if (!empty($row['kondisi'])) {
    $row['kondisi_url'] = $base_url .
        'assets/img/' .
        rawurlencode($row['kondisi']);
}

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Data berhasil ditemukan',
    'data' => $row
]);
