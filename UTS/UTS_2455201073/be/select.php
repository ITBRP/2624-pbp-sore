<?php
require_once __DIR__ . '/api_helpers.php';
require_method('GET');

try {
    $conn = db_connection();
    $result = $conn->query('SELECT id, penerima, tanaman, wilayah, jumlah, media, serah FROM distribusi_bibit ORDER BY id DESC');
    $data = array();
    while ($row = $result->fetch_assoc()) {
        $data[] = bibit_object($row);
    }
    $result->free();
    $conn->close();
    send_json(200, array('status' => 'success', 'msg' => 'Process success', 'data' => $data));
} catch (Throwable $e) {
    error_log('select.php: ' . $e->getMessage());
    json_error(500, 'Server error');
}
