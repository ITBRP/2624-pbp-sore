<?php
// Simpan laporan fasilitas baru dan kirim hasilnya dalam format JSON.
header("Content-Type: application/json; charset=UTF-8");

// Hanya menerima POST. Metode lain dijawab 405.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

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
$namaFoto = '';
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

include('assets/env.php');

// Pindahkan gambar dengan nama acak agar tidak saling menimpa.
if ($adaFoto) {
    $namaFoto = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaFoto)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// Tanda tanya diisi terpisah agar input diperlakukan sebagai data (mencegah SQL injection).
$sql = "INSERT INTO laporan_fasilitas (ruang, objek, prioritas, pelapor, masalah, lampiran) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if ($stmt) {
    $result = mysqli_stmt_execute($stmt, [
        $input['ruang'], $input['objek'], (int) $input['prioritas'], $input['pelapor'], $input['masalah'], $namaFoto
    ]);
}

// Jika gagal disimpan, hapus gambar yang telanjur diunggah.
if (!$result) {
    if ($adaFoto) {
        unlink(__DIR__ . '/assets/img/' . $namaFoto);
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $koneksi->insert_id,
        'ruang' => $input['ruang'],
        'objek' => $input['objek'],
        'prioritas' => (int) $input['prioritas'],
        'pelapor' => $input['pelapor'],
        'masalah' => $input['masalah'],
        'lampiran' => $namaFoto,
        'lampiran_url' => $namaFoto === '' ? '' : $base_url . 'assets/img/' . rawurlencode($namaFoto)
    ]
]);