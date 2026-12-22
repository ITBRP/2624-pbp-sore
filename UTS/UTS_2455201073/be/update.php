<?php
require_once __DIR__ . '/api_helpers.php';
require_method('POST');

$id = positive_id(isset($_GET['id']) ? $_GET['id'] : '');
if ($id === false) {
    json_error(400, 'ID tidak valid');
}

$new_filename = '';
try {
    $conn = db_connection();
    $old_row = fetch_bibit_by_id($conn, $id);
    if (!$old_row) {
        $conn->close();
        json_error(404, 'Data not found');
    }

    list($values, $errors) = validate_fields($_POST);
    $image_check = validate_image_upload($_FILES);
    if ($image_check['error'] !== null) {
        $errors['serah'] = $image_check['error'];
    }
    if (!empty($errors)) {
        $conn->close();
        json_error(400, 'Data error', $errors);
    }

    $filename_to_save = (string) $old_row['serah'];
    if ($image_check['has_file']) {
        $new_filename = store_uploaded_image($_FILES['bibit_serah'], $image_check['extension']);
        $filename_to_save = $new_filename;
    }

    $stmt = $conn->prepare('UPDATE distribusi_bibit SET penerima = ?, tanaman = ?, wilayah = ?, jumlah = ?, media = ?, serah = ? WHERE id = ?');
    $stmt->bind_param('sssissi', $values['penerima'], $values['tanaman'], $values['wilayah'], $values['jumlah'], $values['media'], $filename_to_save, $id);
    $stmt->execute();
    $stmt->close();

    $updated_row = fetch_bibit_by_id($conn, $id);
    $conn->close();

    if ($new_filename !== '' && !empty($old_row['serah'])) {
        remove_image_file($old_row['serah']);
    }
    send_json(200, array('status' => 'success', 'msg' => 'Process success', 'data' => bibit_object($updated_row)));
} catch (Throwable $e) {
    if ($new_filename !== '') {
        remove_image_file($new_filename);
    }
    if (isset($conn) && $conn instanceof mysqli) {
        try { $conn->close(); } catch (Throwable $ignored) {}
    }
    error_log('update.php: ' . $e->getMessage());
    json_error(500, 'Server error');
}
