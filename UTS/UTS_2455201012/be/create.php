<?php
// Simpan nota baru dari form create.html dan kirim hasilnya dalam format JSON.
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
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaImage = '';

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

// INSERT menambah satu baris di tabel nota_laundry. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO nota_laundry (pelanggan, nota, gram, paket, pewangi, label)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $pelanggan, masuk ke kolom pelanggan.
    $result = mysqli_stmt_execute($stmt, [$pelanggan, $nota, $gram, $paket, $pewangi, $namaImage]);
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
if(!empty($namaImage)){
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
        'pelanggan' => $pelanggan,
        'nota' => $nota,
        'gram' => $gram,
        'paket' => $paket,
        'pewangi' => $pewangi,
        'label' => $namaImage,
        'label_url' => $urlImage
    ]
]);
