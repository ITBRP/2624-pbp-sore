<?php
// Simpan reservasi baru dari create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca input dengan name="pangkas_pelanggan" dari $_POST['pangkas_pelanggan'].
// Kumpulkan pesan per kolom. Kunci pesan memakai nama kolom, misalnya errors.jam untuk pangkas_jam.
$errors = [];

// Nama pelanggan: 3 sampai 45 karakter, hanya huruf dan spasi.
// isset memeriksa apakah data dikirim. is_string memastikan nilainya berbentuk teks.
if(!isset($_POST['pangkas_pelanggan']) || !is_string($_POST['pangkas_pelanggan'])){
    $errors['pelanggan'] = 'pangkas_pelanggan is required';
}else{
    // trim membuang spasi di awal dan akhir. Isian yang hanya berisi spasi menjadi teks kosong.
    $pelanggan = trim($_POST['pangkas_pelanggan'], ' ');
    // \p{L} menerima huruf, termasuk huruf beraksen. Huruf u membaca teks sebagai UTF-8. D memastikan $ cocok tepat di ujung teks.
    if(!preg_match('/^[\p{L} ]{3,45}$/uD', $pelanggan)){
        $errors['pelanggan'] = 'Nama harus 3 sampai 45 karakter berupa huruf dan spasi';
    }
}

// Jam kedatangan: format HH:MM, jam 09 sampai 20, menit hanya 00 atau 30.
// Aturan diperiksa berurutan agar pesannya menjelaskan aturan yang dilanggar.
if(!isset($_POST['pangkas_jam']) || !is_string($_POST['pangkas_jam'])){
    $errors['jam'] = 'pangkas_jam is required';
}else{
    $jam = trim($_POST['pangkas_jam'], ' ');
    if(!preg_match('/^[0-9]{2}:[0-9]{2}$/D', $jam)){
        $errors['jam'] = 'Jam harus berformat HH:MM, misalnya 14:30.';
    }elseif((int) substr($jam, 0, 2) < 9 || (int) substr($jam, 0, 2) > 20){
        // substr(teks, 0, 2) mengambil dua karakter pertama, yaitu jam.
        $errors['jam'] = 'Jam kedatangan harus antara 09 dan 20.';
    }elseif(!in_array(substr($jam, 3, 2), ['00', '30'], true)){
        // substr(teks, 3, 2) mengambil dua karakter setelah tanda titik dua, yaitu menit.
        $errors['jam'] = 'Menit kedatangan harus 00 atau 30.';
    }
}

// Layanan: nilainya harus sama persis dengan salah satu pilihan ENUM.
if(!isset($_POST['pangkas_layanan']) || !is_string($_POST['pangkas_layanan'])){
    $errors['layanan'] = 'pangkas_layanan is required';
}else{
    $layanan = $_POST['pangkas_layanan'];
    // in_array dengan true membandingkan nilai dan tipenya secara ketat.
    if(!in_array($layanan, ['Potong', 'Cukur', 'Lengkap'], true)){
        $errors['layanan'] = 'Pilih layanan: Potong, Cukur, atau Lengkap';
    }
}

// Nomor kursi: bilangan bulat 1 sampai 8. Pola [1-8] menolak teks, pecahan, 0, dan 9.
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
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaImage = '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['pangkas_referensi']) && (is_array($_FILES['pangkas_referensi']['error']) || $_FILES['pangkas_referensi']['error'] !== UPLOAD_ERR_NO_FILE)){
    $file = $_FILES['pangkas_referensi'];
    if(is_array($file['error'])){
        // Jika klien mengirim beberapa file sekaligus, nilainya berupa array. API ini hanya menerima satu file.
        $errors['referensi'] = 'Kirim satu file gambar';
    }elseif($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE){
        // File melewati batas ukuran yang diatur PHP.
        $errors['referensi'] = 'Ukuran gambar maksimal 2 MB';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['referensi'] = 'Gambar gagal diunggah';
    }elseif($file['size'] > 2 * 1024 * 1024){
        // PHP menghitung ukuran file dalam byte. Batas 2 MB dihitung dengan 2 × 1024 × 1024.
        $errors['referensi'] = 'Ukuran gambar maksimal 2 MB';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca isi file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['referensi'] = 'File harus JPG, JPEG atau PNG';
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
    // Dengan nama ini, dua foto yang sama-sama bernama gaya.jpg bisa disimpan tanpa saling menimpa.
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

// INSERT menambah satu baris di tabel reservasi_pangkas. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO reservasi_pangkas (pelanggan, jam, layanan, kursi, kapster, referensi)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $pelanggan, masuk ke kolom pelanggan.
    $result = mysqli_stmt_execute($stmt, [$pelanggan, $jam, $layanan, $kursi, $kapster, $namaImage]);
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
        'pelanggan' => $pelanggan,
        'jam' => $jam,
        'layanan' => $layanan,
        'kursi' => (int) $kursi,
        'kapster' => $kapster,
        'referensi' => $namaImage,
        'referensi_url' => $urlImage
    ]
]);
