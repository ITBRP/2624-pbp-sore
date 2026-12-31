<?php
// M3. Gunakan POST untuk tambah atau ubah dan DELETE untuk hapus.
require_once __DIR__.'/../assets/cek-sesi.php';
function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['status'=>'error','msg'=>$pesan,'errors'=>['nama'=>$pesan]]);
    exit();
}
$metode = $_SERVER['REQUEST_METHOD'];
if (!in_array($metode, ['POST','DELETE'])) gagal(405, 'Gunakan POST atau DELETE.');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($metode === 'DELETE' || isset($_GET['id'])) {
    if (!$id || $id < 1) gagal(400, 'ID tidak valid.');
    $cek = $koneksi->prepare('SELECT id FROM kategori_barang WHERE id=?');
    if (!$cek || !$cek->execute([$id])) gagal(500, 'Periksa instalasi.');
    if (!$cek->get_result()->num_rows) gagal(404, 'Data tidak ditemukan.');
}
if ($metode === 'DELETE') {
    $stmt = $koneksi->prepare('DELETE FROM kategori_barang WHERE id=?');
    $nilai = [$id];
    $pesan = 'Data dihapus.';
} else {
    $nama = $_POST['nama'] ?? '';
    if (!is_string($nama) || mb_strlen(trim($nama)) < 2 || mb_strlen(trim($nama)) > 80) {
        gagal(400, 'Nama harus berisi 2–80 karakter.');
    }
    if ($id) {
        $stmt = $koneksi->prepare('UPDATE kategori_barang SET nama=? WHERE id=?');
        $nilai = [trim($nama), $id];
        $pesan = 'Perubahan disimpan.';
    } else {
        $stmt = $koneksi->prepare('INSERT INTO kategori_barang (nama) VALUES (?)');
        $nilai = [trim($nama)];
        $pesan = 'Data ditambahkan.';
    }
}
if (!$stmt || !$stmt->execute($nilai)) {
    if ($koneksi->errno === 1062) gagal(409, 'Nama sudah digunakan.');
    gagal(500, 'Gagal menyimpan perubahan.');
}
if (!$id) {
    $id = $stmt->insert_id;
    http_response_code(201);
}
echo json_encode(['status'=>'success','msg'=>$pesan,'data'=>['id'=>$id]]);
