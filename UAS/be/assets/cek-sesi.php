<?php
// File ini dipanggil satu kali dari setiap API privat.
require_once __DIR__ . '/awal.php';
if (!$ada || !isset($_SESSION['pengguna_id'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','msg'=>'Silakan masuk kembali.']);
    exit();
}
// Gunakan ID dari session. Pengguna tidak memilih sendiri identitas petugas.
$pengguna_id = $_SESSION['pengguna_id'];
