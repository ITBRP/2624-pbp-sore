<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON beserta kode HTTP, lalu berhenti.
function kirim($kode, $isi) {
    http_response_code($kode);
    echo json_encode($isi);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// ID harus bilangan bulat positif.
$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}

include('assets/env.php');

// Cari data berdasarkan ID.
$stmt = mysqli_prepare($koneksi, "SELECT * FROM laporan_fasilitas WHERE id = ?");
if (!$stmt || !mysqli_stmt_execute($stmt, [$id])) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$data) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}
$fotoLama = (string) $data['lampiran'];

// Validasi ulang, aturannya sama dengan create.php.
$errors = [];

// Ambil lima isian wajib. Tolak jika tidak dikirim, kosong, atau hanya spasi.
$input = [];
foreach (['ruang', 'objek', 'prioritas', 'pelapor', 'masalah'] as $kolom) {
    $nama = 'lapor_' . $kolom;
    if (!isset($_POST[$nama]) || !is_string($_POST[$nama]) || trim($_POST[$nama]) === '') {
        $errors[$kolom] = $nama . ' wajib diisi';
    } else {
        $input[$kolom] = $_POST[$nama];
    }
}

// Ruang: dua huruf kapital, titik, lalu 3 digit. Contoh AB.204.
if (isset($input['ruang']) && !preg_match('/^[A-Z]{2}\.[0-9]{3}$/D', $input['ruang'])) {
    $errors['ruang'] = 'Format: dua huruf kapital, titik, 3 digit (AB.204)';
}

// Objek harus sama persis dengan salah satu pilihan.
if (isset($input['objek']) && !in_array($input['objek'], ['Lampu', 'Kursi', 'Pintu', 'Proyektor'], true)) {
    $errors['objek'] = 'Pilih Lampu, Kursi, Pintu, atau Proyektor';
}

// Prioritas: bilangan bulat 1 sampai 5.
if (isset($input['prioritas'])) {
    if (!preg_match('/^-?[0-9]+$/D', $input['prioritas'])) {
        $errors['prioritas'] = 'Prioritas harus bilangan bulat 1 sampai 5';
    } elseif ((int) $input['prioritas'] < 1) {
        $errors['prioritas'] = 'Prioritas paling rendah adalah 1.';
    } elseif ((int) $input['prioritas'] > 5) {
        $errors['prioritas'] = 'Prioritas paling tinggi adalah 5.';
    }
}

// Pelapor: 3 sampai 70 karakter, hanya huruf dan spasi.
if (isset($input['pelapor'])) {
    $input['pelapor'] = trim($input['pelapor']);
    if (!preg_match('/^[\p{L} ]{3,70}$/uD', $input['pelapor'])) {
        $errors['pelapor'] = 'Nama harus 3 sampai 70 karakter, hanya huruf dan spasi';
    }
}

// Masalah: 15 sampai 180 karakter.
if (isset($input['masalah'])) {
    $input['masalah'] = trim($input['masalah']);
    $panjang = mb_strlen($input['masalah']);
    if ($panjang < 15 || $panjang > 180) {
        $errors['masalah'] = 'Uraian masalah harus 15 sampai 180 karakter';
    }
}

// Gambar opsional: JPG, JPEG, atau PNG, maksimal 2 MB.
$adaFoto = false;
if (isset($_FILES['lapor_lampiran']) && $_FILES['lapor_lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['lapor_lampiran'];
    // UPLOAD_ERR_INI_SIZE: file melebihi batas upload di php.ini.
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || ($file['error'] === UPLOAD_ERR_OK && $file['size'] > 2 * 1024 * 1024)) {
        $errors['lampiran'] = 'Ukuran gambar maksimal 2 MB';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['lampiran'] = 'Gambar gagal diunggah';
    } else {
        // Ekstensi harus cocok dengan isi file.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$ext]) || mime_content_type($file['tmp_name']) !== $allowed[$ext]) {
            $errors['lampiran'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $adaFoto = true;
        }
    }
}

// Kirim semua kesalahan sekaligus sebelum menyimpan apa pun.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
    exit();
}

// Tanpa file baru, nama gambar lama dipertahankan.
$namaFoto = $fotoLama;
if ($adaFoto) {
    $namaFoto = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaFoto)) {
        kirim(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

$sql = "UPDATE laporan_fasilitas SET ruang = ?, objek = ?, prioritas = ?, pelapor = ?, masalah = ?, lampiran = ? WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
if (!$stmt || !mysqli_stmt_execute($stmt, [
    $input['ruang'], $input['objek'], (int) $input['prioritas'], $input['pelapor'], $input['masalah'], $namaFoto, $id
])) {
    if ($adaFoto) {
        unlink(__DIR__ . '/assets/img/' . $namaFoto);
    }
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

// Gambar lama dihapus setelah perubahan berhasil disimpan.
$lama = __DIR__ . '/assets/img/' . $fotoLama;
if ($adaFoto && $fotoLama !== '' && is_file($lama)) {
    unlink($lama);
}

$data = [
    'id' => (int) $id,
    'ruang' => $input['ruang'],
    'objek' => $input['objek'],
    'prioritas' => (int) $input['prioritas'],
    'pelapor' => $input['pelapor'],
    'masalah' => $input['masalah'],
    'lampiran' => $namaFoto
];
$data['lampiran_url'] = $data['lampiran'] === '' ? '' : $base_url . 'assets/img/' . rawurlencode($data['lampiran']);
kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $data]);