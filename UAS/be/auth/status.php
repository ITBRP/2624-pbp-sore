<?php
require_once __DIR__ . '/../assets/awal.php';
// Hanya server lokal yang boleh menyiapkan akun pertama.
$lokal = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1','::ffff:127.0.0.1']);
if (!isset($_SESSION['setup'])) {
    $_SESSION['setup'] = bin2hex(random_bytes(20));
}
$siap = false;
if ($ada) {
    $q = $koneksi->query("SELECT id FROM pengguna LIMIT 1");
    $siap = $q && $q->num_rows > 0;
}
echo json_encode(['status'=>'success','siap'=>$siap,'lokal'=>$lokal,
    'masuk'=>$siap && isset($_SESSION['pengguna_id']),
    'username'=>$_SESSION['username'] ?? '', 'setup'=>$_SESSION['setup']]);
