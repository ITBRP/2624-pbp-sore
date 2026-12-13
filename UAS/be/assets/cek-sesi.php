<?php
// Panggil sebelum membaca data di setiap endpoint yang memerlukan login.
// Login memulai session sendiri. Endpoint lain memakai session pengguna yang sama.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
// Hentikan permintaan jika petugas belum masuk atau sudah keluar.
if (!isset($_SESSION['pengguna_id'])) {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code(401);
    echo json_encode(['status' => 'error', 'msg' => 'Silakan login terlebih dahulu']);
    exit();
}
