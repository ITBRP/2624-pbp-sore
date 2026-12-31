<?php
// Hanya dipanggil oleh instal.php setelah pemeriksaan sesi dari localhost.
if (!isset($lokal) || !$lokal) exit();
if (!$tersimpan) {
    $db_host = $_POST['host'] ?? '';
    $db_port = filter_input(INPUT_POST, 'port', FILTER_VALIDATE_INT);
    $db_user = $_POST['pengguna'] ?? '';
    $db_password = $_POST['sandi_db'] ?? '';
    $db_name = $_POST['database'] ?? '';
    if (!in_array($db_host, ['localhost','127.0.0.1'], true) || !$db_port || $db_port<1 || $db_port>65535 ||
        !is_string($db_user) || !preg_match('/^[a-zA-Z0-9_.-]{1,32}$/D', $db_user) ||
        !is_string($db_name) || !preg_match('/^[a-zA-Z0-9_]{1,48}$/D', $db_name) ||
        !is_string($db_password) || str_contains($db_password, chr(0))) {
        http_response_code(400);
        echo json_encode(['status'=>'error','msg'=>'Periksa host lokal, port, nama database, pengguna dan sandi MySQL.']);
        exit();
    }
    require __DIR__ . '/../assets/koneksi.php';
}
if (!$ada) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Database belum tersedia. Buat database kosong di phpMyAdmin dan periksa izin pengguna.']);
    exit();
}
