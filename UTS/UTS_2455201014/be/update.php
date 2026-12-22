<?php
// Perbarui data usulan mural sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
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
    if (strpos($tipe, 'application/x-www-form-urlencoded') === 0) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && strpos($tipe, 'multipart/form-data;') === 0) {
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

// WHERE membatasi pencarian di tabel usulan_mural ke baris dengan ID yang diminta.
// Nama kolom sama dengan kunci JSON pada spesifikasi API.
$q = "SELECT id, dinding, seniman, gaya, luas, konsep, rancangan FROM usulan_mural WHERE id = $id";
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
// PHP membaca nilai input dengan name="mural_dinding" dari $_POST['mural_dinding'].
// Kumpulkan pesan per kolom. Jika mural_dinding salah, kirim pesannya dengan kunci dinding.
$errors = [];

// isset memeriksa apakah data tersedia. is_string memastikan nilainya berbentuk teks.
// Tanda ! membalik hasil pemeriksaan. Dengan ||, satu syarat yang gagal sudah cukup untuk mencatat kesalahan.
// Kode dinding terdiri dari GD, angka 1 sampai 5, satu titik, lalu satu huruf kapital. Contohnya GD2.A.
if(!isset($_POST['mural_dinding']) || !is_string($_POST['mural_dinding'])){
    $errors['dinding'] = 'mural_dinding is required';
}else{
    $mural_dinding = $_POST['mural_dinding'];
    // Titik ditulis \. karena tanda . tanpa \ berarti karakter apa saja, sehingga GD2XA bisa lolos.
    // Pola diperiksa bertahap agar pesannya menunjukkan bagian yang salah.
    if(trim($mural_dinding) === ''){
        $errors['dinding'] = 'Kode dinding wajib diisi';
    }elseif(!preg_match('/^GD/', $mural_dinding)){
        $errors['dinding'] = 'Kode harus diawali GD';
    }elseif(!preg_match('/^GD[1-5]/', $mural_dinding)){
        $errors['dinding'] = 'Setelah GD harus angka 1 sampai 5';
    }elseif(!preg_match('/^GD[1-5]\./', $mural_dinding)){
        $errors['dinding'] = 'Pemisah kode harus berupa titik.';
    }elseif(!preg_match('/^GD[1-5]\.[A-Z]$/D', $mural_dinding)){
        $errors['dinding'] = 'Kode harus diakhiri satu huruf kapital';
    }
}

// Nama seniman hanya boleh memuat huruf dan spasi.
if(!isset($_POST['mural_seniman']) || !is_string($_POST['mural_seniman'])){
    $errors['seniman'] = 'mural_seniman is required';
}else{
    $mural_seniman = trim($_POST['mural_seniman'], ' ');
    // Pola memeriksa seluruh teks dari ^ sampai $. \p{L} menerima huruf seperti é.
    // Huruf u membuat pola membaca UTF-8. D memastikan $ cocok tepat di ujung teks.
    // Spasi juga diizinkan. {3,64} membatasi panjangnya antara 3 dan 64 karakter.
    if(!preg_match('/^[\p{L} ]{3,64}$/uD', $mural_seniman)){
        $errors['seniman'] = 'Nama seniman harus 3 sampai 64 karakter berupa huruf dan spasi';
    }
}

// Periksa gaya visual di server agar nilainya tetap sesuai dengan pilihan di form.
if(!isset($_POST['mural_gaya']) || !is_string($_POST['mural_gaya'])){
    $errors['gaya'] = 'mural_gaya is required';
}else{
    $mural_gaya = $_POST['mural_gaya'];
    // in_array memeriksa apakah nilai yang dikirim termasuk dalam daftar yang diizinkan.
    if(!in_array($mural_gaya, ['Geometris', 'Realis', 'Abstrak'], true)){
        $errors['gaya'] = 'Pilih gaya visual yang tersedia';
    }
}

// Luas bidang berupa bilangan bulat 2 sampai 80.
if(!isset($_POST['mural_luas']) || !is_string($_POST['mural_luas'])){
    $errors['luas'] = 'mural_luas is required';
}else{
    $mural_luas = $_POST['mural_luas'];
    // Pola [0-9]+ meminta satu digit atau lebih.
    if(!preg_match('/^[0-9]+$/D', $mural_luas) || $mural_luas < 2 || $mural_luas > 80){
        $errors['luas'] = 'Luas bidang harus bilangan bulat antara 2 dan 80';
    }
}

// Konsep karya berisi 20 sampai 180 karakter.
if(!isset($_POST['mural_konsep']) || !is_string($_POST['mural_konsep'])){
    $errors['konsep'] = 'mural_konsep is required';
}else{
    // Enter dari textarea terkirim sebagai dua karakter, jadi disamakan menjadi satu.
    $mural_konsep = trim(str_replace("\r\n", "\n", $_POST['mural_konsep']));
    // Tanda . menerima karakter apa saja. Huruf s membuatnya juga menerima baris baru.
    if(!preg_match('/^.{20,180}$/usD', $mural_konsep)){
        $errors['konsep'] = 'Konsep karya harus 20 sampai 180 karakter';
    }
}

// VALIDASI GAMBAR
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['rancangan'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['mural_rancangan']) && $_FILES['mural_rancangan']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['mural_rancangan'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    // PHP menghitung ukuran file dalam byte. Batas 2 MB di sini dihitung dengan 2 × 1024 × 1024.
    // UPLOAD_ERR_INI_SIZE muncul jika file melebihi batas unggah di pengaturan PHP.
    if($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > 2 * 1024 * 1024){
        $errors['rancangan'] = 'Ukuran gambar maksimal 2 MB';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['rancangan'] = 'Gambar gagal diunggah';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['rancangan'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusImage = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    // Status 400 memicu fungsi error di jQuery. Form menampilkan pesan di bawah isian yang salah.
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if($statusImage){
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter untuk nama file baru.
    // Dengan nama ini, dua foto yang sama-sama bernama foto.jpg bisa disimpan tanpa saling menimpa.
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel usulan_mural. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE usulan_mural SET dinding = ?, seniman = ?, gaya = ?, luas = ?, konsep = ?, rancangan = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_bind_param mengisi tanda tanya. Huruf s berarti teks dan i berarti angka bulat.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $mural_dinding, masuk ke kolom dinding.
    mysqli_stmt_bind_param($stmt, 'sssissi', $mural_dinding, $mural_seniman, $mural_gaya, $mural_luas, $mural_konsep, $namaImage, $id);
    // mysqli_stmt_execute menjalankan query yang sudah diisi.
    $result = mysqli_stmt_execute($stmt);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusImage){
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah.
if($statusImage){
    // basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
    $fileLama = __DIR__ . '/assets/img/' . basename($row['rancangan'] ?? '');
    // Panggil unlink hanya jika file benar-benar ada di folder gambar.
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if($namaImage != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'dinding' => $mural_dinding,
        'seniman' => $mural_seniman,
        'gaya' => $mural_gaya,
        'luas' => (int) $mural_luas,
        'konsep' => $mural_konsep,
        'rancangan' => $namaImage,
        'rancangan_url' => $urlImage
    ]
]);
