<?php
// Panggil file ini dari API privat. ID petugas berasal dari token yang valid.
require_once __DIR__.'/awal.php';
$otorisasi = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if ($otorisasi === '' && function_exists('getallheaders')) {
    $otorisasi = array_change_key_case(getallheaders())['authorization'] ?? '';
}
$token = substr($otorisasi, 7);
if (strncasecmp($otorisasi, 'Bearer ', 7) !== 0 || strlen($token) !== 64
    || strspn($token, '0123456789abcdef') !== 64) {
    galatApi(401, 'Silakan masuk kembali.');
}
if (!$ada) galatApi(409, 'Periksa database dan jalankan install.php.');
$token_hash = hash('sha256', $token);
$cekToken = $koneksi->prepare('SELECT p.id, p.username FROM token_api t
    JOIN pengguna p ON p.id = t.pengguna_id
    WHERE t.token_hash = ? AND t.kedaluwarsa > UTC_TIMESTAMP()');
if (!$cekToken) galatApi(500, 'Jalankan install.php untuk memperbarui tabel.');
if (!$cekToken->bind_param('s', $token_hash) || !$cekToken->execute()) {
    galatApi(500, 'Gagal memeriksa token.');
}
$akunAktif = $cekToken->get_result()->fetch_assoc();
if (!$akunAktif) galatApi(401, 'Silakan masuk kembali.');
$pengguna_id = (int) $akunAktif['id'];
$cekToken->close();
unset($otorisasi, $token);
