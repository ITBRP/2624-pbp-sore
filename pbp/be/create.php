<?php
// Simpan barang baru dari form create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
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

// Stok boleh 0 jika barang habis. Angka negatif dan pecahan tidak diterima.
if(!isset($_POST['brg_stock']) || !is_string($_POST['brg_stock'])){
    $errors['stock'] = 'brg_stock is required';
}else{
    $brg_stock = $_POST['brg_stock'];
    // Nilai 0 berarti stok habis, sedangkan teks kosong tidak memenuhi pola.
    if(!preg_match('/^[0-9]+$/D', $brg_stock) || $brg_stock > 2147483647){
        $errors['stock'] = 'Stok harus bilangan bulat antara 0 dan 2147483647';
    }
}

// VALIDASI GAMBAR
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaImage = '';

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

// Setelah semua isian benar, muat koneksi database dan alamat backend dari env.php.
include('assets/env.php');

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

// INSERT menambah satu baris di tabel barang. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO barang (nama, category, price, stock, image)
    VALUES (?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $brg_name, masuk ke kolom nama.
    $result = mysqli_stmt_execute($stmt, [$brg_name, $brg_category, $brg_price, $brg_stock, $namaImage]);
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

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if($namaImage != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Status 201 berarti data baru berhasil dibuat. Kirim kembali data tersebut sebagai JSON.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        // insert_id berisi ID yang baru dibuat MySQL untuk baris ini.
        'id' => $koneksi->insert_id,
        'name' => $brg_name,
        'category' => $brg_category,
        'price' => $brg_price,
        'stock' => $brg_stock,
        'image' => $namaImage,
        'image_url' => $urlImage
    ]
]);
