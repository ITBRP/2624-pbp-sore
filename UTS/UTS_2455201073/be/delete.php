<?php
require_once __DIR__ . '/api_helpers.php';
require_method('DELETE');

$id = positive_id(isset($_GET['id']) ? $_GET['id'] : '');
if ($id === false) {
    json_error(400, 'ID tidak valid');
}

try {
    $conn = db_connection();
    $row = fetch_bibit_by_id($conn, $id);
    if (!$row) {
        $conn->close();
        json_error(404, 'Data not found');
    }
    $stmt = $conn->prepare('DELETE FROM distribusi_bibit WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    remove_image_file($row['serah']);
    send_json(200, array('status' => 'success', 'msg' => 'Delete data success', 'data' => array('id' => $id)));
} catch (Throwable $e) {
    error_log('delete.php: ' . $e->getMessage());
    json_error(500, 'Server error');
}
