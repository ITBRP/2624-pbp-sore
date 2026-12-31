<?php
require_once __DIR__ . '/../assets/awal.php';
$siap = false;
$perbarui = false;
if ($lokal && empty($_SESSION['setup'])) {
    $_SESSION['setup'] = bin2hex(random_bytes(20));
}
if ($tersimpan && $ada && $koneksi->query('SELECT nama FROM uas_migrasi LIMIT 1')) {
    $q = $koneksi->query('SELECT id FROM pengguna LIMIT 1');
    $siap = $q && $q->num_rows > 0;
    $perbarui = $siap && !$koneksi->query('SELECT id FROM catatan_demo LIMIT 1');
}
// Browser hanya menerima pengaturan awal. Password MySQL tidak pernah dikirim kembali.
echo json_encode(['status'=>'success', 'siap'=>$siap, 'lokal'=>$lokal,
    'masuk'=>$siap && isset($_SESSION['pengguna_id']), 'perbarui'=>$perbarui,
    'username'=>$_SESSION['username'] ?? '', 'setup'=>$_SESSION['setup'] ?? '',
    'tersimpan'=>$tersimpan, 'database'=>$lokal ? $db_name : '',
    'host'=>$lokal ? $db_host : '', 'port'=>$lokal ? $db_port : '',
    'pengguna'=>$lokal ? $db_user : '']);
