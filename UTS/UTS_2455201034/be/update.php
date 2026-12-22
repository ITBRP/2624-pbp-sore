
<?php
// Perbarui data resep kopi sesuai ID yang dikirim dari edit.html.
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
// Baca ID dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Tolak ID yang hilang, salah format, nol, atau negatif.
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
// Data lama diperlukan untuk mempertahankan gambar jika tidak ada gambar baru.
$q = "SELECT id, minuman, resep, takaran, metode, langkah, hasil
      FROM resep_kopi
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

// Jika data tidak ditemukan, kembalikan status 404.
if ($result->num_rows == 0) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// ID bersifat unik, jadi cukup ambil satu baris.
$row = $result->fetch_assoc();

// VALIDASI ISIAN FORM
// Kumpulkan pesan kesalahan berdasarkan nama kolom database.
$errors = [];

// Validasi nama minuman.
if (!isset($_POST['seduh_minuman']) || !is_string($_POST['seduh_minuman'])) {
    $errors['minuman'] = 'Nama minuman wajib diisi';
} else {
    $seduh_minuman = trim($_POST['seduh_minuman']);

    if (mb_strlen($seduh_minuman, 'UTF-8') < 3 || mb_strlen($seduh_minuman, 'UTF-8') > 50) {
        $errors['minuman'] = 'Nama minuman harus 3 sampai 50 karakter';
    }
}

// Validasi kode resep.
// Format harus tiga huruf kecil, tanda hubung, dan dua angka.
if (!isset($_POST['seduh_resep']) || !is_string($_POST['seduh_resep'])) {
    $errors['resep'] = 'Kode resep wajib diisi';
} else {
    $seduh_resep = trim($_POST['seduh_resep']);

    if (!preg_match('/^[a-z]{3}-[0-9]{2}$/D', $seduh_resep)) {
        $errors['resep'] = 'Format resep harus tiga huruf kecil dan dua angka, contoh kop-01';
    }
}

// Validasi takaran.
if (!isset($_POST['seduh_takaran']) || !is_string($_POST['seduh_takaran'])) {
    $errors['takaran'] = 'Takaran wajib diisi';
} else {
    $seduh_takaran = $_POST['seduh_takaran'];

    if (!preg_match('/^[0-9]+$/D', $seduh_takaran) || (int)$seduh_takaran < 5 || (int)$seduh_takaran > 60) {
        $errors['takaran'] = 'Takaran harus bilangan bulat antara 5 sampai 60';
    }
}

// Validasi metode penyeduhan.
if (!isset($_POST['seduh_metode']) || !is_string($_POST['seduh_metode'])) {
    $errors['metode'] = 'Metode penyeduhan wajib dipilih';
} else {
    $seduh_metode = $_POST['seduh_metode'];

    if (!in_array($seduh_metode, ['Tubruk', 'Espreso', 'Filter'], true)) {
        $errors['metode'] = 'Pilih metode penyeduhan yang tersedia';
    }
}

// Validasi langkah pembuatan.
if (!isset($_POST['seduh_langkah']) || !is_string($_POST['seduh_langkah'])) {
    $errors['langkah'] = 'Langkah pembuatan wajib diisi';
} else {
    $seduh_langkah = trim($_POST['seduh_langkah']);

    if (mb_strlen($seduh_langkah, 'UTF-8') < 20 || mb_strlen($seduh_langkah, 'UTF-8') > 220) {
        $errors['langkah'] = 'Langkah pembuatan harus 20 sampai 220 karakter';
    }
}

// VALIDASI GAMBAR
// Pertahankan nama gambar lama jika pengguna tidak memilih gambar baru.
$statusImage = false;
$namaImage = $row['hasil'] ?? '';

// Pemeriksaan gambar hanya dilakukan jika pengguna memilih file baru.
if (isset($_FILES['seduh_hasil']) && $_FILES['seduh_hasil']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['seduh_hasil'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['hasil'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['hasil'] = 'Ukuran gambar maksimal 2 MB';
    } else {
        // Jenis gambar yang diperbolehkan adalah JPG, JPEG, dan PNG.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Cocokkan ekstensi dengan jenis file sebenarnya.
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['hasil'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $statusImage = true;
        }
    }
}

// Jika ada kesalahan, hentikan proses sebelum mengubah database.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Jika ada gambar baru, buat nama file secara acak.
if ($statusImage) {
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;

    // Pindahkan gambar baru ke folder assets/img.
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }
}

// UPDATE mengubah data resep kopi berdasarkan ID.
$sql = "
    UPDATE resep_kopi
    SET minuman = ?, resep = ?, takaran = ?, metode = ?, langkah = ?, hasil = ?
    WHERE id = ?
";

// Siapkan query agar nilai input diproses sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);

// Jalankan query dengan nilai yang sudah divalidasi.
$result = false;

if ($stmt) {
    $result = mysqli_stmt_execute($stmt, [
        $seduh_minuman,
        $seduh_resep,
        $seduh_takaran,
        $seduh_metode,
        $seduh_langkah,
        $namaImage,
        $id
    ]);
}

// Jika query gagal, hapus gambar baru yang sudah telanjur diunggah.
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

// Hapus gambar lama hanya setelah database berhasil diperbarui.
if ($statusImage && !empty($row['hasil'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['hasil']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Buat URL gambar untuk ditampilkan di browser.
$urlImage = '';

if ($namaImage != '') {
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim data terbaru setelah proses update berhasil.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'minuman' => $seduh_minuman,
        'resep' => $seduh_resep,
        'takaran' => (int)$seduh_takaran,
        'metode' => $seduh_metode,
        'langkah' => $seduh_langkah,
        'hasil' => $namaImage,
        'hasil_url' => $urlImage
    ]
]);
