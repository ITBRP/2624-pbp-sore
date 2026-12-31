<?php
require_once __DIR__ . '/../assets/awal.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan POST.']);
    exit();
}
if (!$ada) {
    http_response_code(409);
    echo json_encode(['status'=>'error','msg'=>'Database belum tersedia. Buat database sesuai petunjuk atau periksa nama database di be/assets/env.php.']);
    exit();
}
if (!$koneksi->query('SELECT id FROM kategori_barang LIMIT 1')) {
    http_response_code(409);
    echo json_encode(['status'=>'error','msg'=>'Ikuti petunjuk konfigurasi lalu buka install.php terlebih dahulu.']);
    exit();
}
// Parameter dikirim terpisah dari teks query.
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$stmt = $koneksi->prepare('SELECT id,username,password_hash FROM pengguna WHERE username=?');
if (!$stmt || !is_string($username) || !is_string($password) || !$stmt->bind_param('s', $username) || !$stmt->execute()) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Periksa instalasi dan isian login.']);
    exit();
}
$row = $stmt->get_result()->fetch_assoc();
if (!$row || !password_verify($password, $row['password_hash'])) {
    http_response_code(401);
    echo json_encode(['status'=>'error','msg'=>'Username atau password salah.']);
    exit();
}
// Ganti ID session saat login. Hanya ID dan username yang diperlukan aplikasi.
session_regenerate_id(true);
$_SESSION['pengguna_id'] = $row['id'];
$_SESSION['username'] = $row['username'];
$pengguna_id = $row['id'];
$log = $koneksi->prepare('INSERT INTO riwayat_login(pengguna_id) VALUES (?)');
if ($log && $log->bind_param('i', $pengguna_id)) {
    $log->execute();
}
echo json_encode(['status'=>'success','msg'=>'Login berhasil','data'=>['id'=>$row['id'],'username'=>$row['username']]]);
