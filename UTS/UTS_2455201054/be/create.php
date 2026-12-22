
<?php
// Menambahkan peserta baru dari form create.html dan mengirim hasilnya dalam format JSON.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain digunakan, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// Nama input menggunakan nama persis sesuai instruksi dosen.
// Kunci errors mengikuti nama kolom JSON, yaitu peserta, level, lintasan, gaya, dan target.
$errors = [];

// Validasi nama peserta.
// Nama harus 3-58 karakter dan hanya boleh berisi huruf serta spasi.
if (!isset($_POST['renang_peserta']) || !is_string($_POST['renang_peserta'])) {
    $errors['peserta'] = 'renang_peserta is required';
} else {
    $renang_peserta = trim($_POST['renang_peserta'], ' ');

    if (!preg_match('/^[\p{L} ]{3,58}$/uD', $renang_peserta)) {
        $errors['peserta'] = 'Nama peserta harus 3 sampai 58 karakter berupa huruf dan spasi';
    }
}

// Validasi level peserta.
// Nilai harus sama persis dengan pilihan ENUM pada database.
if (!isset($_POST['renang_level']) || !is_string($_POST['renang_level'])) {
    $errors['level'] = 'renang_level is required';
} else {
    $renang_level = $_POST['renang_level'];

    if (!in_array($renang_level, ['Dasar', 'Menengah', 'Lanjut'], true)) {
        $errors['level'] = 'Pilih level Dasar, Menengah, atau Lanjut';
    }
}

// Validasi label lintasan.
// Format yang diperbolehkan: huruf L, angka 1-8, tanda hubung, lalu P atau S kapital.
if (!isset($_POST['renang_lintasan']) || !is_string($_POST['renang_lintasan'])) {
    $errors['lintasan'] = 'renang_lintasan is required';
} else {
    $renang_lintasan = trim($_POST['renang_lintasan'], ' ');

    if (!preg_match('/^L[1-8]-[PS]$/D', $renang_lintasan)) {
        $errors['lintasan'] = 'Format lintasan harus L1-P sampai L8-S';
    }
}

// Validasi gaya renang.
// Nilai harus sesuai dengan pilihan ENUM.
if (!isset($_POST['renang_gaya']) || !is_string($_POST['renang_gaya'])) {
    $errors['gaya'] = 'renang_gaya is required';
} else {
    $renang_gaya = $_POST['renang_gaya'];

    if (!in_array($renang_gaya, ['Bebas', 'Dada', 'Punggung'], true)) {
        $errors['gaya'] = 'Pilih gaya Bebas, Dada, atau Punggung';
    }
}

// Validasi target jarak.
// Target harus bilangan bulat 25-1000 dan merupakan kelipatan 25.
if (!isset($_POST['renang_target']) || !is_string($_POST['renang_target'])) {
    $errors['target'] = 'renang_target is required';
} else {
    $renang_target = $_POST['renang_target'];

    if (
        !preg_match('/^[0-9]+$/D', $renang_target) ||
        (int)$renang_target < 25 ||
        (int)$renang_target > 1000 ||
        (int)$renang_target % 25 !== 0
    ) {
        $errors['target'] = 'Jarak latihan harus bilangan bulat 25-1000 dan kelipatan 25 meter';
    }
}

// VALIDASI GAMBAR KARTU
// Gambar bersifat opsional. Jika tidak ada gambar, nama file dan URL berupa string kosong.
$statusKartu = false;
$namaKartu = '';
$kartu_url = '';

// Periksa file hanya jika pengguna memilih gambar.
if (
    isset($_FILES['renang_kartu']) &&
    $_FILES['renang_kartu']['error'] !== UPLOAD_ERR_NO_FILE
) {
    $file = $_FILES['renang_kartu'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['kartu'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['kartu'] = 'Ukuran gambar maksimal 2 MB';
    } else {
        // Periksa ekstensi dan MIME file untuk memastikan format gambar benar.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);

        if (
            !isset($allowed[$fileExt]) ||
            $mime !== $allowed[$fileExt]
        ) {
            $errors['kartu'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $statusKartu = true;
        }
    }
}

// Kirim semua kesalahan sekaligus.
// Proses penyimpanan tidak dilakukan jika masih ada kesalahan.
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Setelah validasi berhasil, muat koneksi database dan alamat backend.
include('assets/env.php');

// Ubah target menjadi integer setelah lolos validasi.
$renang_target = (int)$renang_target;

// Jika ada gambar, buat nama file baru dan simpan ke folder assets/img.
if ($statusKartu) {
    // random_bytes membuat nama file acak agar tidak menimpa gambar lain.
    $namaKartu = bin2hex(random_bytes(16)) . '.' . $fileExt;

    // Simpan file ke folder be/assets/img/.
    $tujuan = __DIR__ . '/assets/img/' . $namaKartu;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }

    // Susun URL lengkap agar gambar dapat ditampilkan melalui browser.
    $kartu_url = $base_url . 'assets/img/' . rawurlencode($namaKartu);
}

// INSERT menambahkan peserta baru ke tabel kelas_renang.
$sql = "
    INSERT INTO kelas_renang
    (renang_peserta, renang_level, renang_lintasan,
     renang_gaya, renang_target, renang_kartu)
    VALUES (?, ?, ?, ?, ?, ?)
";

// Siapkan query menggunakan prepared statement.
$stmt = mysqli_prepare($koneksi, $sql);

// Jalankan query dengan nilai dari form.
$result = false;

if ($stmt) {
    mysqli_stmt_bind_param(
        $stmt,
        'ssssis',
        $renang_peserta,
        $renang_level,
        $renang_lintasan,
        $renang_gaya,
        $renang_target,
        $namaKartu
    );

    $result = mysqli_stmt_execute($stmt);
}

// Jika query gagal, hapus gambar yang sudah telanjur diunggah.
if (!$result) {
    if ($statusKartu) {
        unlink(__DIR__ . '/assets/img/' . $namaKartu);
    }

    if ($stmt) {
        mysqli_stmt_close($stmt);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Ambil ID peserta yang baru saja disimpan.
$id = mysqli_insert_id($koneksi);

// Tutup statement setelah proses selesai.
mysqli_stmt_close($stmt);

// Status 201 menandakan peserta berhasil ditambahkan.
http_response_code(201);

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
        'kartu' => $namaKartu,
        'kartu_url' => $kartu_url
    ]
], JSON_UNESCAPED_UNICODE);
