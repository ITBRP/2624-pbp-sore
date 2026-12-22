
<?php
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

// Cari data berdasarkan ID
$sql = "SELECT kondisi FROM sewa_tenda WHERE id = ?";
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

// Jika data tidak ditemukan
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data tidak ditemukan'
    ]);
    exit();
}

// Hapus data dari tabel sewa_tenda
$sql = "DELETE FROM sewa_tenda WHERE id = ?";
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

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $stmt->error
    ]);
    exit();
}

$stmt->close();

// Hapus foto jika tersedia
if (!empty($row['kondisi'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['kondisi']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Data sewa tenda berhasil dihapus',
    'data' => [
        'id' => $id
    ]
]);
