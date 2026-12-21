<?php
// Perbarui data reservasi sesuai ID yang dikirim dari edit.html.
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
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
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
    // Content-Type memberi tahu PHP cara membaca data yang dikirim. Gunakan teks kosong jika header ini tidak ada.
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        // Jika fungsi ini tersedia, pisahkan isian biasa ke $_POST dan file unggahan ke $_FILES.
        [$_POST, $_FILES] = request_parse_body();
    } else {
        // Format yang dikirim tidak dapat dibaca. Beri tahu pengguna format yang bisa dipakai.
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian ke baris dengan ID yang diminta. $id sudah dipastikan bilangan bulat.
$q = "SELECT id, pelanggan, jam, layanan, kursi, kapster, referensi FROM reservasi_pangkas WHERE id = $id";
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
// Aturannya sama dengan create.php. Kelima isian wajib dikirim saat mengubah data.
$errors = [];

// Nama pelanggan: 3 sampai 45 karakter, hanya huruf dan spasi.
if(!isset($_POST['pangkas_pelanggan']) || !is_string($_POST['pangkas_pelanggan'])){
    $errors['pelanggan'] = 'pangkas_pelanggan is required';
}else{
    // trim membuang spasi di awal dan akhir. Isian yang hanya berisi spasi menjadi teks kosong.
    $pelanggan = trim($_POST['pangkas_pelanggan'], ' ');
    // \p{L} menerima huruf. Huruf u membaca teks sebagai UTF-8. D memastikan $ cocok tepat di ujung teks.
    if(!preg_match('/^[\p{L} ]{3,45}$/uD', $pelanggan)){
        $errors['pelanggan'] = 'Nama harus 3 sampai 45 karakter berupa huruf dan spasi';
    }
}

// Jam kedatangan: format HH:MM, jam 09 sampai 20, menit hanya 00 atau 30.
if(!isset($_POST['pangkas_jam']) || !is_string($_POST['pangkas_jam'])){
    $errors['jam'] = 'pangkas_jam is required';
}else{
    $jam = trim($_POST['pangkas_jam'], ' ');
    if(!preg_match('/^[0-9]{2}:[0-9]{2}$/D', $jam)){
        $errors['jam'] = 'Jam harus berformat HH:MM, misalnya 14:30.';
    }elseif((int) substr($jam, 0, 2) < 9 || (int) substr($jam, 0, 2) > 20){
        $errors['jam'] = 'Jam kedatangan harus antara 09 dan 20.';
    }elseif(!in_array(substr($jam, 3, 2), ['00', '30'], true)){
        $errors['jam'] = 'Menit kedatangan harus 00 atau 30.';
    }
}

// Layanan: nilainya harus sama persis dengan salah satu pilihan ENUM.
if(!isset($_POST['pangkas_layanan']) || !is_string($_POST['pangkas_layanan'])){
    $errors['layanan'] = 'pangkas_layanan is required';
}else{
    $layanan = $_POST['pangkas_layanan'];
    if(!in_array($layanan, ['Potong', 'Cukur', 'Lengkap'], true)){
        $errors['layanan'] = 'Pilih layanan: Potong, Cukur, atau Lengkap';
    }
}

// Nomor kursi: bilangan bulat 1 sampai 8.
if(!isset($_POST['pangkas_kursi']) || !is_string($_POST['pangkas_kursi'])){
    $errors['kursi'] = 'pangkas_kursi is required';
}else{
    $kursi = trim($_POST['pangkas_kursi'], ' ');
    if(!preg_match('/^[1-8]$/D', $kursi)){
        $errors['kursi'] = 'Nomor kursi harus bilangan bulat 1 sampai 8';
    }
}

// Kapster: nilainya harus sama persis dengan salah satu pilihan ENUM.
if(!isset($_POST['pangkas_kapster']) || !is_string($_POST['pangkas_kapster'])){
    $errors['kapster'] = 'pangkas_kapster is required';
}else{
    $kapster = $_POST['pangkas_kapster'];
    if(!in_array($kapster, ['Bayu', 'Deni', 'Rudi'], true)){
        $errors['kapster'] = 'Pilih kapster: Bayu, Deni, atau Rudi';
    }
}

// VALIDASI GAMBAR (opsional)
// $statusImage baru bernilai true setelah gambar baru lolos pemeriksaan.
$statusImage = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['referensi'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['pangkas_referensi']) && (is_array($_FILES['pangkas_referensi']['error']) || $_FILES['pangkas_referensi']['error'] !== UPLOAD_ERR_NO_FILE)){
    $file = $_FILES['pangkas_referensi'];
    if(is_array($file['error'])){
        $errors['referensi'] = 'Kirim satu file gambar';
    }elseif($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE){
        $errors['referensi'] = 'Ukuran gambar maksimal 2 MB';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['referensi'] = 'Gambar gagal diunggah';
    }elseif($file['size'] > 2 * 1024 * 1024){
        // Batas 2 MB dihitung dengan 2 × 1024 × 1024 byte.
        $errors['referensi'] = 'Ukuran gambar maksimal 2 MB';
    }else{
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca isi file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['referensi'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusImage = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses. Data lama di database tidak disentuh.
if(count($errors) > 0){
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Simpan nama file lama sebelum $namaImage diganti, supaya bisa dihapus setelah update berhasil.
$namaLama = $namaImage;

if($statusImage){
    // Nama acak mencegah dua file bernama sama saling menimpa.
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE reservasi_pangkas
    SET pelanggan = ?, jam = ?, layanan = ?, kursi = ?, kapster = ?, referensi = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    // Isi tanda tanya sesuai urutan kolom. Nilai terakhir, $id, masuk ke WHERE.
    $result = mysqli_stmt_execute($stmt, [$pelanggan, $jam, $layanan, $kursi, $kapster, $namaImage, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusImage){
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama hanya setelah data berhasil diubah dan jika gambar diganti.
if($statusImage){
    // basename mengambil nama file saja. is_file memastikan file benar-benar ada sebelum dihapus.
    $fileLama = __DIR__ . '/assets/img/' . basename($namaLama);
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if($namaImage != ''){
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'pelanggan' => $pelanggan,
        'jam' => $jam,
        'layanan' => $layanan,
        'kursi' => (int) $kursi,
        'kapster' => $kapster,
        'referensi' => $namaImage,
        'referensi_url' => $urlImage
    ]
]);
