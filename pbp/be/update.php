<?php
// Perbarui data barang sesuai ID yang dikirim dari edit.html.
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
        'msg' => 'ID harus berupa bilangan bulat positif'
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

// WHERE membatasi pencarian di tabel barang ke baris dengan ID yang diminta.
// AS name membuat kolom nama muncul dengan kunci name sesuai API.
$q = "SELECT id, nama AS name, category, price, stock, image FROM barang WHERE id = $id";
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
// PHP membaca nilai input dengan name="brg_name" dari $_POST['brg_name'].
// Kumpulkan pesan per kolom. Jika brg_name salah, kirim pesannya dengan kunci name.
$errors = [];

// isset memeriksa apakah data tersedia. is_string memastikan nilainya berbentuk teks.
// Tanda ! membalik hasil pemeriksaan. Dengan ||, satu syarat yang gagal sudah cukup untuk mencatat kesalahan.
// Nama barang boleh memuat huruf, angka, dan spasi. Contoh yang diterima adalah Kabel USB 2.
if(!isset($_POST['brg_name']) || !is_string($_POST['brg_name'])){
    $errors['name'] = 'brg_name is required';
}else{
    $brg_name = trim($_POST['brg_name'], ' ');
    // Pola memeriksa seluruh teks dari ^ sampai $. \p{L} menerima huruf seperti é dan \d menerima angka.
    // Huruf u membuat pola membaca UTF-8. D memastikan $ cocok tepat di ujung teks.
    // Spasi juga diizinkan. {3,100} membatasi panjangnya antara 3 dan 100 karakter.
    if(!preg_match('/^[\p{L}\d ]{3,100}$/uD', $brg_name)){
        $errors['name'] = 'Nama harus 3 sampai 100 karakter berupa huruf, angka dan spasi';
    }
}

// Periksa kategori di server agar nilainya tetap sesuai dengan pilihan di form.
if(!isset($_POST['brg_category']) || !is_string($_POST['brg_category'])){
    $errors['category'] = 'brg_category is required';
}else{
    $brg_category = $_POST['brg_category'];
    // in_array memeriksa apakah nilai yang dikirim termasuk dalam daftar yang diizinkan.
    if(!in_array($brg_category, ['Elektronik', 'Fashion', 'Makanan', 'Lainnya'])){
        $errors['category'] = 'Pilih kategori yang tersedia';
    }
}

// Harga minimal 1. Masukkan 25000 tanpa titik atau simbol Rp.
if(!isset($_POST['brg_price']) || !is_string($_POST['brg_price'])){
    $errors['price'] = 'brg_price is required';
}else{
    $brg_price = $_POST['brg_price'];
    // Pola [0-9]+ meminta satu digit atau lebih. Batas atas mengikuti kapasitas kolom INT di MySQL.
    if(!preg_match('/^[0-9]+$/D', $brg_price) || $brg_price < 1 || $brg_price > 2147483647){
        $errors['price'] = 'Harga harus bilangan bulat antara 1 dan 2147483647';
    }
}

// Jika stok tidak dikirim, gunakan nilai lama dari database. Jika dikirim, periksa nilainya.
if(!isset($_POST['brg_stock'])){
    $brg_stock = $row['stock'];
}else{
    $brg_stock = is_string($_POST['brg_stock']) ? $_POST['brg_stock'] : '';
    // Nilai 0 berarti stok habis, sedangkan teks kosong tidak memenuhi pola.
    if(!preg_match('/^[0-9]+$/D', $brg_stock) || $brg_stock > 2147483647){
        $errors['stock'] = 'Stok harus bilangan bulat antara 0 dan 2147483647';
    }
}

// VALIDASI GAMBAR
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['image'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['brg_image']) && $_FILES['brg_image']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['brg_image'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['image'] = 'Gambar gagal diunggah';
    }elseif($file['size'] > 3 * 1024 * 1024){
        // PHP menghitung ukuran file dalam byte. Batas 3 MB di sini dihitung dengan 3 × 1024 × 1024.
        $errors['image'] = 'Ukuran gambar maksimal 3 MB';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['image'] = 'File harus JPG, JPEG atau PNG';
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

// UPDATE mengubah kolom di tabel barang. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE barang SET nama = ?, category = ?, price = ?, stock = ?, image = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $brg_name, masuk ke kolom nama.
    $result = mysqli_stmt_execute($stmt, [$brg_name, $brg_category, $brg_price, $brg_stock, $namaImage, $id]);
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
    $fileLama = __DIR__ . '/assets/img/' . basename($row['image'] ?? '');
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
        'name' => $brg_name,
        'category' => $brg_category,
        'price' => $brg_price,
        'stock' => $brg_stock,
        'image' => $namaImage,
        'image_url' => $urlImage
    ]
]);
