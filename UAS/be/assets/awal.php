<?php
// Setiap aplikasi memakai session terpisah, meskipun ketiga kelas dibuka di server yang sama.
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
// Latihan dengan akun contoh hanya untuk server lokal.
require_once __DIR__.'/lokal.php';
if (!aksesLokal()) {
    http_response_code(403);
    echo json_encode(['status'=>'error','msg'=>'Buka aplikasi di komputer yang menjalankan server PHP. Untuk Docker, lihat petunjuk konfigurasi gateway.']);
    exit();
}

// Gunakan path dari browser agar cookie juga cocok untuk folder dengan spasi.
$path = explode('?', $_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'], 2)[0];
$posisi = strrpos($path, '/be/');
$folder = $posisi === false ? '/' : substr($path, 0, $posisi + 1);
$folder = str_replace([';', ',',' '], ['%3B', '%2C', '%20'], $folder);
session_name('pbp' . substr(sha1($folder), 0, 12));
session_set_cookie_params(['path' => $folder, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
require __DIR__.'/database.php';
