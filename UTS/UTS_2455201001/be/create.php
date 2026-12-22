<?php
// Simpan data lokakarya batik baru dari form create.html dan kirim hasilnya dalam format JSON.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}
// VALIDASI ISIAN FORM
// Kumpulkan pesan per kolom. Kunci array errors mengikuti nama kolom database.
$errors = [];

// 1. Validasi Teknik Batik (ENUM: Tulis, Cap, Kombinasi)
if (!isset($_POST['batik_teknik']) || !is_string($_POST['batik_teknik']) || trim($_POST['batik_teknik']) === '') {
    $errors['teknik'] = 'batik_teknik is required';
} else {
    $batik_teknik = $_POST['batik_teknik'];
    if (!in_array($batik_teknik, ['Tulis', 'Cap', 'Kombinasi'], true)) {
        $errors['teknik'] = 'Pilih teknik batik yang tersedia (Tulis, Cap, atau Kombinasi)';
    }
}

// 2. Validasi Nama Kelompok (4-50 karakter, hanya huruf, angka, dan spasi)
if (!isset($_POST['batik_kelompok']) || !is_string($_POST['batik_kelompok']) || trim($_POST['batik_kelompok']) === '') {
    $errors['kelompok'] = 'batik_kelompok is required';
} else {
    $batik_kelompok = trim($_POST['batik_kelompok'], ' ');
    if (!preg_match('/^[\p{L}\d ]{4,50}$/uD', $batik_kelompok)) {
        $errors['kelompok'] = 'Nama kelompok harus 4 sampai 50 karakter berupa huruf, angka dan spasi';
    }
}

// 3. Validasi Jumlah Peserta (bilangan bulat 2-24, kelipatan 2)
if (!isset($_POST['batik_peserta']) || !is_string($_POST['batik_peserta']) || trim($_POST['batik_peserta']) === '') {
    $errors['peserta'] = 'batik_peserta is required';
} else {
    $batik_peserta = $_POST['batik_peserta'];
    if (!preg_match('/^[0-9]+$/D', $batik_peserta) || $batik_peserta < 2 || $batik_peserta > 24) {
        $errors['peserta'] = 'Jumlah peserta harus bilangan bulat.';
    } elseif ((int)$batik_peserta % 2 !== 0) {
        $errors['peserta'] = 'Jumlah peserta harus genap';
    }
}

// 4. Validasi Kode Meja (awalan BTK kapital diikuti 2 digit)
if (!isset($_POST['batik_meja']) || !is_string($_POST['batik_meja']) || trim($_POST['batik_meja']) === '') {
    $errors['meja'] = 'batik_meja is required';
} else {
    $batik_meja = $_POST['batik_meja'];
    if (!preg_match('/^BTK[0-9]{2}$/D', $batik_meja)) {
        $errors['meja'] = 'Kode meja harus diawali BTK kapital diikuti 2 digit angka (contoh: BTK12)';
    }
}

// 5. Validasi Motif (5-90 karakter)
if (!isset($_POST['batik_motif']) || !is_string($_POST['batik_motif']) || trim($_POST['batik_motif']) === '') {
    $errors['motif'] = 'batik_motif is required';
} else {
    $batik_motif = trim($_POST['batik_motif']);
    $panjangMotif = mb_strlen($batik_motif, 'UTF-8');
    if ($panjangMotif < 5 || $panjangMotif > 90) {
        $errors['motif'] = 'Motif harus 5 sampai 90 karakter';
    }
}

// 6. VALIDASI GAMBAR SKETSA (Opsional: JPG, JPEG, atau PNG, maksimal 2 MB)
$statusImage = false;
$namaImage = '';

if (isset($_FILES['batik_sketsa']) && $_FILES['batik_sketsa']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['batik_sketsa'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['sketsa'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        // Batas maksimal 2 MB sesuai spesifikasi UTS
        $errors['sketsa'] = 'Ukuran gambar maksimal 2 MB';
    } else {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['sketsa'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $statusImage = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan data.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Muat koneksi database ($koneksi) dan alamat backend ($base_url) dari env.php.
include('assets/env.php');

if ($statusImage) {
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// INSERT ke tabel lokakarya_batik
$sql = "
    INSERT INTO lokakarya_batik (teknik, kelompok, peserta, meja, motif, sketsa)
    VALUES (?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if ($stmt) {
    $result = mysqli_stmt_execute($stmt, [
        $batik_teknik,
        $batik_kelompok,
        $batik_peserta,
        $batik_meja,
        $batik_motif,
        $namaImage
    ]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if (!$result) {
    if ($statusImage) {
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Susun URL lengkap untuk sketsa jika ada gambar.
$urlImage = '';
if ($namaImage != '') {
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Status 201 berarti data baru berhasil dibuat.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $koneksi->insert_id,
        'teknik' => $batik_teknik,
        'kelompok' => $batik_kelompok,
        'peserta' => $batik_peserta,
        'meja' => $batik_meja,
        'motif' => $batik_motif,
        'sketsa' => $namaImage,
        'sketsa_url' => $urlImage
    ]
]);