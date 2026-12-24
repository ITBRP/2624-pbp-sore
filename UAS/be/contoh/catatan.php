<?php
// Contoh CRUD pada tabel latihan. Data tugas mahasiswa tetap terpisah.
require_once __DIR__.'/../assets/cek-sesi.php';
$metode = $_SERVER['REQUEST_METHOD'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['status'=>'error','msg'=>$pesan]);
    exit();
}
if ($metode === 'GET') {
    $stmt = $koneksi->prepare('SELECT id, isi FROM catatan_demo WHERE pengguna_id=? ORDER BY id DESC');
    if (!$stmt || !$stmt->execute([$pengguna_id])) gagal(500, 'Catatan belum dapat dibaca.');
    echo json_encode(['status'=>'success', 'msg'=>'Catatan saya', 'data'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    exit();
}
if (!in_array($metode, ['POST','DELETE'])) gagal(405,'Gunakan GET, POST atau DELETE.');
if (($metode === 'DELETE' || isset($_GET['id'])) && (!$id || $id < 1)) gagal(400,'ID tidak valid.');
if ($id) {
    $cek = $koneksi->prepare('SELECT id FROM catatan_demo WHERE id=? AND pengguna_id=?');
    if (!$cek || !$cek->execute([$id,$pengguna_id])) gagal(500,'Periksa tabel catatan.');
    if (!$cek->get_result()->num_rows) gagal(404,'Catatan tidak ditemukan.');
}
if ($metode === 'DELETE') {
    $stmt = $koneksi->prepare('DELETE FROM catatan_demo WHERE id=? AND pengguna_id=?');
    $nilai = [$id,$pengguna_id];
    $pesan = 'Catatan dihapus.';
} else {
    $isi = $_POST['isi'] ?? '';
    if (!is_string($isi) || mb_strlen(trim($isi)) < 3 || mb_strlen(trim($isi)) > 120) {
        http_response_code(400);
        echo json_encode(['status'=>'error','msg'=>'Periksa isian.','errors'=>['isi'=>'Isi 3–120 karakter.']]);
        exit();
    }
    if ($id) {
        $stmt = $koneksi->prepare('UPDATE catatan_demo SET isi=? WHERE id=? AND pengguna_id=?');
        $nilai = [trim($isi),$id,$pengguna_id];
        $pesan = 'Perubahan disimpan.';
    } else {
        $stmt = $koneksi->prepare('INSERT INTO catatan_demo (isi,pengguna_id) VALUES (?,?)');
        $nilai = [trim($isi),$pengguna_id];
        $pesan = 'Catatan ditambahkan.';
    }
}
if (!$stmt || !$stmt->execute($nilai)) gagal(500,'Gagal menyimpan perubahan.');
if (!$id) {
    $id = $stmt->insert_id;
    http_response_code(201);
}
echo json_encode(['status'=>'success','msg'=>$pesan,'data'=>['id'=>$id]]);
