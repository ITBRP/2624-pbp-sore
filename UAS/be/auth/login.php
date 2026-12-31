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
// Browser dan Postman mendapat token masing-masing. Simpan hanya hash di database.
$pengguna_id = (int) $row['id'];
$token = bin2hex(random_bytes(32));
$hash = hash('sha256', $token);
$simpan = $koneksi->prepare('INSERT INTO token_api(token_hash, pengguna_id, kedaluwarsa)
    VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 8 HOUR))');
if (!$simpan) galatApi(409, 'Jalankan UAS/install.php untuk menambah tabel token.');
if (!$simpan->bind_param('si', $hash, $pengguna_id) || !$simpan->execute()) {
    galatApi(500, 'Token gagal dibuat.');
}
$koneksi->query('DELETE FROM token_api WHERE kedaluwarsa <= UTC_TIMESTAMP()');
$log = $koneksi->prepare('INSERT INTO riwayat_login(pengguna_id) VALUES (?)');
if ($log && $log->bind_param('i', $pengguna_id)) $log->execute();
echo json_encode(['status'=>'success','msg'=>'Login berhasil','data'=>[
    'id'=>$pengguna_id, 'username'=>$row['username'], 'token'=>$token, 'expires_in'=>28800
]]);
