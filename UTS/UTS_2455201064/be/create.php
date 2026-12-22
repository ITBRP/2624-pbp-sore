
<?php
header("Content-Type: application/json; charset=UTF-8");

// API hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

$errors = [];

// VALIDASI NAMA PENYEWA
if (!isset($_POST['kemah_penyewa']) || !is_string($_POST['kemah_penyewa'])) {
    $errors['penyewa'] = 'Nama penyewa wajib diisi';
} else {
    $penyewa = trim($_POST['kemah_penyewa']);

    if (!preg_match('/^[\p{L} ]{3,60}$/uD', $penyewa)) {
        $errors['penyewa'] = 'Nama harus 3-60 karakter, hanya huruf dan spasi';
    }
}

// VALIDASI KODE UNIT
if (!isset($_POST['kemah_unit']) || !is_string($_POST['kemah_unit'])) {
    $errors['unit'] = 'Kode unit wajib diisi';
} else {
    $unit = trim($_POST['kemah_unit']);

    if (!preg_match('/^T-[0-9]{2}[A-Z]$/D', $unit)) {
        $errors['unit'] = 'Format unit harus T-, 2 digit, dan 1 huruf kapital';
    }
}

// VALIDASI LAMA SEWA
if (!isset($_POST['kemah_hari']) || !is_string($_POST['kemah_hari'])) {
    $errors['hari'] = 'Lama sewa wajib diisi';
} else {
    $hari = $_POST['kemah_hari'];

    if (!preg_match('/^[0-9]+$/D', $hari) ||
        (int)$hari < 1 || (int)$hari > 14) {
        $errors['hari'] = 'Lama sewa harus bilangan bulat 1-14';
    } else {
        $hari = (int)$hari;
    }
}

// VALIDASI KAPASITAS
if (!isset($_POST['kemah_kapasitas']) || !is_string($_POST['kemah_kapasitas'])) {
    $errors['kapasitas'] = 'Kapasitas wajib dipilih';
} else {
    $kapasitas = $_POST['kemah_kapasitas'];

    if (!in_array($kapasitas, ['Dua', 'Empat', 'Enam'], true)) {
        $errors['kapasitas'] = 'Pilih kapasitas yang tersedia';
    }
}

// VALIDASI TUJUAN KEMAH
if (!isset($_POST['kemah_tujuan']) || !is_string($_POST['kemah_tujuan'])) {
    $errors['tujuan'] = 'Lokasi berkemah wajib diisi';
} else {
    $tujuan = trim($_POST['kemah_tujuan']);

    if (!preg_match('/^[\p{L}0-9 ]{4,70}$/uD', $tujuan)) {
        $errors['tujuan'] = 'Tujuan harus 4-70 karakter, hanya huruf, angka dan spasi';
    }
}

// VALIDASI FOTO KONDISI
$statusImage = false;
$namaImage = '';
$fileExt = '';

if (isset($_FILES['kemah_kondisi']) &&
    $_FILES['kemah_kondisi']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['kemah_kondisi'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['kondisi'] = 'Gambar gagal diunggah';

    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['kondisi'] = 'Ukuran gambar maksimal 2 MB';

    } else {
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);

        if (!isset($allowed[$fileExt]) ||
            $mime !== $allowed[$fileExt]) {

            $errors['kondisi'] = 'File harus JPG, JPEG atau PNG';

        } else {
            $statusImage = true;
        }
    }
}

// JIKA ADA ERROR VALIDASI
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// KONEKSI DATABASE
include(__DIR__ . '/assets/env.php');

// SIMPAN GAMBAR
if ($statusImage) {

    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;

    $folder = __DIR__ . '/assets/img/';

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    if (!move_uploaded_file(
        $file['tmp_name'],
        $folder . $namaImage
    )) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }
}

// SIMPAN DATA KE TABEL SEWA_TENDA
$sql = "INSERT INTO sewa_tenda
        (penyewa, unit, hari, kapasitas, tujuan, kondisi)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $sql);

$result = false;

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "ssisss",
        $penyewa,
        $unit,
        $hari,
        $kapasitas,
        $tujuan,
        $namaImage
    );

    $result = mysqli_stmt_execute($stmt);
}

// JIKA DATABASE GAGAL
if (!$result) {

    $pesanError = $stmt
        ? mysqli_stmt_error($stmt)
        : mysqli_error($koneksi);

    if ($statusImage && file_exists(__DIR__ . '/assets/img/' . $namaImage)) {
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => $pesanError
    ]);
    exit();
}

// URL GAMBAR
$urlImage = '';

if ($namaImage !== '') {
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// RESPONS BERHASIL
http_response_code(201);

echo json_encode([
    'status' => 'success',
    'msg' => 'Data sewa tenda berhasil disimpan',
    'data' => [
        'id' => $koneksi->insert_id,
        'penyewa' => $penyewa,
        'unit' => $unit,
        'hari' => $hari,
        'kapasitas' => $kapasitas,
        'tujuan' => $tujuan,
        'kondisi' => $namaImage,
        'kondisi_url' => $urlImage
    ]
]);

if ($stmt) {
    mysqli_stmt_close($stmt);
}
