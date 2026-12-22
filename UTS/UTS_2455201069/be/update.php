<?php
header("Content-Type: application/json; charset=UTF-8");

// Form memakai POST; PUT didukung untuk klien seperti Postman (opsional).
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

// CEK ID: harus bilangan bulat positif (kosong, huruf, 0, atau negatif ditolak)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit();
}

// Untuk PUT, PHP tidak mengisi $_POST otomatis, jadi isi request dibaca manual.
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

include('assets/env.php');

// Ambil data lama: dibutuhkan untuk cek ID (404) dan mempertahankan gambar lama.
$q = "SELECT id, paket FROM pengiriman_paket WHERE id = $id";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Data not found']);
    exit();
}

// ===== VALIDASI ISIAN FORM =====
// Semua isian wajib: tidak dikirim, kosong, atau hanya spasi akan ditolak.
// Pesan disimpan di $errors dengan kunci nama kolom (resi, jenis, dst.).
$errors = [];

// resi: awalan ID kapital + 6 digit (0-9), tanpa spasi.
if(!isset($_POST['kirim_resi']) || !is_string($_POST['kirim_resi']) || trim($_POST['kirim_resi']) === ''){
    $errors['resi'] = 'Nomor resi wajib diisi.';
}else{
    $resi = $_POST['kirim_resi'];
    if(preg_match('/\s/', $resi)){
        $errors['resi'] = 'Nomor resi tidak boleh mengandung spasi.';
    }elseif(!preg_match('/^ID/', $resi)){
        $errors['resi'] = 'Nomor resi harus diawali ID dengan huruf kapital.';
    }elseif(!preg_match('/^ID[0-9]{6}$/D', $resi)){
        $errors['resi'] = 'Nomor resi harus berupa ID diikuti tepat 6 digit angka 0-9.';
    }
}

// jenis: nilai harus persis Reguler atau Kilat (in_array strict).
if(!isset($_POST['kirim_jenis']) || !is_string($_POST['kirim_jenis']) || trim($_POST['kirim_jenis']) === ''){
    $errors['jenis'] = 'Jenis pengiriman wajib dipilih.';
}else{
    $jenis = $_POST['kirim_jenis'];
    if(!in_array($jenis, ['Reguler', 'Kilat'], true)){
        $errors['jenis'] = 'Pilih jenis Reguler atau Kilat.';
    }
}

// penerima: hanya huruf dan spasi, 3-65 karakter.
if(!isset($_POST['kirim_penerima']) || !is_string($_POST['kirim_penerima']) || trim($_POST['kirim_penerima']) === ''){
    $errors['penerima'] = 'Nama penerima wajib diisi.';
}else{
    $penerima = trim($_POST['kirim_penerima']);
    if(!preg_match('/^[\p{L} ]+$/uD', $penerima)){
        $errors['penerima'] = 'Nama penerima hanya boleh berisi huruf dan spasi.';
    }elseif(mb_strlen($penerima, 'UTF-8') < 3 || mb_strlen($penerima, 'UTF-8') > 65){
        $errors['penerima'] = 'Nama penerima harus 3 sampai 65 karakter.';
    }
}

// berat: bilangan bulat 1-25000 (digit 0-9 saja; teks, pecahan, negatif ditolak).
if(!isset($_POST['kirim_berat']) || !is_string($_POST['kirim_berat']) || trim($_POST['kirim_berat']) === ''){
    $errors['berat'] = 'Berat wajib diisi.';
}else{
    $berat = trim($_POST['kirim_berat']);
    if(!preg_match('/^[0-9]+$/D', $berat)){
        $errors['berat'] = 'Berat harus berupa bilangan bulat (digit 0-9).';
    }else{
        // Buang nol di depan lalu cek rentang tanpa risiko angka terlalu besar.
        $angka = ltrim($berat, '0');
        if($angka === '' || strlen($angka) > 5 || (int)$angka > 25000){
            $errors['berat'] = 'Berat harus antara 1 dan 25000 gram.';
        }
    }
}

// alamat: 12-180 karakter.
if(!isset($_POST['kirim_alamat']) || !is_string($_POST['kirim_alamat']) || trim($_POST['kirim_alamat']) === ''){
    $errors['alamat'] = 'Alamat tujuan wajib diisi.';
}else{
    $alamat = trim($_POST['kirim_alamat']);
    $panjang = mb_strlen($alamat, 'UTF-8');
    if($panjang < 12 || $panjang > 180){
        $errors['alamat'] = 'Alamat harus 12 sampai 180 karakter.';
    }
}

// ===== VALIDASI GAMBAR (opsional) =====
// $statusImage baru true jika ada file baru yang lolos pemeriksaan.
$statusImage = false;
$fileExt = '';
if(isset($_FILES['kirim_paket']) && is_array($_FILES['kirim_paket']) && $_FILES['kirim_paket']['error'] !== UPLOAD_ERR_NO_FILE){
    $file = $_FILES['kirim_paket'];
    if($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE){
        $errors['paket'] = 'Ukuran gambar maksimal 2 MB.';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['paket'] = 'Gambar gagal diunggah.';
    }elseif($file['size'] > 2 * 1024 * 1024){
        $errors['paket'] = 'Ukuran gambar maksimal 2 MB.';
    }else{
        // Cocokkan ekstensi dengan jenis file asli (mime) agar file palsu ditolak.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['paket'] = 'File harus berupa gambar JPG, JPEG atau PNG.';
        }else{
            $statusImage = true;
        }
    }
}

// Jika ada kesalahan, kirim semuanya sekaligus (400) dan jangan simpan apa pun.
if(count($errors) > 0){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
    exit();
}

// Pertahankan gambar lama kecuali ada file baru yang lolos validasi.
$namaImage = $row['paket'] ?? '';

if($statusImage){
    // Nama acak mencegah dua file bernama sama saling menimpa.
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

$sql = "UPDATE pengiriman_paket SET resi = ?, jenis = ?, penerima = ?, berat = ?, alamat = ?, paket = ? WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    $result = mysqli_stmt_execute($stmt, [$resi, $jenis, $penerima, (int)$berat, $alamat, $namaImage, $id]);
}

if(!$result){
    if($statusImage){
        // Query gagal: hapus gambar baru yang telanjur tersimpan.
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Hapus file lama hanya setelah perubahan berhasil disimpan dan ada gambar pengganti.
if($statusImage){
    $fileLama = __DIR__ . '/assets/img/' . basename($row['paket'] ?? '');
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Susun URL lengkap gambar; jika tidak ada gambar, kirim string kosong.
$urlImage = '';
if($namaImage != ''){
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'resi' => $resi,
        'jenis' => $jenis,
        'penerima' => $penerima,
        'berat' => (int)$berat,
        'alamat' => $alamat,
        'paket' => $namaImage,
        'paket_url' => $urlImage
    ]
]);
