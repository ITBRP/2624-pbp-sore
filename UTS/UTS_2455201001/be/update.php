<?php
// Perbarui data lokakarya batik sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        [$_POST, $_FILES] = request_parse_body();
    } else {
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel lokakarya_batik ke baris dengan ID yang diminta.
$q = "SELECT id, teknik, kelompok, peserta, meja, motif, IFNULL(sketsa, '') AS sketsa FROM lokakarya_batik WHERE id = $id";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih gambar baru.
$row = $result->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// Lima isian pertama wajib dikirim saat edit, tidak boleh kosong atau hanya berisi spasi.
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

// 2. Validasi Nama Kelompok (4-50 karakter, hanya huruf, angka 0-9, dan spasi)
if (!isset($_POST['batik_kelompok']) || !is_string($_POST['batik_kelompok']) || trim($_POST['batik_kelompok']) === '') {
    $errors['kelompok'] = 'batik_kelompok is required';
} else {
    $batik_kelompok = trim($_POST['batik_kelompok'], ' ');
    if (!preg_match('/^[\p{L}0-9 ]{4,50}$/uD', $batik_kelompok)) {
        $errors['kelompok'] = 'Nama kelompok harus 4 sampai 50 karakter berupa huruf, angka dan spasi';
    }
}

// 3. Validasi Jumlah Peserta (bilangan bulat 2-24, kelipatan 2)
if (!isset($_POST['batik_peserta']) || !is_string($_POST['batik_peserta']) || trim($_POST['batik_peserta']) === '') {
    $errors['peserta'] = 'batik_peserta is required';
} else {
    $batik_peserta = $_POST['batik_peserta'];
    if (!preg_match('/^[0-9]+$/D', $batik_peserta) || $batik_peserta < 2 || $batik_peserta > 24) {
        $errors['peserta'] = 'Jumlah peserta harus bilangan bulat antara 2 dan 24';
    } elseif ((int)$batik_peserta % 2 !== 0) {
        $errors['peserta'] = 'Jumlah peserta harus genap.';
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
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['sketsa'] ?? '';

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

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if ($statusImage) {
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel lokakarya_batik berdasarkan ID.
$sql = "
    UPDATE lokakarya_batik SET teknik = ?, kelompok = ?, peserta = ?, meja = ?, motif = ?, sketsa = ?
    WHERE id = ?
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
        $namaImage,
        $id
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

// Hapus file lama setelah data berhasil diubah.
if ($statusImage) {
    $namaFileLama = basename($row['sketsa'] ?? '');
    if ($namaFileLama !== '') {
        $fileLama = __DIR__ . '/assets/img/' . $namaFileLama;
        if (is_file($fileLama)) {
            unlink($fileLama);
        }
    }
}

// Susun URL lengkap untuk sketsa jika ada gambar.
$urlImage = '';
if ($namaImage != '') {
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'teknik' => $batik_teknik,
        'kelompok' => $batik_kelompok,
        'peserta' => $batik_peserta,
        'meja' => $batik_meja,
        'motif' => $batik_motif,
        'sketsa' => $namaImage,
        'sketsa_url' => $urlImage
    ]
]);