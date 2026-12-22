<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON lalu hentikan proses.
function kirim($code, $body) {
    http_response_code($code);
    echo json_encode($body);
    exit();
}

// Tolak metode selain POST (405).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// VALIDASI: isian tidak dikirim, kosong, atau hanya spasi ditolak.
$errors = [];
$label = ['program' => 'Nama program', 'kanal' => 'Kode kanal', 'hari' => 'Hari siaran',
          'pemandu' => 'Nama pemandu', 'durasi' => 'Durasi siaran'];
$isi = [];
foreach ($label as $kolom => $nama) {
    $input = $_POST['siar_' . $kolom] ?? '';
    $isi[$kolom] = is_string($input) ? $input : '';
    if (trim($isi[$kolom]) === '') {
        $errors[$kolom] = "$nama wajib diisi.";
    }
}
$siar_program = trim($isi['program'], ' ');
$siar_kanal = trim($isi['kanal'], ' ');
$siar_hari = $isi['hari'];
$siar_pemandu = trim($isi['pemandu'], ' ');
$siar_durasi = trim($isi['durasi'], ' ');

if (!isset($errors['program']) && !preg_match('/^[\p{L}0-9 ]{3,55}$/uD', $siar_program)) {
    $errors['program'] = 'Nama program harus 3-55 karakter, hanya huruf, angka dan spasi.';
}
if (!isset($errors['kanal']) && !preg_match('/^FM-[0-9]{3}$/D', $siar_kanal)) {
    $errors['kanal'] = 'Kode kanal harus berawalan FM- diikuti 3 digit.';
}
if (!isset($errors['hari']) && !in_array($siar_hari, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'], true)) {
    $errors['hari'] = 'Pilih hari Senin, Selasa, Rabu, Kamis, atau Jumat.';
}
if (!isset($errors['pemandu']) && !preg_match('/^[\p{L} ]{3,55}$/uD', $siar_pemandu)) {
    $errors['pemandu'] = 'Nama pemandu harus 3-55 karakter, hanya huruf dan spasi.';
}
if (!isset($errors['durasi'])) {
    if (!preg_match('/^[0-9]+$/D', $siar_durasi) || $siar_durasi < 10 || $siar_durasi > 90) {
        $errors['durasi'] = 'Durasi siaran harus bilangan bulat 10-90.';
    } elseif ($siar_durasi % 10 !== 0) {
        $errors['durasi'] = 'Durasi siaran harus kelipatan 10 menit.';
    }
}

// VALIDASI GAMBAR (opsional): JPG, JPEG atau PNG, maksimal 2 MB.
$statusImage = false;
if (isset($_FILES['siar_sampul']) && $_FILES['siar_sampul']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['siar_sampul'];
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || ($file['error'] === UPLOAD_ERR_OK && $file['size'] > 2 * 1024 * 1024)) {
        $errors['sampul'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['sampul'] = 'Gambar gagal diunggah.';
    } else {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['sampul'] = 'File harus JPG, JPEG atau PNG.';
        } else {
            $statusImage = true;
        }
    }
}
if (count($errors) > 0) {
    kirim(400, ['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
}

include('assets/env.php');
$namaImage = '';
if ($statusImage) {
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)) {
        kirim(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO program_radio (program, kanal, hari, pemandu, durasi, sampul) VALUES (?, ?, ?, ?, ?, ?)");
$result = $stmt
    && mysqli_stmt_bind_param($stmt, 'ssssss', $siar_program, $siar_kanal, $siar_hari, $siar_pemandu, $siar_durasi, $namaImage)
    && mysqli_stmt_execute($stmt);
if (!$result) {
    if ($statusImage) {
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

$urlImage = $namaImage !== '' ? $base_url . 'assets/img/' . rawurlencode($namaImage) : '';
kirim(201, ['status' => 'success', 'msg' => 'Process success', 'data' => [
    'id' => $koneksi->insert_id, 'program' => $siar_program, 'kanal' => $siar_kanal, 'hari' => $siar_hari,
    'pemandu' => $siar_pemandu, 'durasi' => (int) $siar_durasi,
    'sampul' => $namaImage, 'sampul_url' => $urlImage
]]);
