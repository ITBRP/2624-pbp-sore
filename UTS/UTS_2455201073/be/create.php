<?php
require_once __DIR__ . '/api_helpers.php';
require_method('POST');

list($values, $errors) = validate_fields($_POST);
$image_check = validate_image_upload($_FILES);
if ($image_check['error'] !== null) {
    $errors['serah'] = $image_check['error'];
}
if (!empty($errors)) {
    json_error(400, 'Data error', $errors);
}

$new_filename = '';
try {
    $conn = db_connection();
    if ($image_check['has_file']) {
        $new_filename = store_uploaded_image($_FILES['bibit_serah'], $image_check['extension']);
    }
    $stmt = $conn->prepare('INSERT INTO distribusi_bibit (penerima, tanaman, wilayah, jumlah, media, serah) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssiss', $values['penerima'], $values['tanaman'], $values['wilayah'], $values['jumlah'], $values['media'], $new_filename);
    $stmt->execute();
    $new_id = (int) $conn->insert_id;
    $stmt->close();
    $row = fetch_bibit_by_id($conn, $new_id);
    $conn->close();
    send_json(201, array('status' => 'success', 'msg' => 'Process success', 'data' => bibit_object($row)));
} catch (Throwable $e) {
    if ($new_filename !== '') {
        remove_image_file($new_filename);
    }
    error_log('create.php: ' . $e->getMessage());
    json_error(500, 'Server error');
}
