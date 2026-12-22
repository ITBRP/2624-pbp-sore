<?php
// Perbarui data nota sesuai ID yang dikirim dari edit.html.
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

// WHERE membatasi pencarian di tabel nota_laundry ke baris dengan ID yang diminta.
$q = "SELECT * FROM nota_laundry WHERE id = $id";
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
// PHP membaca nilai input dengan name="pelanggan" dari $_POST['pelanggan'].
// Kumpulkan pesan per kolom. Jika pelanggan salah, kirim pesannya dengan kunci pelanggan.
$errors = [];

// Nama pelanggan hanya boleh huruf dan spasi, 3 sampai 50 karakter. \p{L} menerima huruf, u membaca UTF-8.
if(!isset($_POST['cuci_pelanggan']) || !is_string($_POST['cuci_pelanggan'])){
    $errors['pelanggan'] = 'pelanggan is required';
}else{
    $pelanggan = trim($_POST['cuci_pelanggan'], ' ');
    if(!preg_match('/^[\p{L} ]{3,50}$/uD', $pelanggan)){
        $errors['pelanggan'] = 'Nama harus 3 sampai 50 karakter berupa huruf dan spasi';
    }
}

// Kode nota memakai pola LC-123-A: LC, tiga angka, lalu satu huruf besar.
if(!isset($_POST['cuci_nota']) || !is_string($_POST['cuci_nota'])){
    $errors['nota'] = 'nota is required';
}else{
    $nota = trim($_POST['cuci_nota']);
    if(!preg_match('/^LC-[0-9]{3}-[A-Z]$/D', $nota)){
        $errors['nota'] = 'Format kode nota: LC-123-A';
    }
}

// Berat dalam gram, bilangan bulat minimal 1. Batas atas mengikuti kolom INT.
if (!isset($_POST['cuci_gram']) || !is_string($_POST['cuci_gram']) || trim($_POST['cuci_gram']) === '') {
    $errors['gram'] = 'Berat wajib diisi.';
} elseif (!preg_match('/^[0-9]+$/D', $_POST['cuci_gram'])) {
    $errors['gram'] = 'Berat harus bilangan bulat.';
} else {
    $gram = (int)$_POST['cuci_gram'];
    if ($gram < 500 || $gram > 30000) {
        $errors['gram'] = 'Berat harus 500 sampai 30000 gram.';
    } elseif ($gram % 500 !== 0) {
        $errors['gram'] = 'Berat harus kelipatan 500 gram.';
    }
}

// Pilihan paket harus sama dengan ENUM di tabel nota_laundry.
if(!isset($_POST['cuci_paket']) || !is_string($_POST['cuci_paket'])){
    $errors['paket'] = 'paket is required';
}else{
    $paket = $_POST['cuci_paket'];
    if(!in_array($paket, ['Cuci', 'Setrika', 'Lengkap'], true)){
        $errors['paket'] = 'Pilih paket yang tersedia';
    }
}

// Pilihan pewangi harus sama dengan ENUM di tabel nota_laundry.
if(!isset($_POST['cuci_pewangi']) || !is_string($_POST['cuci_pewangi'])){
    $errors['pewangi'] = 'pewangi is required';
}else{
    $pewangi = $_POST['cuci_pewangi'];
    if(!in_array($pewangi, ['Melati', 'Lavender', 'Tanpa'], true)){
        $errors['pewangi'] = 'Pilih pewangi yang tersedia';
    }
}

// VALIDASI GAMBAR
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['label'];

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['cuci_label']) && $_FILES['cuci_label']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['cuci_label'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['label'] = 'Gambar gagal diunggah';
    }elseif($file['size'] > 2 * 1024 * 1024){
        // PHP menghitung ukuran file dalam byte. Batas 3 MB di sini dihitung dengan 3 × 1024 × 1024.
        $errors['label'] = 'Ukuran gambar maksimal 2 MB';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['label'] = 'File harus JPG, JPEG atau PNG';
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
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel nota_laundry. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE nota_laundry SET pelanggan = ?, nota = ?, gram = ?, paket = ?, pewangi = ?, label = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $pelanggan, masuk ke kolom pelanggan.
    $result = mysqli_stmt_execute($stmt, [$pelanggan, $nota, $gram, $paket, $pewangi, $namaImage, $id]);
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
    $fileLama = __DIR__ . '/assets/img/' . basename($row['label'] ?? '');
    // Panggil unlink hanya jika file benar-benar ada di folder gambar.
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if(!empty($namaImage)){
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
        'pelanggan' => $pelanggan,
        'nota' => $nota,
        'gram' => $gram,
        'paket' => $paket,
        'pewangi' => $pewangi,
        'label' => $namaImage,
        'label_url' => $urlImage
    ]
]);
