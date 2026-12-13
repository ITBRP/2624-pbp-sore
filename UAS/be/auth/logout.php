<?php
require_once __DIR__ . '/../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan POST.']);
    exit();
}
// Bersihkan data di server dan cookie pada browser.
$_SESSION = [];
setcookie(session_name(),'',time()-3600,$folder);
session_destroy();
echo json_encode(['status'=>'success','msg'=>'Berhasil keluar.']);
