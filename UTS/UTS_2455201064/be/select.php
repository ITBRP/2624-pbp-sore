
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

// Koneksi database
include(__DIR__ . '/assets/env.php');

// Ambil semua data dari tabel sewa_tenda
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
    ORDER BY id DESC
";

$result = $koneksi->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $koneksi->error
    ]);
    exit();
}

// Ambil seluruh data
$data = $result->fetch_all(MYSQLI_ASSOC);

// Tambahkan URL foto
foreach ($data as &$row) {
    $row['kondisi_url'] = '';

    if (!empty($row['kondisi'])) {
        $row['kondisi_url'] = $base_url .
            'assets/img/' .
            rawurlencode($row['kondisi']);
    }
}
unset($row);

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => count($data) > 0
        ? 'Data berhasil ditampilkan'
        : 'Tidak ada data',
    'data' => $data
]);
