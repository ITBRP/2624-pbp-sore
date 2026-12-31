<?php
// Setiap aplikasi memakai session terpisah, meskipun ketiga kelas dibuka di localhost.
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
$folder = substr($_SERVER['SCRIPT_NAME'], 0, strrpos($_SERVER['SCRIPT_NAME'], '/be/') + 1);
session_name('pbp' . substr(sha1($folder), 0, 12));
session_set_cookie_params(['path' => $folder, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . $folder . 'be/';

// Latihan dengan akun contoh hanya untuk server lokal.
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1','::ffff:127.0.0.1'], true)) {
    http_response_code(403);
    echo json_encode(['status'=>'error','msg'=>'Gunakan localhost untuk latihan ini.']);
    exit();
}
$ada = false;
if (is_file(__DIR__.'/env.php')) {
    require __DIR__.'/env.php';
    require __DIR__.'/koneksi.php';
}
