<?php
require_once __DIR__ . '/api_helpers.php';
require_method('GET');

$id = positive_id(isset($_GET['id']) ? $_GET['id'] : '');
if ($id === false) {
    json_error(400, 'ID tidak valid');
}

try {
    $conn = db_connection();
    $row = fetch_bibit_by_id($conn, $id);
    $conn->close();
    if (!$row) {
        json_error(404, 'Data not found');
    }
    send_json(200, array('status' => 'success', 'msg' => 'Process success', 'data' => bibit_object($row)));
} catch (Throwable $e) {
    error_log('select_by_id.php: ' . $e->getMessage());
    json_error(500, 'Server error');
}
