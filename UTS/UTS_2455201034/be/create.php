
<?php
// Menambahkan resep kopi baru dan mengirim hasilnya dalam format JSON.
header("Content-Type: application/json; charset=UTF-8");

// API hanya menerima POST untuk menambahkan resep kopi.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
$errors = [];

// Validasi nama minuman.
if (!isset($_POST['seduh_minuman']) || !is_string($_POST['seduh_minuman'])) {
    $errors['minuman'] = 'seduh_minuman is required';
} else {
    $seduh_minuman = trim($_POST['seduh_minuman']);

    if (mb_strlen($seduh_minuman) < 3 || mb_strlen($seduh_minuman) > 50) {
        $errors['minuman'] = 'Nama minuman harus 3 sampai 50 karakter';
    }
}

// Validasi kode resep.
if (!isset($_POST['seduh_resep']) || !is_string($_POST['seduh_resep'])) {
    $errors['resep'] = 'seduh_resep is required';
} else {
    $seduh_resep = trim($_POST['seduh_resep']);

    if (!preg_match('/^[a-z]{3}-[0-9]{2}$/D', $seduh_resep)) {
        $errors['resep'] = 'Tiga huruf pada kode resep harus huruf kecil.';
    }
}

// Validasi takaran kopi.
if (!isset($_POST['seduh_takaran']) || !is_string($_POST['seduh_takaran'])) {
    $errors['takaran'] = 'seduh_takaran is required';
} else {
    $seduh_takaran = trim($_POST['seduh_takaran']);

    if (!preg_match('/^[0-9]+$/D', $seduh_takaran) ||
        $seduh_takaran < 5 || $seduh_takaran > 60) {
        $errors['takaran'] = 'Takaran harus bilangan bulat antara 5 dan 60 gram';
    }
}

// Validasi metode seduh.
if (!isset($_POST['seduh_metode']) || !is_string($_POST['seduh_metode'])) {
    $errors['metode'] = 'seduh_metode is required';
} else {
    $seduh_metode = $_POST['seduh_metode'];

    if (!in_array($seduh_metode, ['Tubruk', 'Espreso', 'Filter'], true)) {
        $errors['metode'] = 'Pilih metode seduh yang tersedia';
    }
}

// Validasi cara penyajian.
if (!isset($_POST['seduh_langkah']) || !is_string($_POST['seduh_langkah'])) {
    $errors['langkah'] = 'seduh_langkah is required';
} else {
    $seduh_langkah = trim($_POST['seduh_langkah']);

    if (mb_strlen($seduh_langkah) < 20 || mb_strlen($seduh_langkah) > 220) {
        $errors['langkah'] = 'Cara penyajian harus 20 sampai 220 karakter';
    }
}

// VALIDASI GAMBAR
$statusImage = false;
$namaImage = '';

if (isset($_FILES['seduh_hasil']) &&
    $_FILES['seduh_hasil']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['seduh_hasil'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['hasil'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['hasil'] = 'Ukuran gambar maksimal 2 MB';
    } else {

        // Memeriksa ekstensi dan jenis file gambar.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset($allowed[$fileExt]) ||
            mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {

            $errors['hasil'] = 'File harus JPG, JPEG atau PNG';

        } else {
            $statusImage = true;
        }
    }
}

// Jika terdapat kesalahan, kirim semua pesan validasi.
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);

    exit();
}

// Menghubungkan database dan mengambil URL backend.
include('assets/env.php');

// Upload gambar jika pengguna memilih file.
if ($statusImage) {

    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;

    if (!move_uploaded_file(
        $file['tmp_name'],
        __DIR__ . '/assets/img/' . $namaImage
    )) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);

        exit();
    }
}

// Menyimpan resep kopi ke tabel resep_kopi.
$sql = "
    INSERT INTO resep_kopi
    (minuman, resep, takaran, metode, langkah, hasil)
    VALUES (?, ?, ?, ?, ?, ?)
";

// Menyiapkan query menggunakan MySQLi.
$stmt = mysqli_prepare($koneksi, $sql);

$result = false;

if ($stmt) {

    // Mengirim nilai input ke query.
    $result = mysqli_stmt_execute($stmt, [
        $seduh_minuman,
        $seduh_resep,
        $seduh_takaran,
        $seduh_metode,
        $seduh_langkah,
        $namaImage
    ]);
}

// Jika penyimpanan gagal, hapus gambar yang sudah diunggah.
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

// Membuat URL gambar untuk ditampilkan di browser.
$urlImage = '';

if ($namaImage !== '') {
    $urlImage = $base_url . '/assets/img/' . rawurlencode($namaImage);
}

// Mengirim respons berhasil dengan HTTP 201.
http_response_code(201);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $koneksi->insert_id,
        'minuman' => $seduh_minuman,
        'resep' => $seduh_resep,
        'takaran' => (int)$seduh_takaran,
        'metode' => $seduh_metode,
        'langkah' => $seduh_langkah,
        'hasil' => $namaImage,
        'hasil_url' => $urlImage
    ]
]);

if ($stmt) {
    mysqli_stmt_close($stmt);
}

$koneksi->close();
?>
