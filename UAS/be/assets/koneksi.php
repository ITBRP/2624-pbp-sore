<?php
// Satu koneksi dipakai bersama oleh seluruh API. Kesalahan koneksi dikirim sebagai JSON.
mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = @new mysqli($db_host, $db_user, $db_password, '', $db_port);
if ($koneksi->connect_error) {
    http_response_code(503);
    echo json_encode(['status'=>'error','msg'=>'Periksa MySQL, host, port, pengguna dan kata sandi database.']);
    exit();
}
$koneksi->set_charset('utf8mb4');
$ada = $koneksi->select_db($db_name);
