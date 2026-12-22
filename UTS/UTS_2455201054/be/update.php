
<?php
// Perbarui data peserta renang sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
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
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded'
        ]);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// Ambil data lama berdasarkan ID.
$q = "SELECT
        id,
        renang_peserta,
        renang_level,
        renang_lintasan,
        renang_gaya,
        renang_target,
        renang_kartu
      FROM kelas_renang
      WHERE id = $id";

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

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
$errors = [];

// Validasi nama peserta.
if (!isset($_POST['renang_peserta']) || !is_string($_POST['renang_peserta'])) {
    $errors['peserta'] = 'renang_peserta wajib diisi';
} else {
    $renang_peserta = trim($_POST['renang_peserta']);

    if (!preg_match('/^[\p{L} ]{3,58}$/uD', $renang_peserta)) {
        $errors['peserta'] = 'Nama peserta harus 3 sampai 58 karakter berupa huruf dan spasi';
    }
}

// Validasi level renang.
if (!isset($_POST['renang_level']) || !is_string($_POST['renang_level'])) {
    $errors['level'] = 'renang_level wajib diisi';
} else {
    $renang_level = $_POST['renang_level'];

    if (!in_array($renang_level, ['Dasar', 'Menengah', 'Lanjut'], true)) {
        $errors['level'] = 'Pilih level Dasar, Menengah, atau Lanjut';
    }
}

// Validasi lintasan.
if (!isset($_POST['renang_lintasan']) || !is_string($_POST['renang_lintasan'])) {
    $errors['lintasan'] = 'renang_lintasan wajib diisi';
} else {
    $renang_lintasan = $_POST['renang_lintasan'];

    if (!preg_match('/^L[1-8]-[PS]$/D', $renang_lintasan)) {
        $errors['lintasan'] = 'Format lintasan tidak valid';
    }
}

// Validasi gaya renang.
if (!isset($_POST['renang_gaya']) || !is_string($_POST['renang_gaya'])) {
    $errors['gaya'] = 'renang_gaya wajib diisi';
} else {
    $renang_gaya = $_POST['renang_gaya'];

    if (!in_array($renang_gaya, ['Bebas', 'Dada', 'Punggung'], true)) {
        $errors['gaya'] = 'Pilih gaya Bebas, Dada, atau Punggung';
    }
}

// Validasi target jarak renang.
if (!isset($_POST['renang_target']) || !is_string($_POST['renang_target'])) {
    $errors['target'] = 'renang_target wajib diisi';
} else {
    $renang_target = $_POST['renang_target'];

    if (
        !preg_match('/^[0-9]+$/D', $renang_target) ||
        $renang_target < 25 ||
        $renang_target > 1000 ||
        $renang_target % 25 !== 0
    ) {
        $errors['target'] = 'Target harus bilangan bulat 25 sampai 1000 dan kelipatan 25';
    }
}

// VALIDASI GAMBAR
$statusImage = false;

// Pertahankan nama file gambar lama jika tidak ada gambar baru.
$namaImage = $row['renang_kartu'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES.
if (isset($_FILES['renang_kartu']) && $_FILES['renang_kartu']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['renang_kartu'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['kartu'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['kartu'] = 'Ukuran gambar maksimal 2 MB';
    } else {
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (
            !isset($allowed[$fileExt]) ||
            mime_content_type($file['tmp_name']) !== $allowed[$fileExt]
        ) {
            $errors['kartu'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $statusImage = true;
        }
    }
}

// Kirim semua kesalahan sekaligus.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Simpan gambar baru jika pengguna mengunggahnya.
if ($statusImage) {
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }
}

// UPDATE data peserta renang.
$sql = "
    UPDATE kelas_renang SET
        renang_peserta = ?,
        renang_level = ?,
        renang_lintasan = ?,
        renang_gaya = ?,
        renang_target = ?,
        renang_kartu = ?
    WHERE id = ?
";

// Siapkan query menggunakan prepared statement.
$stmt = mysqli_prepare($koneksi, $sql);

$result = false;

if ($stmt) {
    $result = mysqli_stmt_execute(
        $stmt,
        [
            $renang_peserta,
            $renang_level,
            $renang_lintasan,
            $renang_gaya,
            $renang_target,
            $namaImage,
            $id
        ]
    );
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

// Hapus gambar lama setelah data berhasil diperbarui dengan gambar baru.
if ($statusImage && !empty($row['renang_kartu'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['renang_kartu']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Susun URL gambar agar browser bisa menampilkan gambar.
$urlImage = '';

if ($namaImage != '') {
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim data terbaru.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'peserta' => $renang_peserta,
        'level' => $renang_level,
        'lintasan' => $renang_lintasan,
        'gaya' => $renang_gaya,
        'target' => $renang_target,
        'kartu' => $namaImage,
        'kartu_url' => $urlImage
    ]
]);
