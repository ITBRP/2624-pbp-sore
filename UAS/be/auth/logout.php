<?php
require_once __DIR__.'/../assets/cek-token.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') galatApi(405, 'Gunakan POST.');
$hapus = $koneksi->prepare('DELETE FROM token_api WHERE token_hash = ?');
if (!$hapus || !$hapus->bind_param('s', $token_hash) || !$hapus->execute()) {
    galatApi(500, 'Gagal mencabut token.');
}
echo json_encode(['status'=>'success','msg'=>'Berhasil keluar.']);
