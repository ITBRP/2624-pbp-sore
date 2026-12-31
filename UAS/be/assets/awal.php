<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
require_once __DIR__.'/lokal.php';
function galatApi($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['status'=>'error', 'msg'=>$pesan]);
    exit;
}
if (!aksesLokal()) galatApi(403, 'Gunakan server lokal untuk latihan ini.');

// Izinkan frontend XAMPP pada port lokal lain. Postman tidak perlu Origin.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $skema = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $sendiri = $skema.'://'.$_SERVER['HTTP_HOST'];
    $alamat = parse_url($origin);
    $host = $alamat['host'] ?? '';
    $port = isset($alamat['port']) ? ':'.$alamat['port'] : '';
    $lokal = in_array($host, ['localhost','127.0.0.1','[::1]'], true)
        && in_array($origin, ['http://'.$host.$port, 'https://'.$host.$port], true);
    if ($origin !== $sendiri && !$lokal && $origin !== getenv('UAS_FE_ORIGIN')) {
        galatApi(403, 'Alamat frontend tidak diizinkan.');
    }
    header('Vary: Origin');
    header('Access-Control-Allow-Origin: '.$origin);
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With');
    header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
require __DIR__.'/database.php';
