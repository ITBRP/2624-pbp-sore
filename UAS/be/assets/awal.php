<?php
// Setiap aplikasi memakai session terpisah, meskipun ketiga kelas dibuka di localhost.
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
$folder = substr($_SERVER['SCRIPT_NAME'], 0, strrpos($_SERVER['SCRIPT_NAME'], '/be/') + 1);
session_name('pbp' . substr(sha1($folder), 0, 12));
session_set_cookie_params(['path' => $folder, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . $folder . 'be/';

// Gunakan konfigurasi lokal jika ada. Koneksi standar memakai XAMPP.
if (is_file(__DIR__ . '/env.php')) {
    require __DIR__ . '/env.php';
} else {
    require __DIR__ . '/env-contoh.php';
}
mysqli_report(MYSQLI_REPORT_OFF);
// Jangan campur pesan koneksi bawaan PHP dengan respons JSON di bawah.
$pengaturanError = ini_set('display_errors', '0');
$koneksi = new mysqli($db_host, $db_user, $db_password, '', $db_port);
if ($pengaturanError !== false) {
    ini_set('display_errors', $pengaturanError);
}
if ($koneksi->connect_error) {
    http_response_code(503);
    echo json_encode(['status'=>'error','msg'=>'Nyalakan MySQL. Periksa pengguna, password dan port di be/assets/env.php.']);
    exit();
}
$koneksi->set_charset('utf8mb4');
// Jangan buat database saat halaman dibuka. Hanya proses instalasi boleh membuatnya.
$ada = $koneksi->select_db($db_name);
