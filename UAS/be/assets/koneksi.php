<?php
// Satu koneksi dipakai bersama oleh seluruh API. Kesalahan koneksi dikirim sebagai JSON.
function koneksiGagal($pesan) {
    if (function_exists('selesai')) selesai(503, $pesan);
    http_response_code(503);
    echo json_encode(['status'=>'error', 'msg'=>$pesan]);
    exit();
}
if (!extension_loaded('mysqli') || !extension_loaded('mysqlnd') || !extension_loaded('mbstring')) {
    koneksiGagal('Aktifkan mysqli, mysqlnd dan mbstring di PHP lalu restart server web.');
}
$db_port = filter_var($db_port ?? null, FILTER_VALIDATE_INT);
if (!$db_port || $db_port < 1 || $db_port > 65535 || empty($db_host) || empty($db_user) || empty($db_name) || !isset($db_password)) {
    koneksiGagal('Periksa host, port MySQL (1–65535), pengguna, password dan nama database di be/assets/env.php.');
}
// Pakai TCP supaya nomor port juga berlaku di macOS dan Linux.
if ($db_host === 'localhost') $db_host = '127.0.0.1';
mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_init();
$koneksi->options(MYSQLI_OPT_CONNECT_TIMEOUT, 4);
if (!@$koneksi->real_connect($db_host, $db_user, $db_password, '', $db_port)) {
    if ($koneksi->connect_errno === 1045) {
        koneksiGagal('MySQL menolak login. Periksa pengguna dan password MySQL di be/assets/env.php.');
    }
    koneksiGagal('MySQL tidak terhubung di port '.$db_port.'. Periksa layanan, host dan port MySQL di be/assets/env.php.');
}
$koneksi->set_charset('utf8mb4');
$ada = $koneksi->select_db($db_name);
