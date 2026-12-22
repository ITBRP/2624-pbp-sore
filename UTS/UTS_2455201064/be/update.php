
<?php
header("Content-Type: application/json; charset=UTF-8");

// Menerima POST atau PUT
if ($_SERVER['REQUEST_METHOD'] !== 'POST' &&
    $_SERVER['REQUEST_METHOD'] !== 'PUT') {

    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Validasi ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// PUT hanya mendukung form-urlencoded
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($tipe, 'application/x-www-form-urlencoded') === 0) {
        parse_str(file_get_contents('php://input'), $_POST);
    } else {
        http_response_code(415);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gunakan POST untuk upload gambar'
        ]);
        exit();
    }
}

// Koneksi database
include(__DIR__ . '/assets/env.php');

// Ambil data lama dari tabel sewa_tenda
$sql = "SELECT * FROM sewa_tenda WHERE id = ?";
$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $koneksi->error
    ]);
    exit();
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data tidak ditemukan'
    ]);
    exit();
}

// VALIDASI DATA
$errors = [];

// Nama penyewa
if (!isset($_POST['kemah_penyewa']) ||
    !is_string($_POST['kemah_penyewa'])) {

    $errors['penyewa'] = 'Nama penyewa wajib diisi';

} else {
    $penyewa = trim($_POST['kemah_penyewa']);

    if (!preg_match('/^[\p{L} ]{3,60}$/uD', $penyewa)) {
        $errors['penyewa'] = 'Nama harus 3-60 karakter, hanya huruf dan spasi';
    }
}

// Kode unit
if (!isset($_POST['kemah_unit']) ||
    !is_string($_POST['kemah_unit'])) {

    $errors['unit'] = 'Kode unit wajib diisi';

} else {
    $unit = trim($_POST['kemah_unit']);

    if (!preg_match('/^T-[0-9]{2}[A-Z]$/D', $unit)) {
        $errors['unit'] = 'Format unit harus T-, 2 digit, dan 1 huruf kapital';
    }
}

// Lama sewa
if (!isset($_POST['kemah_hari']) ||
    !is_string($_POST['kemah_hari'])) {

    $errors['hari'] = 'Lama sewa wajib diisi';

} else {
    $hariInput = $_POST['kemah_hari'];

    if (!preg_match('/^[0-9]+$/D', $hariInput) ||
        (int)$hariInput < 1 ||
        (int)$hariInput > 14) {

        $errors['hari'] = 'Lama sewa harus bilangan bulat 1-14';

    } else {
        $hari = (int)$hariInput;
    }
}

// Kapasitas
if (!isset($_POST['kemah_kapasitas']) ||
    !is_string($_POST['kemah_kapasitas'])) {

    $errors['kapasitas'] = 'Kapasitas wajib dipilih';

} else {
    $kapasitas = $_POST['kemah_kapasitas'];

    if (!in_array($kapasitas, ['Dua', 'Empat', 'Enam'], true)) {
        $errors['kapasitas'] = 'Pilih kapasitas yang tersedia';
    }
}

// Tujuan
if (!isset($_POST['kemah_tujuan']) ||
    !is_string($_POST['kemah_tujuan'])) {

    $errors['tujuan'] = 'Lokasi berkemah wajib diisi';

} else {
    $tujuan = trim($_POST['kemah_tujuan']);

    if (!preg_match('/^[\p{L}0-9 ]{4,70}$/uD', $tujuan)) {
        $errors['tujuan'] = 'Tujuan harus 4-70 karakter, hanya huruf, angka dan spasi';
    }
}

// VALIDASI FOTO
$statusImage = false;
$namaImage = $row['kondisi'] ?? '';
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

        $fileExt = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        $mime = mime_content_type($file['tmp_name']);

        if (!isset($allowed[$fileExt]) ||
            $mime !== $allowed[$fileExt]) {

            $errors['kondisi'] = 'File harus JPG, JPEG atau PNG';

        } else {
            $statusImage = true;
        }
    }
}

// JIKA ADA ERROR
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// SIMPAN FOTO BARU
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

// UPDATE DATA KE TABEL SEWA_TENDA
$sql = "
    UPDATE sewa_tenda
    SET
        penyewa = ?,
        unit = ?,
        hari = ?,
        kapasitas = ?,
        tujuan = ?,
        kondisi = ?
    WHERE id = ?
";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    if ($statusImage) {
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $koneksi->error
    ]);
    exit();
}

$stmt->bind_param(
    "ssisssi",
    $penyewa,
    $unit,
    $hari,
    $kapasitas,
    $tujuan,
    $namaImage,
    $id
);

$result = $stmt->execute();

if (!$result) {
    $pesanError = $stmt->error;

    if ($statusImage) {
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => $pesanError
    ]);
    exit();
}

$stmt->close();

// HAPUS FOTO LAMA JIKA DIGANTI
if ($statusImage && !empty($row['kondisi'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['kondisi']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// URL FOTO
$urlImage = '';

if ($namaImage !== '') {
    $urlImage = $base_url .
        'assets/img/' .
        rawurlencode($namaImage);
}

// RESPONS BERHASIL
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Data sewa tenda berhasil diperbarui',
    'data' => [
        'id' => $id,
        'penyewa' => $penyewa,
        'unit' => $unit,
        'hari' => $hari,
        'kapasitas' => $kapasitas,
        'tujuan' => $tujuan,
        'kondisi' => $namaImage,
        'kondisi_url' => $urlImage
    ]
]);
