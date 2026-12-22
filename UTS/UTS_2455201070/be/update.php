<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/assets/env.php';

function kirim($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data);
    exit;
}

$conn = $koneksi;
$BASE_URL = $base_url;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

$id = $_GET['id'] ?? '';
if (!preg_match('/^[1-9][0-9]*$/', $id)) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}
$id = (int)$id;

$cek = $conn->prepare('SELECT bukti FROM setoran_sampah WHERE id = ?');
if (!$cek) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$cek->bind_param('i', $id);
$cek->execute();
$lama = $cek->get_result()->fetch_assoc();
if (!$lama) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}
$buktiLama = $lama['bukti'];

$penyetor = trim($_POST['setor_penyetor'] ?? '');
$anggota  = trim($_POST['setor_anggota'] ?? '');
$berat    = trim($_POST['setor_berat'] ?? '');
$bahan    = trim($_POST['setor_bahan'] ?? '');
$kondisi  = trim($_POST['setor_kondisi'] ?? '');

$errors = [];

if ($penyetor === '') {
    $errors['penyetor'] = 'Nama penyetor wajib diisi.';
} elseif (!preg_match('/^[A-Za-z ]{3,70}$/', $penyetor)) {
    $errors['penyetor'] = 'Nama penyetor harus 3-70 karakter dan hanya berisi huruf dan spasi.';
}

if ($anggota === '') {
    $errors['anggota'] = 'Nomor anggota wajib diisi.';
} elseif (!preg_match('/^[0-9]{6}$/', $anggota)) {
    $errors['anggota'] = 'Nomor anggota harus terdiri dari 6 digit.';
}

if ($berat === '') {
    $errors['berat'] = 'Berat wajib diisi.';
} elseif (!preg_match('/^[0-9]+$/', $berat)) {
    $errors['berat'] = 'Berat harus berupa bilangan bulat.';
} elseif ((int)$berat < 100 || (int)$berat > 50000) {
    $errors['berat'] = 'Berat harus antara 100 dan 50000 gram.';
} elseif ((int)$berat % 50 !== 0) {
    $errors['berat'] = 'Berat harus kelipatan 50.';
}

if ($bahan === '') {
    $errors['bahan'] = 'Jenis bahan wajib dipilih.';
} elseif (!in_array($bahan, ['Kertas', 'Plastik', 'Logam', 'Kaca'], true)) {
    $errors['bahan'] = 'Jenis bahan tidak valid.';
}

if ($kondisi === '') {
    $errors['kondisi'] = 'Kondisi bahan wajib dipilih.';
} elseif (!in_array($kondisi, ['Kering', 'Basah'], true)) {
    $errors['kondisi'] = 'Kondisi bahan tidak valid.';
}

$ext = '';
$adaFile = isset($_FILES['setor_bukti']) && $_FILES['setor_bukti']['error'] !== UPLOAD_ERR_NO_FILE;

if ($adaFile) {
    $f = $_FILES['setor_bukti'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['bukti'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $errors['bukti'] = 'Gambar gagal diunggah.';
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $info = @getimagesize($f['tmp_name']);
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true) || $info === false
            || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            $errors['bukti'] = 'Gambar harus berformat JPG, JPEG, atau PNG.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $errors['bukti'] = 'Ukuran gambar maksimal 2 MB.';
        }
    }
}

if (!empty($errors)) {
    kirim(400, ['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
}

$buktiBaru = $buktiLama;
if ($adaFile) {
    $buktiBaru = 'bukti_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/assets/img/' . $buktiBaru)) {
        kirim(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

$beratInt = (int)$berat;
$stmt = $conn->prepare('UPDATE setoran_sampah SET penyetor = ?, anggota = ?, berat = ?, bahan = ?, kondisi = ?, bukti = ? WHERE id = ?');
if (!$stmt) {
    if ($adaFile) { @unlink(__DIR__ . '/assets/img/' . $buktiBaru); }
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->bind_param('ssisssi', $penyetor, $anggota, $beratInt, $bahan, $kondisi, $buktiBaru, $id);

if (!$stmt->execute()) {
    if ($adaFile) { @unlink(__DIR__ . '/assets/img/' . $buktiBaru); }
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

if ($adaFile && $buktiLama !== '') {
    @unlink(__DIR__ . '/assets/img/' . $buktiLama);
}

kirim(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => [
        'id'        => $id,
        'penyetor'  => $penyetor,
        'anggota'   => $anggota,
        'berat'     => $beratInt,
        'bahan'     => $bahan,
        'kondisi'   => $kondisi,
        'bukti'     => $buktiBaru,
        'bukti_url' => $buktiBaru !== '' ? $BASE_URL . 'assets/img/' . $buktiBaru : '',
    ],
]);